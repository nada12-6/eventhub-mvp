<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\EventModel;
use Core\Controller;
use Throwable;

final class ApiController extends Controller
{
    public function events(): void
    {
        $body = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
        $filters = [
            'keyword' => trim((string)($body['keyword'] ?? '')),
            'category' => trim((string)($body['category'] ?? '')),
            'date_from' => trim((string)($body['date_from'] ?? '')),
            'date_to' => trim((string)($body['date_to'] ?? '')),
            'has_places' => !empty($body['has_places']),
            'tab' => trim((string)($body['tab'] ?? 'all')),
        ];
        $page = max(1, (int)($body['page'] ?? 1));
        $result = (new EventModel($this->pdo))->search($filters, $page, 6);
        $this->json(['success' => true, 'data' => $result['events'], 'meta' => [
            'total' => $result['total'],
            'page' => $page,
            'per_page' => 6,
            'pages' => (int)ceil($result['total'] / 6),
        ]]);
    }

    public function stats(): void
    {
        try {
            $stats = (new EventModel($this->pdo))->dashboardStats();
            $this->json(['success' => true] + $stats);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
}

