<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: config/env.php
 */

/**
 * Group 4 — Taxi Service Management System
 * Environment & Application Configuration (Plain PHP, No Framework)
 * Override values via system environment variables or a local config/env.local.php file.
 */

$localOverrides = [];
$localFile = __DIR__ . '/env.local.php';
if (is_file($localFile)) {
    $loaded = require $localFile;
    if (is_array($loaded)) {
        $localOverrides = $loaded;
    }
}

$env = static function (string $key, mixed $default) use ($localOverrides): mixed {
    if (array_key_exists($key, $localOverrides)) {
        return $localOverrides[$key];
    }
    $val = getenv($key);
    return ($val !== false && $val !== '') ? $val : $default;
};

return [
    'app_name'        => 'Group 4 - Taxi Service Management',
    'provider_code'   => 'G4',
    'api_version'     => '1.0.0',
    'timezone'        => 'Africa/Addis_Ababa',
    'currency'        => 'ETB',
    'debug'           => filter_var($env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN),

    // Base URL used in docs/discovery responses (auto-detected if left empty)
    'base_url'        => (string) $env('APP_BASE_URL', ''),

    // MySQL Database Configuration
    'db' => [
        'host'    => (string) $env('DB_HOST', '127.0.0.1'),
        'port'    => (int) $env('DB_PORT', 3306),
        'name'    => (string) $env('DB_NAME', 'taxi_service_db'),
        'user'    => (string) $env('DB_USER', 'root'),
        'pass'    => (string) $env('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],

    // Token & Security settings
    'auth' => [
        'token_ttl_hours' => 24,
        'secret_key'      => (string) $env('APP_SECRET', 'g4-taxi-change-this-secret-in-production-2026'),
    ],

    // CORS configuration for cross-group browser consumption
    'cors' => [
        'allowed_origin'  => (string) $env('CORS_ORIGIN', '*'),
        'allowed_methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
        'allowed_headers' => 'Content-Type, Authorization, X-API-Key, X-Consumer-Group, Accept',
    ],

    // Outbound HTTP timeouts for consuming peer group services (seconds)
    'http' => [
        'connect_timeout' => 3,
        'timeout'         => 5,
    ],
];
