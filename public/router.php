<?php
declare(strict_types=1);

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
