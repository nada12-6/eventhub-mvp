<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$params = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (json_decode(file_get_contents('php://input') ?: '[]', true) ?: [])
    : $_GET;

try {
    $result = searchEvents(
        getDB(),
        trim((string)($params['keyword'] ?? '')),
        trim((string)($params['category'] ?? '')),
        trim((string)($params['date_from'] ?? '')),
        trim((string)($params['date_to'] ?? '')),
        !empty($params['has_places']),
        max(1, (int)($params['page'] ?? 1)),
        6,
        trim((string)($params['tab'] ?? 'all'))
    );
    echo json_encode(['success' => true, 'data' => $result['events'], 'meta' => ['total' => $result['total']]]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function searchEvents(PDO $pdo, string $keyword = '', string $category = '', string $dateFrom = '', string $dateTo = '', bool $hasPlaces = false, int $page = 1, int $perPage = 6, string $tab = 'all'): array
{
    // Les tableaux $conditions/$bindings permettent d'assembler uniquement des fragments SQL fixes
    // tout en bindant les valeurs utilisateur. Les filtres restent combinables librement, sans
    // concatener directement keyword/category/dates dans la requete.
    $conditions = [];
    $bindings = [];
    $having = [];
    if ($keyword !== '') { $conditions[] = '(e.title LIKE :keyword OR e.description LIKE :keyword)'; $bindings[':keyword'] = '%' . $keyword . '%'; }
    if ($category !== '') { $conditions[] = 'e.category = :category'; $bindings[':category'] = $category; }
    if ($dateFrom !== '') { $conditions[] = 'DATE(e.event_date) >= :date_from'; $bindings[':date_from'] = $dateFrom; }
    if ($dateTo !== '') { $conditions[] = 'DATE(e.event_date) <= :date_to'; $bindings[':date_to'] = $dateTo; }
    if ($tab === 'upcoming') { $conditions[] = 'e.event_date >= NOW()'; }
    if ($tab === 'full') { $having[] = 'available_places <= 0'; }
    if ($hasPlaces) { $having[] = 'available_places > 0'; }
    $from = ' FROM events e LEFT JOIN registrations r ON r.event_id = e.id';
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $group = ' GROUP BY e.id';
    $havingSql = $having ? ' HAVING ' . implode(' AND ', $having) : '';
    $select = 'SELECT e.id,e.title,e.description,e.event_date,e.location,e.capacity,e.category,e.organizer_email,
        COUNT(r.id) registered_count,(e.capacity-COUNT(r.id)) available_places,ROUND(COUNT(r.id)/e.capacity*100) fill_percentage';
    $stmt = $pdo->prepare($select . $from . $where . $group . $havingSql . ' ORDER BY e.event_date ASC LIMIT :limit OFFSET :offset');
    foreach ($bindings as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $count = $pdo->prepare('SELECT COUNT(*) FROM (SELECT e.id,(e.capacity-COUNT(r.id)) available_places' . $from . $where . $group . $havingSql . ') x');
    foreach ($bindings as $k => $v) { $count->bindValue($k, $v); }
    $count->execute();
    return ['events' => $stmt->fetchAll(), 'total' => (int)$count->fetchColumn()];
}

