<?php

declare(strict_types=1);

/**
 * CLI installer for the HMS database.
 *
 * Usage:
 *   php bin/install.php          # create schema + seed demo data
 *   php bin/install.php --fresh  # drop & recreate everything (same as default)
 *
 * Reads credentials from the project .env file.
 */

require_once __DIR__ . '/../config/config.php';

if (PHP_SAPI !== 'cli') {
    exit("This installer must be run from the command line.\n");
}

fwrite(STDOUT, "→ Connecting to MySQL ({$_ENV['DB_HOST']}:{$_ENV['DB_PORT']}, db={$_ENV['DB_NAME']})...\n");

try {
    $pdo = Database::pdo();
} catch (Throwable $e) {
    exit('✗ Connection failed: ' . $e->getMessage() . "\n");
}

function run_sql_file(PDO $pdo, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Cannot read {$file}");
    }
    $pdo->exec($sql);
    fwrite(STDOUT, '  ✓ applied ' . basename($file) . "\n");
}

try {
    run_sql_file($pdo, BASE_PATH . '/sql/schema.sql');
    run_sql_file($pdo, BASE_PATH . '/sql/seed.sql');
} catch (Throwable $e) {
    exit('✗ Install failed: ' . $e->getMessage() . "\n");
}

$users = (int) Database::scalar('SELECT COUNT(*) FROM users');
fwrite(STDOUT, "\n✓ Installation complete. {$users} demo users created.\n");
fwrite(STDOUT, "  Login with  admin@hms.test  /  Passw0rd!\n");
