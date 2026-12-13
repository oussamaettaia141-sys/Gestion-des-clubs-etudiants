<?php
declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/**
 * Generates, rotates, and validates synchronizer CSRF tokens stored in the PHP session.
 */
final class Csrf
{
    public static function token(): string
    {
        Auth::startSession();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['csrf_token'];
    }

    public static function regenerate(): void
    {
        Auth::startSession();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function verify(): void
    {
        $expected = self::token();
        $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!is_string($provided) || !hash_equals($expected, $provided)) {
            http_response_code(403);
            throw new RuntimeException('Session expirée. Actualise la page et réessaie.');
        }
    }
}
