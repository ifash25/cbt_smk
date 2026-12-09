<?php
declare(strict_types=1);

function getTeacherMenuStructure(): array
{
    return [
        'dashboard' => [
            'title' => 'Dashboard',
            'subtitle' => 'Ringkasan penugasan, bank soal, dan status ujian',
            'icon' => '&#8862;',
        ],
        'question_bank' => [
            'title' => 'Bank Soal',
            'subtitle' => 'Daftar soal · Kategori · Import soal',
            'icon' => '&#128214;',
        ],
        'exam_management' => [
            'title' => 'Manajemen Ujian',
            'subtitle' => 'Buat ujian · Jadwal · Pengaturan',
            'icon' => '&#128196;',
        ],
        'exam_monitoring' => [
            'title' => 'Monitoring Ujian',
            'subtitle' => 'Peserta aktif · Progres · Status koneksi',
            'icon' => '&#128200;',
        ],
        'grading' => [
            'title' => 'Koreksi Jawaban',
            'subtitle' => 'Koreksi otomatis · Koreksi esai',
            'icon' => '&#128203;',
        ],
        'result_analysis' => [
            'title' => 'Analisis Hasil',
            'subtitle' => 'Statistik · Analisis butir soal',
            'icon' => '&#128202;',
        ],
        'grade_reports' => [
            'title' => 'Laporan Nilai',
            'subtitle' => 'Rekap · Export Excel · PDF',
            'icon' => '&#128209;',
        ],
        'remedial' => [
            'title' => 'Remedial',
            'subtitle' => 'Ujian ulang · Evaluasi',
            'icon' => '&#128260;',
        ],
        'profile' => [
            'title' => 'Profil Saya',
            'subtitle' => 'Identitas akun & keamanan password',
            'icon' => '&#128100;',
        ],
    ];
}

function getQuestionTypeLabels(): array
{
    return [
        'pg'          => 'Pilihan Ganda',
        'pg_kompleks' => 'Pilihan Ganda Kompleks',
        'true_false'  => 'True / False (Benar / Salah)',
        'isian'       => 'Isian Singkat',
        'esai'        => 'Esai / Uraian',
    ];
}

function sanitizeQuestionHtml(string $html): string
{
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><table><thead><tbody><tr><th><td><pre><code><img><span><div>';
    $clean = strip_tags($html, $allowed);
    // Hapus event handler inline seperti onload/onerror/onclick
    $clean = (string) preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
    $clean = (string) preg_replace('/href\s*=\s*["\']?\s*javascript:[^"\'>\s]*/i', 'href="#"', $clean);
    return trim($clean);
}

function isEditorContentEmpty(string $html): bool
{
    $textOnly = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_UTF8));
    $textOnly = preg_replace('/\s+/u', '', $textOnly);
    $hasMedia = (bool) preg_match('/<(img|table|pre|code)\b/i', $html);
    return ($textOnly === '') && !$hasMedia;
}

function uploadQuestionImageIfAny(array $files): array
{
    if (empty($files['question_image']['name']) || (int) ($files['question_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'url' => ''];
    }

    $err = (int) ($files['question_image']['error'] ?? UPLOAD_ERR_OK);
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'Gagal mengunggah file gambar soal (kode error: ' . $err . ').'];
    }

    $maxBytes = 2 * 1024 * 1024;
    if ((int) ($files['question_image']['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'msg' => 'Ukuran gambar soal maksimal 2 MB.'];
    }

    $tmpPath = (string) ($files['question_image']['tmp_name'] ?? '');
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : (string) mime_content_type($tmpPath);
    if ($finfo) {
        finfo_close($finfo);
    }

    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($mimeToExt[$mime])) {
        return ['ok' => false, 'msg' => 'Format gambar tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.'];
    }

    $uploadDir = __DIR__ . '/../uploads/questions';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'msg' => 'Folder penyimpanan gambar uploads/questions tidak dapat dibuat.'];
    }

    $fileName = 'q_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $mimeToExt[$mime];
    $destPath = $uploadDir . '/' . $fileName;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'msg' => 'Gagal memindahkan gambar ke direktori uploads/questions.'];
    }

    return ['ok' => true, 'url' => 'uploads/questions/' . $fileName];
}

function getTeacherData(PDO $pdo, int $teacherId, string $section): array
{
    $data = [
        'assignments' => [],
        'questions' => [],
        'exams' => [],
        'results' => [],
        'stats' => [
            'assignments' => 0,
            'questions' => 0,
            'exams' => 0,
            'avg_score' => 0,
        ],
    ];

    try {
        $stmtAssign = $pdo->prepare("
            SELECT ta.id, ta.subject_id, ta.class_name, ta.target_questions, ta.is_locked,
                   s.code AS subject_code, s.name AS subject_name,
                   (SELECT COUNT(*) FROM questions q WHERE q.subject_id = ta.subject_id AND q.created_by = ta.teacher_id) AS current_questions
            FROM teacher_assignments ta
            INNER JOIN subjects s ON s.id = ta.subject_id
            WHERE ta.teacher_id = :tid
            ORDER BY ta.id DESC
        ");
        $stmtAssign->execute(['tid' => $teacherId]);
        $data['assignments'] = $stmtAssign->fetchAll();
        $data['stats']['assignments'] = count($data['assignments']);

        try {
            $stmtQ = $pdo->prepare("
                SELECT q.id, q.subject_id, q.question_type, q.options_json, q.question_text, q.correct_answer,
                       q.cognitive_level, q.topic_category, q.weight_points, q.created_at,
                       s.code AS subject_code, s.name AS subject_name
                FROM questions q
                INNER JOIN subjects s ON s.id = q.subject_id
                WHERE q.created_by = :tid
                ORDER BY q.id DESC
                LIMIT 200
            ");
            $stmtQ->execute(['tid' => $teacherId]);
        } catch (Throwable $e) {
            try {
                $stmtQ = $pdo->prepare("
                    SELECT q.id, q.subject_id, q.question_type, q.options_json, q.question_text, q.correct_answer,
                           'C2' AS cognitive_level, NULL AS topic_category, 1.00 AS weight_points, q.created_at,
                           s.code AS subject_code, s.name AS subject_name
                    FROM questions q
                    INNER JOIN subjects s ON s.id = q.subject_id
                    WHERE q.created_by = :tid
                    ORDER BY q.id DESC
                    LIMIT 200
                ");
                $stmtQ->execute(['tid' => $teacherId]);
            } catch (Throwable $e2) {
                $stmtQ = $pdo->prepare("
                    SELECT q.id, q.subject_id, 'pg' AS question_type, NULL AS options_json, q.question_text, q.correct_answer,
                           'C2' AS cognitive_level, NULL AS topic_category, 1.00 AS weight_points, q.created_at,
                           s.code AS subject_code, s.name AS subject_name
                    FROM questions q
                    INNER JOIN subjects s ON s.id = q.subject_id
                    WHERE q.created_by = :tid
                    ORDER BY q.id DESC
                    LIMIT 200
                ");
                $stmtQ->execute(['tid' => $teacherId]);
            }
        }
        $data['questions'] = $stmtQ->fetchAll();
        $data['stats']['questions'] = count($data['questions']);

        $stmtEx = $pdo->query("
            SELECT e.id, e.title, e.class_name, e.exam_token, e.duration_minutes, e.is_published, e.is_locked,
                   s.name AS subject_name
            FROM exams e
            INNER JOIN subjects s ON s.id = e.subject_id
            ORDER BY e.id DESC
            LIMIT 100
        ");
        $data['exams'] = $stmtEx->fetchAll();
        $data['stats']['exams'] = count($data['exams']);

        if (in_array($section, ['grading', 'result_analysis', 'grade_reports', 'remedial'], true)) {
            $stmtRes = $pdo->query("
                SELECT er.id, er.score, er.status, er.submitted_at,
                       u.full_name AS student_name, u.class_name,
                       e.title AS exam_title, s.name AS subject_name
                FROM exam_results er
                INNER JOIN users u ON u.id = er.student_id
                INNER JOIN exams e ON e.id = er.exam_id
                INNER JOIN subjects s ON s.id = e.subject_id
                ORDER BY er.id DESC
                LIMIT 200
            ");
            $data['results'] = $stmtRes->fetchAll();
            if (!empty($data['results'])) {
                $sum = 0.0;
                foreach ($data['results'] as $r) {
                    $sum += (float) ($r['score'] ?? 0);
                }
                $data['stats']['avg_score'] = round($sum / count($data['results']), 2);
            }
        }
    } catch (Throwable $e) {
        // Tangani aman jika ada kolom/tabel opsional yang belum termigrasi
    }

    return $data;
}

function handleTeacherPostAction(PDO $pdo, array $post, array $currentUser, array $files = []): array
{
    $action = (string) ($post['teacher_action'] ?? '');
    $teacherId = (int) ($currentUser['id'] ?? 0);

    try {
        if ($action === 'create_question') {
            $subjectId = (int) ($post['subject_id'] ?? 0);
            $questionType = (string) ($post['question_type'] ?? 'pg');
            $allowedTypes = array_keys(getQuestionTypeLabels());
            if (!in_array($questionType, $allowedTypes, true)) {
                return ['ok' => false, 'msg' => 'Tipe soal tidak valid.'];
            }

            $rawQuestion = (string) ($post['question_text'] ?? '');
            $questionHtml = sanitizeQuestionHtml($rawQuestion);

            $uploadedImg = uploadQuestionImageIfAny($files);
            if (empty($uploadedImg['ok'])) {
                return ['ok' => false, 'msg' => (string) ($uploadedImg['msg'] ?? 'Gagal mengunggah gambar.')];
            }
            if (!empty($uploadedImg['url'])) {
                $imgTag = '<p><img src="' . htmlspecialchars((string) $uploadedImg['url'], ENT_QUOTES, 'UTF-8') . '" alt="Gambar Soal" style="max-width:100%;border-radius:8px;"></p>';
                $questionHtml .= ($questionHtml !== '' ? "\n" : '') . $imgTag;
            }

            if ($subjectId <= 0) {
                return ['ok' => false, 'msg' => 'Mata pelajaran wajib dipilih.'];
            }
            if (isEditorContentEmpty($questionHtml)) {
                return ['ok' => false, 'msg' => 'Teks atau konten butir pertanyaan wajib diisi.'];
            }

            $optionsData = [];
            $correctAnswer = '';

            if ($questionType === 'pg') {
                foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                    $val = trim((string) ($post['opt_pg_' . strtolower($opt)] ?? ''));
                    if ($val !== '') {
                        $optionsData[$opt] = $val;
                    }
                }
                if (count($optionsData) < 2) {
                    return ['ok' => false, 'msg' => 'Pilihan Ganda wajib memiliki minimal 2 pilihan jawaban (misalnya A dan B).'];
                }
                $key = strtoupper(trim((string) ($post['pg_answer'] ?? '')));
                if (!isset($optionsData[$key])) {
                    return ['ok' => false, 'msg' => 'Kunci jawaban Pilihan Ganda wajib dipilih dan sesuai dengan opsi yang terisi.'];
                }
                $correctAnswer = $key;
            } elseif ($questionType === 'pg_kompleks') {
                foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                    $val = trim((string) ($post['opt_pgk_' . strtolower($opt)] ?? ''));
                    if ($val !== '') {
                        $optionsData[$opt] = $val;
                    }
                }
                if (count($optionsData) < 2) {
                    return ['ok' => false, 'msg' => 'Pilihan Ganda Kompleks wajib memiliki minimal 2 pilihan jawaban.'];
                }
                $picked = is_array($post['pgk_answers'] ?? null) ? $post['pgk_answers'] : [];
                $validPicked = [];
                foreach ($picked as $p) {
                    $pUp = strtoupper(trim((string) $p));
                    if (isset($optionsData[$pUp]) && !in_array($pUp, $validPicked, true)) {
                        $validPicked[] = $pUp;
                    }
                }
                if (empty($validPicked)) {
                    return ['ok' => false, 'msg' => 'Pilih minimal satu kunci jawaban yang aktif pada Pilihan Ganda Kompleks.'];
                }
                $correctAnswer = implode(',', $validPicked);
            } elseif ($questionType === 'true_false') {
                $tf = strtoupper(trim((string) ($post['tf_answer'] ?? '')));
                if (!in_array($tf, ['TRUE', 'FALSE'], true)) {
                    return ['ok' => false, 'msg' => 'Kunci jawaban True / False wajib dipilih.'];
                }
                $correctAnswer = $tf;
                $optionsData = ['TRUE' => 'Benar (True)', 'FALSE' => 'Salah (False)'];
            } elseif ($questionType === 'isian') {
                $ans = trim((string) ($post['isian_answer'] ?? ''));
                if ($ans === '') {
                    return ['ok' => false, 'msg' => 'Kunci jawaban isian singkat wajib diisi.'];
                }
                $correctAnswer = $ans;
            } else {
                // esai
                $rubric = trim((string) ($post['esai_answer'] ?? ''));
                if ($rubric === '') {
                    return ['ok' => false, 'msg' => 'Pedoman atau kata kunci penilaian esai wajib diisi.'];
                }
                $correctAnswer = $rubric;
            }

            $cogLevel = strtoupper(trim((string) ($post['cognitive_level'] ?? 'C2')));
            if (!in_array($cogLevel, ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], true)) {
                $cogLevel = 'C2';
            }
            $topicCategory = trim((string) ($post['topic_category'] ?? ''));
            if ($topicCategory === '') {
                return ['ok' => false, 'msg' => 'Kategori / topik materi pada metadata wajib diisi.'];
            }
            $weightPoints = (float) ($post['weight_points'] ?? 1);
            if ($weightPoints <= 0 || $weightPoints > 100) {
                return ['ok' => false, 'msg' => 'Bobot / poin soal harus lebih dari 0 dan maksimal 100.'];
            }

            $optionsJson = !empty($optionsData) ? json_encode($optionsData, JSON_UNESCAPED_UNICODE) : null;

            try {
                $stmt = $pdo->prepare('INSERT INTO questions (subject_id, question_type, options_json, created_by, question_text, correct_answer, cognitive_level, topic_category, weight_points) VALUES (:sid, :qtype, :opts, :uid, :qtext, :ans, :cog, :top, :wgt)');
                $stmt->execute([
                    'sid'   => $subjectId,
                    'qtype' => $questionType,
                    'opts'  => $optionsJson,
                    'uid'   => $teacherId,
                    'qtext' => $questionHtml,
                    'ans'   => $correctAnswer,
                    'cog'   => $cogLevel,
                    'top'   => $topicCategory,
                    'wgt'   => $weightPoints,
                ]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare('INSERT INTO questions (subject_id, question_type, options_json, created_by, question_text, correct_answer) VALUES (:sid, :qtype, :opts, :uid, :qtext, :ans)');
                $stmt->execute([
                    'sid'   => $subjectId,
                    'qtype' => $questionType,
                    'opts'  => $optionsJson,
                    'uid'   => $teacherId,
                    'qtext' => $questionHtml,
                    'ans'   => $correctAnswer,
                ]);
            }

            logActivity($pdo, $teacherId, 'CREATE_QUESTION', "Menambah soal ({$questionType}, {$cogLevel}) mapel #{$subjectId}");
            return ['ok' => true, 'msg' => 'Butir soal berhasil disimpan ke Bank Soal.'];
        }

        if ($action === 'delete_question') {
            $qid = (int) ($post['id'] ?? 0);
            if ($qid <= 0) {
                return ['ok' => false, 'msg' => 'ID soal tidak valid untuk dihapus.'];
            }
            $stmt = $pdo->prepare('DELETE FROM questions WHERE id = :id AND created_by = :uid');
            $stmt->execute(['id' => $qid, 'uid' => $teacherId]);
            if ($stmt->rowCount() < 1) {
                return ['ok' => false, 'msg' => 'Soal tidak ditemukan atau bukan milik akun Anda.'];
            }
            logActivity($pdo, $teacherId, 'DELETE_QUESTION', "Menghapus soal #{$qid}");
            return ['ok' => true, 'msg' => 'Butir soal berhasil dihapus dari Bank Soal.'];
        }

        if ($action === 'create_teacher_exam') {
            $title = trim((string) ($post['title'] ?? ''));
            $subjectId = (int) ($post['subject_id'] ?? 0);
            $className = trim((string) ($post['class_name'] ?? '')) ?: null;
            $duration = max(10, (int) ($post['duration_minutes'] ?? 60));
            $token = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

            if ($title === '' || $subjectId <= 0) {
                return ['ok' => false, 'msg' => 'Judul ujian dan mata pelajaran wajib diisi.'];
            }

            $stmt = $pdo->prepare('INSERT INTO exams (subject_id, class_name, title, exam_token, duration_minutes, is_published, is_locked) VALUES (:sid, :cls, :title, :tok, :dur, 1, 0)');
            $stmt->execute([
                'sid'   => $subjectId,
                'cls'   => $className,
                'title' => $title,
                'tok'   => $token,
                'dur'   => $duration,
            ]);
            logActivity($pdo, $teacherId, 'CREATE_EXAM', "Guru membuat ujian {$title} (Token: {$token})");
            return ['ok' => true, 'msg' => "Ujian dibuat dengan token: {$token}"];
        }

        if ($action === 'update_profile_password') {
            $newPass = (string) ($post['new_password'] ?? '');
            if (strlen($newPass) < 6) {
                return ['ok' => false, 'msg' => 'Password baru minimal 6 karakter.'];
            }
            $stmt = $pdo->prepare('UPDATE users SET password_hash = :pw WHERE id = :id');
            $stmt->execute([
                'pw' => password_hash($newPass, PASSWORD_DEFAULT),
                'id' => $teacherId,
            ]);
            logActivity($pdo, $teacherId, 'UPDATE_PASSWORD', 'Guru memperbarui password akun');
            return ['ok' => true, 'msg' => 'Password berhasil diperbarui.'];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => 'Gagal memproses aksi: ' . $e->getMessage()];
    }

    return ['ok' => false, 'msg' => 'Aksi tidak dikenali.'];
}