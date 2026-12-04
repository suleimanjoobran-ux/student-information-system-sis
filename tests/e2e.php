<?php
declare(strict_types=1);

/**
 * End-to-end test: boots the real app on PHP's built-in server with a throw-away SQLite database,
 * seeds it, then drives every role through the real HTTP interface.
 *
 *   php tests/e2e.php
 */
define('ROOT', dirname(__DIR__));
require ROOT . '/src/bootstrap.php';

use App\Core\Xlsx;

$tmp = sys_get_temp_dir() . '/aldalil-e2e-' . bin2hex(random_bytes(4));
mkdir($tmp, 0700, true);
$dbFile = $tmp . '/test.sqlite';
putenv('DB_PATH=' . $dbFile);
putenv('DB_DRIVER=sqlite');
putenv('APP_DEBUG=0');
putenv('MAIL_DRIVER=log');
$port = 8099;
$base = 'http://127.0.0.1:' . $port;

$pass = 0;
$fail = 0;
function ok(bool $cond, string $msg): void
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  ok   $msg\n"; } else { $fail++; echo "  FAIL $msg\n"; }
}
function section(string $s): void { echo "\n== $s\n"; }

// ---------- infrastructure ----------
final class Client
{
    public string $jar;
    public ?string $csrf = null;
    public function __construct(public string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'cj'); }

    public function req(string $method, string $path, array $data = [], array $headers = []): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($method === 'POST') {
            if (!array_key_exists('_csrf', $data) && $this->csrf) { $data['_csrf'] = $this->csrf; }
            if ($data['_csrf'] === null) { unset($data['_csrf']); }
            $multipart = false;
            foreach ($data as $v) { if ($v instanceof CURLFile) { $multipart = true; } }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $data : http_build_query($data));
        }
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $head = substr($raw, 0, $hs);
        $body = substr($raw, $hs);
        preg_match('/^Location: (.*)$/mi', $head, $m);
        if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $body, $c)) { $this->csrf = $c[1]; }
        return ['status' => $status, 'loc' => trim($m[1] ?? ''), 'body' => $body, 'head' => $head];
    }
    public function get(string $p): array { return $this->req('GET', $p); }
    public function post(string $p, array $d = []): array { return $this->req('POST', $p, $d); }
    /** Follow a redirect once (GET). */
    public function follow(array $r): array { return $r['loc'] !== '' ? $this->get($r['loc']) : $r; }
    public function postFollow(string $p, array $d = []): array { return $this->follow($this->post($p, $d)); }
}

function db(): PDO
{
    global $dbFile;
    static $pdo = null;
    if (!$pdo) { $pdo = new PDO('sqlite:' . $dbFile); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $pdo->exec('PRAGMA busy_timeout=5000'); }
    return $pdo;
}
function q(string $sql, array $p = []): mixed { $s = db()->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
function tr(string $key): string { static $ar = null; $ar ??= require ROOT . '/lang/ar.php'; return $ar[$key]; }

const NEWPW = 'Passw0rd-Test1';
function login(Client $c, string $user, string $pw): array
{
    $c->get('/login');
    $r = $c->post('/login', ['username' => $user, 'password' => $pw]);
    if (str_ends_with($r['loc'], '/') || $r['loc'] === '') { $r = $c->follow($r); }
    $home = $c->get('/');
    if ($home['status'] === 302 && str_ends_with($home['loc'], '/password')) {
        $c->get('/password');
        $c->post('/password', ['current' => $pw, 'password' => NEWPW, 'password2' => NEWPW]);
    }
    return $c->get('/');
}

function sheetCsv(array $rows): string
{
    $f = tempnam(sys_get_temp_dir(), 'g') . '.csv';
    $fh = fopen($f, 'w');
    fwrite($fh, "\xEF\xBB\xBF");
    foreach ($rows as $r) { fputcsv($fh, $r, ',', '"', ''); }
    fclose($fh);
    return $f;
}
function sheetXlsx(array $rows): string
{
    $f = tempnam(sys_get_temp_dir(), 'g') . '.xlsx';
    file_put_contents($f, Xlsx::build($rows, true));
    return $f;
}
function png(): string
{
    $f = tempnam(sys_get_temp_dir(), 'p') . '.png';
    $im = imagecreatetruecolor(40, 40);
    imagepng($im, $f);
    return $f;
}
function pdf(): string
{
    $f = tempnam(sys_get_temp_dir(), 'd') . '.pdf';
    file_put_contents($f, "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 10 10]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");
    return $f;
}

// ---------- boot ----------
foreach (['mail.log', 'app.log'] as $l) { @unlink(ROOT . '/storage/logs/' . $l); }
exec('php ' . escapeshellarg(ROOT . '/bin/seed.php') . ' 2>&1', $seedOut, $rc);
$pw = [];
foreach ($seedOut as $line) {
    if (preg_match('/^\s+(\S+)\s+\S+\s+([A-Za-z0-9]{14})$/', $line, $m)) { $pw[$m[1]] = $m[2]; }
}
if ($rc !== 0 || count($pw) !== 9) { echo "seed failed:\n" . implode("\n", $seedOut) . "\n"; exit(1); }

$server = proc_open(
    ['php', '-S', '127.0.0.1:' . $port, '-t', ROOT . '/public', ROOT . '/public/index.php'],
    [0 => ['file', '/dev/null', 'r'], 1 => ['file', $tmp . '/server.log', 'w'], 2 => ['file', $tmp . '/server.log', 'a']],
    $pipes,
    null,
    array_merge(getenv(), ['DB_PATH' => $dbFile, 'APP_DEBUG' => '0'])
);
register_shutdown_function(static function () use ($server, $tmp): void {
    if (is_resource($server)) { proc_terminate($server); }
    foreach (['uploads', 'grade_files', 'plans', 'imports'] as $d) {
        foreach (glob(ROOT . '/storage/' . $d . '/*') ?: [] as $f) { if (is_file($f) && basename($f) !== '.gitkeep') { @unlink($f); } }
    }
    @unlink(ROOT . '/storage/logs/mail.log');
});
for ($i = 0; $i < 50; $i++) {
    $c = @fsockopen('127.0.0.1', $port);
    if ($c) { fclose($c); break; }
    usleep(100000);
}

// ======================================================================
section('Public pages, assets, security headers');
$anon = new Client($base);
$r = $anon->get('/');
ok($r['status'] === 302 && str_ends_with($r['loc'], '/login'), 'anonymous visitor is redirected to /login');
$r = $anon->get('/login');
ok($r['status'] === 200 && str_contains($r['body'], 'dir="rtl"'), 'login page is Arabic / RTL by default');
ok(str_contains($r['head'], "Content-Security-Policy"), 'CSP header present');
ok(str_contains($r['head'], 'X-Frame-Options: DENY'), 'X-Frame-Options present');
ok($anon->get('/assets/css/app.css')['status'] === 200, 'CSS served');
ok($anon->get('/assets/js/app.js')['status'] === 200, 'JS served');
ok($anon->get('/storage/uploads/.gitkeep')['status'] === 404, 'storage folder is not web reachable');
ok($anon->get('/nope')['status'] === 404, '404 for unknown route');
$r = $anon->req('POST', '/login', ['username' => 'x', 'password' => 'y', '_csrf' => null]);
ok($r['status'] === 419, 'POST without CSRF token is rejected (419)');

section('Language switch (bilingual + dir)');
$l = new Client($base);
$l->get('/lang/en');
$r = $l->get('/login');
ok(str_contains($r['body'], 'dir="ltr"') && str_contains($r['body'], 'Sign in'), 'English switches to LTR');
$l->get('/lang/ar');
ok(str_contains($l->get('/login')['body'], 'dir="rtl"'), 'Arabic switches back to RTL');

section('Login throttling');
$t = new Client($base);
$t->get('/login');
for ($i = 0; $i < 5; $i++) { $t->post('/login', ['username' => 'ghost', 'password' => 'wrong' . $i]); }
$r = $t->follow($t->post('/login', ['username' => 'ghost', 'password' => 'wrong9']));
ok(str_contains($r['body'], tr('auth.locked')), 'account is locked after 5 failed attempts');

// ======================================================================
section('Staff first login forces password change');
$clients = [];
foreach (['admission', 'registrar', 'advisor1', 'depthead', 'aa1', 'aa2', 'dean', 'council', 'itadmin'] as $u) {
    $clients[$u] = new Client($base);
    $c = $clients[$u];
    $c->get('/login');
    $c->post('/login', ['username' => $u, 'password' => $pw[$u]]);
    $r = $c->get('/');
    ok($r['status'] === 302 && str_ends_with($r['loc'], '/password'), "$u is forced to change the temporary password");
    $c->get('/password');
    $c->post('/password', ['current' => $pw[$u], 'password' => NEWPW, 'password2' => NEWPW]);
    ok($c->get('/')['status'] === 200, "$u can use the app after changing the password");
}
extract($clients, EXTR_PREFIX_ALL, 'c'); // $c_registrar, $c_advisor1, ...

// ======================================================================
section('Student activation (matches Admissions records, e-mail verified)');
$s1 = new Client($base);
$s1->get('/activate');
$r = $s1->follow($s1->post('/activate', ['university_no' => '260001', 'id_number' => 'WRONG-ID', 'email' => 's1@example.edu', 'password' => 'Student1pass', 'password2' => 'Student1pass']));
ok(str_contains($r['body'], tr('auth.activate_mismatch')), 'wrong ID number does not activate the account');
ok((int) q('SELECT COUNT(*) FROM users WHERE username = ?', ['260001']) === 0, 'no user was created for the wrong ID');
$r = $s1->post('/activate', ['university_no' => '٢٦٠٠٠١', 'id_number' => '19901234501', 'email' => 's1@example.edu', 'password' => 'Student1pass', 'password2' => 'Student1pass']);
ok(str_ends_with($r['loc'], '/verify'), 'correct data (Arabic-Indic digits accepted) activates and goes to e-mail verification');
$r = $s1->get('/registration');
ok($r['status'] === 302 && str_ends_with($r['loc'], '/verify'), 'unverified student cannot reach other pages');
$s1->get('/verify');
$r = $s1->follow($s1->post('/verify', ['code' => '000000']));
ok(str_contains($r['body'], tr('auth.verify_bad')), 'wrong e-mail code is refused');
preg_match_all('/(\d{6})/', (string) file_get_contents(ROOT . '/storage/logs/mail.log'), $m);
$code = end($m[1]);
$s1->post('/verify', ['code' => $code]);
ok((int) q('SELECT email_verified FROM users WHERE username = ?', ['260001']) === 1, 'correct code verifies the e-mail');
ok((int) q('SELECT COUNT(*) FROM students WHERE university_no = ? AND user_id IS NOT NULL', ['260001']) === 1, 'student record is linked to the account');

// ======================================================================
section('Documents: upload, registrar review, lock');
$r = $s1->get('/registration');
ok(str_contains($r['body'], tr('reg.docs_needed')), 'registration blocked until documents are approved');
$s1->get('/documents');
$s1->post('/documents/upload', ['kind' => 'photo', 'file' => new CURLFile(pdf(), 'application/pdf', 'x.pdf')]);
ok((int) q("SELECT COUNT(*) FROM documents WHERE kind = 'photo'") === 0, 'a PDF is refused as a personal photo');
$fake = tempnam(sys_get_temp_dir(), 'f') . '.png';
file_put_contents($fake, '<?php echo 1; ?>');
$s1->post('/documents/upload', ['kind' => 'photo', 'file' => new CURLFile($fake, 'image/png', 'evil.png')]);
ok((int) q("SELECT COUNT(*) FROM documents") === 0, 'a script renamed to .png is refused (content sniffing)');
$s1->post('/documents/upload', ['kind' => 'photo', 'file' => new CURLFile(png(), 'image/png', 'me.png')]);
$s1->post('/documents/upload', ['kind' => 'id_doc', 'file' => new CURLFile(pdf(), 'application/pdf', 'id.pdf')]);
$s1->post('/documents/upload', ['kind' => 'secondary_cert', 'cert_origin' => 'local', 'file' => new CURLFile(png(), 'image/png', 'cert.png')]);
ok((int) q("SELECT COUNT(*) FROM documents WHERE status = 'pending'") === 3, 'three documents uploaded and pending');
ok(q('SELECT docs_status FROM students WHERE university_no = ?', ['260001']) === 'pending', 'file status is "pending"');
$stored = (string) q("SELECT stored_name FROM documents WHERE kind = 'photo'");
ok(preg_match('/^[a-f0-9]{32}\.png$/', $stored) === 1, 'files are stored under random names');

$r = $c_registrar->get('/review/documents');
ok(str_contains($r['body'], '260001'), 'registrar sees the student in the review queue');
$docIds = array_column(db()->query("SELECT id FROM documents ORDER BY id")->fetchAll(PDO::FETCH_ASSOC), 'id');
$c_registrar->get('/review/documents/' . q('SELECT id FROM students WHERE university_no = ?', ['260001']));
$rr = $c_registrar->post('/review/document/' . $docIds[0] . '/decide', ['action' => 'reject', 'reason' => '']);
ok(q("SELECT status FROM documents WHERE id = ?", [$docIds[0]]) === 'pending', 'rejecting without a reason is refused');
$c_registrar->post('/review/document/' . $docIds[0] . '/decide', ['action' => 'reject', 'reason' => 'Photo is blurry']);
ok(q('SELECT docs_status FROM students WHERE university_no = ?', ['260001']) === 'incomplete', 'a rejected document makes the file incomplete');
$s1->get('/documents');
$s1->post('/documents/upload', ['kind' => 'photo', 'file' => new CURLFile(png(), 'image/png', 'me2.png')]);
$docIds = array_column(db()->query("SELECT id FROM documents WHERE status = 'pending' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC), 'id');
ok(count($docIds) === 3, 'student replaced the rejected photo (old versions superseded)');
foreach ($docIds as $id) { $c_registrar->post('/review/document/' . $id . '/decide', ['action' => 'approve', 'reason' => '']); }
ok(q('SELECT docs_status FROM students WHERE university_no = ?', ['260001']) === 'approved', 'all documents approved -> file approved');
ok((int) q('SELECT docs_locked FROM students WHERE university_no = ?', ['260001']) === 1, 'approved documents are locked');
$before = (int) q('SELECT COUNT(*) FROM documents');
$s1->get('/documents');
$s1->post('/documents/upload', ['kind' => 'photo', 'file' => new CURLFile(png(), 'image/png', 'late.png')]);
ok((int) q('SELECT COUNT(*) FROM documents') === $before, 'locked documents cannot be replaced');
$docOfS1 = (int) q("SELECT id FROM documents WHERE kind = 'photo' AND status = 'approved'");
ok($s1->get('/files/document/' . $docOfS1)['status'] === 200, 'student can view own document');
ok($c_registrar->get('/files/document/' . $docOfS1)['status'] === 200, 'registrar can view the document (and the view is audited)');
ok($c_itadmin->get('/files/document/' . $docOfS1)['status'] === 403, 'IT admin cannot view student documents');
ok($c_dean->get('/files/document/' . $docOfS1)['status'] === 403, 'dean cannot view student documents');
$s1->get('/documents');
$s1->post('/documents/change-request', ['note' => 'short']);
ok((int) q('SELECT COUNT(*) FROM change_requests') === 0, 'change request needs a real reason');

// ======================================================================
section('Foreign certificate needs registrar-confirmed equivalence');
$s3 = new Client($base);
$s3->get('/activate');
$s3->post('/activate', ['university_no' => '260003', 'id_number' => 'X1234567', 'email' => 's3@example.edu', 'password' => 'Student3pass', 'password2' => 'Student3pass']);
preg_match_all('/(\d{6})/', (string) file_get_contents(ROOT . '/storage/logs/mail.log'), $m);
$s3->get('/verify');
$s3->post('/verify', ['code' => end($m[1])]);
$s3->get('/documents');
$s3->post('/documents/upload', ['kind' => 'photo', 'file' => new CURLFile(png(), 'image/png', 'p.png')]);
$s3->post('/documents/upload', ['kind' => 'id_doc', 'file' => new CURLFile(png(), 'image/png', 'pp.png')]);
$s3->post('/documents/upload', ['kind' => 'secondary_cert', 'cert_origin' => 'foreign', 'file' => new CURLFile(pdf(), 'application/pdf', 'c.pdf')]);
$sid3 = (int) q('SELECT id FROM students WHERE university_no = ?', ['260003']);
foreach (db()->query("SELECT id FROM documents WHERE student_id = $sid3")->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $c_registrar->post('/review/document/' . $id . '/decide', ['action' => 'approve']);
}
ok(q('SELECT cert_origin FROM students WHERE id = ?', [$sid3]) === 'foreign', 'certificate recorded as foreign');
$r = $s3->get('/registration');
ok(str_contains($r['body'], tr('reg.equivalence_needed')), 'registration blocked: equivalence not confirmed');
$c_registrar->get('/review/documents/' . $sid3);
$c_registrar->post('/review/documents/' . $sid3 . '/equivalence', ['confirm' => '1']);
$r = $s3->get('/registration');
ok(!str_contains($r['body'], tr('reg.equivalence_needed')) && str_contains($r['body'], 'PHR482'), 'registration opens after the registrar confirms equivalence');

// ======================================================================
section('Course registration + 3-step approval');
$r = $s1->get('/registration');
ok(str_contains($r['body'], 'PHR482') && str_contains($r['body'], 'PHR486'), 'student sees the semester-8 courses');
ok(!str_contains($r['body'], 'PHR361'), 'a course the student has not failed is not offered as carry-over');
$ids = array_column(db()->query("SELECT id FROM courses WHERE semester_no = 8 ORDER BY code")->fetchAll(PDO::FETCH_ASSOC), 'id');
$forged = (int) q("SELECT id FROM courses WHERE code = 'PHR361'");
$r = $s1->post('/registration/save', ['action' => 'submit', 'courses' => array_merge($ids, [$forged])]);
ok($r['status'] === 400, 'forged course (not offered to this student) is rejected [got ' . $r['status'] . ' ' . $r['loc'] . ']');
$s1->get('/registration');
$s1->post('/registration/save', ['action' => 'submit', 'courses' => $ids]);
$regId = (int) q("SELECT id FROM registrations WHERE student_id = (SELECT id FROM students WHERE university_no = '260001')");
ok(q('SELECT status FROM registrations WHERE id = ?', [$regId]) === 'submitted', 'registration submitted (student signed)');
ok((int) q('SELECT total_units FROM registrations WHERE id = ?', [$regId]) === 12, 'total units computed on the server (12)');
$r = $s1->get('/registration');
ok(str_contains($r['body'], tr('reg.locked')), 'form is locked while in approval');

$x = $c_registrar->post('/approvals/' . $regId . '/decide', ['decision' => 'approve']);
ok($x['status'] === 403, 'registrar cannot skip the advisor step [got ' . $x['status'] . ' ' . $x['loc'] . ']');
ok($c_depthead->post('/approvals/' . $regId . '/decide', ['decision' => 'approve'])['status'] === 403, 'department head cannot skip the advisor step');
$r = $c_advisor1->get('/approvals');
ok(str_contains($r['body'], '260001'), 'advisor sees the student in the queue');
$c_advisor1->post('/approvals/' . $regId . '/decide', ['decision' => 'return', 'reason' => '']);
ok(q('SELECT status FROM registrations WHERE id = ?', [$regId]) === 'submitted', 'returning without a reason is refused');
$c_advisor1->post('/approvals/' . $regId . '/decide', ['decision' => 'approve']);
ok(q('SELECT status FROM registrations WHERE id = ?', [$regId]) === 'advisor_ok', 'advisor approved');
$c_depthead->get('/approvals');
$c_depthead->post('/approvals/' . $regId . '/decide', ['decision' => 'approve']);
ok(q('SELECT status FROM registrations WHERE id = ?', [$regId]) === 'head_ok', 'department head approved');
$c_registrar->get('/approvals');
$c_registrar->post('/approvals/' . $regId . '/decide', ['decision' => 'approve']);
ok(q('SELECT status FROM registrations WHERE id = ?', [$regId]) === 'approved', 'registrar approved (final)');
$r = $s1->get('/registration/' . $regId . '/print');
ok($r['status'] === 200 && str_contains($r['body'], 'طالب تجريبي أول') && str_contains($r['body'], 'PHR484'), 'printable form shows student and courses');
ok($c_itadmin->get('/registration/' . $regId . '/print')['status'] === 403, 'IT admin cannot open a student form');
$x = $s3->get('/registration/' . $regId . '/print');
ok($x['status'] === 403, 'another student cannot open this form [got ' . $x['status'] . ']');

// ======================================================================
section('Grades: validation is all-or-nothing');
$c_aa1->get('/grades');
$bad = sheetCsv([['university_no', 'course_code', 'score'], ['999999', 'PHR482', '80'], ['260001', 'PHR482', '101'], ['260001', 'PHR361', '70'], ['260001', 'PHR483', '70'], ['260001', 'PHR483', '71'], ['260001', 'NOPE1', '5']]);
$r = $c_aa1->post('/grades/upload', ['term_id' => '1', 'file' => new CURLFile($bad, 'text/csv', 'bad.csv')]);
ok((int) q('SELECT COUNT(*) FROM grade_entries') === 0, 'file with errors saves NO grades at all');
ok(q('SELECT status FROM grade_batches ORDER BY id DESC LIMIT 1') === 'rejected', 'batch recorded as rejected (kept as evidence) [' . var_export(q('SELECT status FROM grade_batches ORDER BY id DESC LIMIT 1'), true) . ' ' . $r['status'] . ' ' . substr(strip_tags($r['body']), 0, 200) . ']');
$errs = json_decode((string) q('SELECT errors_json FROM grade_batches ORDER BY id DESC LIMIT 1'), true);
ok(count($errs) === 5, 'five different problems reported (unknown student, score>100, unregistered, duplicate, unknown course) - got ' . count($errs));
$r = $c_aa1->follow($r);
ok(str_contains($r['body'], '999999'), 'error report shows the offending value');
$noHeader = sheetCsv([['a', 'b'], ['1', '2']]);
$c_aa1->post('/grades/upload', ['term_id' => '1', 'file' => new CURLFile($noHeader, 'text/csv', 'h.csv')]);
ok(q('SELECT status FROM grade_batches ORDER BY id DESC LIMIT 1') === 'rejected', 'file with wrong header is rejected');
$noText = tempnam(sys_get_temp_dir(), 'b') . '.csv';
file_put_contents($noText, "\x00\x01\x02binary");
$cnt = (int) q('SELECT COUNT(*) FROM grade_batches');
$c_aa1->post('/grades/upload', ['term_id' => '1', 'file' => new CURLFile($noText, 'text/csv', 'b.csv')]);
ok((int) q('SELECT COUNT(*) FROM grade_batches') === $cnt, 'binary garbage is refused before any batch is created');

section('Grades: Excel upload, separation of duties, 4-stage lifecycle');
$xlsx = sheetXlsx([['university_no', 'course_code', 'score'], ['260001', 'PHR482', '٨٥'], ['260001', 'PHR483', '40'], ['260001', 'PHR484', '72.5'], ['260001', 'PHR486', '91']]);
$c_aa1->get('/grades');
$c_aa1->post('/grades/upload', ['term_id' => '1', 'file' => new CURLFile($xlsx, 'application/octet-stream', 'grades.xlsx')]);
$bid = (int) q('SELECT id FROM grade_batches ORDER BY id DESC LIMIT 1');
ok(q('SELECT status FROM grade_batches WHERE id = ?', [$bid]) === 'uploaded', 'valid .xlsx accepted (status uploaded)');
ok((int) q('SELECT COUNT(*) FROM grade_entries WHERE batch_id = ?', [$bid]) === 4, 'four grades stored');
ok((float) q("SELECT score FROM grade_entries WHERE batch_id = ? AND course_id = (SELECT id FROM courses WHERE code='PHR482')", [$bid]) === 85.0, 'Arabic-Indic digits in a score were understood (٨٥ = 85)');
$r = $s1->get('/results');
ok(str_contains($r['body'], tr('results.none')), 'student sees nothing before publication');
$c_aa1->get('/grades/' . $bid);
ok($c_aa1->post('/grades/' . $bid . '/advance', ['action' => 'publish'])['status'] === 403, 'uploader cannot publish their own batch (separation of duties)');
ok($c_registrar->post('/grades/' . $bid . '/advance', ['action' => 'publish'])['status'] === 403, 'registrar cannot publish');
$dup = sheetCsv([['university_no', 'course_code', 'score'], ['260001', 'PHR482', '99']]);
$c_aa1->post('/grades/upload', ['term_id' => '1', 'file' => new CURLFile($dup, 'text/csv', 'dup.csv')]);
ok(q('SELECT status FROM grade_batches ORDER BY id DESC LIMIT 1') === 'rejected', 're-uploading a grade that already exists is rejected');
$c_aa2->get('/grades/' . $bid);
$c_aa2->post('/grades/' . $bid . '/advance', ['action' => 'publish']);
ok(q('SELECT status FROM grade_batches WHERE id = ?', [$bid]) === 'provisional', 'a different academic-affairs user published it (provisional)');
$r = $s1->get('/results');
ok(str_contains($r['body'], '>85</strong>') && str_contains($r['body'], tr('grade.status.provisional')), 'student now sees 85 labelled provisional');
ok(!str_contains($r['body'], tr('grade.status.final') . '</span>'), 'nothing labelled final yet');
ok($c_dean->post('/grades/' . $bid . '/advance', ['action' => 'approve'])['status'] === 403, 'dean cannot approve before the registrar verified');
$c_registrar->get('/grades/' . $bid);
$c_registrar->post('/grades/' . $bid . '/advance', ['action' => 'verify']);
ok(q('SELECT status FROM grade_batches WHERE id = ?', [$bid]) === 'verified', 'registrar verified');
ok($c_aa2->post('/grades/' . $bid . '/advance', ['action' => 'approve'])['status'] === 403, 'academic affairs cannot give final approval');
$c_dean->get('/grades/' . $bid);
$c_dean->post('/grades/' . $bid . '/advance', ['action' => 'approve']);
ok(q('SELECT status FROM grade_batches WHERE id = ?', [$bid]) === 'final', 'dean approved (final)');
ok((int) q("SELECT COUNT(*) FROM grade_entries WHERE batch_id = ? AND status = 'final'", [$bid]) === 4, 'all four entries are final');
$r = $s1->get('/results');
ok(str_contains($r['body'], tr('grade.status.final')), 'student sees the grades as final');

// ======================================================================
section('Appeals and re-correction (previous score is kept)');
$e483 = (int) q("SELECT id FROM grade_entries WHERE superseded_by IS NULL AND course_id = (SELECT id FROM courses WHERE code = 'PHR483')");
$s1->get('/results');
$s1->post('/results/' . $e483 . '/appeal', ['reason' => 'short', 'method' => 'onsite']);
ok((int) q('SELECT COUNT(*) FROM appeals') === 0, 'appeal with a trivial reason is refused');
$s1->post('/results/' . $e483 . '/appeal', ['reason' => 'I believe question 4 was marked incorrectly.', 'method' => 'remote']);
ok((int) q('SELECT COUNT(*) FROM appeals') === 1, 'student filed an appeal');
ok(q('SELECT method FROM appeals') === 'onsite', 'remote method is ignored when the term does not allow it');
$s1->post('/results/' . $e483 . '/appeal', ['reason' => 'Second attempt at an appeal for same course.', 'method' => 'onsite']);
ok((int) q('SELECT COUNT(*) FROM appeals') === 1, 'only one appeal per course per term');
$other = (int) q("SELECT id FROM grade_entries WHERE superseded_by IS NULL AND course_id = (SELECT id FROM courses WHERE code = 'PHR482')");
$s3->get('/results');
ok($s3->post('/results/' . $other . '/appeal', ['reason' => 'This is not my grade, trying anyway.'])['status'] === 404, "a student cannot appeal someone else's grade");
$aid = (int) q('SELECT id FROM appeals LIMIT 1');
ok($c_aa1->post('/appeals/' . $aid . '/correct', ['outcome' => 'changed', 'score' => '55', 'note' => 'x done'])['status'] === 404, 'cannot re-correct before the college accepts the appeal');
$c_dean->get('/appeals');
ok($c_aa1->post('/appeals/' . $aid . '/decide', ['decision' => 'accept'])['status'] === 403, 'academic affairs cannot decide appeals');
$c_dean->post('/appeals/' . $aid . '/decide', ['decision' => 'accept', 'note' => '']);
ok(q('SELECT status FROM appeals WHERE id = ?', [$aid]) === 'accepted', 'dean accepted the appeal');
$c_aa1->get('/appeals');
$c_aa1->post('/appeals/' . $aid . '/correct', ['outcome' => 'changed', 'score' => '55', 'note' => 'Marking error found in Q4']);
ok(q('SELECT status FROM appeals WHERE id = ?', [$aid]) === 'corrected', 'academic affairs recorded the re-correction');
ok((int) q('SELECT COUNT(*) FROM grade_entries WHERE version = 2') === 1 && (float) q("SELECT score FROM grade_entries WHERE id = ?", [$e483]) === 40.0, 'new version created; the old 40 is untouched');
$r = $s1->get('/results');
ok(!str_contains($r['body'], '>55</strong>'), 'student does not see the new score before it is published');
$cb = (int) q("SELECT id FROM grade_batches WHERE kind = 'correction'");
ok($c_aa1->post('/grades/' . $cb . '/advance', ['action' => 'publish'])['status'] === 403, 'the person who recorded the correction cannot publish it');
$c_aa2->get('/grades/' . $cb);
$c_aa2->post('/grades/' . $cb . '/advance', ['action' => 'publish']);
$r = $s1->get('/results');
ok(str_contains($r['body'], '>55</strong>') && str_contains($r['body'], '<s>40</s>'), 'after publication the student sees 55 with the previous 40 struck through');
ok((int) q('SELECT superseded_by FROM grade_entries WHERE id = ?', [$e483]) > 0, 'old entry is marked superseded, not deleted');
$c_registrar->get('/grades/' . $cb);
$c_registrar->post('/grades/' . $cb . '/advance', ['action' => 'verify']);
$c_council = $clients['council'];
$c_council->get('/grades/' . $cb);
$c_council->post('/grades/' . $cb . '/advance', ['action' => 'approve']);
ok(q('SELECT status FROM appeals WHERE id = ?', [$aid]) === 'closed', 'final approval of the correction closes the appeal');

// ======================================================================
section('Excel export of approved grades');
$r = $c_dean->get('/reports/grades.xlsx?term=1');
ok($r['status'] === 200 && str_contains($r['head'], 'spreadsheetml.sheet'), 'dean downloads an .xlsx');
$f = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
file_put_contents($f, $r['body']);
$rows = Xlsx::read($f);
ok(count($rows) === 5 && $rows[1][0] === '260001', 'export round-trips through the Excel reader (header + 4 grades)');
$flat = json_encode($rows, JSON_UNESCAPED_UNICODE);
ok(str_contains($flat, '"55"') && !str_contains($flat, '"40"'), 'export contains the current approved score (55), not the superseded one');
$r = $c_dean->get('/reports/grades.xlsx?term=1&format=csv');
ok(str_starts_with($r['body'], "\xEF\xBB\xBF") && str_contains($r['body'], '260001'), 'CSV export has a BOM so Excel shows Arabic correctly');
$inj = Xlsx::build([['=HYPERLINK("http://evil","x")', '+1+1', 5]]);
file_put_contents($f, $inj);
$back = Xlsx::read($f);
ok(str_starts_with($back[0][0], "'=") && str_starts_with($back[0][1], "'+"), 'formula-injection strings are neutralised in exports');

// ======================================================================
section('Access control matrix');
$deny = [
    ['student', $s1, ['/grades', '/audit', '/admin/users', '/students', '/review/documents', '/approvals', '/appeals', '/reports', '/catalog/courses']],
    ['it_admin', $c_itadmin, ['/grades', '/results', '/documents', '/audit', '/review/documents', '/students', '/appeals', '/reports', '/registration']],
    ['admission', $clients['admission'], ['/grades', '/review/documents', '/audit', '/admin/users', '/approvals']],
    ['advisor', $c_advisor1, ['/grades', '/audit', '/admin/users', '/students', '/appeals']],
    ['academic_affairs', $c_aa1, ['/audit', '/admin/users', '/review/documents', '/approvals', '/students', '/catalog/courses']],
    ['registrar', $c_registrar, ['/admin/users', '/appeals', '/results']],
    ['dean', $c_dean, ['/admin/users', '/review/documents', '/approvals', '/students']],
];
foreach ($deny as [$role, $cl, $paths]) {
    $bad = [];
    foreach ($paths as $p) { if ($cl->get($p)['status'] !== 403) { $bad[] = $p; } }
    ok(!$bad, "$role is denied: " . implode(' ', $paths) . ($bad ? '  <-- NOT denied: ' . implode(' ', $bad) : ''));
}
$allow = [
    ['registrar', $c_registrar, ['/review/documents', '/approvals', '/grades', '/students', '/catalog/courses', '/catalog/terms', '/catalog/plans', '/reports', '/audit']],
    ['dean', $c_dean, ['/grades', '/appeals', '/catalog/courses', '/reports', '/audit']],
    ['aa', $c_aa1, ['/grades', '/appeals', '/reports', '/templates/grades']],
    ['it_admin', $c_itadmin, ['/admin/users', '/admin/health']],
    ['admission', $clients['admission'], ['/students', '/templates/students']],
    ['student', $s1, ['/', '/documents', '/registration', '/results']],
];
foreach ($allow as [$role, $cl, $paths]) {
    $bad = [];
    foreach ($paths as $p) { if ($cl->get($p)['status'] !== 200) { $bad[] = $p; } }
    ok(!$bad, "$role can open its pages" . ($bad ? '  <-- failing: ' . implode(' ', $bad) : ''));
}
$r = $c_aa1->get('/templates/grades');
ok($r['status'] === 200 && str_contains($r['head'], 'spreadsheetml'), 'grades template downloads as .xlsx');

section('Admission imports students from Excel');
$imp = sheetXlsx([['university_no', 'full_name', 'id_type', 'id_number', 'department_code', 'semester_no', 'advisor'], ['260010', 'طالب مستورد جديد', 'national', '19950000001', 'PHARM', '1', 'advisor1'], ['260011', 'طالبة مستوردة جديدة', 'passport', 'P9998887', 'PHARM', '2', '']]);
$c_adm = $clients['admission'];
$c_adm->get('/students');
$c_adm->post('/students/import', ['file' => new CURLFile($imp, 'application/octet-stream', 's.xlsx')]);
ok((int) q("SELECT COUNT(*) FROM students WHERE university_no IN ('260010','260011')") === 2, 'two admitted students imported');
$badImp = sheetCsv([['university_no', 'full_name', 'id_type', 'id_number', 'department_code', 'semester_no'], ['260012', 'طالب سليم الاسم', 'national', '19950000002', 'PHARM', '1'], ['260010', 'مكرر موجود مسبقاً', 'national', '19950000003', 'PHARM', '1']]);
$c_adm->post('/students/import', ['file' => new CURLFile($badImp, 'text/csv', 'b.csv')]);
ok((int) q("SELECT COUNT(*) FROM students WHERE university_no = '260012'") === 0, 'import with one bad row saves nothing');
ok(count(glob(ROOT . '/storage/imports/*')) <= 1, 'uploaded import files (with ID numbers) are deleted after processing');

section('IT admin: accounts only');
$c_itadmin->get('/admin/users');
$r = $c_itadmin->follow($c_itadmin->post('/admin/users/create', ['username' => 'newadvisor', 'full_name' => 'مشرف جديد', 'role' => 'advisor', 'department_id' => '1', 'email' => '']));
preg_match('/:\s*([A-Za-z0-9]{14})\s*\(/u', html_entity_decode($r['body']), $m);
ok(isset($m[1]), 'temporary password shown once after creating a user');
$nu = new Client($base);
$nu->get('/login');
$nu->post('/login', ['username' => 'newadvisor', 'password' => $m[1] ?? 'x']);
ok(str_ends_with($nu->get('/')['loc'], '/password'), 'new account must change its temporary password');
$r = $c_itadmin->post('/admin/users/' . (int) q("SELECT id FROM users WHERE username = 'itadmin'") . '/toggle');
ok((int) q("SELECT is_active FROM users WHERE username = 'itadmin'") === 1, 'IT admin cannot disable their own account');

// ======================================================================
section('Audit trail');
$r = $c_dean->get('/audit?verify=1');
ok(str_contains($r['body'], 'السجل سليم'), 'hash chain verifies as intact');
$entries = (int) q('SELECT COUNT(*) FROM audit_log');
ok($entries > 60, "audit log recorded $entries events");
$actions = array_column(db()->query('SELECT DISTINCT action FROM audit_log')->fetchAll(PDO::FETCH_ASSOC), 'action');
foreach (['auth.login', 'doc.upload', 'doc.approve', 'reg.submit', 'grades.upload', 'grades.publish', 'grades.approve', 'appeal.recorrected', 'access.denied', 'doc.view'] as $a) {
    ok(in_array($a, $actions, true), "audit has '$a'");
}
$orig = (string) q('SELECT payload FROM audit_log WHERE id = 5');
db()->exec("UPDATE audit_log SET payload = replace(payload, 'a', 'b') WHERE id = 5");
$r = $c_dean->get('/audit?verify=1');
ok(str_contains($r['body'], 'تلاعب'), 'editing a past audit row is detected');
$st = db()->prepare('UPDATE audit_log SET payload = ? WHERE id = 5');
$st->execute([$orig]);

section('Server health');
$log = ROOT . '/storage/logs/app.log';
ok(!is_file($log) || filesize($log) === 0, 'no unexpected server exceptions were logged' . (is_file($log) ? ': ' . substr((string) file_get_contents($log), 0, 300) : ''));
$sl = (string) @file_get_contents($tmp . '/server.log');
ok(!preg_match('/PHP (Warning|Notice|Fatal|Deprecated)/', $sl), 'no PHP warnings/notices in the server log' . (preg_match('/PHP (Warning|Notice|Fatal|Deprecated).*/', $sl, $mm) ? ': ' . $mm[0] : ''));

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
