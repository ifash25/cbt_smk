<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/admin_service.php';

requireLogin();
$user = currentUser();
$role = (string) ($user['role'] ?? '');

if ($role === 'guru') {
    require_once __DIR__ . '/app/teacher_service.php';
    $pdo = getDbConnection();
    $teacherMenu = getTeacherMenuStructure();
    $requestedSection = (string) ($_GET['section'] ?? 'dashboard');
    $teacherSection = array_key_exists($requestedSection, $teacherMenu) ? $requestedSection : 'dashboard';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_msg'] = ['ok' => false, 'msg' => 'Token CSRF tidak valid. Silakan muat ulang halaman.'];
        } else {
            $_SESSION['flash_msg'] = handleTeacherPostAction($pdo, $_POST, $user, $_FILES);
        }
        header('Location: index.php?section=' . urlencode($teacherSection));
        exit;
    }

    $flash = $_SESSION['flash_msg'] ?? null;
    unset($_SESSION['flash_msg']);
    $alertHtml = '';
    if (is_array($flash) && isset($flash['msg'])) {
        $isOk = !empty($flash['ok']);
        $bg = $isOk ? '#ecfdf5' : '#fef2f2';
        $border = $isOk ? '#a7f3d0' : '#fecaca';
        $color = $isOk ? '#047857' : '#b91c1c';
        $alertHtml = '<div style="background:' . $bg . ';border:1px solid ' . $border . ';color:' . $color . ';padding:11px 14px;border-radius:10px;margin-bottom:16px;font-size:0.85rem;font-weight:600;">'
            . htmlspecialchars((string) $flash['msg'], ENT_QUOTES, 'UTF-8')
            . '</div>';
    }

    $schoolProfile = getSchoolProfile($pdo);
    $schoolName = (string) ($schoolProfile['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon');
    $academicYear = (string) ($schoolProfile['academic_year'] ?? 'TA 2026/2027');
    $teacherData = getTeacherData($pdo, (int) ($user['id'] ?? 0), $teacherSection);

    require_once __DIR__ . '/views/teacher/portal.php';
    exit;
}

if ($role === 'siswa') {
    require_once __DIR__ . '/app/student_service.php';
    $pdo = getDbConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_msg'] = ['ok' => false, 'msg' => 'Token CSRF tidak valid. Silakan muat ulang halaman.'];
            header('Location: index.php');
            exit;
        }
        $resAction = handleStudentPostAction($pdo, $_POST, $user);
        $_SESSION['flash_msg'] = ['ok' => !empty($resAction['ok']), 'msg' => (string) ($resAction['msg'] ?? '')];
        $redirExamId = (int) ($resAction['redirect_exam_id'] ?? 0);
        $nextQ = max(0, (int) ($resAction['next_q'] ?? 0));
        if ($redirExamId > 0 && ($resAction['ok'] ?? false)) {
            $hasNextQ = isset($resAction['next_q']);
            $qs = 'exam_id=' . $redirExamId . ($hasNextQ ? '&q=' . $nextQ : '');
            header('Location: index.php?' . $qs);
        } else {
            header('Location: index.php');
        }
        exit;
    }

    $flash = $_SESSION['flash_msg'] ?? null;
    unset($_SESSION['flash_msg']);
    $alertHtml = '';
    if (is_array($flash) && isset($flash['msg'])) {
        $isOk = !empty($flash['ok']);
        $bg = $isOk ? '#ecfdf5' : '#fef2f2';
        $border = $isOk ? '#a7f3d0' : '#fecaca';
        $color = $isOk ? '#047857' : '#b91c1c';
        $alertHtml = '<div style="background:' . $bg . ';border:1px solid ' . $border . ';color:' . $color . ';padding:11px 14px;border-radius:10px;margin-bottom:16px;font-size:0.85rem;font-weight:600;">'
            . htmlspecialchars((string) $flash['msg'], ENT_QUOTES, 'UTF-8')
            . '</div>';
    }

    $schoolProfile = getSchoolProfile($pdo);
    $schoolName = (string) ($schoolProfile['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon');
    $academicYear = (string) ($schoolProfile['academic_year'] ?? 'TA 2026/2027');

    $activeExamId = (int) ($_GET['exam_id'] ?? 0);
    $currentQIndex = max(0, (int) ($_GET['q'] ?? 0));
    $activeSession = $activeExamId > 0 ? getStudentActiveSession($pdo, (int) ($user['id'] ?? 0), $activeExamId) : null;
    $studentExams = getStudentExams($pdo, (int) ($user['id'] ?? 0), isset($user['class_name']) ? (string) $user['class_name'] : null);

    require_once __DIR__ . '/views/student/exam_portal.php';
    exit;
}

if ($role === 'pengawas') {
    require_once __DIR__ . '/app/proctor_service.php';
    $pdo = getDbConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_msg'] = ['ok' => false, 'msg' => 'Token CSRF tidak valid. Silakan muat ulang halaman.'];
        } else {
            $_SESSION['flash_msg'] = handleProctorPostAction($pdo, $_POST, $user);
        }
        $redirRoom = trim((string) ($_GET['room'] ?? ''));
        $redirExam = (int) ($_GET['exam_id'] ?? 0);
        $qsParts = [];
        if ($redirRoom !== '') {
            $qsParts[] = 'room=' . urlencode($redirRoom);
        }
        if ($redirExam > 0) {
            $qsParts[] = 'exam_id=' . $redirExam;
        }
        $loc = 'index.php' . (!empty($qsParts) ? '?' . implode('&', $qsParts) : '');
        header('Location: ' . $loc);
        exit;
    }

    $flash = $_SESSION['flash_msg'] ?? null;
    unset($_SESSION['flash_msg']);
    $alertHtml = '';
    if (is_array($flash) && isset($flash['msg'])) {
        $isOk = !empty($flash['ok']);
        $bg = $isOk ? '#ecfdf5' : '#fef2f2';
        $border = $isOk ? '#a7f3d0' : '#fecaca';
        $color = $isOk ? '#047857' : '#b91c1c';
        $alertHtml = '<div style="background:' . $bg . ';border:1px solid ' . $border . ';color:' . $color . ';padding:11px 14px;border-radius:10px;margin-bottom:16px;font-size:0.85rem;font-weight:600;">'
            . htmlspecialchars((string) $flash['msg'], ENT_QUOTES, 'UTF-8')
            . '</div>';
    }

    $schoolProfile = getSchoolProfile($pdo);
    $schoolName = (string) ($schoolProfile['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon');
    $academicYear = (string) ($schoolProfile['academic_year'] ?? 'TA 2026/2027');

    $selectedRoom = trim((string) ($_GET['room'] ?? ''));
    $selectedExamId = (int) ($_GET['exam_id'] ?? 0);
    $rooms = getProctorRooms($pdo);
    $proctorExams = getProctorExams($pdo, $selectedRoom !== '' ? $selectedRoom : null);
    $participants = getProctorParticipants($pdo, $selectedExamId > 0 ? $selectedExamId : null, $selectedRoom !== '' ? $selectedRoom : null);

    require_once __DIR__ . '/views/proctor/portal.php';
    exit;
}

if ($role !== 'admin') {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Akses Ditolak</title></head><body style="font-family:system-ui,sans-serif;padding:2rem;background:#f8fafc;color:#0f172a;">';
    echo '<div style="max-width:520px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">';
    echo '<h2 style="margin:0 0 8px;">Akses Ditolak</h2>';
    echo '<p style="margin:0 0 16px;color:#475569;">Akun <strong>' . htmlspecialchars((string) ($user['full_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</strong> (' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . ') belum memiliki modul khusus di halaman ini.</p>';
    echo '<a href="logout.php" style="display:inline-block;text-decoration:none;background:#1e3a8a;color:#fff;padding:8px 14px;border-radius:8px;font-size:0.875rem;font-weight:600;">Keluar / Ganti Akun</a>';
    echo '</div></body></html>';
    exit;
}

$allowedPages = [
    'dashboard'        => 'Dashboard',
    'students'         => 'Data Siswa',
    'teachers'         => 'Data Guru',
    'proctors'         => 'Data Pengawas',
    'classes_subjects' => 'Kelas & Mapel',
    'assignments'      => 'Penugasan Guru',
    'rooms'            => 'Ruang Ujian',
    'exams'            => 'Jadwal Ujian',
    'monitoring'       => 'Monitoring Ujian',
    'results'          => 'Hasil Ujian',
    'activity_logs'    => 'Log Aktivitas',
    'settings'         => 'Pengaturan',
    'school_profile'   => 'Profil Sekolah',
];

$requestedPage = (string) ($_GET['page'] ?? 'dashboard');
$currentPage = array_key_exists($requestedPage, $allowedPages) ? $requestedPage : 'dashboard';
$pageTitle = $allowedPages[$currentPage];

$pdo = getDbConnection();

if ($currentPage === 'students' && isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = $pdo->query(
        "SELECT u.username, u.nip_nis, u.full_name, u.class_name, u.major_code, r.code AS room_code, r.name AS room_name, u.is_active
         FROM users u
         LEFT JOIN exam_rooms r ON r.id = u.room_id
         WHERE u.role = 'siswa'
         ORDER BY u.class_name ASC, u.full_name ASC"
    )->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="data_siswa_cbt_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'wb');
    fputcsv($out, ['username', 'nis', 'nama_lengkap', 'kelas', 'jurusan', 'kode_ruang', 'nama_ruang', 'status']);
    foreach ($rows as $r) {
        fputcsv($out, [
            (string) ($r['username'] ?? ''),
            (string) ($r['nip_nis'] ?? ''),
            (string) ($r['full_name'] ?? ''),
            (string) ($r['class_name'] ?? ''),
            (string) ($r['major_code'] ?? ''),
            (string) ($r['room_code'] ?? ''),
            (string) ($r['room_name'] ?? ''),
            !empty($r['is_active']) ? 'Aktif' : 'Nonaktif',
        ]);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_msg'] = ['ok' => false, 'msg' => 'Token CSRF tidak valid. Silakan muat ulang halaman.'];
    } else {
        $_SESSION['flash_msg'] = handleAdminPostAction($pdo, $_POST, $user, $_FILES);
    }
    header('Location: index.php?page=' . urlencode($currentPage));
    exit;
}

$flash = $_SESSION['flash_msg'] ?? null;
unset($_SESSION['flash_msg']);

$schoolProfile = getSchoolProfile($pdo);
$schoolName = (string) ($schoolProfile['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon');
$academicYear = (string) ($schoolProfile['academic_year'] ?? 'TA 2026/2027');

$stats = [];
$packetRows = [];
$moduleData = [];
$contentView = null;

if ($currentPage === 'dashboard') {
    $dash = getAdminDashboardData($pdo);
    $stats = $dash['stats'];
    $packetRows = $dash['packetRows'];
    $contentView = __DIR__ . '/views/admin/dashboard.php';
} else {
    $moduleData = getAdminModuleData($pdo, $currentPage);
    $contentView = __DIR__ . '/views/admin/modules.php';
}

ob_start();
if ($contentView !== null && is_file($contentView)) {
    require $contentView;
}
$renderedContent = (string) ob_get_clean();

$alertHtml = '';
if (is_array($flash) && isset($flash['msg'])) {
    $isOk = !empty($flash['ok']);
    $bg = $isOk ? '#ecfdf5' : '#fef2f2';
    $border = $isOk ? '#a7f3d0' : '#fecaca';
    $color = $isOk ? '#047857' : '#b91c1c';
    $alertHtml = '<div style="background:' . $bg . ';border:1px solid ' . $border . ';color:' . $color . ';padding:11px 14px;border-radius:10px;margin-bottom:16px;font-size:0.85rem;font-weight:600;">'
        . htmlspecialchars((string) $flash['msg'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}

require_once __DIR__ . '/views/admin/layout.php';