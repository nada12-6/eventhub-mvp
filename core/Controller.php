<?php
declare(strict_types=1);

namespace Core;

use PDO;

abstract class Controller
{
    protected PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    protected function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function view(string $path, array $vars = []): void
    {
        extract($vars);
        require dirname(__DIR__) . '/app/Views/' . $path . '.php';
    }
}

