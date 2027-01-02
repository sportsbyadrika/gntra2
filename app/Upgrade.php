<?php
declare(strict_types=1);

namespace App;

/**
 * Brings the database of an earlier version up to date, without phpMyAdmin.
 * Runs once, when an admin opens a page after an update. Steps may only add
 * things: never drop, empty or rewrite anything that is already stored.
 * Keep database/schema.sql the same as the result of these steps.
 */
final class Upgrade
{
    private const VERSION = 2;

    /** @return array<int, string[]> version => statements that are safe to repeat */
    private static function steps(): array
    {
        return [2 => [
            "ALTER TABLE users MODIFY role ENUM('admin','lead','official') NOT NULL DEFAULT 'lead'",
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS employees (
                id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                employee_code VARCHAR(40)  NOT NULL,
                name          VARCHAR(120) NOT NULL,
                email         VARCHAR(190) NOT NULL,
                category      ENUM('empanelled','on_role') NOT NULL,
                created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_employees_code (employee_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL,
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS exams (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name         VARCHAR(120) NOT NULL,
                series_count TINYINT UNSIGNED NOT NULL,
                total_marks  DECIMAL(6,2) NOT NULL,
                series_marks VARCHAR(200) NOT NULL DEFAULT '',
                created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_exams_name (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL,
            <<<'SQL'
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL,
        ]];
    }

    public static function run(): void
    {
        $current = (int) setting('schema_version');
        if ($current >= self::VERSION) {
            return;
        }
        try {
            foreach (self::steps() as $version => $statements) {
                foreach ($version > $current ? $statements : [] as $sql) {
                    Db::pdo()->exec($sql);
                }
            }
            Db::run("INSERT INTO settings (name, value) VALUES ('schema_version', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [(string) self::VERSION]);
            audit('database_updated', 'Version ' . self::VERSION);
        } catch (\PDOException $x) {
            // The rest of the site keeps working. The new pages explain what is missing.
            error_log((string) $x);
        }
    }
}
