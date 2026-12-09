<?php
declare(strict_types=1);

function getProctorExams(PDO $pdo, ?string $roomFilter = null): array
{
    $sql = "
        SELECT e.id, e.title, e.class_name, e.exam_token, e.duration_minutes,
               e.is_published, e.is_locked, e.scheduled_start, e.scheduled_end,
               s.code AS subject_code, s.name AS subject_name,
               r.id AS room_id, r.code AS room_code, r.name AS room_name,
               COUNT(er.id) AS total_attempts,
               SUM(CASE WHEN er.status = 'in_progress' THEN 1 ELSE 0 END) AS active_count,
               SUM(CASE WHEN er.status IN ('submitted', 'graded') THEN 1 ELSE 0 END) AS finished_count
        FROM exams e
        INNER JOIN subjects s ON s.id = e.subject_id
        LEFT JOIN exam_rooms r ON r.id = e.room_id
        LEFT JOIN exam_results er ON er.exam_id = e.id
    ";
    $params = [];
    $rf = trim((string) ($roomFilter ?? ''));
    if ($rf !== '') {
        $sql .= ' WHERE r.code = :rcode';
        $params['rcode'] = $rf;
    }
    $sql .= ' GROUP BY e.id ORDER BY e.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function getProctorParticipants(PDO $pdo, ?int $examId = null, ?string $roomCode = null): array
{
    $sql = "
        SELECT er.id AS attempt_id, er.exam_id, er.student_id, er.score,
               er.started_at, er.submitted_at, er.status AS attempt_status,
               u.username, u.nip_nis, u.full_name AS student_name, u.class_name,
               e.title AS exam_title, e.is_locked,
               s.code AS subject_code, s.name AS subject_name,
               r.code AS room_code, r.name AS room_name
        FROM exam_results er
        INNER JOIN users u ON u.id = er.student_id
        INNER JOIN exams e ON e.id = er.exam_id
        INNER JOIN subjects s ON s.id = e.subject_id
        LEFT JOIN exam_rooms r ON r.id = COALESCE(e.room_id, u.room_id)
        WHERE u.role = 'siswa'
    ";
    $params = [];
    if ($examId !== null && $examId > 0) {
        $sql .= ' AND er.exam_id = :eid';
        $params['eid'] = $examId;
    }
    $rc = trim((string) ($roomCode ?? ''));
    if ($rc !== '') {
        $sql .= ' AND r.code = :rcode';
        $params['rcode'] = $rc;
    }
    $sql .= ' ORDER BY er.started_at DESC, u.full_name ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function getProctorRooms(PDO $pdo): array
{
    return safeFetchAllQuery($pdo, 'SELECT id, code, name, capacity FROM exam_rooms ORDER BY code ASC');
}

function handleProctorPostAction(PDO $pdo, array $post, array $currentUser): array
{
    $action = (string) ($post['proctor_action'] ?? '');
    $proctorId = (int) ($currentUser['id'] ?? 0);

    try {
        if ($action === 'toggle_exam_lock') {
            $examId = (int) ($post['exam_id'] ?? 0);
            if ($examId <= 0) {
                return ['ok' => false, 'msg' => 'ID ujian tidak valid.'];
            }
            $stmt = $pdo->prepare('UPDATE exams SET is_locked = IF(is_locked = 1, 0, 1) WHERE id = :id');
            $stmt->execute(['id' => $examId]);
            logActivity($pdo, $proctorId, 'PROCTOR_TOGGLE_LOCK', "Pengawas mengubah status kunci ujian #{$examId}");
            return ['ok' => true, 'msg' => 'Status kunci sesi ujian berhasil diperbarui.'];
        }

        if ($action === 'refresh_exam_token') {
            $examId = (int) ($post['exam_id'] ?? 0);
            if ($examId <= 0) {
                return ['ok' => false, 'msg' => 'ID ujian tidak valid.'];
            }
            $newToken = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            $stmt = $pdo->prepare('UPDATE exams SET exam_token = :tok WHERE id = :id');
            $stmt->execute(['tok' => $newToken, 'id' => $examId]);
            logActivity($pdo, $proctorId, 'PROCTOR_REFRESH_TOKEN', "Pengawas menerbitkan token baru untuk ujian #{$examId}");
            return ['ok' => true, 'msg' => "Token baru berhasil diterbitkan: {$newToken}"];
        }

        if ($action === 'force_finish_attempt') {
            $attemptId = (int) ($post['attempt_id'] ?? 0);
            if ($attemptId <= 0) {
                return ['ok' => false, 'msg' => 'Data peserta ujian tidak valid.'];
            }
            $stmtGet = $pdo->prepare('SELECT exam_id, student_id, status FROM exam_results WHERE id = :id LIMIT 1');
            $stmtGet->execute(['id' => $attemptId]);
            $row = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return ['ok' => false, 'msg' => 'Sesi peserta tidak ditemukan.'];
            }
            if (($row['status'] ?? '') === 'in_progress') {
                require_once __DIR__ . '/student_service.php';
                $score = gradeStudentExamAttempt($pdo, (int) $row['student_id'], (int) $row['exam_id']);
                logActivity($pdo, $proctorId, 'PROCTOR_FORCE_FINISH', "Pengawas menyelesaikan paksa sesi #{$attemptId} (skor: {$score})");
                return ['ok' => true, 'msg' => "Sesi peserta berhasil dikumpulkan dan dinilai otomatis (Skor: {$score})."];
            }
            return ['ok' => true, 'msg' => 'Sesi peserta sudah berstatus selesai sebelumnya.'];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => 'Gagal memproses aksi pengawas: ' . $e->getMessage()];
    }

    return ['ok' => false, 'msg' => 'Aksi pengawas tidak dikenali.'];
}
