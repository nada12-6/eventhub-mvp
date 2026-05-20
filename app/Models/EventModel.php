<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class EventModel
{
    public function __construct(private PDO $pdo) {}

    public function search(array $filters, int $page = 1, int $perPage = 6): array
    {
        // Strategie demandee: $conditions/$bindings permet d'activer n'importe quelle combinaison
        // de filtres sans concatener de valeurs utilisateur dans le SQL; seules des clauses fixes
        // sont assemblees, puis toutes les valeurs sont bindees.
        $conditions = [];
        $bindings = [];
        $having = [];

        if (($filters['keyword'] ?? '') !== '') {
            $conditions[] = '(e.title LIKE :keyword OR e.description LIKE :keyword)';
            $bindings[':keyword'] = '%' . $filters['keyword'] . '%';
        }
        if (($filters['category'] ?? '') !== '') {
            $conditions[] = 'e.category = :category';
            $bindings[':category'] = $filters['category'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $conditions[] = 'DATE(e.event_date) >= :date_from';
            $bindings[':date_from'] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $conditions[] = 'DATE(e.event_date) <= :date_to';
            $bindings[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['tab']) && $filters['tab'] === 'upcoming') {
            $conditions[] = 'e.event_date >= NOW()';
        }
        if (!empty($filters['tab']) && $filters['tab'] === 'full') {
            $having[] = 'available_places <= 0';
        }
        if (!empty($filters['has_places'])) {
            $having[] = 'available_places > 0';
        }

        $from = ' FROM events e LEFT JOIN registrations r ON r.event_id = e.id';
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $group = ' GROUP BY e.id';
        $havingSql = $having ? ' HAVING ' . implode(' AND ', $having) : '';

        $select = 'SELECT e.id, e.title, e.description, e.event_date, e.location, e.capacity,
                          e.category, e.organizer_email, e.alert_sent,
                          COUNT(r.id) AS registered_count,
                          (e.capacity - COUNT(r.id)) AS available_places,
                          ROUND(COUNT(r.id) / e.capacity * 100) AS fill_percentage';
        $sql = $select . $from . $where . $group . $havingSql . ' ORDER BY e.event_date ASC LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        foreach ($bindings as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, ($page - 1) * $perPage), PDO::PARAM_INT);
        $stmt->execute();

        $countSql = 'SELECT COUNT(*) AS total FROM (SELECT e.id, (e.capacity - COUNT(r.id)) AS available_places' . $from . $where . $group . $havingSql . ') x';
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($bindings as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();

        return ['events' => $stmt->fetchAll(), 'total' => (int)$countStmt->fetchColumn()];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT e.*, COUNT(r.id) AS registered_count,
            (e.capacity - COUNT(r.id)) AS available_places,
            ROUND(COUNT(r.id) / e.capacity * 100) AS fill_percentage
            FROM events e LEFT JOIN registrations r ON r.event_id = e.id
            WHERE e.id = :id GROUP BY e.id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO events
            (title, description, event_date, location, capacity, category, organizer_email, organizer_id, alert_sent, created_at)
            VALUES (:title, :description, :event_date, :location, :capacity, :category, :organizer_email, :organizer_id, 0, NOW())');
        $stmt->execute([
            ':title' => $data['title'],
            ':description' => $data['description'],
            ':event_date' => $data['date'],
            ':location' => $data['location'],
            ':capacity' => (int)$data['capacity'],
            ':category' => $data['category'],
            ':organizer_email' => $data['organizer_email'],
            ':organizer_id' => $data['organizer_id'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function markAlertSent(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function dashboardStats(): array
    {
        return [
            'summary' => $this->pdo->query('SELECT
                (SELECT COUNT(*) FROM events) AS total_events,
                (SELECT COUNT(*) FROM registrations) AS total_registered,
                (SELECT COUNT(*) FROM registrations WHERE registered_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)) AS new_last_24h,
                COALESCE(ROUND(AVG(fill_pct)), 0) AS avg_fill_pct,
                (SELECT COUNT(*) FROM events WHERE alert_sent = 1) AS alert_count
                FROM (SELECT ROUND(COUNT(r.id) / e.capacity * 100) AS fill_pct
                      FROM events e LEFT JOIN registrations r ON r.event_id = e.id GROUP BY e.id) t')->fetch(),
            'top3' => $this->pdo->query('SELECT e.id, e.title, e.capacity, COUNT(r.id) registered_count,
                ROUND(COUNT(r.id) / e.capacity * 100) fill_percentage
                FROM events e LEFT JOIN registrations r ON r.event_id = e.id
                GROUP BY e.id ORDER BY fill_percentage DESC, registered_count DESC LIMIT 3')->fetchAll(),
            'per_event' => $this->pdo->query('SELECT e.id, e.title, e.capacity, e.alert_sent, COUNT(r.id) registered_count,
                (e.capacity - COUNT(r.id)) available_places, ROUND(COUNT(r.id) / e.capacity * 100) fill_percentage
                FROM events e LEFT JOIN registrations r ON r.event_id = e.id GROUP BY e.id ORDER BY e.event_date')->fetchAll(),
            'registrations_by_day' => $this->pdo->query('SELECT DATE(registered_at) day, COUNT(*) total
                FROM registrations WHERE registered_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                GROUP BY DATE(registered_at) ORDER BY day')->fetchAll(),
        ];
    }
}

