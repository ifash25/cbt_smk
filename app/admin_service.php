<?php
declare(strict_types=1);

function getSchoolProfile(PDO $pdo): array
{
    $defaults = [
        'school_name'   => 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon',
        'npsn'          => '20222174',
        'address'       => 'Jl. Perjuangan No. 31, Kota Cirebon, Jawa Barat',
        'principal'     => 'Kepala Sekolah',
        'academic_year' => 'TA 2026/2027',
        'exam_banner'   => 'Portal Ujian Berbasis Komputer',
    ];

    try {
        $stmt = $pdo->query('SELECT * FROM school_profile LIMIT 1');
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if (is_array($row) && !empty($row)) {
            return array_merge($defaults, $row);
        }
    } catch (Throwable $e) {
    }

    return $defaults;
}

if (!function_exists('logActivity')) {
    function logActivity(PDO $pdo, ?int $userId, string $action, string $description = ''): void
    {
        try {
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (:uid, :act, :desc, :ip)');
            $stmt->execute([
                'uid'  => ($userId !== null && $userId > 0) ? $userId : null,
                'act'  => $action,
                'desc' => $description !== '' ? $description : $action,
                'ip'   => $ip,
            ]);
        } catch (Throwable $e) {
        }
    }
}

function safeScalarQuery(PDO $pdo, string $sql, mixed $default = 0): mixed
{
    try {
        $stmt = $pdo->query($sql);
        if ($stmt === false) {
            return $default;
        }
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null) ? $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function safeFetchAllQuery(PDO $pdo, string $sql): array
{
    try {
        $stmt = $pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        return [];
    }
}

function getAdminDashboardData(PDO $pdo): array
{
    $students = (int) safeScalarQuery($pdo, "SELECT COUNT(*) FROM users WHERE role = 'siswa'", 0);
    $teachers = (int) safeScalarQuery($pdo, "SELECT COUNT(*) FROM users WHERE role = 'guru'", 0);
    $proctors = (int) safeScalarQuery($pdo, "SELECT COUNT(*) FROM users WHERE role = 'pengawas'", 0);
    $classes  = (int) safeScalarQuery($pdo, 'SELECT COUNT(*) FROM classes', 0);
    $subjects = (int) safeScalarQuery($pdo, 'SELECT COUNT(*) FROM subjects', 0);
    $rooms    = (int) safeScalarQuery($pdo, 'SELECT COUNT(*) FROM exam_rooms', 0);
    $exams    = (int) safeScalarQuery($pdo, 'SELECT COUNT(*) FROM exams', 0);
    $activeEx = (int) safeScalarQuery($pdo, 'SELECT COUNT(*) FROM exams WHERE is_published = 1 AND is_locked = 0', 0);
    $assigns  = (int) safeScalarQuery($pdo, 'SELECT COUNT(*) FROM teacher_assignments', 0);

    $tokRaw = safeScalarQuery($pdo, 'SELECT exam_token FROM exams WHERE is_published = 1 AND is_locked = 0 ORDER BY id DESC LIMIT 1', '-');
    $activeToken = trim((string) $tokRaw) !== '' ? (string) $tokRaw : '-';

    $stats = [
        'total_students'   => $students,
        'total_teachers'   => $teachers,
        'total_proctors'   => $proctors,
        'room_count'       => $rooms,
        'assignment_count' => $assigns,
        'active_exams'     => $activeEx,
        'active_token'     => $activeToken,
        'students'         => $students,
        'teachers'         => $teachers,
        'proctors'         => $proctors,
        'classes'          => $classes,
        'subjects'         => $subjects,
        'rooms'            => $rooms,
        'exams'            => $exams,
    ];

    $packetRows = safeFetchAllQuery($pdo, "
        SELECT ta.id, u.full_name AS teacher_name, s.code AS subject_code, s.name AS subject_name,
               ta.class_name, ta.target_questions, ta.is_locked,
               (SELECT COUNT(*) FROM questions q WHERE q.subject_id = ta.subject_id AND q.created_by = ta.teacher_id) AS current_questions
        FROM teacher_assignments ta
        INNER JOIN users u ON u.id = ta.teacher_id
        INNER JOIN subjects s ON s.id = ta.subject_id
        ORDER BY ta.id DESC
        LIMIT 50
    ");

    return [
        'stats'      => $stats,
        'packetRows' => $packetRows,
    ];
}

function getAdminModuleData(PDO $pdo, string $page): array
{
    $data = [
        'students'      => [],
        'teachers'      => [],
        'proctors'      => [],
        'classes'       => [],
        'subjects'      => [],
        'assignments'   => [],
        'rooms'         => [],
        'exams'         => [],
        'results'       => [],
        'logs'          => [],
        'schoolProfile' => getSchoolProfile($pdo),
    ];

    if (in_array($page, ['students', 'rooms', 'exams'], true)) {
        $data['rooms'] = safeFetchAllQuery($pdo, 'SELECT * FROM exam_rooms ORDER BY id ASC');
    }

    if (in_array($page, ['students', 'classes_subjects', 'assignments', 'exams'], true)) {
        $data['classes'] = safeFetchAllQuery($pdo, 'SELECT * FROM classes ORDER BY id ASC');
    }

    if (in_array($page, ['classes_subjects', 'assignments', 'exams'], true)) {
        $data['subjects'] = safeFetchAllQuery($pdo, 'SELECT * FROM subjects ORDER BY id ASC');
    }

    if ($page === 'students') {
        $rows = safeFetchAllQuery($pdo, "
            SELECT u.*, r.code AS room_code, r.name AS room_name
            FROM users u
            LEFT JOIN exam_rooms r ON r.id = u.room_id
            WHERE u.role = 'siswa'
            ORDER BY u.id DESC
        ");
        if (empty($rows)) {
            $rows = safeFetchAllQuery($pdo, "SELECT * FROM users WHERE role = 'siswa' ORDER BY id DESC");
        }
        $data['students'] = $rows;
    }

    if (in_array($page, ['teachers', 'assignments'], true)) {
        $data['teachers'] = safeFetchAllQuery($pdo, "SELECT * FROM users WHERE role = 'guru' ORDER BY id ASC");
    }

    if ($page === 'proctors') {
        $data['proctors'] = safeFetchAllQuery($pdo, "SELECT * FROM users WHERE role = 'pengawas' ORDER BY id ASC");
    }

    if ($page === 'assignments') {
        $data['assignments'] = safeFetchAllQuery($pdo, "
            SELECT ta.*, u.full_name AS teacher_name, s.code AS subject_code, s.name AS subject_name,
                   (SELECT COUNT(*) FROM questions q WHERE q.subject_id = ta.subject_id AND q.created_by = ta.teacher_id) AS current_questions
            FROM teacher_assignments ta
            INNER JOIN users u ON u.id = ta.teacher_id
            INNER JOIN subjects s ON s.id = ta.subject_id
            ORDER BY ta.id DESC
        ");
    }

    if (in_array($page, ['exams', 'monitoring'], true)) {
        $rows = safeFetchAllQuery($pdo, "
            SELECT e.*, s.code AS subject_code, s.name AS subject_name
            FROM exams e
            LEFT JOIN subjects s ON s.id = e.subject_id
            ORDER BY e.id DESC
        ");
        if (empty($rows)) {
            $rows = safeFetchAllQuery($pdo, 'SELECT * FROM exams ORDER BY id DESC');
        }
        $data['exams'] = $rows;
    }

    if ($page === 'results') {
        $data['results'] = safeFetchAllQuery($pdo, "
            SELECT er.*, u.full_name AS student_name, u.nip_nis, u.class_name,
                   e.title AS exam_title, s.name AS subject_name
            FROM exam_results er
            INNER JOIN users u ON u.id = er.student_id
            INNER JOIN exams e ON e.id = er.exam_id
            INNER JOIN subjects s ON s.id = e.subject_id
            ORDER BY er.id DESC
            LIMIT 300
        ");
    }

    if ($page === 'activity_logs') {
        $data['logs'] = safeFetchAllQuery($pdo, "
            SELECT l.*, u.full_name, u.username, u.role
            FROM activity_logs l
            LEFT JOIN users u ON u.id = l.user_id
            ORDER BY l.id DESC
            LIMIT 250
        ");
    }

    return $data;
}

function handleAdminPostAction(PDO $pdo, array $post, array $currentUser, array $files = []): array
{
    $action = (string) ($post['admin_action'] ?? '');
    $adminId = (int) ($currentUser['id'] ?? 0);

    try {
        // ================= CRUD KELAS =================
        if ($action === 'create_class') {
            $gradeLevel = strtoupper(trim((string) ($post['grade_level'] ?? 'X')));
            if (!in_array($gradeLevel, ['X', 'XI', 'XII', 'XIII'], true)) {
                $gradeLevel = 'X';
            }
            $majorCode = strtoupper(trim((string) ($post['major_code'] ?? '')));
            $name = trim((string) ($post['name'] ?? ''));
            $capacity = max(1, min(100, (int) ($post['capacity'] ?? 36)));

            if ($name === '' || $majorCode === '') {
                return ['ok' => false, 'msg' => 'Jurusan dan nama kelas wajib diisi.'];
            }

            $chk = $pdo->prepare('SELECT id FROM classes WHERE name = :name LIMIT 1');
            $chk->execute(['name' => $name]);
            if ($chk->fetch()) {
                return ['ok' => false, 'msg' => "Kelas '{$name}' sudah terdaftar."];
            }

            try {
                $stmt = $pdo->prepare('INSERT INTO classes (grade_level, major_code, name, capacity) VALUES (:gl, :mc, :name, :cap)');
                $stmt->execute([
                    'gl'   => $gradeLevel,
                    'mc'   => $majorCode,
                    'name' => $name,
                    'cap'  => $capacity,
                ]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare('INSERT INTO classes (name) VALUES (:name)');
                $stmt->execute(['name' => $name]);
            }

            logActivity($pdo, $adminId, 'CREATE_CLASS', "Menambah kelas {$name} ({$majorCode})");
            return ['ok' => true, 'msg' => 'Data kelas berhasil ditambahkan.'];
        }

        if ($action === 'update_class') {
            $id = (int) ($post['id'] ?? 0);
            $gradeLevel = strtoupper(trim((string) ($post['grade_level'] ?? 'X')));
            if (!in_array($gradeLevel, ['X', 'XI', 'XII', 'XIII'], true)) {
                $gradeLevel = 'X';
            }
            $majorCode = strtoupper(trim((string) ($post['major_code'] ?? '')));
            $name = trim((string) ($post['name'] ?? ''));
            $capacity = max(1, min(100, (int) ($post['capacity'] ?? 36)));

            if ($id <= 0 || $name === '' || $majorCode === '') {
                return ['ok' => false, 'msg' => 'ID kelas, jurusan, dan nama kelas wajib diisi.'];
            }

            $chk = $pdo->prepare('SELECT id FROM classes WHERE name = :name AND id <> :id LIMIT 1');
            $chk->execute(['name' => $name, 'id' => $id]);
            if ($chk->fetch()) {
                return ['ok' => false, 'msg' => "Nama kelas '{$name}' sudah digunakan oleh kelas lain."];
            }

            try {
                $stmt = $pdo->prepare('UPDATE classes SET grade_level = :gl, major_code = :mc, name = :name, capacity = :cap WHERE id = :id');
                $stmt->execute([
                    'gl'   => $gradeLevel,
                    'mc'   => $majorCode,
                    'name' => $name,
                    'cap'  => $capacity,
                    'id'   => $id,
                ]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare('UPDATE classes SET name = :name WHERE id = :id');
                $stmt->execute([
                    'name' => $name,
                    'id'   => $id,
                ]);
            }

            logActivity($pdo, $adminId, 'UPDATE_CLASS', "Memperbarui data kelas #{$id} ({$name})");
            return ['ok' => true, 'msg' => "Data kelas '{$name}' berhasil diperbarui."];
        }

        if ($action === 'delete_class') {
            $id = (int) ($post['id'] ?? 0);
            if ($id <= 0) {
                return ['ok' => false, 'msg' => 'ID kelas tidak valid.'];
            }
            $stmt = $pdo->prepare('DELETE FROM classes WHERE id = :id');
            $stmt->execute(['id' => $id]);
            logActivity($pdo, $adminId, 'DELETE_CLASS', "Menghapus kelas #{$id}");
            return ['ok' => true, 'msg' => 'Data kelas berhasil dihapus.'];
        }

        // ================= CRUD MATA PELAJARAN =================
        if ($action === 'create_subject') {
            $code = strtoupper(trim((string) ($post['code'] ?? '')));
            $name = trim((string) ($post['name'] ?? ''));
            if ($code === '' || $name === '') {
                return ['ok' => false, 'msg' => 'Kode dan nama mata pelajaran wajib diisi.'];
            }

            $chk = $pdo->prepare('SELECT id FROM subjects WHERE code = :code LIMIT 1');
            $chk->execute(['code' => $code]);
            if ($chk->fetch()) {
                return ['ok' => false, 'msg' => "Kode mapel '{$code}' sudah terdaftar."];
            }

            $stmt = $pdo->prepare('INSERT INTO subjects (code, name) VALUES (:code, :name)');
            $stmt->execute(['code' => $code, 'name' => $name]);
            logActivity($pdo, $adminId, 'CREATE_SUBJECT', "Menambah mata pelajaran {$code} - {$name}");
            return ['ok' => true, 'msg' => 'Mata pelajaran berhasil ditambahkan.'];
        }

        if ($action === 'update_subject') {
            $id = (int) ($post['id'] ?? 0);
            $code = strtoupper(trim((string) ($post['code'] ?? '')));
            $name = trim((string) ($post['name'] ?? ''));

            if ($id <= 0 || $code === '' || $name === '') {
                return ['ok' => false, 'msg' => 'Kode dan nama mata pelajaran wajib diisi.'];
            }

            $chk = $pdo->prepare('SELECT id FROM subjects WHERE code = :code AND id <> :id LIMIT 1');
            $chk->execute(['code' => $code, 'id' => $id]);
            if ($chk->fetch()) {
                return ['ok' => false, 'msg' => "Kode mata pelajaran '{$code}' sudah digunakan."];
            }

            $stmt = $pdo->prepare('UPDATE subjects SET code = :code, name = :name WHERE id = :id');
            $stmt->execute([
                'code' => $code,
                'name' => $name,
                'id'   => $id,
            ]);

            logActivity($pdo, $adminId, 'UPDATE_SUBJECT', "Memperbarui mata pelajaran #{$id} ({$code} - {$name})");
            return ['ok' => true, 'msg' => "Mata pelajaran '{$code} - {$name}' berhasil diperbarui."];
        }

        if ($action === 'delete_subject') {
            $id = (int) ($post['id'] ?? 0);
            if ($id <= 0) {
                return ['ok' => false, 'msg' => 'ID mata pelajaran tidak valid.'];
            }
            $stmt = $pdo->prepare('DELETE FROM subjects WHERE id = :id');
            $stmt->execute(['id' => $id]);
            logActivity($pdo, $adminId, 'DELETE_SUBJECT', "Menghapus mata pelajaran #{$id}");
            return ['ok' => true, 'msg' => 'Mata pelajaran berhasil dihapus.'];
        }

        // ================= CRUD PENGGUNA (SISWA / GURU / PENGAWAS) =================
        if ($action === 'create_user') {
            $targetRole = (string) ($post['role'] ?? 'siswa');
            if (!in_array($targetRole, ['siswa', 'guru', 'pengawas', 'admin'], true)) {
                $targetRole = 'siswa';
            }
            $username = trim((string) ($post['username'] ?? ''));
            $nipNis = trim((string) ($post['nip_nis'] ?? ''));
            $fullName = trim((string) ($post['full_name'] ?? ''));
            $className = trim((string) ($post['class_name'] ?? '')) ?: null;
            $majorCode = strtoupper(trim((string) ($post['major_code'] ?? ''))) ?: null;
            $roomId = (int) ($post['room_id'] ?? 0) ?: null;
            $plainPass = (string) ($post['password'] ?? '123456');
            if ($plainPass === '') {
                $plainPass = '123456';
            }

            if ($username === '' || $fullName === '') {
                return ['ok' => false, 'msg' => 'Username dan nama lengkap wajib diisi.'];
            }

            $chk = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
            $chk->execute(['u' => $username]);
            if ($chk->fetch()) {
                return ['ok' => false, 'msg' => "Username '{$username}' sudah terdaftar."];
            }

            try {
                $stmt = $pdo->prepare('INSERT INTO users (username, nip_nis, password_hash, full_name, role, class_name, major_code, room_id, is_active) VALUES (:u, :nn, :pw, :fn, :r, :cls, :mc, :rid, 1)');
                $stmt->execute([
                    'u'   => $username,
                    'nn'  => $nipNis !== '' ? $nipNis : $username,
                    'pw'  => password_hash($plainPass, PASSWORD_DEFAULT),
                    'fn'  => $fullName,
                    'r'   => $targetRole,
                    'cls' => $className,
                    'mc'  => $majorCode,
                    'rid' => $roomId,
                ]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (:u, :pw, :fn, :r, 1)');
                $stmt->execute([
                    'u'  => $username,
                    'pw' => password_hash($plainPass, PASSWORD_DEFAULT),
                    'fn' => $fullName,
                    'r'  => $targetRole,
                ]);
            }

            logActivity($pdo, $adminId, 'CREATE_USER', "Menambah akun {$targetRole}: {$fullName} ({$username})");
            return ['ok' => true, 'msg' => "Akun {$targetRole} '{$fullName}' berhasil ditambahkan."];
        }

        if ($action === 'update_student') {
            $id = (int) ($post['id'] ?? 0);
            $username = trim((string) ($post['username'] ?? ''));
            $nipNis = trim((string) ($post['nip_nis'] ?? ''));
            $fullName = trim((string) ($post['full_name'] ?? ''));
            $className = trim((string) ($post['class_name'] ?? '')) ?: null;
            $roomId = (int) ($post['room_id'] ?? 0) ?: null;
            $newPass = trim((string) ($post['password'] ?? ''));

            if ($id <= 0 || $username === '' || $fullName === '') {
                return ['ok' => false, 'msg' => 'ID, username, dan nama lengkap siswa wajib diisi.'];
            }

            $chk = $pdo->prepare('SELECT id FROM users WHERE username = :u AND id <> :id LIMIT 1');
            $chk->execute(['u' => $username, 'id' => $id]);
            if ($chk->fetch()) {
                return ['ok' => false, 'msg' => "Username '{$username}' sudah digunakan akun lain."];
            }

            $majorCode = null;
            if ($className !== null) {
                $stmtMaj = $pdo->prepare('SELECT major_code FROM classes WHERE name = :cname LIMIT 1');
                $stmtMaj->execute(['cname' => $className]);
                $majRow = $stmtMaj->fetch();
                if (is_array($majRow) && !empty($majRow['major_code'])) {
                    $majorCode = strtoupper(trim((string) $majRow['major_code']));
                }
            }

            $sql = 'UPDATE users SET username = :u, nip_nis = :nn, full_name = :fn, class_name = :cls, major_code = :mc, room_id = :rid';
            $params = [
                'u'   => $username,
                'nn'  => $nipNis !== '' ? $nipNis : $username,
                'fn'  => $fullName,
                'cls' => $className,
                'mc'  => $majorCode,
                'rid' => $roomId,
                'id'  => $id,
            ];
            if ($newPass !== '') {
                if (strlen($newPass) < 6) {
                    return ['ok' => false, 'msg' => 'Password baru siswa minimal 6 karakter.'];
                }
                $sql .= ', password_hash = :pw';
                $params['pw'] = password_hash($newPass, PASSWORD_DEFAULT);
            }
            $sql .= " WHERE id = :id AND role = 'siswa'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            logActivity($pdo, $adminId, 'UPDATE_STUDENT', "Memperbarui data siswa #{$id} ({$fullName})");
            return ['ok' => true, 'msg' => "Data siswa '{$fullName}' berhasil diperbarui."];
        }

        if ($action === 'import_students_csv') {
            if (empty($files['csv_file']['tmp_name']) || (int) ($files['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                return ['ok' => false, 'msg' => 'Silakan pilih file CSV data siswa terlebih dahulu.'];
            }

            $tmpPath = (string) $files['csv_file']['tmp_name'];
            $raw = (string) file_get_contents($tmpPath);
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
            $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
            if (count($lines) < 2) {
                return ['ok' => false, 'msg' => 'File CSV kosong atau tidak memiliki baris data.'];
            }

            $delimiter = (substr_count($lines[0], ';') > substr_count($lines[0], ',')) ? ';' : ',';
            $roomMap = [];
            foreach (safeFetchAllQuery($pdo, 'SELECT id, code FROM exam_rooms') as $rm) {
                $roomMap[strtoupper(trim((string) ($rm['code'] ?? '')))] = (int) $rm['id'];
            }

            $defaultPassHash = password_hash('123456', PASSWORD_DEFAULT);
            $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
            $stmtInsert = $pdo->prepare('INSERT INTO users (username, nip_nis, password_hash, full_name, role, class_name, major_code, room_id, is_active) VALUES (:u, :nn, :pw, :fn, \'siswa\', :cls, :mc, :rid, 1)');

            $inserted = 0;
            $skipped = 0;
            foreach ($lines as $idx => $line) {
                if (trim($line) === '') {
                    continue;
                }
                $cols = str_getcsv($line, $delimiter);
                if ($idx === 0 && in_array(strtolower(trim((string) ($cols[0] ?? ''))), ['username', 'nis'], true)) {
                    continue;
                }
                $username = trim((string) ($cols[0] ?? ''));
                $nis      = trim((string) ($cols[1] ?? ''));
                $fullName = trim((string) ($cols[2] ?? ''));
                $clsName  = trim((string) ($cols[3] ?? '')) ?: null;
                $majCode  = strtoupper(trim((string) ($cols[4] ?? ''))) ?: null;
                $roomCode = strtoupper(trim((string) ($cols[5] ?? '')));
                $roomId   = ($roomCode !== '' && isset($roomMap[$roomCode])) ? $roomMap[$roomCode] : null;

                if ($username === '' || $fullName === '') {
                    $skipped++;
                    continue;
                }

                $stmtCheck->execute(['u' => $username]);
                if ($stmtCheck->fetch()) {
                    $skipped++;
                    continue;
                }

                $stmtInsert->execute([
                    'u'   => $username,
                    'nn'  => $nis !== '' ? $nis : $username,
                    'pw'  => $defaultPassHash,
                    'fn'  => $fullName,
                    'cls' => $clsName,
                    'mc'  => $majCode,
                    'rid' => $roomId,
                ]);
                $inserted++;
            }

            logActivity($pdo, $adminId, 'IMPORT_STUDENTS', "Import CSV siswa: {$inserted} berhasil, {$skipped} dilewati");
            return ['ok' => true, 'msg' => "Import CSV selesai: {$inserted} siswa ditambahkan, {$skipped} baris dilewati (kosong/duplikat)."];
        }

        if ($action === 'toggle_user_active') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
                $stmt->execute(['id' => $id]);
                logActivity($pdo, $adminId, 'TOGGLE_USER', "Mengubah status aktif pengguna #{$id}");
                return ['ok' => true, 'msg' => 'Status aktif akun diperbarui.'];
            }
        }

        if ($action === 'delete_user') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0 && $id !== $adminId) {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute(['id' => $id]);
                logActivity($pdo, $adminId, 'DELETE_USER', "Menghapus pengguna #{$id}");
                return ['ok' => true, 'msg' => 'Akun pengguna berhasil dihapus.'];
            }
            return ['ok' => false, 'msg' => 'Akun tidak valid atau sedang digunakan.'];
        }

        // ================= PENUGASAN GURU =================
        if ($action === 'create_assignment') {
            $teacherId = (int) ($post['teacher_id'] ?? 0);
            $subjectId = (int) ($post['subject_id'] ?? 0);
            $className = trim((string) ($post['class_name'] ?? ''));
            $targetQ = max(1, (int) ($post['target_questions'] ?? 40));

            if ($teacherId <= 0 || $subjectId <= 0 || $className === '') {
                return ['ok' => false, 'msg' => 'Guru, mata pelajaran, dan kelas wajib dipilih.'];
            }

            $stmt = $pdo->prepare('INSERT INTO teacher_assignments (teacher_id, subject_id, class_name, target_questions, is_locked) VALUES (:tid, :sid, :cls, :tq, 0)');
            $stmt->execute([
                'tid' => $teacherId,
                'sid' => $subjectId,
                'cls' => $className,
                'tq'  => $targetQ,
            ]);
            logActivity($pdo, $adminId, 'CREATE_ASSIGNMENT', "Menugaskan guru #{$teacherId} untuk mapel #{$subjectId} kelas {$className}");
            return ['ok' => true, 'msg' => 'Penugasan guru berhasil ditambahkan.'];
        }

        if ($action === 'toggle_assignment_lock') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE teacher_assignments SET is_locked = IF(is_locked = 1, 0, 1) WHERE id = :id');
                $stmt->execute(['id' => $id]);
                return ['ok' => true, 'msg' => 'Status kunci penugasan diperbarui.'];
            }
        }

        if ($action === 'delete_assignment') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM teacher_assignments WHERE id = :id');
                $stmt->execute(['id' => $id]);
                return ['ok' => true, 'msg' => 'Penugasan guru berhasil dihapus.'];
            }
        }

        // ================= RUANG UJIAN =================
        if ($action === 'create_room') {
            $code = strtoupper(trim((string) ($post['code'] ?? '')));
            $name = trim((string) ($post['name'] ?? ''));
            $capacity = max(1, (int) ($post['capacity'] ?? 30));
            if ($code === '' || $name === '') {
                return ['ok' => false, 'msg' => 'Kode dan nama ruang ujian wajib diisi.'];
            }
            $stmt = $pdo->prepare('INSERT INTO exam_rooms (code, name, capacity) VALUES (:c, :n, :cap)');
            $stmt->execute(['c' => $code, 'n' => $name, 'cap' => $capacity]);
            logActivity($pdo, $adminId, 'CREATE_ROOM', "Menambah ruang ujian {$code} - {$name}");
            return ['ok' => true, 'msg' => 'Ruang ujian berhasil ditambahkan.'];
        }

        if ($action === 'delete_room') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM exam_rooms WHERE id = :id');
                $stmt->execute(['id' => $id]);
                return ['ok' => true, 'msg' => 'Ruang ujian berhasil dihapus.'];
            }
        }

        // ================= JADWAL & TOKEN UJIAN =================
        if ($action === 'create_exam') {
            $title = trim((string) ($post['title'] ?? ''));
            $subjectId = (int) ($post['subject_id'] ?? 0);
            $className = trim((string) ($post['class_name'] ?? '')) ?: null;
            $roomId = (int) ($post['room_id'] ?? 0) ?: null;
            $duration = max(10, (int) ($post['duration_minutes'] ?? 60));
            $token = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

            if ($title === '' || $subjectId <= 0) {
                return ['ok' => false, 'msg' => 'Judul ujian dan mata pelajaran wajib diisi.'];
            }

            try {
                $stmt = $pdo->prepare('INSERT INTO exams (subject_id, room_id, class_name, title, exam_token, duration_minutes, is_published, is_locked) VALUES (:sid, :rid, :cls, :title, :tok, :dur, 1, 0)');
                $stmt->execute([
                    'sid'   => $subjectId,
                    'rid'   => $roomId,
                    'cls'   => $className,
                    'title' => $title,
                    'tok'   => $token,
                    'dur'   => $duration,
                ]);
            } catch (Throwable $e) {
                try {
                    $stmt = $pdo->prepare('INSERT INTO exams (subject_id, class_name, title, exam_token, duration_minutes, is_published, is_locked) VALUES (:sid, :cls, :title, :tok, :dur, 1, 0)');
                    $stmt->execute([
                        'sid'   => $subjectId,
                        'cls'   => $className,
                        'title' => $title,
                        'tok'   => $token,
                        'dur'   => $duration,
                    ]);
                } catch (Throwable $e2) {
                    $stmt = $pdo->prepare('INSERT INTO exams (subject_id, title, exam_token, duration_minutes, is_published, is_locked) VALUES (:sid, :title, :tok, :dur, 1, 0)');
                    $stmt->execute([
                        'sid'   => $subjectId,
                        'title' => $title,
                        'tok'   => $token,
                        'dur'   => $duration,
                    ]);
                }
            }

            logActivity($pdo, $adminId, 'CREATE_EXAM', "Menjadwalkan ujian {$title} (Token: {$token})");
            return ['ok' => true, 'msg' => "Jadwal ujian dibuat. Token aktif: {$token}"];
        }

        if ($action === 'refresh_exam_token') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $newTok = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                $stmt = $pdo->prepare('UPDATE exams SET exam_token = :tok WHERE id = :id');
                $stmt->execute(['tok' => $newTok, 'id' => $id]);
                return ['ok' => true, 'msg' => "Token ujian diperbarui menjadi: {$newTok}"];
            }
        }

        if ($action === 'toggle_exam_lock') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE exams SET is_locked = IF(is_locked = 1, 0, 1) WHERE id = :id');
                $stmt->execute(['id' => $id]);
                return ['ok' => true, 'msg' => 'Status kunci sesi ujian diperbarui.'];
            }
        }

        if ($action === 'delete_exam') {
            $id = (int) ($post['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM exams WHERE id = :id');
                $stmt->execute(['id' => $id]);
                return ['ok' => true, 'msg' => 'Jadwal ujian berhasil dihapus.'];
            }
        }

        // ================= PROFIL SEKOLAH & PENGATURAN =================
        if ($action === 'save_school_profile') {
            $schoolName = trim((string) ($post['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon'));
            $npsn = trim((string) ($post['npsn'] ?? ''));
            $address = trim((string) ($post['address'] ?? ''));
            $principal = trim((string) ($post['principal'] ?? ''));
            $academicYear = trim((string) ($post['academic_year'] ?? 'TA 2026/2027'));

            $exists = (int) $pdo->query('SELECT COUNT(*) FROM school_profile')->fetchColumn();
            if ($exists > 0) {
                $stmt = $pdo->prepare('UPDATE school_profile SET school_name = :sn, npsn = :npsn, address = :addr, principal = :pr, academic_year = :ay');
            } else {
                $stmt = $pdo->prepare('INSERT INTO school_profile (school_name, npsn, address, principal, academic_year) VALUES (:sn, :npsn, :addr, :pr, :ay)');
            }
            $stmt->execute([
                'sn'   => $schoolName,
                'npsn' => $npsn,
                'addr' => $address,
                'pr'   => $principal,
                'ay'   => $academicYear,
            ]);
            logActivity($pdo, $adminId, 'UPDATE_PROFILE', 'Memperbarui profil sekolah');
            return ['ok' => true, 'msg' => 'Profil sekolah berhasil disimpan.'];
        }

        if ($action === 'update_admin_password') {
            $newPass = (string) ($post['new_password'] ?? '');
            if (strlen($newPass) < 6) {
                return ['ok' => false, 'msg' => 'Password baru minimal 6 karakter.'];
            }
            $stmt = $pdo->prepare('UPDATE users SET password_hash = :pw WHERE id = :id');
            $stmt->execute([
                'pw' => password_hash($newPass, PASSWORD_DEFAULT),
                'id' => $adminId,
            ]);
            logActivity($pdo, $adminId, 'UPDATE_PASSWORD', 'Admin mengubah password akun');
            return ['ok' => true, 'msg' => 'Password administrator berhasil diperbarui.'];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'msg' => 'Gagal memproses aksi database: ' . $e->getMessage()];
    }

    return ['ok' => false, 'msg' => 'Aksi tidak dikenali.'];
}