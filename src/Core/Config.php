<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Cached dot-notation configuration repository.
 */
final class Config
{
    /** @var array<string, mixed>|null */
    private static ?array $items = null;

    public static function load(string $filePath): void
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('Configuration file not found.');
        }

        $loaded = require $filePath;
        if (!is_array($loaded)) {
            throw new RuntimeException('Configuration file must return an array.');
        }

        self::$items = $loaded;
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if (self::$items === null) {
            self::load(dirname(__DIR__, 2) . '/config/app.php');
        }

        if ($key === null || $key === '') {
            return self::$items;
        }

        $current = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}
