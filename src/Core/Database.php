<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Shared PDO database connection manager.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        /** @var array{host:string,port:string,name:string,user:string,pass:string,charset:string} $db */
        $db = Config::get('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['name'],
            $db['charset']
        );

        self::$connection = new PDO($dsn, $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$connection;
    }

    public static function rollBackIfActive(): void
    {
        if (self::$connection instanceof PDO && self::$connection->inTransaction()) {
            self::$connection->rollBack();
        }
    }
}
