<?php
declare(strict_types=1);

namespace Core;

use PDO;

final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getInstance(): PDO
    {
        if (!self::$instance) {
            require_once dirname(__DIR__) . '/config/db.php';
            self::$instance = \getDB();
        }
        return self::$instance;
    }
}

