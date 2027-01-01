<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: public/router.php
 */

/**
 * Router script for PHP's built-in development server:
 *   php -S 127.0.0.1:8080 -t public public/router.php
 */

$uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$docRoot = __DIR__;
$filePath = realpath($docRoot . $uri);

// Serve existing static assets / PHP pages directly
if ($uri !== '/' && $filePath !== false && str_starts_with($filePath, $docRoot) && is_file($filePath)) {
    return false;
}

// Route /soap and /soap/* to SOAP/WSDL server
if ($uri === '/soap' || $uri === '/soap/') {
    require $docRoot . '/soap/server.php';
    return true;
}

// Route /api/v1/* and /api/* to REST API front controller
if (str_starts_with($uri, '/api')) {
    require $docRoot . '/api/index.php';
    return true;
}

// Friendly trailing-slash directory indexes
foreach (['/provider', '/tourist', '/docs'] as $dir) {
    if ($uri === $dir || $uri === $dir . '/') {
        $idx = $docRoot . $dir . '/index.php';
        $html = $docRoot . $dir . '/index.html';
        if (is_file($idx)) {
            require $idx;
            return true;
        }
        if (is_file($html)) {
            header('Content-Type: text/html; charset=UTF-8');
            readfile($html);
            return true;
        }
    }
}

require $docRoot . '/index.php';
return true;
