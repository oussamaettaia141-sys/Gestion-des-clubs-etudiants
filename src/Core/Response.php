<?php
declare(strict_types=1);

namespace App\Core;

use PDOException;
use Throwable;

/**
 * Standardized JSON HTTP response and exception serializer.
 */
final class Response
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function fromException(Throwable $e): never
    {
        Database::rollBackIfActive();

        $status = http_response_code();
        if (!is_int($status) || $status < 400) {
            $status = $e instanceof PDOException ? 500 : 400;
        }

        $message = $e instanceof PDOException
            ? 'Une erreur de base de données est survenue. Vérifie la configuration et les contraintes.'
            : $e->getMessage();

        if ($e instanceof PDOException && Config::get('app.env', 'local') === 'local') {
            $message .= ' (Détail local : ' . $e->getMessage() . ')';
        }

        self::json(['ok' => false, 'message' => $message], $status);
    }
}
