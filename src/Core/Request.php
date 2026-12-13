<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Encapsulates incoming HTTP request metadata, query parameters, and JSON/form payloads.
 */
final class Request
{
    /** @var array<string, mixed>|null */
    private ?array $parsedBody = null;

    public function method(): string
    {
        return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public function ensureMethod(string $expected): void
    {
        if ($this->method() !== strtoupper($expected)) {
            http_response_code(405);
            throw new RuntimeException('Méthode non autorisée.');
        }
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function input(): array
    {
        if ($this->parsedBody !== null) {
            return $this->parsedBody;
        }

        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->parsedBody = $decoded;
                return $this->parsedBody;
            }
        }

        $this->parsedBody = $_POST ?: [];
        return $this->parsedBody;
    }

    public function clientIp(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return is_string($ip) && $ip !== '' ? $ip : null;
    }
}
