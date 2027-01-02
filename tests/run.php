<?php
/*
 * End-to-end tests. They ERASE the configured database, so use a separate
 * test database whose name ends in "test".
 *
 *   php tests/run.php http://localhost:8080
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Db;
use App\Scoring;

$base = rtrim($argv[1] ?? '', '/');
if ($base === '' || !str_ends_with(config('db')['name'], 'test')) {
    fwrite(STDERR, "Give the site address, and use a database whose name ends in 'test'.\n");
    exit(1);
}

$passed = $failed = 0;
function check(string $what, bool $ok, mixed $info = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo $ok ? '  ok    ' : '  FAIL  ', $what, $ok ? '' : ' => ' . json_encode($info, JSON_UNESCAPED_UNICODE), "\n";
}

/** A small browser: keeps cookies and the form token. */
final class Browser
{
    public int $status = 0;
    public string $body = '';
    public string $location = '';
    public string $token = '';
    private string $jar;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    public function request(string $method, string $path, array $data = [], bool $json = false, ?string $token = null): self
    {
        $c = curl_init($this->base . $path);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar]);
        if ($method === 'POST') {
            curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($data + ['_csrf' => $token ?? $this->token]));
        }
        if ($json) {
            curl_setopt($c, CURLOPT_HTTPHEADER, ['Accept: application/json']);
        }
        $raw = (string) curl_exec($c);
        $this->status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $size = curl_getinfo($c, CURLINFO_HEADER_SIZE);
        $this->body = substr($raw, $size);
        $this->location = preg_match('/^Location: (.+)$/mi', substr($raw, 0, $size), $m) ? trim($m[1]) : '';
        if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $this->body, $m)) {
            $this->token = $m[1];
        }
        curl_close($c);
        return $this;
    }

    public function upload(string $path, string $csv): self
    {
        $c = curl_init($this->base . $path);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_POSTFIELDS => ['_csrf' => $this->token, 'file' => new CURLStringFile($csv, 'leads.csv', 'text/csv')]]);
        $this->body = (string) curl_exec($c);
        $this->status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        return $this;
    }

    public function get(string $path): self
    {
        return $this->request('GET', $path);
    }

    public function post(string $path, array $data = []): self
    {
        return $this->request('POST', $path, $data);
    }

    public function follow(): self
    {
        $path = parse_url($this->location, PHP_URL_PATH) . (($q = parse_url($this->location, PHP_URL_QUERY)) ? "?$q" : '');
        $prefix = (string) parse_url($this->base, PHP_URL_PATH);
        return $this->get(substr($path, strlen($prefix)));
    }

    public function has(string $text): bool
    {
        return str_contains(html_entity_decode($this->body, ENT_QUOTES), $text);
    }
}

echo "Calculation\n";
$sheet = static fn (array $common, array $role) => array_combine(range(1, 20), array_merge($common, $role));
$r = Scoring::calculate($sheet(array_fill(0, 12, 4), array_fill(0, 8, 5)));
check('twelve 4s and eight 5s = 88.0, A', $r['total'] === 88.0 && $r['grade'] === 'A Very good' && $r['common'] === 48 && $r['role'] === 40, $r);
$r = Scoring::calculate($sheet(array_fill(0, 12, 4), [5, 5, 5, 5, 5, 5, 'NA', 'NA']));
check('with two NA = 86.7, A', $r['total'] === 86.7 && $r['grade'] === 'A Very good', $r);
$r = Scoring::calculate(array_fill(1, 20, 3));
check('all 3s = 60.0, B', $r['total'] === 60.0 && $r['grade'] === 'B Good', $r);
check('19 answers give no total', Scoring::calculate(array_fill(1, 19, 5))['total'] === null);
check('all NA gives no total', Scoring::calculate(array_fill(1, 20, 'NA'))['total'] === null);
check('grade limits', array_map(Scoring::grade(...), [90.0, 89.9, 75.0, 74.9, 60.0, 59.9, 45.0, 44.9]) === ['A+ Outstanding', 'A Very good', 'A Very good', 'B Good', 'B Good', 'C Needs improvement', 'C Needs improvement', 'D Unsatisfactory']);
check('evidence needed for 1, 2, 5 only', Scoring::missing(array_fill(1, 20, 3), '', 'Continue the engagement', 'empanelled') === [] && Scoring::missing(array_fill(1, 20, 5), ' ', 'Continue the engagement', 'empanelled') === ['evidence']);
check('all NA cannot be submitted', Scoring::missing(array_fill(1, 20, 'NA'), '', 'Continue the engagement', 'empanelled') !== []);
check('recommendation must fit the category', Scoring::missing(array_fill(1, 20, 3), '', 'Continue the engagement', 'on_role') === ['recommendation']);

foreach (['exam_scores', 'exams', 'employees', 'personnel', 'sub_modules', 'modules', 'audit_logs', 'login_attempts', 'users'] as $t) {
    Db::run("DELETE FROM $t");
}
Db::run("UPDATE settings SET value = '' WHERE name <> 'project_name'");

echo "Addresses\n";
$x = new Browser($base);
foreach (['/index.php', '/login.php', '/dashboard.php', '/config/config.php', '/app/Kernel.php', '/database/install.sql', '/.git/config', '/nothing'] as $p) {
    check("$p returns 404", $x->get($p)->status === 404, $x->status);
}
check('/dashboard asks for sign-in', str_ends_with($x->get('/dashboard')->location, '/login'), $x->location);

echo "First admin and login\n";
check('setup refuses a wrong key', $x->get('/setup')->post('/setup', ['setup_key' => 'wrong', 'name' => 'Admin One', 'email' => 'admin@example.test', 'password' => 'AdminPass123', 'confirm' => 'AdminPass123'])->status === 422);
$x->post('/setup', ['setup_key' => config('setup_key'), 'name' => 'Admin One', 'email' => 'admin@example.test', 'password' => 'AdminPass123', 'confirm' => 'AdminPass123']);
check('setup creates the admin', $x->status === 303, $x->body);
check('setup then disappears', $x->get('/setup')->status === 404);
$admin = new Browser($base);
$admin->get('/login');
check('login page has the disclaimer in English and Malayalam', $admin->has('not an official website') && $admin->has('ഔദ്യോഗിക വെബ്സൈറ്റ് അല്ല'));
check('POST without a token is refused', $admin->request('POST', '/login', ['email' => 'admin@example.test', 'password' => 'AdminPass123'], false, 'bad')->status === 403);
check('wrong password is refused', $admin->post('/login', ['email' => 'admin@example.test', 'password' => 'nope'])->status === 422);
$admin->post('/login', ['email' => 'admin@example.test', 'password' => 'AdminPass123'])->follow();
check('admin reaches the admin dashboard', str_ends_with($admin->location, '/admin') && $admin->follow()->has('Status of entries'), $admin->status);
check('warning while the host details are empty', $admin->has('The login disclaimer needs your name'));
$admin->get('/admin/settings')->post('/admin/settings', ['project_name' => 'K-SMART', 'period_from' => '2026-01-01', 'period_to' => '2026-12-31', 'last_date' => '2027-01-15', 'host_name' => 'Test Host', 'host_designation' => 'Test Officer', 'host_contact' => 'host@example.test']);
check('disclaimer shows the host', $x->get('/login')->has('Test Host, Test Officer') && $x->has('host@example.test'));

/** Creates a team lead and returns a signed-in browser. */
$makeLead = static function (string $name, string $email) use ($admin, $base): array {
    $admin->get('/admin/users/new')->post('/admin/users', ['name' => $name, 'email' => $email, 'mobile' => ''])->follow();
    preg_match('/<code[^>]*>([^<]+)<\/code>/', $admin->body, $m);
    $temp = $m[1] ?? '';
    check("temporary password shown once for $name", $temp !== '' && !$admin->get('/admin/users')->has($temp));
    $b = new Browser($base);
    $b->get('/login')->post('/login', ['email' => $email, 'password' => $temp])->follow();
    check("$name must change the password first", str_ends_with($b->follow()->location, '/password') || $b->has('Set your own password'), $b->location);
    check('other pages stay closed until then', str_ends_with($b->get('/modules')->location, '/password'));
    $b->get('/password')->post('/password', ['current' => $temp, 'new' => 'LeadPass1234', 'confirm' => 'LeadPass1234']);
    check('password changed', $b->status === 303, $b->status);
    return [$b, (int) Db::value('SELECT id FROM users WHERE email = ?', [$email])];
};

echo "Team leads\n";
[$a, $aId] = $makeLead('Lead Alpha', 'alpha@example.test');
[$b, $bId] = $makeLead('Lead Beta', 'beta@example.test');
check('duplicate email is refused', $admin->get('/admin/users/new')->post('/admin/users', ['name' => 'X', 'email' => 'alpha@example.test'])->status === 422);
check('team lead cannot open admin pages', $a->get('/admin')->status === 404 && $a->get('/admin/personnel')->status === 404);
check('new lead is guided to modules', str_ends_with($a->get('/dashboard')->location, '/modules'));

$a->get('/modules')->post('/modules', ['name' => 'Building Permit']);
$module = (int) Db::value('SELECT id FROM modules WHERE user_id = ?', [$aId]);
$a->post("/modules/$module/sub-modules", ['name' => 'Scrutiny', 'lead_name' => 'Sub Lead One']);
$sub = (int) Db::value('SELECT id FROM sub_modules WHERE module_id = ?', [$module]);
check('module and sub-module saved', $module > 0 && $sub > 0 && $a->get('/modules')->has('Sub Lead One'));
check('sub-module needs a lead', (function () use ($a, $module) { $a->post("/modules/$module/sub-modules", ['name' => 'No lead', 'lead_name' => '']); return Db::value('SELECT COUNT(*) FROM sub_modules') == 1; })());

$roles = Db::pairs('SELECT code, id FROM roles');
$add = static function (Browser $who, string $name, string $category, string $role, int $sub) use ($roles): int {
    $who->post('/personnel', ['name' => $name, 'category' => $category, 'role_id' => $roles[$role], 'sub_module_id' => $sub, 'staff_code' => 'T-1', 'agency' => 'Agency X']);
    return (int) Db::value('SELECT id FROM personnel WHERE name = ?', [$name]);
};
$people = [];
foreach (['software' => 11, 'mobile' => 11, 'qa' => 1, 'data' => 11, 'ui-ux' => 10, 'help-desk' => 10] as $role => $allowed) {
    foreach (['empanelled' => $allowed >= 10, 'on_role' => $allowed % 10 === 1] as $category => $ok) {
        $id = $add($a, "$role $category", $category, $role, $sub);
        check("$role / $category is " . ($ok ? 'accepted' : 'refused'), ($id > 0) === $ok, $a->status);
        if ($id) {
            $people["$role $category"] = $id;
        }
    }
}
check('agency kept for empanelled only', Db::value('SELECT agency FROM personnel WHERE id = ?', [$people['software empanelled']]) === 'Agency X' && Db::value('SELECT agency FROM personnel WHERE id = ?', [$people['software on_role']]) === '');
$a->get('/dashboard');
check('Empanelled group comes before On-role', strpos($a->body, 'Empanelled Staff: Performance evaluation') < strpos($a->body, 'On-role Staff (IKM Employees): Part evaluation, not for any promotion'));

echo "Questions\n";
$file = json_decode(file_get_contents(ROOT . '/docs/questions.json'), true);
foreach ($file['roles'] as $role) {
    $a->get('/personnel/' . ($people[$role['code'] . ' empanelled'] ?? $people[$role['code'] . ' on_role']) . '/assessment');
    $missing = array_filter($role['questions'], static fn ($q) => !$a->has($q['text_en']) || !$a->has($q['title_ml']) || !$a->has($q['text_ml']));
    check("{$role['code']}: all 20 questions in both languages", !$missing && substr_count($a->body, '<fieldset') === 20, array_column($missing, 'number'));
}

echo "Assessment\n";
$p = $people['software empanelled'];
$status = static fn (int $id) => Db::value('SELECT status FROM assessments WHERE personnel_id = ?', [$id]);
$answer = static fn (Browser $who, int $id, int $n, string $v) => $who->request('POST', "/personnel/$id/assessment/answer", ['number' => $n, 'value' => $v], true);
check('starts as pending', $status($p) === 'pending');
$answer($a, $p, 1, '4');
check('first answer makes it ongoing', $a->status === 200 && $status($p) === 'ongoing', $a->body);
check('invalid score refused', $answer($a, $p, 2, '6')->status === 422 && $answer($a, $p, 21, '3')->status === 422);
$a->get('/dashboard')->post("/personnel/$p/submit");
check('incomplete assessment cannot be submitted', $status($p) === 'ongoing');
for ($n = 1; $n <= 20; $n++) {
    $answer($a, $p, $n, $n <= 12 ? '4' : '5');
}
$d = json_decode($a->body, true);
check('server calculates 88.0', (float) $d['total'] === 88.0 && $d['missing'] === ['evidence', 'recommendation'], $d);
$remark = static fn (Browser $who, int $id, string $f, string $v) => $who->request('POST', "/personnel/$id/assessment/remark", ['field' => $f, 'value' => $v], true);
$remark($a, $p, 'evidence', 'Ticket T-100 <script>alert(1)</script>');
check('unknown remark name refused', $remark($a, $p, 'total', '100')->status === 422);
check('wrong recommendation refused', $remark($a, $p, 'recommendation', 'Continue in the present role')->status === 422);
$remark($a, $p, 'recommendation', 'Continue the engagement');
check('nothing missing now', json_decode($a->body, true)['missing'] === []);

echo "Ownership\n";
foreach (["/personnel/$p/assessment", "/personnel/$p/edit"] as $path) {
    check("another lead gets 404 for $path", $b->get($path)->status === 404, $b->status);
}
$b->get('/modules');
check('another lead cannot answer, submit, edit or delete', $answer($b, $p, 1, '1')->status === 404 && $b->post("/personnel/$p/submit")->status === 404 && $b->post("/personnel/$p", ['name' => 'Hacked', 'category' => 'empanelled', 'role_id' => 1, 'sub_module_id' => $sub])->status === 404 && $b->post("/personnel/$p/delete")->status === 404 && $status($p) === 'ongoing');
check('another lead cannot change modules', $b->post("/modules/$module", ['name' => 'Hacked'])->status === 404 && $b->post("/sub-modules/$sub", ['name' => 'H', 'lead_name' => 'H'])->status === 404 && $b->post("/modules/$module/sub-modules", ['name' => 'H', 'lead_name' => 'H'])->status === 404);
check("another lead cannot use a sub-module that is not theirs", $add($b, 'Intruder', 'empanelled', 'software', $sub) === 0);

echo "Submission and lock\n";
$a->get('/dashboard')->post("/personnel/$p/submit")->follow();
check('submitted', $status($p) === 'submitted' && Db::value('SELECT total FROM assessments WHERE personnel_id = ?', [$p]) === '88.0');
check('dashboard shows the lock message', $a->has('This assessment can no longer be edited.'));
check('answers refused after submission', $answer($a, $p, 1, '1')->status === 409 && $a->has('cannot be edited'), $a->body);
check('remarks refused after submission', $remark($a, $p, 'evidence', 'changed')->status === 409);
check('details refused after submission', $a->get("/personnel/$p/edit")->status === 409);
$a->get('/dashboard')->post("/personnel/$p", ['name' => 'Changed', 'category' => 'empanelled', 'role_id' => 1, 'sub_module_id' => $sub]);
$a->post("/personnel/$p/delete");
check('person cannot be changed or removed', Db::value('SELECT name FROM personnel WHERE id = ?', [$p]) === 'software empanelled');
check('scores unchanged', (int) Db::value('SELECT SUM(score) FROM assessment_answers x JOIN assessments s ON s.id = x.assessment_id WHERE s.personnel_id = ?', [$p]) === 88);
$old = Db::value('SELECT text_en FROM questions WHERE role_id = 1 AND number = 1');
Db::run('UPDATE questions SET text_en = ? WHERE role_id = 1 AND number = 1', ['New wording']);
check('submitted record keeps the old wording', $a->get("/personnel/$p/assessment")->has($old) && !$a->has('New wording'));
Db::run('UPDATE questions SET text_en = ? WHERE role_id = 1 AND number = 1', [$old]);
check('entered text is escaped', !str_contains($a->body, '<script>alert(1)'));

echo "Printable report\n";
$a->get("/personnel/$p/report");
$parts = ['software empanelled', '88.0', 'A Very good', '48 of 60', '40 of 40', 'Ticket T-100', 'Continue the engagement', 'Sub Lead One', 'Lead Alpha', fmt_time(Db::value('SELECT submitted_at FROM assessments WHERE personnel_id = ?', [$p]))];
check('report has name, scores, remarks and submission time', $a->status === 200 && !array_filter($parts, static fn ($x) => !$a->has($x)), $a->status);
check('report has all 20 questions in both languages', !array_filter($file['roles'][0]['questions'], static fn ($q) => !$a->has($q['text_en']) || !$a->has($q['text_ml'])));
check('entered text is escaped in the report', !str_contains($a->body, '<script>alert(1)'));
check('no report before submission', $a->get('/personnel/' . $people['data on_role'] . '/report')->status === 422);
check('another lead cannot open it', $b->get("/personnel/$p/report")->status === 404 && $b->get("/admin/personnel/$p/report")->status === 404);

$q = $people['data on_role'];
for ($n = 1; $n <= 20; $n++) {
    $answer($a, $q, $n, '3');
}
$remark($a, $q, 'recommendation', 'Training needed');
$a->get('/dashboard')->post('/submit-completed', ['ids' => [$q, $people['mobile on_role']]])->follow();
check('submit completed: complete one goes, incomplete one stays', $status($q) === 'submitted' && $status($people['mobile on_role']) === 'pending' && $a->has('Not submitted: mobile on_role'));

echo "Change of role\n";
$m = $people['mobile empanelled'];
foreach ([1, 13] as $n) {
    $answer($a, $m, $n, '3');
}
$form = ['name' => 'mobile empanelled', 'category' => 'empanelled', 'role_id' => $roles['data'], 'sub_module_id' => $sub];
check('role change asks for confirmation', $a->get('/dashboard')->post("/personnel/$m", $form)->status === 422);
$a->post("/personnel/$m", $form + ['confirm_role' => '1']);
check('common answer kept, role answer removed', array_keys(App\People::answers([$i = (int) Db::value('SELECT id FROM assessments WHERE personnel_id = ?', [$m])])[$i]) === [1], $a->status);

echo "Admin\n";
$admin->get('/admin');
$counts = Db::pairs('SELECT status, COUNT(*) FROM assessments GROUP BY status');
preg_match_all('/<span class="block text-xs text-slate-500">(\w+)<\/span><span[^>]*>(\d+)</', $admin->body, $mm);
$cards = array_combine($mm[1], $mm[2]);
check('dashboard counts match the records', (int) $cards['Pending'] === (int) $counts['pending'] && (int) $cards['Ongoing'] === (int) $counts['ongoing'] && (int) $cards['Submitted'] === 2, [$cards, $counts]);
check('lead without personnel is highlighted', $admin->has('No personnel added'));
check('filters work', $admin->get('/admin/personnel?category=on_role&role=qa')->has('qa on_role') && !$admin->has('data on_role') && $admin->get('/admin/personnel?q=%25')->has('No personnel found'));
$bad = static function (array $v) use ($admin, $p): int { return $admin->post("/admin/personnel/$p/review", $v)->status; };
$admin->get("/admin/personnel/$p");
check('final score needs a reason and must be 0 to 100', $bad(['final_score' => '80']) === 422 && $bad(['final_score' => '101', 'review_reason' => 'x']) === 422);
check('review saved, original kept', $bad(['final_score' => '80.5', 'review_reason' => 'Evened out', 'discussed_on' => date('Y-m-d')]) === 303 && Db::value('SELECT total FROM assessments WHERE personnel_id = ?', [$p]) === '88.0' && $admin->follow()->has('80.5'));
$admin->get("/admin/personnel/$p/report");
check('admin report includes the review, team lead report does not', $admin->has('80.5') && $admin->has('Evened out') && !$a->get("/personnel/$p/report")->has('Evened out'));
check('on-role report says it is a part evaluation', $a->get("/personnel/$q/report")->has('On-role Staff (IKM Employees): Part evaluation, not for any promotion') && $a->has('60.0'));
$a->get('/dashboard');
Db::run('UPDATE personnel SET name = ? WHERE id = ?', ['=1+1', $q]);
$csv = $admin->get('/admin/export-all');
check('CSV opens in Excel and blocks formulas', str_starts_with($csv->body, "\xEF\xBB\xBF") && str_contains($csv->body, "'=1+1") && str_contains($csv->body, '80.5'));
check('team lead cannot export or reopen', $a->get('/admin/export-all')->status === 404 && $a->get('/dashboard')->post("/admin/personnel/$p/reopen", ['reason' => 'x'])->status === 404);
$admin->get("/admin/personnel/$p")->post("/admin/personnel/$p/reopen", ['reason' => 'Wrong score entered']);
check('admin can reopen, and it is logged', $status($p) === 'ongoing' && str_contains((string) Db::value("SELECT detail FROM audit_logs WHERE action = 'assessment_reopened'"), 'Wrong score entered'));
check('lead can edit after reopening', $answer($a, $p, 4, '1')->status === 200);
check('score 1 for integrity is flagged', $admin->get('/admin')->has('Scored 1 for integrity'));

echo "Upload of team leads\n";
$total = static fn () => (int) Db::value("SELECT COUNT(*) FROM users");
$before = $total();
$up = static fn (string $csv) => $admin->get('/admin/users/import')->upload('/admin/users/import', $csv);
check('sample file downloads', str_contains($admin->get('/admin/users/import/sample')->body, 'Name,Email,Mobile'));
check('a mistake in one row adds nobody', $up("Name,Email,Mobile\nGood One,good@example.test,9000000001\nBad One,not-an-email,\n")->status === 422 && $admin->has('Row 3 (Bad One): Enter a valid email.') && $total() === $before);
check('repeated email in the file is refused', $up("Name,Email\nA,same@example.test\nB,SAME@example.test\n")->status === 422 && $admin->has('same as in row 2') && $total() === $before);
check('wrong titles, Excel file, empty file and wrong encoding are explained', $up("a,b\n1,2")->has('column titles') && $up("PK\x03\x04xx")->has('This is an Excel file') && $up('')->status === 422 && $up("Name,Email\nJos\xE9,j@example.test")->has('CSV UTF-8') && $total() === $before);
$up("\xEF\xBB\xBFEmail;Name;Mobile Number\r\ncsv1@example.test;\"Nair, Anu <b>\";+91 90000-00001\r\n;;\r\ncsv2@example.test;മീര;\r\nALPHA@example.test;Lead Alpha;\r\n");
check('good file adds new leads in any column order', $admin->status === 303 && $total() === $before + 2 && Db::value("SELECT name FROM users WHERE email = 'csv1@example.test'") === 'Nair, Anu <b>' && Db::value("SELECT name FROM users WHERE email = 'csv2@example.test'") === 'മീര', [$admin->status, $total()]);
$admin->get('/admin/users');
preg_match_all('/<code[^>]*>([^<]+)<\/code>/', $admin->body, $codes);
check('existing lead skipped, passwords shown once and escaped', count($codes[1]) === 2 && $admin->has('not changed: alpha@example.test') && !str_contains($admin->body, 'Anu <b>') && !$admin->get('/admin/users')->has($codes[1][0]));
$c = new Browser($base);
$c->get('/login')->post('/login', ['email' => 'csv2@example.test', 'password' => $codes[1][1]])->follow();
check('uploaded lead can sign in and must change the password', str_ends_with($c->follow()->location, '/password'), $c->location);
check('team lead cannot upload', $a->get('/admin/users/import')->status === 404);
Db::run("DELETE l FROM audit_logs l JOIN users u ON u.id = l.user_id WHERE u.email LIKE 'csv%'");
Db::run("DELETE FROM users WHERE email LIKE 'csv%'");

echo "Officials, employees and exams\n";
$count = static fn (string $t) => (int) Db::value("SELECT COUNT(*) FROM $t");
$admin->get('/admin/officials/new')->post('/admin/officials', ['name' => 'Official One', 'email' => 'official@example.test', 'mobile' => ''])->follow();
preg_match('/<code[^>]*>([^<]+)<\/code>/', $admin->body, $mm);
$oId = (int) Db::value("SELECT id FROM users WHERE email = 'official@example.test' AND role = 'official'");
check('admin adds an official, listed apart from team leads', $oId > 0 && $admin->has('Official One') && !$admin->get('/admin/users')->has('Official One'));
$o = new Browser($base);
$o->get('/login')->post('/login', ['email' => 'official@example.test', 'password' => $mm[1]])->follow();
check('official must change the password first', str_ends_with($o->get('/exams')->location, '/password'));
$o->get('/password')->post('/password', ['current' => $mm[1], 'new' => 'OfficialPass123', 'confirm' => 'OfficialPass123'])->follow();
check('official lands on the exams page', str_ends_with($o->location, '/exams') && $o->follow()->has('No exam has been added yet'), $o->location);
check('official cannot open admin or team lead pages', !array_filter(['/admin', '/admin/exams', '/admin/employees', '/admin/officials', '/dashboard', '/modules'], static fn ($p) => $o->get($p)->status !== 404));
check('team lead cannot open exam pages', $a->get('/exams')->status === 404 && $a->get('/admin/exams')->status === 404 && $a->get('/admin/employees/import')->status === 404);

$emp = static fn (string $csv) => $admin->get('/admin/employees/import')->upload('/admin/employees/import', $csv);
check('employee sample downloads', str_contains($admin->get('/admin/employees/import/sample')->body, '"Employee ID",Name,Email,Category'));
check('a mistake in one row adds no employee', $emp("Employee ID,Name,Email,Category\nE1,A,a@example.test,Empanelled\nE2,B,b@example.test,Other\n")->status === 422 && $admin->has('Row 3 (B): The category must be') && $count('employees') === 0);
check('repeated ID, bad email and missing title are explained', $emp("Employee ID,Name,Email,Category\nE1,A,a@example.test,On-role\ne1,B,bad,On-role\n")->has('same as in row 2') && $emp("Employee ID,Name,Email,Category\nE1,A,bad,On-role\n")->has('valid email') && $emp("Name,Email\nA,a@example.test\n")->has('column titles') && $count('employees') === 0);
$emp("Employee ID,Name,Email,Category\n001,Anu <b>,ANU@example.test,Empanelled\nE2,Binu,binu@example.test,On-role\nE3,Chandran,c@example.test,on role\n");
check('employees added, zeros in the ID kept', $admin->status === 303 && Db::pairs('SELECT employee_code, category FROM employees ORDER BY id') === ['001' => 'empanelled', 'E2' => 'on_role', 'E3' => 'on_role'], $admin->status);
$emp("Employee ID,Name,Email,Category\nE2,Binu K,binu@example.test,Empanelled\nE4,Devi,d@example.test,Empanelled\n");
check('uploading again updates by employee ID', $count('employees') === 4 && Db::row("SELECT name, category FROM employees WHERE employee_code = 'E2'") === ['name' => 'Binu K', 'category' => 'empanelled'] && $admin->get('/admin/employees')->has('Employees added: 1. Already present and updated: 1.'));
check('employee list filters and escapes', !str_contains($admin->body, 'Anu <b>') && $admin->get('/admin/employees?q=E3')->has('Chandran') && !$admin->has('Binu K') && !$admin->get('/admin/employees?category=on_role')->has('Devi'));

$exam = static fn (array $v, string $path = '/admin/exams') => $admin->get('/admin/exams/new')->post($path, $v + ['name' => 'Exam A', 'series_count' => '4', 'total_marks' => '50', 'series_marks' => ''])->status;
check('exam details are checked', $exam(['name' => '']) === 422 && $exam(['series_count' => '0']) === 422 && $exam(['series_count' => '21']) === 422 && $exam(['total_marks' => '0']) === 422 && $exam(['series_marks' => '10,15,22']) === 422 && $exam(['series_marks' => '10,15,22,4']) === 422 && $exam(['series_marks' => '10,x,22,3']) === 422 && $count('exams') === 0);
check('exam with 10,15,22,3 = 50 is saved', $exam(['series_marks' => '10, 15, 22, 3']) === 303 && $exam([]) === 422 && $admin->has('already an exam with this name'));
$exam(['name' => 'Exam B', 'series_count' => '2', 'total_marks' => '20.5']);
[$xa, $xb] = array_map('intval', array_column(Db::all('SELECT id FROM exams ORDER BY id'), 'id'));
$ids = Db::pairs('SELECT employee_code, id FROM employees');
$enter = static fn (int $x, array $marks, array $before = []) => $o->post("/exams/$x", ['marks' => array_map(static fn ($m) => array_combine(range(1, count($m)), $m), $marks), 'before' => $before]);
$sum = static fn (int $x, int $e) => Db::value('SELECT SUM(marks) FROM exam_scores WHERE exam_id = ? AND employee_id = ?', [$x, $e]);
check('official sees a box for every series', substr_count($o->get("/exams/$xa")->body, 'name="marks[') === 16 && $o->has('S3 / 22'));
$enter($xa, [$ids['001'] => ['10', '15', '22', '3'], $ids['E2'] => ['7.5', '0', '20', '2'], $ids['E3'] => ['', '', '', '']]);
check('scores saved with the total, empty row left alone', $o->status === 303 && $sum($xa, $ids['001']) === '50.00' && $sum($xa, $ids['E2']) === '29.50' && $sum($xa, $ids['E3']) === null, $o->status);
check('total and counts are shown', $o->follow()->has('>29.5<') && $o->get('/exams')->has('2 of 4'));
$rows = $count('exam_scores');
check('above the series marks, half filled, text and negative are refused', $enter($xa, [$ids['E3'] => ['11', '1', '1', '1']])->status === 422 && $o->has('Series 1 cannot be more than 10') && $enter($xa, [$ids['E3'] => ['1', '', '1', '1']])->has('all 4 series') && $enter($xa, [$ids['E3'] => ['abc', '1', '1', '1']])->has('must be a number') && $enter($xa, [$ids['E3'] => ['-1', '1', '1', '1']])->status === 422 && $count('exam_scores') === $rows);
check('a mistake in one row saves none, and keeps what was typed', $enter($xa, [$ids['E3'] => ['9', '8', '7', '1'], $ids['E4'] => ['99', '1', '1', '1']])->status === 422 && $count('exam_scores') === $rows && $o->has('value="99"') && $o->has('value="8"'));
check('total above the exam is refused when only the total is set', $enter($xb, [$ids['E3'] => ['10', '10.51']])->has('more than the 20.5 marks') && $enter($xb, [$ids['E3'] => ['10', '10.5']])->status === 303);
check('marks changed by someone else are not overwritten', $enter($xa, [$ids['E2'] => ['1', '1', '1', '1']], [$ids['E2'] => '5,5,5,1'])->has('Someone else has changed') && $sum($xa, $ids['E2']) === '29.50');
$enter($xa, [$ids['E2'] => ['8', '0', '20', '2']], [$ids['E2'] => '7.5,0,20,2']);
check('correction is saved and logged', $sum($xa, $ids['E2']) === '30.00' && Db::value("SELECT detail FROM audit_logs WHERE action = 'exam_score_changed'") === 'Exam A, E2: 7.5,0,20,2 to 8,0,20,2');
check('not entered filter', $o->get("/exams/$xa?state=pending")->has('Devi') && !$o->has('Binu K'));
check('exam with scores: series fixed, total cannot go below a score, cannot be removed', $exam(['series_count' => '3'], "/admin/exams/$xa") === 422 && $exam(['total_marks' => '49'], "/admin/exams/$xa") === 422 && $exam(['series_marks' => '9,16,22,3'], "/admin/exams/$xa") === 422 && $exam(['name' => 'Exam A1', 'total_marks' => '60'], "/admin/exams/$xa") === 303 && $admin->post("/admin/exams/$xa/delete")->status === 303 && $count('exams') === 2);
$admin->post("/admin/employees/{$ids['001']}/delete");
$admin->post("/admin/employees/{$ids['E4']}/delete");
check('only an employee without scores can be removed', array_keys(Db::pairs('SELECT employee_code, id FROM employees ORDER BY id')) === ['001', 'E2', 'E3']);
check('admin sees and exports the scores, official cannot export', $admin->get("/admin/exams/$xa")->has('S1: 8') && !$admin->has('name="marks[') && str_contains($admin->get("/admin/exams/$xa/export")->body, 'E2,"Binu K",binu@example.test,Empanelled,8,0,20,2,30,"Official One"') && $o->get("/admin/exams/$xa/export")->status === 404);
echo "Performance report\n";
$put = static function (int $lead, int $sub, string $name, string $code, string $category, ?float $score): void {
    Db::run('INSERT INTO personnel (user_id, sub_module_id, role_id, name, category, staff_code) VALUES (?,?,1,?,?,?)', [$lead, $sub, $name, $category, $code]);
    Db::run('INSERT INTO assessments (personnel_id, status, total) VALUES (?,?,?)', [Db::lastId(), $score === null ? 'ongoing' : 'submitted', $score]);
};
$put($aId, $sub, 'Binu K', ' e2', 'empanelled', 80.0);
$put($bId, $sub, 'B. Kumar', 'E2', 'empanelled', 70.5);
$put($aId, $sub, 'Binu K', 'E2', 'empanelled', null);
$put($bId, $sub, 'CHANDRAN.', '', 'on_role', 66.0);
$put($bId, $sub, 'Unknown Person', 'ZZ', 'on_role', 55.0);
check('reports menu opens the report', $admin->get('/admin/reports')->has('Employees performance result') && $admin->get('/admin/reports/performance')->status === 200);
$text = preg_replace('/\s+/', ' ', strip_tags($admin->body));
check('several entries show the average and the count', str_contains($text, '75.3Average of 2 entries') && $admin->has('Lead Alpha') && $admin->has('(70.5)') && $admin->has('entered as B. Kumar'), $text);
check('entry without ID is matched by name, unknown one is listed', $admin->has('Matched by name') && str_contains($text, 'not in this report: ') && $admin->has('Unknown Person'));
check('employee without scores is still listed', $admin->has('Anu <b>') && !str_contains($admin->body, 'Anu <b>') && $admin->has('Not submitted'));
$csv = $admin->get('/admin/reports/performance/export')->body;
check('report export', str_contains($csv, '"Binu K",E2,Empanelled,"Lead Alpha (80.0); Lead Beta (70.5)",2,Incomplete,75.3,30,,105.3') && str_contains($csv, 'Chandran,E3,"On-role (IKM Employees)","Lead Beta (66.0)",1,"Matched by name; Incomplete",66.0,,20.5,86.5'), $csv);
Db::run('INSERT INTO exam_scores (exam_id, employee_id, series, marks, entered_by, entered_at) VALUES (?,?,1,5,?,NOW())', [$xb, $ids['001'], $oId]);
$missing = static fn (string $v) => $admin->get("/admin/reports/performance?missing=$v");
check('filter for a missing team leader score', $missing('lead')->has('Anu <b>') && !$admin->has('Binu K') && !$admin->has('>E3<'));
check('filter for a missing exam result', $missing('exam')->has('Binu K') && $admin->has('>E3<') && !$admin->has('>001<') && $missing('any')->has('>001<'));
check('filter also applies to the export', !str_contains($admin->get('/admin/reports/performance/export?missing=lead')->body, 'Binu K'));
echo "Corrections by the admin\n";
$entry = ['name' => 'software empanelled', 'staff_code' => 'E2', 'designation' => '', 'evidence' => 'Ticket T-1', 'recommendation' => 'Continue the engagement', 'reason' => 'Typing mistake', 'answers' => array_fill(1, 20, '4')];
$admin->get("/admin/personnel/$p");
check('an assessment that is not submitted cannot be edited here', $status($p) === 'ongoing' && $admin->post("/admin/personnel/$p/edit", $entry)->status === 422);
$answer($a, $p, 4, '4');
$a->get('/dashboard')->post("/personnel/$p/submit");
check('admin opens the entry with its scores', $status($p) === 'submitted' && $admin->get("/admin/personnel/$p/edit")->status === 200 && substr_count($admin->body, ' checked') === 20);
check('correction needs a reason, all answers and evidence', $admin->post("/admin/personnel/$p/edit", ['reason' => ''] + $entry)->status === 422 && $admin->post("/admin/personnel/$p/edit", ['answers' => [1 => '4']] + $entry)->has('19 questions') && $admin->post("/admin/personnel/$p/edit", ['answers' => array_fill(1, 20, '5'), 'evidence' => ''] + $entry)->has('evidence') && Db::value('SELECT total FROM assessments WHERE personnel_id = ?', [$p]) === '88.0');
$admin->post("/admin/personnel/$p/edit", $entry);
$log = (string) Db::value("SELECT detail FROM audit_logs WHERE action = 'assessment_corrected'");
check('correction saved, total calculated again and logged', $admin->status === 303 && $status($p) === 'submitted' && Db::value('SELECT total FROM assessments WHERE personnel_id = ?', [$p]) === '80.0' && str_contains($log, 'Typing mistake. Total 88.0 to 80.0. Q13 5 to 4'), $log);
check('correction is shown to the team lead and in the report', $a->get("/personnel/$p/assessment")->has('Corrected by the administrator') && $a->get("/personnel/$p/report")->has('Corrected by the administrator'));
check('team lead and official cannot edit or delete through admin pages', $a->get('/dashboard')->post("/admin/personnel/$p/delete")->status === 404 && $a->post("/admin/personnel/$p/edit", $entry)->status === 404 && $o->post("/admin/personnel/$p/delete")->status === 404 && $o->post("/admin/exams/$xa/scores")->status === 404 && $status($p) === 'submitted');
check('delete box names the person', $admin->get('/admin/personnel')->has('Delete the entry of software empanelled?') && $admin->get('/admin/reports/performance')->has('Delete the entry of software empanelled?') && $admin->get("/admin/personnel/$p")->has('Delete the entry of software empanelled?'));
check('report counts the corrected entry', $admin->get('/admin/reports/performance')->has('Average of 3 entries'));
$aid = (int) Db::value('SELECT id FROM assessments WHERE personnel_id = ?', [$p]);
$admin->post("/admin/personnel/$p/delete", ['from' => 'report']);
check('admin deletes an entry with its answers, and it is logged', str_ends_with($admin->location, '/admin/reports/performance') && Db::value('SELECT COUNT(*) FROM personnel WHERE id = ?', [$p]) === 0 && Db::value('SELECT COUNT(*) FROM assessment_answers WHERE assessment_id = ?', [$aid]) === 0 && str_contains((string) Db::value("SELECT detail FROM audit_logs WHERE action = 'entry_deleted'"), 'software empanelled') && $admin->follow()->has('Average of 2 entries'));
$admin->get("/admin/exams/$xa/scores?q=E2")->post("/admin/exams/$xa/scores?q=E2", ['marks' => [$ids['E2'] => [1 => '9', 2 => '0', 3 => '20', 4 => '2']], 'before' => [$ids['E2'] => '8,0,20,2']]);
check('admin corrects exam marks', $sum($xa, $ids['E2']) === '31.00' && str_contains($admin->location, "/admin/exams/$xa/scores?q=E2"), $admin->location);
$edit = static fn (array $v) => $admin->get("/admin/employees/{$ids['E3']}/edit")->post("/admin/employees/{$ids['E3']}/edit", $v + ['code' => 'E3', 'name' => 'Chandran', 'email' => 'c@example.test', 'category' => 'on_role'])->status;
check('admin edits an employee, with a unique ID', $edit(['code' => 'E2']) === 422 && $edit(['email' => 'x']) === 422 && $edit(['email' => 'chandran@example.test']) === 303 && Db::value("SELECT email FROM employees WHERE employee_code = 'E3'") === 'chandran@example.test');
check('report filter', $admin->get('/admin/reports/performance?q=E3')->has('Chandran') && !$admin->has('Binu K'));
check('others cannot open reports', $o->get('/admin/reports/performance')->status === 404 && $a->get('/admin/reports')->status === 404);

$admin->get("/admin/users/$oId/edit")->post("/admin/users/$oId", ['name' => 'Official One', 'email' => 'official@example.test']);
check('deactivated official is signed out at once', str_ends_with($admin->location, '/admin/officials') && str_ends_with($o->get('/exams')->location, '/login'));
check('admin account cannot be changed as a user', $admin->get('/admin/users/' . Db::value("SELECT id FROM users WHERE role = 'admin'") . '/edit')->status === 404);

$admin->get("/admin/users/$bId/edit")->post("/admin/users/$bId", ['name' => 'Lead Beta', 'email' => 'beta@example.test']);
check('deactivated lead is signed out at once', str_ends_with($b->get('/modules')->location, '/login'));
$admin->get('/admin/users')->post("/admin/users/$aId/reset-password");
check('password reset signs the lead out', str_ends_with($a->get('/dashboard')->location, '/login'));

$x->get('/login');
for ($i = 0; $i < 8; $i++) {
    $x->post('/login', ['email' => 'alpha@example.test', 'password' => 'wrong']);
}
check('repeated wrong passwords are blocked', $x->post('/login', ['email' => 'alpha@example.test', 'password' => 'wrong'])->has('Too many failed attempts'));

$admin->get('/admin/settings')->post('/admin/erase', ['password' => 'AdminPass123', 'word' => 'erase']);
check('erase needs the exact word', Db::value('SELECT COUNT(*) FROM personnel') > 0);
$admin->post('/admin/erase', ['password' => 'AdminPass123', 'word' => 'ERASE']);
check('erase removes all evaluation data and keeps accounts', array_sum(array_map(static fn ($t) => (int) Db::value("SELECT COUNT(*) FROM $t"), ['personnel', 'assessments', 'assessment_answers', 'assessment_reviews', 'modules', 'sub_modules', 'employees', 'exams', 'exam_scores'])) === 0 && Db::value('SELECT COUNT(*) FROM users') == 4);
check('logs hold no passwords', !Db::value("SELECT COUNT(*) FROM audit_logs WHERE detail LIKE '%Pass123%' OR detail LIKE '%LeadPass%' OR detail LIKE '%OfficialPass%'"));

echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
