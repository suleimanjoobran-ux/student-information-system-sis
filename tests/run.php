<?php
declare(strict_types=1);
// Static checks: php tests/run.php   (PHP lint, i18n parity, every translation key used in code exists in both languages)
define('ROOT', dirname(__DIR__));
$fail = 0;
$check = static function (bool $ok, string $msg) use (&$fail): void {
    echo ($ok ? '  ok   ' : '  FAIL ') . $msg . "\n";
    if (!$ok) { $fail++; }
};

echo "PHP lint\n";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT, FilesystemIterator::SKIP_DOTS));
$bad = 0; $n = 0;
foreach ($it as $f) {
    if ($f->getExtension() === 'php' && !str_contains($f->getPathname(), '/storage/')) {
        $n++;
        exec('php -l ' . escapeshellarg($f->getPathname()) . ' 2>&1', $o, $rc);
        if ($rc !== 0) { $bad++; echo "    " . implode("\n", $o) . "\n"; }
        $o = [];
    }
}
$check($bad === 0, "$n PHP files have no syntax errors");

echo "i18n\n";
$ar = require ROOT . '/lang/ar.php';
$en = require ROOT . '/lang/en.php';
$check(array_keys($ar) === array_keys($en), 'ar.php and en.php have identical keys (' . count($ar) . ')');
$empty = array_filter($ar + $en, static fn ($v) => trim((string) $v) === '');
$check(!$empty, 'no empty translations');
// placeholders (:name) must match between languages
$mismatch = [];
foreach ($ar as $k => $v) {
    preg_match_all('/:[a-z]+/', $v, $a); preg_match_all('/:[a-z]+/', $en[$k] ?? '', $b);
    sort($a[0]); sort($b[0]);
    if ($a[0] !== $b[0]) { $mismatch[] = $k; }
}
$check(!$mismatch, 'placeholders match in both languages' . ($mismatch ? ': ' . implode(', ', $mismatch) : ''));

$used = [];
foreach (['src', 'views'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT . '/' . $dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() !== 'php') { continue; }
        $src = file_get_contents($f->getPathname());
        preg_match_all("/(?<![A-Za-z0-9_>:\\\\])(?:t|badge\\('[a-z_.]+', ?)\\(?'([a-z0-9_.]+)'/", $src, $m);
        preg_match_all("/\\bt\\('([a-z0-9_.]+)'/", $src, $m2);
        foreach ($m2[1] as $k) { $used[$k] = $f->getPathname(); }
        preg_match_all("/\\\$this->(?:abort|pick)\\(/", $src, $_);
        preg_match_all("/flash\\('(?:error|success)', t\\(\\\$[a-zA-Z>-]+/", $src, $_);
    }
}
$missing = [];
foreach ($used as $k => $file) {
    if (!str_ends_with($k, '.') && !str_ends_with($k, '_') && !isset($ar[$k])) { $missing[] = $k . ' (' . basename($file) . ')'; }
}
$check(!$missing, 'every static t() key exists' . ($missing ? ': ' . implode(', ', $missing) : ''));

// dynamic keys built at runtime
$dyn = [];
foreach (['student','admission','registrar','advisor','dept_head','academic_affairs','dean','council','it_admin'] as $r) { $dyn[] = "role.$r"; }
foreach (['uploaded','provisional','verified','final','rejected','cancelled'] as $s) { $dyn[] = "batch.status.$s"; }
foreach (['provisional','verified','final'] as $s) { $dyn[] = "grade.status.$s"; }
foreach (['submitted','accepted','rejected','corrected','closed','closed_unchanged'] as $s) { $dyn[] = "appeal.status.$s"; }
foreach (['draft','returned','submitted','advisor_ok','head_ok','approved'] as $s) { $dyn[] = "reg.status.$s"; $dyn[] = "state.$s"; }
foreach (['incomplete','pending','approved'] as $s) { $dyn[] = "docs_status.$s"; }
foreach (['pending','approved','rejected'] as $s) { $dyn[] = "doc.$s"; }
foreach (['publish','verify','approve','cancel'] as $s) { $dyn[] = "grades.act.$s"; $dyn[] = "grades.done.$s"; }
foreach (['upload','correction'] as $s) { $dyn[] = "grades.kind_$s"; }
foreach ([400,403,404,405,419,500] as $s) { $dyn[] = "err.$s"; }
foreach (['onsite','remote'] as $s) { $dyn[] = "results.$s"; }
foreach (['national','passport'] as $s) { $dyn[] = "students.id_$s"; }
$noDyn = array_filter($dyn, static fn ($k) => !isset($ar[$k]));
$check(!$noDyn, 'every dynamic key exists' . ($noDyn ? ': ' . implode(', ', $noDyn) : ''));

echo "Security hygiene\n";
$inline = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT . '/views', FilesystemIterator::SKIP_DOTS)) as $f) {
    $s = file_get_contents($f->getPathname());
    if (preg_match('/\sstyle="|<script(?![^>]*\bsrc=)|\son[a-z]+="|href="javascript:/i', $s)) { $inline++; echo "    inline style/script in " . $f->getPathname() . "\n"; }
}
$check($inline === 0, 'no inline styles/scripts in views (CSP safe)');
$check(str_contains((string) file_get_contents(ROOT . '/.gitignore'), '.env'), '.env is git-ignored');

echo $fail === 0 ? "\nALL STATIC CHECKS PASSED\n" : "\n$fail CHECK(S) FAILED\n";
exit($fail === 0 ? 0 : 1);
