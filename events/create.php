<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Methode non autorisee.']);
    exit;
}

$data = json_decode(file_get_contents('php://input') ?: '[]', true) ?: $_POST;
$required = ['title', 'description', 'date', 'location', 'capacity', 'category', 'organizer_email'];
foreach ($required as $field) {
    if (trim((string)($data[$field] ?? '')) === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => "Champ obligatoire manquant: $field"]);
        exit;
    }
}

try {
    $id = createEvent(getDB(), $data);
    echo json_encode(['success' => true, 'event_id' => $id, 'message' => 'Evenement cree avec succes.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function createEvent(PDO $pdo, array $data): int
{
    // BUG corrige 1: l'ancienne version concatenait les valeurs dans le SQL, ce qui permettait
    // une injection SQL; ici les placeholders nommes gardent les donnees separees du code SQL.
    $sql = 'INSERT INTO events (title, description, event_date, location, capacity, category, organizer_email, organizer_id, alert_sent, created_at)
            VALUES (:title, :description, :event_date, :location, :capacity, :category, :organizer_email, :organizer_id, 0, NOW())';

    // BUG corrige 2: query() execute une chaine complete; prepare()/execute() force les requetes
    // preparees PDO et protege chaque valeur bindee avec son type.
    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute([
        ':title' => trim((string)$data['title']),
        ':description' => trim((string)$data['description']),
        ':event_date' => (string)$data['date'],
        ':location' => trim((string)$data['location']),
        ':capacity' => (int)$data['capacity'],
        ':category' => trim((string)$data['category']),
        ':organizer_email' => trim((string)$data['organizer_email']),
        ':organizer_id' => $data['organizer_id'] ?? null,
    ]);

    // BUG corrige 3: l'ancienne fonction retournait toujours true; maintenant on detecte l'echec
    // et on retourne l'ID reel insere, preuve que l'insertion a reussi.
    if (!$ok) {
        throw new RuntimeException("L'insertion a echoue.");
    }
    return (int)$pdo->lastInsertId();
}

