<?php

declare(strict_types=1);

namespace Routina\Core;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $path = dirname(__DIR__, 2) . '/storage/routina_ai.sqlite';
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        self::$connection = new PDO('sqlite:' . $path);
        self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$connection->exec(
            'CREATE TABLE IF NOT EXISTS tasks (' .
            'id INTEGER PRIMARY KEY AUTOINCREMENT,' .
            'household_id TEXT NOT NULL,' .
            'title TEXT NOT NULL,' .
            'due_at TEXT NULL,' .
            'completed_at TEXT NULL,' .
            'created_at TEXT NOT NULL)'
        );

        return self::$connection;
    }
}
