-- Confidential Performance Evaluation: tables
-- MySQL 8 / MariaDB 10.6 or later

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    name  VARCHAR(50)  NOT NULL PRIMARY KEY,
    value VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    role                 ENUM('admin','lead','official') NOT NULL DEFAULT 'lead',
    name                 VARCHAR(120) NOT NULL,
    email                VARCHAR(190) NOT NULL,
    mobile               VARCHAR(20)  NOT NULL DEFAULT '',
    password_hash        VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1)   NOT NULL DEFAULT 1,
    is_active            TINYINT(1)   NOT NULL DEFAULT 1,
    session_version      INT UNSIGNED NOT NULL DEFAULT 1,
    last_login_at        DATETIME NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adds the official role to a database made by an earlier version.
ALTER TABLE users MODIFY role ENUM('admin','lead','official') NOT NULL DEFAULT 'lead';

CREATE TABLE IF NOT EXISTS modules (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    name       VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_modules (user_id, name),
    CONSTRAINT fk_modules_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sub_modules (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    module_id  INT UNSIGNED NOT NULL,
    name       VARCHAR(120) NOT NULL,
    lead_name  VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sub_modules (module_id, name),
    CONSTRAINT fk_sub_modules_module FOREIGN KEY (module_id) REFERENCES modules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id                TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    code              VARCHAR(20) NOT NULL,
    label             VARCHAR(30) NOT NULL,
    name              VARCHAR(80) NOT NULL,
    allows_empanelled TINYINT(1)  NOT NULL,
    allows_on_role    TINYINT(1)  NOT NULL,
    UNIQUE KEY uq_roles_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questions (
    role_id  TINYINT UNSIGNED NOT NULL,
    number   TINYINT UNSIGNED NOT NULL,
    section  ENUM('common','role') NOT NULL,
    title_en VARCHAR(150)  NOT NULL,
    text_en  VARCHAR(500)  NOT NULL,
    title_ml VARCHAR(300)  NOT NULL,
    text_ml  VARCHAR(1000) NOT NULL,
    PRIMARY KEY (role_id, number),
    CONSTRAINT fk_questions_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personnel (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    sub_module_id INT UNSIGNED NOT NULL,
    role_id       TINYINT UNSIGNED NOT NULL,
    category      ENUM('empanelled','on_role') NOT NULL,
    name          VARCHAR(120) NOT NULL,
    staff_code    VARCHAR(50)  NOT NULL DEFAULT '',
    designation   VARCHAR(120) NOT NULL DEFAULT '',
    main_work     VARCHAR(250) NOT NULL DEFAULT '',
    agency        VARCHAR(150) NOT NULL DEFAULT '',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_personnel_user (user_id, category, name),
    CONSTRAINT fk_personnel_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_personnel_sub_module FOREIGN KEY (sub_module_id) REFERENCES sub_modules (id),
    CONSTRAINT fk_personnel_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One assessment per person. pending: nothing saved. ongoing: something saved.
-- submitted: locked.
CREATE TABLE IF NOT EXISTS assessments (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    personnel_id   INT UNSIGNED NOT NULL,
    status         ENUM('pending','ongoing','submitted') NOT NULL DEFAULT 'pending',
    evidence       TEXT NULL,
    achievements   TEXT NULL,
    strengths      TEXT NULL,
    improvements   TEXT NULL,
    training       TEXT NULL,
    goals          TEXT NULL,
    recommendation VARCHAR(60) NULL,
    total          DECIMAL(4,1) NULL,
    grade          VARCHAR(30)  NULL,
    period_from    DATE NULL,
    period_to      DATE NULL,
    submitted_at   DATETIME NULL,
    submitted_by   INT UNSIGNED NULL,
    updated_at     DATETIME NULL,
    UNIQUE KEY uq_assessments_person (personnel_id),
    KEY ix_assessments_status (status),
    CONSTRAINT fk_assessments_person FOREIGN KEY (personnel_id) REFERENCES personnel (id) ON DELETE CASCADE,
    CONSTRAINT fk_assessments_user FOREIGN KEY (submitted_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No row means "not answered". is_na = 1 means the user chose NA.
-- The question text is copied here when the assessment is submitted.
CREATE TABLE IF NOT EXISTS assessment_answers (
    assessment_id   INT UNSIGNED NOT NULL,
    question_number TINYINT UNSIGNED NOT NULL,
    score           TINYINT UNSIGNED NULL,
    is_na           TINYINT(1) NOT NULL DEFAULT 0,
    title_en        VARCHAR(150)  NULL,
    text_en         VARCHAR(500)  NULL,
    title_ml        VARCHAR(300)  NULL,
    text_ml         VARCHAR(1000) NULL,
    PRIMARY KEY (assessment_id, question_number),
    CONSTRAINT fk_answers_assessment FOREIGN KEY (assessment_id) REFERENCES assessments (id) ON DELETE CASCADE,
    CONSTRAINT ck_answers_score CHECK ((is_na = 1 AND score IS NULL) OR (is_na = 0 AND score IS NOT NULL AND score BETWEEN 1 AND 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessment_reviews (
    assessment_id     INT UNSIGNED NOT NULL PRIMARY KEY,
    final_score       DECIMAL(4,1) NULL,
    reason            VARCHAR(1000) NOT NULL DEFAULT '',
    discussed_on      DATE NULL,
    employee_comments TEXT NULL,
    reviewed_by       INT UNSIGNED NOT NULL,
    reviewed_at       DATETIME NOT NULL,
    CONSTRAINT fk_reviews_assessment FOREIGN KEY (assessment_id) REFERENCES assessments (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (reviewed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(50)  NOT NULL,
    detail     VARCHAR(500) NOT NULL DEFAULT '',
    ip         VARCHAR(45)  NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_audit_created (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_attempts_email (email, attempted_at),
    KEY ix_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    employee_code VARCHAR(40)  NOT NULL,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    category      ENUM('empanelled','on_role') NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_employees_code (employee_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- series_marks: highest marks of each series, e.g. '10,15,22,3', or empty when only the total is limited
CREATE TABLE IF NOT EXISTS exams (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(120) NOT NULL,
    series_count TINYINT UNSIGNED NOT NULL,
    total_marks  DECIMAL(6,2) NOT NULL,
    series_marks VARCHAR(200) NOT NULL DEFAULT '',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exams_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_scores (
    exam_id     INT UNSIGNED NOT NULL,
    employee_id INT UNSIGNED NOT NULL,
    series      TINYINT UNSIGNED NOT NULL,
    marks       DECIMAL(6,2) NOT NULL,
    entered_by  INT UNSIGNED NOT NULL,
    entered_at  DATETIME NOT NULL,
    PRIMARY KEY (exam_id, employee_id, series),
    KEY ix_exam_scores_employee (employee_id),
    CONSTRAINT fk_exam_scores_exam FOREIGN KEY (exam_id) REFERENCES exams (id),
    CONSTRAINT fk_exam_scores_employee FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT fk_exam_scores_user FOREIGN KEY (entered_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
