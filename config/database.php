<?php
declare(strict_types=1);

/**
 * Group 4 — Taxi Service Management System
 * Database configuration helper returning PDO DSN & options.
 */

$config = require __DIR__ . '/env.php';
$db = $config['db'];

return [
    'dsn' => sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset']
    ),
    'user'    => $db['user'],
    'pass'    => $db['pass'],
    'options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
