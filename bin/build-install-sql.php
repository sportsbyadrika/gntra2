<?php
/*
 * Builds database/install.sql (tables + roles + questions) from
 * database/schema.sql and docs/questions.json.
 * Run after changing either file:  php bin/build-install-sql.php
 * install.sql can be imported again safely; it updates the question text and
 * does not touch any staff data.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__);
$data = json_decode((string) file_get_contents("$root/docs/questions.json"), true, 32, JSON_THROW_ON_ERROR);
$q = static fn (string $s): string => "'" . str_replace(['\\', "'"], ['\\\\', "''"], $s) . "'";

$roles = $questions = [];
foreach ($data['roles'] as $i => $r) {
    $id = $i + 1;
    $roles[] = sprintf('(%d,%s,%s,%s,%d,%d)', $id, $q($r['code']), $q($r['tab_label']), $q($r['name']), (int) $r['allows_empanelled'], (int) $r['allows_on_role']);
    if (count($r['questions']) !== 20) {
        fwrite(STDERR, "Role {$r['code']} must have 20 questions\n");
        exit(1);
    }
    foreach ($r['questions'] as $x) {
        $questions[] = sprintf('(%d,%d,%s,%s,%s,%s,%s)', $id, $x['number'], $q($x['section']), $q($x['title_en']), $q($x['text_en']), $q($x['title_ml']), $q($x['text_ml']));
    }
}
$sql = file_get_contents("$root/database/schema.sql")
    . "\n-- Roles and questions (generated from docs/questions.json)\n"
    . "INSERT INTO roles (id, code, label, name, allows_empanelled, allows_on_role) VALUES\n" . implode(",\n", $roles)
    . "\nON DUPLICATE KEY UPDATE label=VALUES(label), name=VALUES(name), allows_empanelled=VALUES(allows_empanelled), allows_on_role=VALUES(allows_on_role);\n\n"
    . "INSERT INTO questions (role_id, number, section, title_en, text_en, title_ml, text_ml) VALUES\n" . implode(",\n", $questions)
    . "\nON DUPLICATE KEY UPDATE section=VALUES(section), title_en=VALUES(title_en), text_en=VALUES(text_en), title_ml=VALUES(title_ml), text_ml=VALUES(text_ml);\n\n"
    . "INSERT IGNORE INTO settings (name, value) VALUES ('project_name','K-SMART'),('period_from',''),('period_to',''),('last_date',''),('host_name',''),('host_designation',''),('host_contact','');\n";
file_put_contents("$root/database/install.sql", $sql);
echo 'install.sql written: ', count($roles), ' roles, ', count($questions), " questions\n";
