<?php
declare(strict_types=1);
// Usage: php bin/migrate.php   — creates / updates the database tables (safe to re-run).
require __DIR__ . '/../src/bootstrap.php';
App\Core\DB::migrate();
echo "Database ready (" . App\Core\DB::driver() . ").\n";
