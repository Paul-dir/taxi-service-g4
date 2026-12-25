<?php
declare(strict_types=1);

/**
 * Simple Plain-PHP Class Autoloader (No Composer, No Framework)
 * Maps App\Core\*, App\Models\*, App\Controllers\*, App\Consumers\* -> src/<subdir>/<Class>.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    if (count($parts) < 2) {
        return;
    }

    $layer = strtolower(array_shift($parts));
    $path = __DIR__ . '/' . $layer . '/' . implode('/', $parts) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});
