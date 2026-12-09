-- Skema Lengkap Database Aplikasi CBT
-- Sinkron dengan app/admin_service.php, app/teacher_service.php, dan app/auth.php

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    nip_nis VARCHAR(40) NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    role ENUM('admin', 'guru', 'pengawas', 'siswa') NOT NULL DEFAULT 'siswa',
    class_name VARCHAR(60) NULL,
    major_code VARCHAR(30) NULL,
    room_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grade_level VARCHAR(10) NOT NULL DEFAULT 'X',
    major_code VARCHAR(30) NOT NULL,
    name VARCHAR(60) NOT NULL UNIQUE,
    capacity INT UNSIGNED NOT NULL DEFAULT 36,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    question_type VARCHAR(30) NOT NULL DEFAULT 'pg',
    question_text LONGTEXT NOT NULL,
    options_json LONGTEXT NULL,
    option_a TEXT NULL,
    option_b TEXT NULL,
    option_c TEXT NULL,
    option_d TEXT NULL,
    option_e TEXT NULL,
    correct_answer TEXT NULL,
    correct_option CHAR(1) NULL,
    cognitive_level VARCHAR(10) NOT NULL DEFAULT 'C2',
    topic_category VARCHAR(120) NULL,
    weight_points DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    points DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_questions_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_questions_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 30,
    location VARCHAR(120) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teacher_assignments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_name VARCHAR(60) NOT NULL,
    target_questions INT UNSIGNED NOT NULL DEFAULT 10,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_assignment (teacher_id, subject_id, class_name),
    CONSTRAINT fk_assign_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_assign_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    class_name VARCHAR(60) NULL,
    room_id INT UNSIGNED NULL,
    proctor_id INT UNSIGNED NULL,
    title VARCHAR(150) NOT NULL,
    exam_token VARCHAR(16) NULL,
    duration_minutes INT UNSIGNED NOT NULL DEFAULT 60,
    start_at DATETIME NULL,
    end_at DATETIME NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exams_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_exams_room FOREIGN KEY (room_id) REFERENCES exam_rooms(id) ON DELETE SET NULL,
    CONSTRAINT fk_exams_proctor FOREIGN KEY (proctor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    started_at DATETIME NULL,
    submitted_at DATETIME NULL,
    status ENUM('in_progress', 'submitted', 'graded') NOT NULL DEFAULT 'in_progress',
    UNIQUE KEY uq_exam_student (exam_id, student_id),
    CONSTRAINT fk_results_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_results_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    UNIQUE KEY uq_exam_student_question (exam_id, student_id, question_id),
    CONSTRAINT fk_answers_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_profile (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_name VARCHAR(180) NOT NULL DEFAULT 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon',
    npsn VARCHAR(30) NULL,
    address TEXT NULL,
    principal VARCHAR(120) NULL,
    academic_year VARCHAR(40) NOT NULL DEFAULT 'TA 2026/2027',
    exam_banner VARCHAR(180) NULL DEFAULT 'Portal Ujian Berbasis Komputer',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migrasi aman untuk database lama yang sudah terpasang sebelum pembaruan skema
DROP PROCEDURE IF EXISTS migrate_cbt_schema;
DELIMITER //
CREATE PROCEDURE migrate_cbt_schema()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'nip_nis'
    ) THEN
        ALTER TABLE users ADD COLUMN nip_nis VARCHAR(40) NULL AFTER username;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'room_id'
    ) THEN
        ALTER TABLE users ADD COLUMN room_id INT UNSIGNED NULL AFTER major_code;
    END IF;

    ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'guru', 'pengawas', 'siswa') NOT NULL DEFAULT 'siswa';

    ALTER TABLE questions MODIFY COLUMN question_type VARCHAR(30) NOT NULL DEFAULT 'pg';
    ALTER TABLE questions MODIFY COLUMN question_text LONGTEXT NOT NULL;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'questions' AND COLUMN_NAME = 'options_json'
    ) THEN
        ALTER TABLE questions ADD COLUMN options_json LONGTEXT NULL AFTER question_text;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'questions' AND COLUMN_NAME = 'correct_answer'
    ) THEN
        ALTER TABLE questions ADD COLUMN correct_answer TEXT NULL AFTER option_e;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'questions' AND COLUMN_NAME = 'cognitive_level'
    ) THEN
        ALTER TABLE questions ADD COLUMN cognitive_level VARCHAR(10) NOT NULL DEFAULT 'C2' AFTER correct_option;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'questions' AND COLUMN_NAME = 'topic_category'
    ) THEN
        ALTER TABLE questions ADD COLUMN topic_category VARCHAR(120) NULL AFTER cognitive_level;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'questions' AND COLUMN_NAME = 'weight_points'
    ) THEN
        ALTER TABLE questions ADD COLUMN weight_points DECIMAL(6,2) NOT NULL DEFAULT 1.00 AFTER topic_category;
    END IF;
END //
DELIMITER ;
CALL migrate_cbt_schema();
DROP PROCEDURE IF EXISTS migrate_cbt_schema;
