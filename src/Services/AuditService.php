<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use Throwable;

/**
 * Records significant administrative, authentication, and workflow events in audit_logs.
 */
final class AuditService
{
    /**
     * @param array<string, mixed> $details
     */
    public static function record(?int $actorId, string $action, string $entityType, ?int $entityId = null, array $details = []): void
    {
        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO audit_logs (actor_user_id, action_key, entity_type, entity_id, details_json, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $actorId,
                $action,
                $entityType,
                $entityId,
                json_encode($details, JSON_UNESCAPED_UNICODE),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable) {
            // Audit logging must never interrupt the primary business action.
        }
    }
}
