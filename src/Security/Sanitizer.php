<?php
declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/**
 * Input normalization and domain validation helpers.
 */
final class Sanitizer
{
    public static function cleanString(mixed $value, int $max = 5000): string
    {
        $trimmed = trim((string)($value ?? ''));
        return mb_substr($trimmed, 0, $max);
    }

    public static function validatePassword(string $password, bool $requireComplexity = true, string $label = 'Le mot de passe'): void
    {
        if (strlen($password) < 8) {
            throw new RuntimeException("{$label} doit contenir au moins 8 caractères.");
        }

        if ($requireComplexity && (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))) {
            throw new RuntimeException("{$label} doit contenir au moins 8 caractères, une lettre et un chiffre.");
        }
    }

    /**
     * @param array<int, string> $allowed
     */
    public static function whitelist(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    public static function slugify(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $base = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $ascii), '-'));
        $prefix = $base !== '' ? $base : 'club';

        return $prefix . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}
