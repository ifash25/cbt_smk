-- Data Awal Aplikasi CBT
-- Sinkron dengan database/schema.sql

INSERT INTO school_profile (id, school_name, npsn, address, principal, academic_year, exam_banner) VALUES
    (1, 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon', '20222174', 'Jl. Perjuangan No. 31, Kota Cirebon, Jawa Barat', 'Kepala Sekolah', 'TA 2026/2027', 'Portal Ujian Berbasis Komputer')
ON DUPLICATE KEY UPDATE
    school_name = VALUES(school_name),
    npsn = VALUES(npsn),
    address = VALUES(address),
    academic_year = VALUES(academic_year);

INSERT INTO classes (grade_level, major_code, name, capacity) VALUES
    ('X', 'TJKT', 'X TJKT 1', 36),
    ('XI', 'TJKT', 'XI TJKT 1', 36),
    ('XII', 'TJKT', 'XII TJKT 1', 36),
    ('XII', 'PPLG', 'XII PPLG 1', 36),
    ('XII', 'DKV', 'XII DKV 1', 36)
ON DUPLICATE KEY UPDATE
    grade_level = VALUES(grade_level),
    major_code = VALUES(major_code),
    capacity = VALUES(capacity);

INSERT INTO exam_rooms (code, name, capacity, location) VALUES
    ('LAB-01', 'Lab Komputer 1 (TJKT)', 36, 'Lantai 2 Gedung Utama'),
    ('LAB-02', 'Lab Komputer 2 (PPLG/DKV)', 36, 'Lantai 2 Gedung Utama')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    capacity = VALUES(capacity),
    location = VALUES(location);

INSERT INTO subjects (code, name) VALUES
    ('TJKT-NET', 'Administrasi Infrastruktur Jaringan'),
    ('PPLG-WEB', 'Pemrograman Web dan Perangkat Bergerak'),
    ('DKV-DES', 'Desain Komunikasi Visual')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Ganti password_hash dengan hasil password_hash('password_anda', PASSWORD_DEFAULT) sebelum dipakai di produksi
INSERT INTO users (username, nip_nis, password_hash, full_name, role, class_name, major_code, room_id, is_active) VALUES
    ('admin', 'ADM-001', '$2y$10$aBPPsmJlfKNl6gLiZ7u5oOE57CnIrU9uVhd48WmpEW.RH7U9IvlWS', 'Administrator CBT', 'admin', NULL, NULL, NULL, 1),
    ('guru01', '198501282005121001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Guru Pengampu', 'guru', NULL, 'TJKT', NULL, 1),
    ('pengawas01', 'PWS-001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pengawas Ruang 1', 'pengawas', NULL, NULL, 1, 1),
    ('siswa01', '242510001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siswa Contoh', 'siswa', 'XII TJKT 1', 'TJKT', 1, 1)
ON DUPLICATE KEY UPDATE
    nip_nis = VALUES(nip_nis),
    full_name = VALUES(full_name),
    role = VALUES(role),
    class_name = VALUES(class_name),
    major_code = VALUES(major_code),
    room_id = VALUES(room_id);
