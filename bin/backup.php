<?php
declare(strict_types=1);
// Usage: php bin/backup.php  — copies the SQLite database + uploaded files into storage/backups/<timestamp>/ (cron-friendly).
require __DIR__ . '/../src/bootstrap.php';

if (App\Core\DB::driver() !== 'sqlite') {
    fwrite(STDERR, "For MySQL use mysqldump; this script handles SQLite only.\n");
    exit(1);
}
$dest = ROOT . '/storage/backups/' . date('Ymd-His');
mkdir($dest, 0750, true);
$path = App\Core\Env::get('DB_PATH', 'storage/database.sqlite');
$path = $path[0] === '/' ? $path : ROOT . '/' . $path;
// VACUUM INTO produces a consistent snapshot even while the app is running.
App\Core\DB::pdo()->exec("VACUUM INTO '" . str_replace("'", "''", $dest . '/database.sqlite') . "'");
foreach (['uploads', 'grade_files', 'plans'] as $d) {
    $src = ROOT . '/storage/' . $d;
    mkdir($dest . '/' . $d, 0750, true);
    foreach (glob($src . '/*') ?: [] as $f) {
        if (is_file($f)) { copy($f, $dest . '/' . $d . '/' . basename($f)); }
    }
}
echo "Backup written to $dest\n";
