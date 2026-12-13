<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight zero-dependency PSR-4 autoloader for the App\ namespace.
 */
final class Autoloader
{
    public static function register(string $baseDir): void
    {
        $prefix = 'App\\';
        $normalizedBase = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        spl_autoload_register(static function (string $class) use ($prefix, $normalizedBase): void {
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = $normalizedBase . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
