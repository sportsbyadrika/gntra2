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

-- Roles and questions (generated from docs/questions.json)
INSERT INTO roles (id, code, label, name, allows_empanelled, allows_on_role) VALUES
(1,'software','Software','Software Developer',1,1),
(2,'mobile','Mobile','Mobile App Developer',1,1),
(3,'qa','QA','QA Personnel',0,1),
(4,'data','Data','Data Developer',1,1),
(5,'ui-ux','UI-UX','UI/UX Designer',1,0),
(6,'help-desk','Help Desk','Building Permit Help Desk Specialist',1,0)
ON DUPLICATE KEY UPDATE label=VALUES(label), name=VALUES(name), allows_empanelled=VALUES(allows_empanelled), allows_on_role=VALUES(allows_on_role);

INSERT INTO questions (role_id, number, section, title_en, text_en, title_ml, text_ml) VALUES
(1,1,'common','Attitude and ownership','Takes responsibility, accepts feedback and follows work through without reminders','മനോഭാവവും ഉത്തരവാദിത്തബോധവും','ഉത്തരവാദിത്തം ഏറ്റെടുക്കുന്നു, അഭിപ്രായങ്ങൾ സ്വീകരിക്കുന്നു, ഓർമ്മിപ്പിക്കാതെ തന്നെ ജോലി പൂർത്തിയാക്കുന്നു'),
(1,2,'common','Attendance and leave','Is regular and punctual, plans leave ahead and hands over work. Sanctioned leave is not penalised','ഹാജരും അവധിയും','കൃത്യമായും സമയത്തും ഹാജരാകുന്നു, അവധി മുൻകൂട്ടി ആസൂത്രണം ചെയ്ത് ജോലി കൈമാറുന്നു. അനുവദിച്ച അവധിയുടെ പേരിൽ പോയിന്റ് കുറയ്ക്കരുത്'),
(1,3,'common','Teamwork and communication','Shares information, supports colleagues and raises problems early','കൂട്ടായ പ്രവർത്തനവും ആശയവിനിമയവും','വിവരങ്ങൾ പങ്കുവയ്ക്കുന്നു, സഹപ്രവർത്തകരെ സഹായിക്കുന്നു, പ്രശ്നങ്ങൾ നേരത്തെ അറിയിക്കുന്നു'),
(1,4,'common','Integrity and data confidentiality','Protects citizen data, credentials and source code, and follows office rules','സത്യസന്ധതയും ഡാറ്റയുടെ രഹസ്യസ്വഭാവവും','പൗരന്മാരുടെ വിവരങ്ങൾ, പാസ്‌വേഡുകൾ, സോഴ്സ് കോഡ് എന്നിവ സംരക്ഷിക്കുന്നു, ഓഫീസ് ചട്ടങ്ങൾ പാലിക്കുന്നു'),
(1,5,'common','Agile Scrum participation','Contributes in stand-ups, sprint planning, reviews and retrospectives','എജൈൽ സ്ക്രം പങ്കാളിത്തം','സ്റ്റാൻഡ്-അപ്പ്, സ്പ്രിന്റ് പ്ലാനിംഗ്, റിവ്യൂ, റെട്രോസ്പെക്ടീവ് എന്നിവയിൽ സജീവമായി പങ്കെടുക്കുന്നു'),
(1,6,'common','Meeting commitments','Estimates realistically and completes sprint work on time','ഏറ്റെടുത്ത ജോലി പൂർത്തിയാക്കൽ','വേണ്ട സമയം യാഥാർത്ഥ്യബോധത്തോടെ കണക്കാക്കുന്നു, സ്പ്രിന്റിലെ ജോലി സമയത്ത് തീർക്കുന്നു'),
(1,7,'common','Jira, Git and documentation','Keeps tickets, commits and documents complete and current','Jira, Git, ഡോക്യുമെന്റേഷൻ','ടിക്കറ്റുകളും കമ്മിറ്റുകളും രേഖകളും പൂർണ്ണമായും പുതുക്കിയും സൂക്ഷിക്കുന്നു'),
(1,8,'common','Problem solving and field support','Finds root causes and responds quickly to live issues from local bodies','പ്രശ്നപരിഹാരവും ഫീൽഡ് പിന്തുണയും','പ്രശ്നത്തിന്റെ മൂലകാരണം കണ്ടെത്തുന്നു, തദ്ദേശ സ്ഥാപനങ്ങളിൽ നിന്നുള്ള പ്രശ്നങ്ങളോട് വേഗത്തിൽ പ്രതികരിക്കുന്നു'),
(1,9,'common','Module domain knowledge','Understands the rules, workflow, fees and exceptions of the assigned module','മൊഡ്യൂൾ വിഷയത്തിലെ അറിവ്','ചുമതലയുള്ള മൊഡ്യൂളിന്റെ ചട്ടങ്ങൾ, പ്രവർത്തനക്രമം, ഫീസ്, ഇളവുകളും പ്രത്യേക സാഹചര്യങ്ങളും എന്നിവ മനസ്സിലാക്കുന്നു'),
(1,10,'common','Knowledge of K-SMART','Understands the platform, its user roles and how this module links to others','K-SMART സംബന്ധിച്ച അറിവ്','പ്ലാറ്റ്ഫോം, ഉപയോക്താക്കളുടെ ചുമതലകൾ, ഈ മൊഡ്യൂളിന് മറ്റുള്ളവയുമായുള്ള ബന്ധം എന്നിവ മനസ്സിലാക്കുന്നു'),
(1,11,'common','Local government concepts','Understands the Panchayat Raj and Municipality Acts, office roles, file flow and citizen services as they affect the work','തദ്ദേശ സ്വയംഭരണ ആശയങ്ങൾ','ജോലിയുമായി ബന്ധപ്പെട്ട പഞ്ചായത്ത് രാജ്, മുനിസിപ്പാലിറ്റി നിയമങ്ങൾ, ഓഫീസ് ചുമതലകൾ, ഫയൽ നീക്കം, പൗരസേവനങ്ങൾ എന്നിവ മനസ്സിലാക്കുന്നു'),
(1,12,'common','Learning and initiative','Learns new skills, suggests improvements and uses AI tools responsibly','പഠനവും മുൻകൈയും','പുതിയ കഴിവുകൾ പഠിക്കുന്നു, മെച്ചപ്പെടുത്തലുകൾ നിർദ്ദേശിക്കുന്നു, AI ടൂളുകൾ ഉത്തരവാദിത്തത്തോടെ ഉപയോഗിക്കുന്നു'),
(1,13,'role','Skill in the assigned stack','Builds features well in Spring Boot, React or both, as assigned','ചുമതലയുള്ള സാങ്കേതികവിദ്യയിലെ കഴിവ്','ഏൽപ്പിച്ചതനുസരിച്ച് Spring Boot, React അല്ലെങ്കിൽ രണ്ടിലും ഫീച്ചറുകൾ നന്നായി നിർമ്മിക്കുന്നു'),
(1,14,'role','Code quality','Writes readable, reusable code that follows team standards and passes review with few corrections','കോഡിന്റെ ഗുണനിലവാരം','ടീം മാനദണ്ഡങ്ങൾ പാലിച്ച്, എളുപ്പം വായിക്കാവുന്നതും പുനരുപയോഗിക്കാവുന്നതുമായ കോഡ് എഴുതുന്നു; റിവ്യൂവിൽ തിരുത്തലുകൾ കുറവാണ്'),
(1,15,'role','Design and APIs','Designs services, APIs and screens that are clear, reusable and easy to change','ഡിസൈനും API-കളും','വ്യക്തവും പുനരുപയോഗിക്കാവുന്നതും എളുപ്പം മാറ്റാവുന്നതുമായ സർവീസുകളും API-കളും സ്ക്രീനുകളും രൂപകൽപ്പന ചെയ്യുന്നു'),
(1,16,'role','Database work','Writes correct, efficient queries and handles transactions and schema changes safely','ഡാറ്റാബേസ് ജോലി','കൃത്യവും കാര്യക്ഷമവുമായ ക്വറികൾ എഴുതുന്നു, ട്രാൻസാക്ഷനുകളും സ്കീമ മാറ്റങ്ങളും സുരക്ഷിതമായി കൈകാര്യം ചെയ്യുന്നു'),
(1,17,'role','Secure coding','Applies access control, input validation and audit logging, and fixes security findings promptly','സുരക്ഷിത കോഡിംഗ്','ആക്സസ് നിയന്ത്രണം, ഇൻപുട്ട് പരിശോധന, ഓഡിറ്റ് ലോഗ് എന്നിവ നടപ്പാക്കുന്നു, കണ്ടെത്തിയ സുരക്ഷാ പ്രശ്നങ്ങൾ ഉടൻ പരിഹരിക്കുന്നു'),
(1,18,'role','Developer testing','Writes unit and integration tests and hands over builds that are ready for QA','ഡെവലപ്പർ പരിശോധന','യൂണിറ്റ്, ഇന്റഗ്രേഷൻ ടെസ്റ്റുകൾ എഴുതുന്നു, QA പരിശോധനയ്ക്ക് തയ്യാറായ ബിൽഡുകൾ കൈമാറുന്നു'),
(1,19,'role','Debugging and performance','Fixes defects at the root, with few reopened tickets, and improves slow functions','പിഴവ് തിരുത്തലും പ്രവർത്തനവേഗവും','പിഴവുകൾ മൂലകാരണം കണ്ടെത്തി പരിഹരിക്കുന്നു, വീണ്ടും തുറക്കുന്ന ടിക്കറ്റുകൾ കുറവാണ്, വേഗം കുറഞ്ഞ ഭാഗങ്ങൾ മെച്ചപ്പെടുത്തുന്നു'),
(1,20,'role','Code review and release','Reviews others'' code usefully and supports builds, deployment and rollback','കോഡ് റിവ്യൂവും റിലീസും','മറ്റുള്ളവരുടെ കോഡ് പ്രയോജനകരമായി റിവ്യൂ ചെയ്യുന്നു, ബിൽഡ്, ഡിപ്ലോയ്‌മെന്റ്, റോൾബാക്ക് എന്നിവയിൽ സഹായിക്കുന്നു'),
(2,1,'common','Attitude and ownership','Takes responsibility, accepts feedback and follows work through without reminders','മനോഭാവവും ഉത്തരവാദിത്തബോധവും','ഉത്തരവാദിത്തം ഏറ്റെടുക്കുന്നു, അഭിപ്രായങ്ങൾ സ്വീകരിക്കുന്നു, ഓർമ്മിപ്പിക്കാതെ തന്നെ ജോലി പൂർത്തിയാക്കുന്നു'),
(2,2,'common','Attendance and leave','Is regular and punctual, plans leave ahead and hands over work. Sanctioned leave is not penalised','ഹാജരും അവധിയും','കൃത്യമായും സമയത്തും ഹാജരാകുന്നു, അവധി മുൻകൂട്ടി ആസൂത്രണം ചെയ്ത് ജോലി കൈമാറുന്നു. അനുവദിച്ച അവധിയുടെ പേരിൽ പോയിന്റ് കുറയ്ക്കരുത്'),
(2,3,'common','Teamwork and communication','Shares information, supports colleagues and raises problems early','കൂട്ടായ പ്രവർത്തനവും ആശയവിനിമയവും','വിവരങ്ങൾ പങ്കുവയ്ക്കുന്നു, സഹപ്രവർത്തകരെ സഹായിക്കുന്നു, പ്രശ്നങ്ങൾ നേരത്തെ അറിയിക്കുന്നു'),
(2,4,'common','Integrity and data confidentiality','Protects citizen data, credentials and source code, and follows office rules','സത്യസന്ധതയും ഡാറ്റയുടെ രഹസ്യസ്വഭാവവും','പൗരന്മാരുടെ വിവരങ്ങൾ, പാസ്‌വേഡുകൾ, സോഴ്സ് കോഡ് എന്നിവ സംരക്ഷിക്കുന്നു, ഓഫീസ് ചട്ടങ്ങൾ പാലിക്കുന്നു'),
(2,5,'common','Agile Scrum participation','Contributes in stand-ups, sprint planning, reviews and retrospectives','എജൈൽ സ്ക്രം പങ്കാളിത്തം','സ്റ്റാൻഡ്-അപ്പ്, സ്പ്രിന്റ് പ്ലാനിംഗ്, റിവ്യൂ, റെട്രോസ്പെക്ടീവ് എന്നിവയിൽ സജീവമായി പങ്കെടുക്കുന്നു'),
(2,6,'common','Meeting commitments','Estimates realistically and completes sprint work on time','ഏറ്റെടുത്ത ജോലി പൂർത്തിയാക്കൽ','വേണ്ട സമയം യാഥാർത്ഥ്യബോധത്തോടെ കണക്കാക്കുന്നു, സ്പ്രിന്റിലെ ജോലി സമയത്ത് തീർക്കുന്നു'),
(2,7,'common','Jira, Git and documentation','Keeps tickets, commits and documents complete and current','Jira, Git, ഡോക്യുമെന്റേഷൻ','ടിക്കറ്റുകളും കമ്മിറ്റുകളും രേഖകളും പൂർണ്ണമായും പുതുക്കിയും സൂക്ഷിക്കുന്നു'),
(2,8,'common','Problem solving and field support','Finds root causes and responds quickly to live issues from local bodies','പ്രശ്നപരിഹാരവും ഫീൽഡ് പിന്തുണയും','പ്രശ്നത്തിന്റെ മൂലകാരണം കണ്ടെത്തുന്നു, തദ്ദേശ സ്ഥാപനങ്ങളിൽ നിന്നുള്ള പ്രശ്നങ്ങളോട് വേഗത്തിൽ പ്രതികരിക്കുന്നു'),
(2,9,'common','Module domain knowledge','Understands the rules, workflow, fees and exceptions of the assigned module','മൊഡ്യൂൾ വിഷയത്തിലെ അറിവ്','ചുമതലയുള്ള മൊഡ്യൂളിന്റെ ചട്ടങ്ങൾ, പ്രവർത്തനക്രമം, ഫീസ്, ഇളവുകളും പ്രത്യേക സാഹചര്യങ്ങളും എന്നിവ മനസ്സിലാക്കുന്നു'),
(2,10,'common','Knowledge of K-SMART','Understands the platform, its user roles and how this module links to others','K-SMART സംബന്ധിച്ച അറിവ്','പ്ലാറ്റ്ഫോം, ഉപയോക്താക്കളുടെ ചുമതലകൾ, ഈ മൊഡ്യൂളിന് മറ്റുള്ളവയുമായുള്ള ബന്ധം എന്നിവ മനസ്സിലാക്കുന്നു'),
(2,11,'common','Local government concepts','Understands the Panchayat Raj and Municipality Acts, office roles, file flow and citizen services as they affect the work','തദ്ദേശ സ്വയംഭരണ ആശയങ്ങൾ','ജോലിയുമായി ബന്ധപ്പെട്ട പഞ്ചായത്ത് രാജ്, മുനിസിപ്പാലിറ്റി നിയമങ്ങൾ, ഓഫീസ് ചുമതലകൾ, ഫയൽ നീക്കം, പൗരസേവനങ്ങൾ എന്നിവ മനസ്സിലാക്കുന്നു'),
(2,12,'common','Learning and initiative','Learns new skills, suggests improvements and uses AI tools responsibly','പഠനവും മുൻകൈയും','പുതിയ കഴിവുകൾ പഠിക്കുന്നു, മെച്ചപ്പെടുത്തലുകൾ നിർദ്ദേശിക്കുന്നു, AI ടൂളുകൾ ഉത്തരവാദിത്തത്തോടെ ഉപയോഗിക്കുന്നു'),
(2,13,'role','Flutter and Dart skill','Builds features well, with clean, reusable widgets and sound state management','Flutter, Dart കഴിവ്','വൃത്തിയുള്ളതും പുനരുപയോഗിക്കാവുന്നതുമായ വിജറ്റുകളും മികച്ച സ്റ്റേറ്റ് മാനേജ്മെന്റും ഉപയോഗിച്ച് ഫീച്ചറുകൾ നന്നായി നിർമ്മിക്കുന്നു'),
(2,14,'role','User interface and accessibility','Matches approved designs, works in Malayalam and English, and suits all screen sizes and older users','യൂസർ ഇന്റർഫേസും ഉപയോഗസൗകര്യവും','അംഗീകരിച്ച ഡിസൈൻ പാലിക്കുന്നു, മലയാളത്തിലും ഇംഗ്ലീഷിലും പ്രവർത്തിക്കുന്നു, എല്ലാ സ്ക്രീൻ വലുപ്പങ്ങൾക്കും മുതിർന്നവർക്കും അനുയോജ്യമാക്കുന്നു'),
(2,15,'role','API integration','Handles login, errors, timeouts and changed responses correctly','API സംയോജനം','ലോഗിൻ, പിശകുകൾ, ടൈംഔട്ട്, മാറിയ റെസ്പോൺസുകൾ എന്നിവ ശരിയായി കൈകാര്യം ചെയ്യുന്നു'),
(2,16,'role','Weak network and offline use','Keeps the app usable and data safe when the connection is poor or lost','ദുർബല നെറ്റ്‌വർക്കും ഓഫ്‌ലൈൻ ഉപയോഗവും','കണക്ഷൻ മോശമാകുമ്പോഴും നഷ്ടപ്പെടുമ്പോഴും ആപ്പ് ഉപയോഗിക്കാനാകുമെന്നും ഡാറ്റ സുരക്ഷിതമാണെന്നും ഉറപ്പാക്കുന്നു'),
(2,17,'role','Stability and performance','Keeps crashes low, screens fast, and battery and data use reasonable','സ്ഥിരതയും പ്രവർത്തനവേഗവും','ആപ്പ് ക്രാഷുകൾ കുറയ്ക്കുന്നു, സ്ക്രീനുകൾ വേഗത്തിലാക്കുന്നു, ബാറ്ററി, ഡാറ്റ ഉപയോഗം മിതമായി നിലനിർത്തുന്നു'),
(2,18,'role','Mobile security','Protects stored data, tokens, permissions and payment steps','മൊബൈൽ സുരക്ഷ','ഫോണിൽ സൂക്ഷിക്കുന്ന ഡാറ്റ, ടോക്കണുകൾ, അനുമതികൾ, പേയ്‌മെന്റ് ഘട്ടങ്ങൾ എന്നിവ സംരക്ഷിക്കുന്നു'),
(2,19,'role','Device testing','Tests on different phones and OS versions before handing over to QA','ഉപകരണ പരിശോധന','QA-യ്ക്ക് കൈമാറുന്നതിന് മുമ്പ് വിവിധ ഫോണുകളിലും OS പതിപ്പുകളിലും പരിശോധിക്കുന്നു'),
(2,20,'role','Release and store management','Manages versions, signing, store submission and quick fixes after release','റിലീസും സ്റ്റോർ മാനേജ്മെന്റും','പതിപ്പുകൾ, സൈനിംഗ്, സ്റ്റോറിൽ സമർപ്പിക്കൽ, റിലീസിന് ശേഷമുള്ള അടിയന്തര തിരുത്തലുകൾ എന്നിവ കൈകാര്യം ചെയ്യുന്നു'),
(3,1,'common','Attitude and ownership','Takes responsibility, accepts feedback and follows work through without reminders','മനോഭാവവും ഉത്തരവാദിത്തബോധവും','ഉത്തരവാദിത്തം ഏറ്റെടുക്കുന്നു, അഭിപ്രായങ്ങൾ സ്വീകരിക്കുന്നു, ഓർമ്മിപ്പിക്കാതെ തന്നെ ജോലി പൂർത്തിയാക്കുന്നു'),
(3,2,'common','Attendance and leave','Is regular and punctual, plans leave ahead and hands over work. Sanctioned leave is not penalised','ഹാജരും അവധിയും','കൃത്യമായും സമയത്തും ഹാജരാകുന്നു, അവധി മുൻകൂട്ടി ആസൂത്രണം ചെയ്ത് ജോലി കൈമാറുന്നു. അനുവദിച്ച അവധിയുടെ പേരിൽ പോയിന്റ് കുറയ്ക്കരുത്'),
(3,3,'common','Teamwork and communication','Shares information, supports colleagues and raises problems early','കൂട്ടായ പ്രവർത്തനവും ആശയവിനിമയവും','വിവരങ്ങൾ പങ്കുവയ്ക്കുന്നു, സഹപ്രവർത്തകരെ സഹായിക്കുന്നു, പ്രശ്നങ്ങൾ നേരത്തെ അറിയിക്കുന്നു'),
(3,4,'common','Integrity and data confidentiality','Protects citizen data, credentials and source code, and follows office rules','സത്യസന്ധതയും ഡാറ്റയുടെ രഹസ്യസ്വഭാവവും','പൗരന്മാരുടെ വിവരങ്ങൾ, പാസ്‌വേഡുകൾ, സോഴ്സ് കോഡ് എന്നിവ സംരക്ഷിക്കുന്നു, ഓഫീസ് ചട്ടങ്ങൾ പാലിക്കുന്നു'),
(3,5,'common','Agile Scrum participation','Contributes in stand-ups, sprint planning, reviews and retrospectives','എജൈൽ സ്ക്രം പങ്കാളിത്തം','സ്റ്റാൻഡ്-അപ്പ്, സ്പ്രിന്റ് പ്ലാനിംഗ്, റിവ്യൂ, റെട്രോസ്പെക്ടീവ് എന്നിവയിൽ സജീവമായി പങ്കെടുക്കുന്നു'),
(3,6,'common','Meeting commitments','Estimates realistically and completes sprint work on time','ഏറ്റെടുത്ത ജോലി പൂർത്തിയാക്കൽ','വേണ്ട സമയം യാഥാർത്ഥ്യബോധത്തോടെ കണക്കാക്കുന്നു, സ്പ്രിന്റിലെ ജോലി സമയത്ത് തീർക്കുന്നു'),
(3,7,'common','Jira, Git and documentation','Keeps tickets, test records and documents complete and current','Jira, Git, ഡോക്യുമെന്റേഷൻ','ടിക്കറ്റുകളും പരിശോധനാ രേഖകളും മറ്റ് രേഖകളും പൂർണ്ണമായും പുതുക്കിയും സൂക്ഷിക്കുന്നു'),
(3,8,'common','Problem solving and field support','Reproduces and explains live issues from local bodies quickly','പ്രശ്നപരിഹാരവും ഫീൽഡ് പിന്തുണയും','തദ്ദേശ സ്ഥാപനങ്ങളിൽ നിന്നുള്ള പ്രശ്നങ്ങൾ വേഗത്തിൽ പുനഃസൃഷ്ടിച്ച് പരിശോധിക്കുകയും വിശദീകരിക്കുകയും ചെയ്യുന്നു'),
(3,9,'common','Module domain knowledge','Understands the rules, workflow, fees and exceptions of the assigned module','മൊഡ്യൂൾ വിഷയത്തിലെ അറിവ്','ചുമതലയുള്ള മൊഡ്യൂളിന്റെ ചട്ടങ്ങൾ, പ്രവർത്തനക്രമം, ഫീസ്, ഇളവുകളും പ്രത്യേക സാഹചര്യങ്ങളും എന്നിവ മനസ്സിലാക്കുന്നു'),
(3,10,'common','Knowledge of K-SMART','Understands the platform, its user roles and how this module links to others','K-SMART സംബന്ധിച്ച അറിവ്','പ്ലാറ്റ്ഫോം, ഉപയോക്താക്കളുടെ ചുമതലകൾ, ഈ മൊഡ്യൂളിന് മറ്റുള്ളവയുമായുള്ള ബന്ധം എന്നിവ മനസ്സിലാക്കുന്നു'),
(3,11,'common','Local government concepts','Understands the Panchayat Raj and Municipality Acts, office roles, file flow and citizen services as they affect the work','തദ്ദേശ സ്വയംഭരണ ആശയങ്ങൾ','ജോലിയുമായി ബന്ധപ്പെട്ട പഞ്ചായത്ത് രാജ്, മുനിസിപ്പാലിറ്റി നിയമങ്ങൾ, ഓഫീസ് ചുമതലകൾ, ഫയൽ നീക്കം, പൗരസേവനങ്ങൾ എന്നിവ മനസ്സിലാക്കുന്നു'),
(3,12,'common','Learning and initiative','Learns new skills, suggests improvements and uses AI tools responsibly','പഠനവും മുൻകൈയും','പുതിയ കഴിവുകൾ പഠിക്കുന്നു, മെച്ചപ്പെടുത്തലുകൾ നിർദ്ദേശിക്കുന്നു, AI ടൂളുകൾ ഉത്തരവാദിത്തത്തോടെ ഉപയോഗിക്കുന്നു'),
(3,13,'role','Requirement analysis and test design','Finds gaps in requirements early and writes test cases for normal, error and rule-based situations','ആവശ്യകതാ വിശകലനവും ടെസ്റ്റ് രൂപകൽപ്പനയും','ആവശ്യകതകളിലെ കുറവുകൾ നേരത്തെ കണ്ടെത്തുന്നു; സാധാരണ, പിശക്, ചട്ടാധിഷ്ഠിത സാഹചര്യങ്ങൾക്കുള്ള ടെസ്റ്റ് കേസുകൾ എഴുതുന്നു'),
(3,14,'role','Test execution','Completes functional, integration and regression testing for each release','പരിശോധനാ നിർവഹണം','ഓരോ റിലീസിനും ഫങ്ഷണൽ, ഇന്റഗ്രേഷൻ, റിഗ്രഷൻ പരിശോധനകൾ പൂർത്തിയാക്കുന്നു'),
(3,15,'role','Defect reporting','Reports clear, reproducible defects with correct severity, and retests promptly','പിഴവ് റിപ്പോർട്ടിംഗ്','വ്യക്തവും ആവർത്തിച്ച് കാണിക്കാവുന്നതുമായ പിഴവുകൾ ശരിയായ ഗൗരവനിലയോടെ റിപ്പോർട്ട് ചെയ്യുന്നു, വേഗത്തിൽ വീണ്ടും പരിശോധിക്കുന്നു'),
(3,16,'role','Defects missed','Few serious defects within the tested scope reach live users','വിട്ടുപോയ പിഴവുകൾ','പരിശോധിച്ച ഭാഗങ്ങളിലെ ഗുരുതര പിഴവുകൾ യഥാർത്ഥ ഉപയോക്താക്കളിലെത്തുന്നത് വളരെ കുറവാണ്'),
(3,17,'role','API and data testing','Checks APIs, calculations, database results and links between modules','API, ഡാറ്റ പരിശോധന','API-കൾ, കണക്കുകൂട്ടലുകൾ, ഡാറ്റാബേസ് ഫലങ്ങൾ, മൊഡ്യൂളുകൾ തമ്മിലുള്ള ബന്ധം എന്നിവ പരിശോധിക്കുന്നു'),
(3,18,'role','Test automation','Builds and maintains useful automated tests for repeated checks','ടെസ്റ്റ് ഓട്ടോമേഷൻ','ആവർത്തിച്ചുള്ള പരിശോധനകൾക്ക് പ്രയോജനകരമായ ഓട്ടോമേറ്റഡ് ടെസ്റ്റുകൾ നിർമ്മിക്കുകയും പരിപാലിക്കുകയും ചെയ്യുന്നു'),
(3,19,'role','Performance, security and accessibility checks','Covers basic load, role access, browser and Malayalam checks','പ്രവർത്തനക്ഷമത, സുരക്ഷ, ഉപയോഗസൗകര്യ പരിശോധനകൾ','അടിസ്ഥാന ലോഡ്, ചുമതല അനുസരിച്ചുള്ള ആക്സസ്, ബ്രൗസർ, മലയാളം എന്നിവ പരിശോധിക്കുന്നു'),
(3,20,'role','User acceptance and release sign-off','Supports user testing and gives an honest, evidence-based release opinion, even under pressure','ഉപയോക്തൃ സ്വീകാര്യതയും റിലീസ് അംഗീകാരവും','ഉപയോക്തൃ പരിശോധനയെ സഹായിക്കുന്നു; സമ്മർദ്ദത്തിലും തെളിവുകളുടെ അടിസ്ഥാനത്തിൽ സത്യസന്ധമായ റിലീസ് അഭിപ്രായം നൽകുന്നു'),
(4,1,'common','Attitude and ownership','Takes responsibility, accepts feedback and follows work through without reminders','മനോഭാവവും ഉത്തരവാദിത്തബോധവും','ഉത്തരവാദിത്തം ഏറ്റെടുക്കുന്നു, അഭിപ്രായങ്ങൾ സ്വീകരിക്കുന്നു, ഓർമ്മിപ്പിക്കാതെ തന്നെ ജോലി പൂർത്തിയാക്കുന്നു'),
(4,2,'common','Attendance and leave','Is regular and punctual, plans leave ahead and hands over work. Sanctioned leave is not penalised','ഹാജരും അവധിയും','കൃത്യമായും സമയത്തും ഹാജരാകുന്നു, അവധി മുൻകൂട്ടി ആസൂത്രണം ചെയ്ത് ജോലി കൈമാറുന്നു. അനുവദിച്ച അവധിയുടെ പേരിൽ പോയിന്റ് കുറയ്ക്കരുത്'),
(4,3,'common','Teamwork and communication','Shares information, supports colleagues and raises problems early','കൂട്ടായ പ്രവർത്തനവും ആശയവിനിമയവും','വിവരങ്ങൾ പങ്കുവയ്ക്കുന്നു, സഹപ്രവർത്തകരെ സഹായിക്കുന്നു, പ്രശ്നങ്ങൾ നേരത്തെ അറിയിക്കുന്നു'),
(4,4,'common','Integrity and data confidentiality','Protects citizen data, credentials and source code, and follows office rules','സത്യസന്ധതയും ഡാറ്റയുടെ രഹസ്യസ്വഭാവവും','പൗരന്മാരുടെ വിവരങ്ങൾ, പാസ്‌വേഡുകൾ, സോഴ്സ് കോഡ് എന്നിവ സംരക്ഷിക്കുന്നു, ഓഫീസ് ചട്ടങ്ങൾ പാലിക്കുന്നു'),
(4,5,'common','Agile Scrum participation','Contributes in stand-ups, sprint planning, reviews and retrospectives','എജൈൽ സ്ക്രം പങ്കാളിത്തം','സ്റ്റാൻഡ്-അപ്പ്, സ്പ്രിന്റ് പ്ലാനിംഗ്, റിവ്യൂ, റെട്രോസ്പെക്ടീവ് എന്നിവയിൽ സജീവമായി പങ്കെടുക്കുന്നു'),
(4,6,'common','Meeting commitments','Estimates realistically and completes sprint work on time','ഏറ്റെടുത്ത ജോലി പൂർത്തിയാക്കൽ','വേണ്ട സമയം യാഥാർത്ഥ്യബോധത്തോടെ കണക്കാക്കുന്നു, സ്പ്രിന്റിലെ ജോലി സമയത്ത് തീർക്കുന്നു'),
(4,7,'common','Jira, Git and documentation','Keeps tickets, commits and documents complete and current','Jira, Git, ഡോക്യുമെന്റേഷൻ','ടിക്കറ്റുകളും കമ്മിറ്റുകളും രേഖകളും പൂർണ്ണമായും പുതുക്കിയും സൂക്ഷിക്കുന്നു'),
(4,8,'common','Problem solving and field support','Finds root causes and responds quickly to live issues from local bodies','പ്രശ്നപരിഹാരവും ഫീൽഡ് പിന്തുണയും','പ്രശ്നത്തിന്റെ മൂലകാരണം കണ്ടെത്തുന്നു, തദ്ദേശ സ്ഥാപനങ്ങളിൽ നിന്നുള്ള പ്രശ്നങ്ങളോട് വേഗത്തിൽ പ്രതികരിക്കുന്നു'),
(4,9,'common','Module domain knowledge','Understands the rules, workflow, fees and exceptions of the assigned module','മൊഡ്യൂൾ വിഷയത്തിലെ അറിവ്','ചുമതലയുള്ള മൊഡ്യൂളിന്റെ ചട്ടങ്ങൾ, പ്രവർത്തനക്രമം, ഫീസ്, ഇളവുകളും പ്രത്യേക സാഹചര്യങ്ങളും എന്നിവ മനസ്സിലാക്കുന്നു'),
(4,10,'common','Knowledge of K-SMART','Understands the platform, its user roles and how this module links to others','K-SMART സംബന്ധിച്ച അറിവ്','പ്ലാറ്റ്ഫോം, ഉപയോക്താക്കളുടെ ചുമതലകൾ, ഈ മൊഡ്യൂളിന് മറ്റുള്ളവയുമായുള്ള ബന്ധം എന്നിവ മനസ്സിലാക്കുന്നു'),
(4,11,'common','Local government concepts','Understands the Panchayat Raj and Municipality Acts, office roles, file flow and citizen services as they affect the work','തദ്ദേശ സ്വയംഭരണ ആശയങ്ങൾ','ജോലിയുമായി ബന്ധപ്പെട്ട പഞ്ചായത്ത് രാജ്, മുനിസിപ്പാലിറ്റി നിയമങ്ങൾ, ഓഫീസ് ചുമതലകൾ, ഫയൽ നീക്കം, പൗരസേവനങ്ങൾ എന്നിവ മനസ്സിലാക്കുന്നു'),
(4,12,'common','Learning and initiative','Learns new skills, suggests improvements and uses AI tools responsibly','പഠനവും മുൻകൈയും','പുതിയ കഴിവുകൾ പഠിക്കുന്നു, മെച്ചപ്പെടുത്തലുകൾ നിർദ്ദേശിക്കുന്നു, AI ടൂളുകൾ ഉത്തരവാദിത്തത്തോടെ ഉപയോഗിക്കുന്നു'),
(4,13,'role','Data modelling','Designs tables, keys and master data that are consistent and avoid duplication','ഡാറ്റ മോഡലിംഗ്','പൊരുത്തമുള്ളതും ആവർത്തനം ഒഴിവാക്കുന്നതുമായ ടേബിളുകളും കീകളും മാസ്റ്റർ ഡാറ്റയും രൂപകൽപ്പന ചെയ്യുന്നു'),
(4,14,'role','SQL and performance','Writes correct, efficient queries and procedures, and tunes slow ones','SQL, പ്രവർത്തനവേഗം','കൃത്യവും കാര്യക്ഷമവുമായ ക്വറികളും പ്രൊസീജറുകളും എഴുതുന്നു, വേഗം കുറഞ്ഞവ മെച്ചപ്പെടുത്തുന്നു'),
(4,15,'role','Python for data work','Writes clear, tested Python scripts to clean, transform, check and automate data (such as pandas or PySpark)','ഡാറ്റ ജോലിക്കുള്ള Python','ഡാറ്റ ശുദ്ധീകരിക്കാനും രൂപാന്തരപ്പെടുത്താനും പരിശോധിക്കാനും ഓട്ടോമേറ്റ് ചെയ്യാനും വ്യക്തവും പരിശോധിച്ചതുമായ Python സ്ക്രിപ്റ്റുകൾ എഴുതുന്നു (ഉദാ: pandas, PySpark)'),
(4,16,'role','AWS data tools','Uses the AWS services needed for the work (such as S3, Glue, Athena, Redshift or RDS) correctly, securely and with cost in mind','AWS ഡാറ്റ ടൂളുകൾ','ജോലിക്ക് ആവശ്യമായ AWS സേവനങ്ങൾ (ഉദാ: S3, Glue, Athena, Redshift, RDS) ശരിയായും സുരക്ഷിതമായും ചെലവ് ശ്രദ്ധിച്ചും ഉപയോഗിക്കുന്നു'),
(4,17,'role','Data migration and pipelines','Moves legacy local body data accurately with reconciliation and rollback, and builds reliable data transfers with logging and error handling','ഡാറ്റ മൈഗ്രേഷനും പൈപ്പ്‌ലൈനുകളും','തദ്ദേശ സ്ഥാപനങ്ങളുടെ പഴയ ഡാറ്റ ഒത്തുനോക്കലും റോൾബാക്ക് പദ്ധതിയും സഹിതം കൃത്യമായി മാറ്റുന്നു; ലോഗിംഗും പിശക് കൈകാര്യം ചെയ്യലുമുള്ള വിശ്വസനീയമായ ഡാറ്റ കൈമാറ്റം നിർമ്മിക്കുന്നു'),
(4,18,'role','Data quality and reports','Corrects missing, duplicate and wrong records, and delivers accurate reports and dashboards that match the source data','ഡാറ്റയുടെ ഗുണനിലവാരവും റിപ്പോർട്ടുകളും','വിട്ടുപോയതും ഇരട്ടിച്ചതും തെറ്റായതുമായ രേഖകൾ തിരുത്തുന്നു; ഉറവിട ഡാറ്റയുമായി യോജിക്കുന്ന കൃത്യമായ റിപ്പോർട്ടുകളും ഡാഷ്ബോർഡുകളും നൽകുന്നു'),
(4,19,'role','Data security and privacy','Applies access limits, masking, audit trails and approval for changes to live data','ഡാറ്റ സുരക്ഷയും സ്വകാര്യതയും','ആക്സസ് പരിധി, വിവരം മറയ്ക്കൽ, ഓഡിറ്റ് രേഖ, ലൈവ് ഡാറ്റയിലെ മാറ്റങ്ങൾക്കുള്ള അനുമതി എന്നിവ നടപ്പാക്കുന്നു'),
(4,20,'role','Backup and data documentation','Tests backup and recovery, and keeps the data dictionary and scripts current','ബാക്കപ്പും ഡാറ്റ രേഖകളും','ബാക്കപ്പും വീണ്ടെടുക്കലും പരിശോധിക്കുന്നു, ഡാറ്റ ഡിക്ഷണറിയും സ്ക്രിപ്റ്റുകളും പുതുക്കി സൂക്ഷിക്കുന്നു'),
(5,1,'common','Attitude and ownership','Takes responsibility, accepts feedback and follows work through without reminders','മനോഭാവവും ഉത്തരവാദിത്തബോധവും','ഉത്തരവാദിത്തം ഏറ്റെടുക്കുന്നു, അഭിപ്രായങ്ങൾ സ്വീകരിക്കുന്നു, ഓർമ്മിപ്പിക്കാതെ തന്നെ ജോലി പൂർത്തിയാക്കുന്നു'),
(5,2,'common','Attendance and leave','Is regular and punctual, plans leave ahead and hands over work. Sanctioned leave is not penalised','ഹാജരും അവധിയും','കൃത്യമായും സമയത്തും ഹാജരാകുന്നു, അവധി മുൻകൂട്ടി ആസൂത്രണം ചെയ്ത് ജോലി കൈമാറുന്നു. അനുവദിച്ച അവധിയുടെ പേരിൽ പോയിന്റ് കുറയ്ക്കരുത്'),
(5,3,'common','Teamwork and communication','Shares information, supports colleagues and raises problems early','കൂട്ടായ പ്രവർത്തനവും ആശയവിനിമയവും','വിവരങ്ങൾ പങ്കുവയ്ക്കുന്നു, സഹപ്രവർത്തകരെ സഹായിക്കുന്നു, പ്രശ്നങ്ങൾ നേരത്തെ അറിയിക്കുന്നു'),
(5,4,'common','Integrity and data confidentiality','Protects citizen data, credentials and source code, and follows office rules','സത്യസന്ധതയും ഡാറ്റയുടെ രഹസ്യസ്വഭാവവും','പൗരന്മാരുടെ വിവരങ്ങൾ, പാസ്‌വേഡുകൾ, സോഴ്സ് കോഡ് എന്നിവ സംരക്ഷിക്കുന്നു, ഓഫീസ് ചട്ടങ്ങൾ പാലിക്കുന്നു'),
(5,5,'common','Agile Scrum participation','Contributes in stand-ups, sprint planning, reviews and retrospectives','എജൈൽ സ്ക്രം പങ്കാളിത്തം','സ്റ്റാൻഡ്-അപ്പ്, സ്പ്രിന്റ് പ്ലാനിംഗ്, റിവ്യൂ, റെട്രോസ്പെക്ടീവ് എന്നിവയിൽ സജീവമായി പങ്കെടുക്കുന്നു'),
(5,6,'common','Meeting commitments','Estimates realistically and completes sprint work on time','ഏറ്റെടുത്ത ജോലി പൂർത്തിയാക്കൽ','വേണ്ട സമയം യാഥാർത്ഥ്യബോധത്തോടെ കണക്കാക്കുന്നു, സ്പ്രിന്റിലെ ജോലി സമയത്ത് തീർക്കുന്നു'),
(5,7,'common','Jira, design files and documentation','Keeps tickets, design files and documents complete and current','Jira, ഡിസൈൻ ഫയലുകൾ, ഡോക്യുമെന്റേഷൻ','ടിക്കറ്റുകളും ഡിസൈൻ ഫയലുകളും രേഖകളും പൂർണ്ണമായും പുതുക്കിയും സൂക്ഷിക്കുന്നു'),
(5,8,'common','Problem solving and field support','Finds the cause of usability problems reported by local bodies and improves the design quickly','പ്രശ്നപരിഹാരവും ഫീൽഡ് പിന്തുണയും','തദ്ദേശ സ്ഥാപനങ്ങൾ അറിയിക്കുന്ന ഉപയോഗ പ്രശ്നങ്ങളുടെ കാരണം കണ്ടെത്തി ഡിസൈൻ വേഗത്തിൽ മെച്ചപ്പെടുത്തുന്നു'),
(5,9,'common','Module domain knowledge','Understands the rules, workflow, fees and exceptions of the assigned module','മൊഡ്യൂൾ വിഷയത്തിലെ അറിവ്','ചുമതലയുള്ള മൊഡ്യൂളിന്റെ ചട്ടങ്ങൾ, പ്രവർത്തനക്രമം, ഫീസ്, ഇളവുകളും പ്രത്യേക സാഹചര്യങ്ങളും എന്നിവ മനസ്സിലാക്കുന്നു'),
(5,10,'common','Knowledge of K-SMART','Understands the platform, its user roles and how this module links to others','K-SMART സംബന്ധിച്ച അറിവ്','പ്ലാറ്റ്ഫോം, ഉപയോക്താക്കളുടെ ചുമതലകൾ, ഈ മൊഡ്യൂളിന് മറ്റുള്ളവയുമായുള്ള ബന്ധം എന്നിവ മനസ്സിലാക്കുന്നു'),
(5,11,'common','Local government concepts','Understands the Panchayat Raj and Municipality Acts, office roles, file flow and citizen services as they affect the work','തദ്ദേശ സ്വയംഭരണ ആശയങ്ങൾ','ജോലിയുമായി ബന്ധപ്പെട്ട പഞ്ചായത്ത് രാജ്, മുനിസിപ്പാലിറ്റി നിയമങ്ങൾ, ഓഫീസ് ചുമതലകൾ, ഫയൽ നീക്കം, പൗരസേവനങ്ങൾ എന്നിവ മനസ്സിലാക്കുന്നു'),
(5,12,'common','Learning and initiative','Learns new skills, suggests improvements and uses AI tools responsibly','പഠനവും മുൻകൈയും','പുതിയ കഴിവുകൾ പഠിക്കുന്നു, മെച്ചപ്പെടുത്തലുകൾ നിർദ്ദേശിക്കുന്നു, AI ടൂളുകൾ ഉത്തരവാദിത്തത്തോടെ ഉപയോഗിക്കുന്നു'),
(5,13,'role','User research','Understands the needs of citizens and office staff before designing, through discussion, observation and feedback','ഉപയോക്തൃ പഠനം','ഡിസൈൻ ചെയ്യുന്നതിന് മുമ്പ് ചർച്ച, നിരീക്ഷണം, അഭിപ്രായങ്ങൾ എന്നിവയിലൂടെ പൗരന്മാരുടെയും ഓഫീസ് ജീവനക്കാരുടെയും ആവശ്യങ്ങൾ മനസ്സിലാക്കുന്നു'),
(5,14,'role','Wireframes and user flows','Turns requirements into simple, complete screen flows and clickable prototypes','വയർഫ്രെയിമുകളും യൂസർ ഫ്ലോയും','ആവശ്യകതകളെ ലളിതവും പൂർണ്ണവുമായ സ്ക്രീൻ ക്രമങ്ങളും പ്രോട്ടോടൈപ്പുകളുമാക്കി മാറ്റുന്നു'),
(5,15,'role','Visual design','Creates clean, readable screens with good layout, colour, icons and type','ദൃശ്യ രൂപകൽപ്പന','മികച്ച ലേഔട്ട്, നിറം, ഐക്കണുകൾ, അക്ഷരങ്ങൾ എന്നിവയോടെ വൃത്തിയുള്ളതും വായിക്കാൻ എളുപ്പമുള്ളതുമായ സ്ക്രീനുകൾ തയ്യാറാക്കുന്നു'),
(5,16,'role','Design system and consistency','Uses and maintains shared components so that screens look and work alike across K-SMART modules','ഡിസൈൻ സിസ്റ്റവും ഏകരൂപതയും','K-SMART മൊഡ്യൂളുകളിലെ സ്ക്രീനുകൾ ഒരുപോലെ കാണാനും പ്രവർത്തിക്കാനും പൊതുവായ ഘടകങ്ങൾ ഉപയോഗിക്കുകയും പരിപാലിക്കുകയും ചെയ്യുന്നു'),
(5,17,'role','Bilingual and accessible design','Designs that work well in Malayalam and English, and for older users and persons with disabilities','ദ്വിഭാഷാ, സുഗമ്യ ഡിസൈൻ','മലയാളത്തിലും ഇംഗ്ലീഷിലും നന്നായി പ്രവർത്തിക്കുന്നതും മുതിർന്നവർക്കും ഭിന്നശേഷിക്കാർക്കും ഉപയോഗിക്കാവുന്നതുമായ ഡിസൈനുകൾ തയ്യാറാക്കുന്നു'),
(5,18,'role','Responsive and mobile design','Designs that suit phones, tablets and computers of different screen sizes','റെസ്പോൺസീവ്, മൊബൈൽ ഡിസൈൻ','വിവിധ സ്ക്രീൻ വലുപ്പമുള്ള ഫോണുകൾക്കും ടാബ്‌ലെറ്റുകൾക്കും കമ്പ്യൂട്ടറുകൾക്കും അനുയോജ്യമായ ഡിസൈനുകൾ തയ്യാറാക്കുന്നു'),
(5,19,'role','Developer handover','Gives developers complete specifications and assets, and checks that the built screens match the design','ഡെവലപ്പർമാർക്ക് കൈമാറ്റം','ഡെവലപ്പർമാർക്ക് പൂർണ്ണമായ വിവരണങ്ങളും ഡിസൈൻ ഫയലുകളും നൽകുന്നു, നിർമ്മിച്ച സ്ക്രീനുകൾ ഡിസൈനുമായി യോജിക്കുന്നുണ്ടോ എന്ന് പരിശോധിക്കുന്നു'),
(5,20,'role','Usability testing','Tests designs with real users and improves them based on the findings','ഉപയോഗക്ഷമതാ പരിശോധന','യഥാർത്ഥ ഉപയോക്താക്കളെ ഉൾപ്പെടുത്തി ഡിസൈനുകൾ പരിശോധിക്കുന്നു, കണ്ടെത്തലുകൾ അനുസരിച്ച് മെച്ചപ്പെടുത്തുന്നു'),
(6,1,'common','Attitude and ownership','Takes responsibility, accepts feedback and follows work through without reminders','മനോഭാവവും ഉത്തരവാദിത്തബോധവും','ഉത്തരവാദിത്തം ഏറ്റെടുക്കുന്നു, അഭിപ്രായങ്ങൾ സ്വീകരിക്കുന്നു, ഓർമ്മിപ്പിക്കാതെ തന്നെ ജോലി പൂർത്തിയാക്കുന്നു'),
(6,2,'common','Attendance and leave','Is regular and punctual, plans leave ahead and hands over work. Sanctioned leave is not penalised','ഹാജരും അവധിയും','കൃത്യമായും സമയത്തും ഹാജരാകുന്നു, അവധി മുൻകൂട്ടി ആസൂത്രണം ചെയ്ത് ജോലി കൈമാറുന്നു. അനുവദിച്ച അവധിയുടെ പേരിൽ പോയിന്റ് കുറയ്ക്കരുത്'),
(6,3,'common','Teamwork and communication','Shares information, supports colleagues and raises problems early','കൂട്ടായ പ്രവർത്തനവും ആശയവിനിമയവും','വിവരങ്ങൾ പങ്കുവയ്ക്കുന്നു, സഹപ്രവർത്തകരെ സഹായിക്കുന്നു, പ്രശ്നങ്ങൾ നേരത്തെ അറിയിക്കുന്നു'),
(6,4,'common','Integrity and data confidentiality','Protects citizen data, credentials and source code, and follows office rules','സത്യസന്ധതയും ഡാറ്റയുടെ രഹസ്യസ്വഭാവവും','പൗരന്മാരുടെ വിവരങ്ങൾ, പാസ്‌വേഡുകൾ, സോഴ്സ് കോഡ് എന്നിവ സംരക്ഷിക്കുന്നു, ഓഫീസ് ചട്ടങ്ങൾ പാലിക്കുന്നു'),
(6,5,'common','Working with the Agile team','Brings field issues to the sprint team, helps set priorities and joins reviews when needed','എജൈൽ ടീമിനൊപ്പമുള്ള പ്രവർത്തനം','ഫീൽഡിലെ പ്രശ്നങ്ങൾ സ്പ്രിന്റ് ടീമിനെ അറിയിക്കുന്നു, മുൻഗണന നിശ്ചയിക്കാൻ സഹായിക്കുന്നു, ആവശ്യമുള്ളപ്പോൾ റിവ്യൂവിൽ പങ്കെടുക്കുന്നു'),
(6,6,'common','Meeting commitments','Responds to users and follows up on open issues within the agreed time','ഏറ്റെടുത്ത ജോലി പൂർത്തിയാക്കൽ','നിശ്ചിത സമയത്തിനുള്ളിൽ ഉപയോക്താക്കൾക്ക് മറുപടി നൽകുകയും തീരാത്ത പ്രശ്നങ്ങൾ പിന്തുടരുകയും ചെയ്യുന്നു'),
(6,7,'common','Ticketing and documentation','Records every call and issue with complete details, and keeps the status current','ടിക്കറ്റുകളും രേഖകളും','എല്ലാ കോളുകളും പ്രശ്നങ്ങളും പൂർണ്ണ വിവരങ്ങളോടെ രേഖപ്പെടുത്തുന്നു, അവയുടെ നില പുതുക്കി സൂക്ഷിക്കുന്നു'),
(6,8,'common','Problem solving and field support','Finds the real cause of a user''s problem and gives a correct, workable solution','പ്രശ്നപരിഹാരവും ഫീൽഡ് പിന്തുണയും','ഉപയോക്താവിന്റെ പ്രശ്നത്തിന്റെ യഥാർത്ഥ കാരണം കണ്ടെത്തി ശരിയായതും പ്രായോഗികവുമായ പരിഹാരം നൽകുന്നു'),
(6,9,'common','Module domain knowledge','Understands the rules, workflow, fees and exceptions of the assigned module','മൊഡ്യൂൾ വിഷയത്തിലെ അറിവ്','ചുമതലയുള്ള മൊഡ്യൂളിന്റെ ചട്ടങ്ങൾ, പ്രവർത്തനക്രമം, ഫീസ്, ഇളവുകളും പ്രത്യേക സാഹചര്യങ്ങളും എന്നിവ മനസ്സിലാക്കുന്നു'),
(6,10,'common','Knowledge of K-SMART','Understands the platform, its user roles and how this module links to others','K-SMART സംബന്ധിച്ച അറിവ്','പ്ലാറ്റ്ഫോം, ഉപയോക്താക്കളുടെ ചുമതലകൾ, ഈ മൊഡ്യൂളിന് മറ്റുള്ളവയുമായുള്ള ബന്ധം എന്നിവ മനസ്സിലാക്കുന്നു'),
(6,11,'common','Local government concepts','Understands the Panchayat Raj and Municipality Acts, office roles, file flow and citizen services as they affect the work','തദ്ദേശ സ്വയംഭരണ ആശയങ്ങൾ','ജോലിയുമായി ബന്ധപ്പെട്ട പഞ്ചായത്ത് രാജ്, മുനിസിപ്പാലിറ്റി നിയമങ്ങൾ, ഓഫീസ് ചുമതലകൾ, ഫയൽ നീക്കം, പൗരസേവനങ്ങൾ എന്നിവ മനസ്സിലാക്കുന്നു'),
(6,12,'common','Learning and initiative','Learns new skills, suggests improvements and uses AI tools responsibly','പഠനവും മുൻകൈയും','പുതിയ കഴിവുകൾ പഠിക്കുന്നു, മെച്ചപ്പെടുത്തലുകൾ നിർദ്ദേശിക്കുന്നു, AI ടൂളുകൾ ഉത്തരവാദിത്തത്തോടെ ഉപയോഗിക്കുന്നു'),
(6,13,'role','Building rules','Knows the Kerala Panchayat and Municipality Building Rules and keeps up with amendments and orders','കെട്ടിട നിർമ്മാണ ചട്ടങ്ങൾ','കേരള പഞ്ചായത്ത്, മുനിസിപ്പാലിറ്റി കെട്ടിട നിർമ്മാണ ചട്ടങ്ങൾ അറിയാം, ഭേദഗതികളും ഉത്തരവുകളും ശ്രദ്ധിച്ച് പിന്തുടരുന്നു'),
(6,14,'role','Permit application process','Knows every step in K-SMART, from application, scrutiny and fees to permit, completion and occupancy','പെർമിറ്റ് അപേക്ഷാ നടപടിക്രമം','അപേക്ഷ, പരിശോധന, ഫീസ് മുതൽ പെർമിറ്റ്, പൂർത്തീകരണം, ഒക്യുപൻസി വരെ K-SMART-ലെ എല്ലാ ഘട്ടങ്ങളും അറിയാം'),
(6,15,'role','Plan and document checks','Helps users find and correct errors in drawings, file formats and supporting documents','പ്ലാൻ, രേഖ പരിശോധന','ഡ്രോയിംഗുകൾ, ഫയൽ ഫോർമാറ്റുകൾ, അനുബന്ധ രേഖകൾ എന്നിവയിലെ പിശകുകൾ കണ്ടെത്തി തിരുത്താൻ ഉപയോക്താക്കളെ സഹായിക്കുന്നു'),
(6,16,'role','Guiding users','Gives accurate, step-by-step guidance to citizens, licensees and local body officials','ഉപയോക്താക്കൾക്കുള്ള മാർഗ്ഗനിർദ്ദേശം','പൗരന്മാർക്കും ലൈസൻസികൾക്കും തദ്ദേശ സ്ഥാപന ഉദ്യോഗസ്ഥർക്കും കൃത്യമായി, ഘട്ടം ഘട്ടമായി മാർഗ്ഗനിർദ്ദേശം നൽകുന്നു'),
(6,17,'role','Ticket handling and escalation','Resolves issues at first contact where possible, and sends the rest to the right team with full details','ടിക്കറ്റ് കൈകാര്യവും എസ്കലേഷനും','കഴിയുന്നത്ര പ്രശ്നങ്ങൾ ആദ്യ ബന്ധപ്പെടലിൽ തന്നെ പരിഹരിക്കുന്നു, ബാക്കിയുള്ളവ പൂർണ്ണ വിവരങ്ങളോടെ ശരിയായ ടീമിന് കൈമാറുന്നു'),
(6,18,'role','Polite and clear communication','Listens patiently, stays calm with upset users and explains clearly in Malayalam and English','മാന്യവും വ്യക്തവുമായ ആശയവിനിമയം','ക്ഷമയോടെ കേൾക്കുന്നു, അസ്വസ്ഥരായ ഉപയോക്താക്കളോട് ശാന്തമായി പെരുമാറുന്നു, മലയാളത്തിലും ഇംഗ്ലീഷിലും വ്യക്തമായി വിശദീകരിക്കുന്നു'),
(6,19,'role','Issue analysis and feedback','Notices repeated problems and suggests improvements to the building permit module','പ്രശ്ന വിശകലനവും നിർദ്ദേശങ്ങളും','ആവർത്തിക്കുന്ന പ്രശ്നങ്ങൾ തിരിച്ചറിയുന്നു, ബിൽഡിംഗ് പെർമിറ്റ് മൊഡ്യൂൾ മെച്ചപ്പെടുത്താൻ നിർദ്ദേശങ്ങൾ നൽകുന്നു'),
(6,20,'role','User training and help material','Trains users well and keeps FAQs, guides and videos correct and current','ഉപയോക്തൃ പരിശീലനവും സഹായ സാമഗ്രികളും','ഉപയോക്താക്കൾക്ക് നല്ല പരിശീലനം നൽകുന്നു; പതിവ് ചോദ്യങ്ങൾ, ഗൈഡുകൾ, വീഡിയോകൾ എന്നിവ കൃത്യമായും പുതുക്കിയും സൂക്ഷിക്കുന്നു')
ON DUPLICATE KEY UPDATE section=VALUES(section), title_en=VALUES(title_en), text_en=VALUES(text_en), title_ml=VALUES(title_ml), text_ml=VALUES(text_ml);

INSERT IGNORE INTO settings (name, value) VALUES ('project_name','K-SMART'),('period_from',''),('period_to',''),('last_date',''),('host_name',''),('host_designation',''),('host_contact','');
