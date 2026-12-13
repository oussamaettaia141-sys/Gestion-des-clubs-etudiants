<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Manages in-app notifications for individual users and AEI administrators.
 */
final class NotificationService
{
    public static function notifyUser(
        int $userId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null
    ): void {
        $stmt = Database::connection()->prepare(
            'INSERT INTO notifications (user_id, title, message, type, target_url) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $message, $type, $link]);
    }

    public static function notifyAdmins(
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null
    ): void {
        $adminIds = Database::connection()
            ->query("SELECT id FROM users WHERE role = 'admin'")
            ->fetchAll(PDO::FETCH_COLUMN);

        foreach ($adminIds as $adminId) {
            self::notifyUser((int)$adminId, $title, $message, $type, $link);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId, int $limit = 100): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0'
        );
        $stmt->execute([$userId]);

        return (int)$stmt->fetchColumn();
    }

    public static function markRead(int $userId, ?int $notificationId = null, bool $all = false): void
    {
        $db = Database::connection();
        if ($all) {
            $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
            return;
        }

        $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
            ->execute([(int)$notificationId, $userId]);
    }
}
