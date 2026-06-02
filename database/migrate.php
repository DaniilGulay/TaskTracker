<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Config\Database;

$pdo = Database::createConnection();

$schema = file_get_contents(__DIR__ . '/schema.sql');
$pdo->exec($schema);

$count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count === 0) {
    $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
    echo "Database migrated and seeded.\n";
} else {
    echo "Database migrated (users already exist, seed skipped).\n";
}
