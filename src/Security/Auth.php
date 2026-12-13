<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Database;
use RuntimeException;

/**
 * Session lifecycle, authenticated user lookup, and role-based access enforcement.
 */
final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('ENSAJCLUBSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        self::startSession();

        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT id, role, full_name, email, student_code, faculty, study_year, phone, account_status, avatar_path
             FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['account_status'] === 'suspended') {
            self::logout();
            return null;
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            http_response_code(401);
            throw new RuntimeException('Connecte-toi pour continuer.');
        }

        return $user;
    }

    /**
     * @param array<int, string> $roles
     * @return array<string, mixed>
     */
    public static function requireRole(array $roles): array
    {
        $user = self::requireUser();
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            throw new RuntimeException('Tu ne disposes pas des droits nécessaires.');
        }

        return $user;
    }

    public static function login(int $userId): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        Csrf::regenerate();
    }

    public static function logout(): void
    {
        self::startSession();
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        Csrf::regenerate();
    }
}
