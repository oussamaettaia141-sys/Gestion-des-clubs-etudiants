<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use RuntimeException;

/**
 * Shared club lookup helper for authenticated club accounts.
 */
final class ClubService
{
    /**
     * @return array<string, mixed>
     */
    public static function requireClubForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM clubs WHERE account_user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $club = $stmt->fetch();

        if (!$club) {
            http_response_code(404);
            throw new RuntimeException('Compte Club non associé à un club.');
        }

        return $club;
    }
}
