<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use PDO;

/**
 * Base controller providing shared request, database, and JSON response helpers.
 */
abstract class BaseController
{
    protected Request $request;
    protected PDO $db;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->db = Database::connection();
    }

    /**
     * @return array<string, mixed>
     */
    protected function input(): array
    {
        return $this->request->input();
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function ok(array $payload = [], int $status = 200): never
    {
        Response::json(array_merge(['ok' => true], $payload), $status);
    }
}
