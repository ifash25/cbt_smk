<?php
declare(strict_types=1);

function ensureStudentExamSchema(PDO $pdo): void
{
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS exam_answers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                exam_id INT UNSIGNED NOT NULL,
                student_id INT UNSIGNED NOT NULL,
                question_id INT UNSIGNED NOT NULL,
                answer_text TEXT NULL,
                is_flagged TINYINT(1) NOT NULL DEFAULT 0,
                is_correct TINYINT(1) NULL,
                points_earned DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_exam_student_question (exam_id, student_id, question_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $chk = $pdo->query("SHOW COLUMNS FROM exam_results LIKE 'started_at'");
        if ($chk && !$chk->fetch()) {
            $pdo->exec('ALTER TABLE exam_results ADD COLUMN started_at DATETIME NULL AFTER score');
        }
    } catch (Throwable $e) {
        // Abaikan jika user DB tidak memiliki hak DDL; tabel diasumsikan sudah ada dari schema.sql
    }
}

function getStudentExams(PDO $pdo, int $studentId, ?string $className): array
{
    ensureStudentExamSchema($pdo);
    $cls = trim((string) ($className ?? ''));

    $stmt = $pdo->prepare("
        SELECT e.id, e.title, e.class_name, e.duration_minutes, e.is_published, e.is_locked,
               s.code AS subject_code, s.name AS subject_name,
               r.code AS room_code, r.name AS room_name,
               er.id AS result_id, er.score, er.started_at, er.submitted_at, er.status AS attempt_status,
               (SELECT COUNT(*) FROM questions q WHERE q.subject_id = e.subject_id) AS question_count
        FROM exams e
        INNER JOIN subjects s ON s.id = e.subject_id
        LEFT JOIN exam_rooms r ON r.id = e.room_id
        LEFT JOIN exam_results er ON er.exam_id = e.id AND er.student_id = :sid
        WHERE e.is_published = 1
          AND (e.class_name IS NULL OR e.class_name = '' OR e.class_name = :cls)
        ORDER BY e.id DESC
    ");
    $stmt->execute([
        'sid' => $studentId,
        'cls' => $cls,
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function getStudentActiveSession(PDO $pdo, int $studentId, int $examId): ?array
{
    ensureStudentExamSchema($pdo);

    $stmt = $pdo->prepare("
        SELECT e.*, s.code AS subject_code, s.name AS subject_name,
               er.id AS result_id, er.score, er.started_at, er.submitted_at, er.status AS attempt_status
        FROM exams e
        INNER JOIN subjects s ON s.id = e.subject_id
        INNER JOIN exam_results er ON er.exam_id = e.id AND er.student_id = :sid
        WHERE e.id = :eid
        LIMIT 1
    ");
    $stmt->execute(['sid' => $studentId, 'eid' => $examId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($exam)) {
        return null;
    }

    $stmtQ = $pdo->prepare("
        SELECT q.id, q.question_type, q.question_text, q.options_json,
               q.option_a, q.option_b, q.option_c, q.option_d, q.option_e,
               COALESCE(q.weight_points, q.points, 1.00) AS weight_points
        FROM questions q
        WHERE q.subject_id = :subid
        ORDER BY q.id ASC
    ");
    $stmtQ->execute(['subid' => (int) $exam['subject_id']]);
    $questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stmtA = $pdo->prepare('SELECT question_id, answer_text, is_flagged FROM exam_answers WHERE exam_id = :eid AND student_id = :sid');
    $stmtA->execute(['eid' => $examId, 'sid' => $studentId]);
    $answersMap = [];
    foreach ($stmtA->fetchAll(PDO::FETCH_ASSOC) as $ans) {
        $answersMap[(int) $ans['question_id']] = [
            'answer_text' => (string) ($ans['answer_text'] ?? ''),
            'is_flagged'  => !empty($ans['is_flagged']),
        ];
    }

    $remainingSeconds = 0;
    if (($exam['attempt_status'] ?? '') === 'in_progress') {
        $durationSec = max(60, ((int) ($exam['duration_minutes'] ?? 60)) * 60);
        $startedTs = !empty($exam['started_at']) ? strtotime((string) $exam['started_at']) : time();
        if ($startedTs === false) {
            $startedTs = time();
        }
        $elapsed = max(0, time() - $startedTs);
        $remainingSeconds = max(0, $durationSec - $elapsed);
    }

    return [
        'exam'             => $exam,
        'questions'        => $questions,
        'answers'          => $answersMap,
        'remainingSeconds' => $remainingSeconds,
    ];
}

function gradeStudentExamAttempt(PDO $pdo, int $studentId, int $examId): float
{
    $stmtExam = $pdo->prepare('SELECT subject_id FROM exams WHERE id = :eid LIMIT 1');
    $stmtExam->execute(['eid' => $examId]);
    $subjectId = (int) ($stmtExam->fetchColumn() ?: 0);
    if ($subjectId <= 0) {
        return 0.0;
    }

    $stmtQ = $pdo->prepare("
        SELECT id, question_type, correct_answer, correct_option,
               COALESCE(weight_points, points, 1.00) AS weight_points
        FROM questions
        WHERE subject_id = :sid
    ");
    $stmtQ->execute(['sid' => $subjectId]);
    $questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stmtA = $pdo->prepare('SELECT id, question_id, answer_text FROM exam_answers WHERE exam_id = :eid AND student_id = :sid');
    $stmtA->execute(['eid' => $examId, 'sid' => $studentId]);
    $answers = [];
    foreach ($stmtA->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $answers[(int) $row['question_id']] = $row;
    }

    $totalMaxPoints = 0.0;
    $totalEarnedPoints = 0.0;
    $hasEssay = false;

    $stmtUpdAns = $pdo->prepare('UPDATE exam_answers SET is_correct = :ic, points_earned = :pe WHERE id = :id');

    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $qtype = strtolower(trim((string) ($q['question_type'] ?? 'pg')));
        $weight = max(0.01, (float) ($q['weight_points'] ?? 1.0));
        $totalMaxPoints += $weight;

        $keyRaw = trim((string) ($q['correct_answer'] ?? ''));
        if ($keyRaw === '' && !empty($q['correct_option'])) {
            $keyRaw = strtoupper(trim((string) $q['correct_option']));
        }

        $ansRow = $answers[$qid] ?? null;
        $studentRaw = $ansRow ? trim((string) ($ansRow['answer_text'] ?? '')) : '';

        $isCorrect = null;
        $earned = 0.0;

        if (in_array($qtype, ['esai', 'essay'], true)) {
            $hasEssay = true;
        } elseif ($studentRaw !== '' && $keyRaw !== '') {
            if (in_array($qtype, ['pg', 'multiple_choice', 'true_false'], true)) {
                $isCorrect = (strtoupper($studentRaw) === strtoupper($keyRaw)) ? 1 : 0;
            } elseif ($qtype === 'pg_kompleks') {
                $kParts = array_values(array_unique(array_filter(array_map('strtoupper', array_map('trim', explode(',', $keyRaw))))));
                $sParts = array_values(array_unique(array_filter(array_map('strtoupper', array_map('trim', explode(',', $studentRaw))))));
                sort($kParts);
                sort($sParts);
                $isCorrect = ($kParts === $sParts) ? 1 : 0;
            } elseif ($qtype === 'isian') {
                $isCorrect = (mb_strtolower($studentRaw, 'UTF-8') === mb_strtolower($keyRaw, 'UTF-8')) ? 1 : 0;
            }

            if ($isCorrect === 1) {
                $earned = $weight;
                $totalEarnedPoints += $earned;
            }
        } else {
            $isCorrect = 0;
        }

        if ($ansRow !== null) {
            $stmtUpdAns->execute([
                'ic' => $isCorrect,
                'pe' => $earned,
                'id' => (int) $ansRow['id'],
            ]);
        }
    }

    $finalScore = $totalMaxPoints > 0 ? round(($totalEarnedPoints / $totalMaxPoints) * 100, 2) : 0.0;
    $finalStatus = $hasEssay ? 'submitted' : 'graded';

    $stmtRes = $pdo->prepare('UPDATE exam_results SET score = :sc, submitted_at = NOW(), status = :st WHERE exam_id = :eid AND student_id = :sid');
    $stmtRes->execute([
        'sc'  => $finalScore,
        'st'  => $finalStatus,
        'eid' => $examId,
        'sid' => $studentId,
    ]);

    return $finalScore;
}

function handleStudentPostAction(PDO $pdo, array $post, array $currentUser): array
{
    ensureStudentExamSchema($pdo);
    $action = (string) ($post['student_action'] ?? '');
    $studentId = (int) ($currentUser['id'] ?? 0);
    $className = trim((string) ($currentUser['class_name'] ?? ''));

    try {
        if ($action === 'start_exam') {
            $examId = (int) ($post['exam_id'] ?? 0);
            $tokenInput = strtoupper(trim((string) ($post['exam_token'] ?? '')));

            if ($examId <= 0 || $tokenInput === '') {
                return ['ok' => false, 'msg' => 'Pilih jadwal ujian dan masukkan token ujian yang valid.'];
            }

            $stmt = $pdo->prepare('SELECT * FROM exams WHERE id = :id AND is_published = 1 LIMIT 1');
            $stmt->execute(['id' => $examId]);
            $exam = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($exam)) {
                return ['ok' => false, 'msg' => 'Jadwal ujian tidak ditemukan atau belum dipublikasikan.'];
            }
            if (!empty($exam['is_locked'])) {
                return ['ok' => false, 'msg' => 'Sesi ujian ini sedang dikunci oleh pengawas/admin.'];
            }

            $examClass = trim((string) ($exam['class_name'] ?? ''));
            if ($examClass !== '' && $className !== '' && strcasecmp($examClass, $className) !== 0) {
                return ['ok' => false, 'msg' => 'Jadwal ujian ini tidak diperuntukkan bagi kelas Anda.'];
            }

            $expectedToken = strtoupper(trim((string) ($exam['exam_token'] ?? '')));
            if ($expectedToken !== '' && !hash_equals($expectedToken, $tokenInput)) {
                return ['ok' => false, 'msg' => 'Token ujian tidak sesuai. Periksa kembali token dari pengawas ruang.'];
            }

            $stmtRes = $pdo->prepare('SELECT * FROM exam_results WHERE exam_id = :eid AND student_id = :sid LIMIT 1');
            $stmtRes->execute(['eid' => $examId, 'sid' => $studentId]);
            $existing = $stmtRes->fetch(PDO::FETCH_ASSOC);

            if (is_array($existing)) {
                if (in_array((string) ($existing['status'] ?? ''), ['submitted', 'graded'], true)) {
                    return ['ok' => false, 'msg' => 'Anda sudah menyelesaikan ujian ini.', 'redirect_exam_id' => $examId];
                }
                return ['ok' => true, 'msg' => 'Melanjutkan sesi ujian yang sedang berjalan.', 'redirect_exam_id' => $examId];
            }

            $stmtIns = $pdo->prepare("INSERT INTO exam_results (exam_id, student_id, score, started_at, status) VALUES (:eid, :sid, 0.00, NOW(), 'in_progress')");
            $stmtIns->execute(['eid' => $examId, 'sid' => $studentId]);

            logActivity($pdo, $studentId, 'START_EXAM', "Siswa memulai ujian #{$examId} ({$exam['title']})");
            return ['ok' => true, 'msg' => 'Token valid. Selamat mengerjakan ujian!', 'redirect_exam_id' => $examId];
        }

        if ($action === 'save_answer' || $action === 'finish_exam') {
            $examId = (int) ($post['exam_id'] ?? 0);
            $questionId = (int) ($post['question_id'] ?? 0);
            $isFlagged = !empty($post['is_flagged']) ? 1 : 0;

            if ($examId <= 0) {
                return ['ok' => false, 'msg' => 'Sesi ujian tidak valid.'];
            }

            $stmtRes = $pdo->prepare('SELECT status FROM exam_results WHERE exam_id = :eid AND student_id = :sid LIMIT 1');
            $stmtRes->execute(['eid' => $examId, 'sid' => $studentId]);
            $attemptStatus = (string) ($stmtRes->fetchColumn() ?: '');
            if ($attemptStatus !== 'in_progress') {
                return ['ok' => false, 'msg' => 'Sesi ujian sudah ditutup atau belum dimulai.', 'redirect_exam_id' => $examId];
            }

            if ($questionId > 0) {
                $rawAnswer = $post['answer'] ?? '';
                if (is_array($rawAnswer)) {
                    $cleanArr = array_values(array_unique(array_filter(array_map('trim', array_map('strval', $rawAnswer)))));
                    $answerText = implode(',', $cleanArr);
                } else {
                    $answerText = trim((string) $rawAnswer);
                }

                $stmtUpsert = $pdo->prepare("
                    INSERT INTO exam_answers (exam_id, student_id, question_id, answer_text, is_flagged)
                    VALUES (:eid, :sid, :qid, :ans, :flg)
                    ON DUPLICATE KEY UPDATE answer_text = VALUES(answer_text), is_flagged = VALUES(is_flagged)
                ");
                $stmtUpsert->execute([
                    'eid' => $examId,
                    'sid' => $studentId,
                    'qid' => $questionId,
                    'ans' => $answerText,
                    'flg' => $isFlagged,
                ]);
            }

            if ($action === 'finish_exam') {
                $score = gradeStudentExamAttempt($pdo, $studentId, $examId);
                logActivity($pdo, $studentId, 'FINISH_EXAM', "Siswa menyelesaikan ujian #{$examId} (Skor objektif: {$score})");
                return ['ok' => true, 'msg' => 'Ujian berhasil dikumpulkan! Terima kasih.', 'redirect_exam_id' => $examId];
            }

            $nextQ = max(0, (int) ($post['next_q'] ?? 0));
            return ['ok' => true, 'msg' => 'Jawaban tersimpan.', 'redirect_exam_id' => $examId, 'next_q' => $nextQ];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => 'Terjadi kesalahan sistem ujian: ' . $e->getMessage()];
    }

    return ['ok' => false, 'msg' => 'Aksi siswa tidak dikenali.'];
}
