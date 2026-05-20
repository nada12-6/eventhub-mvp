<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class RegistrationModel
{
    public function __construct(private PDO $pdo) {}

    public function insert(int $eventId, string $name, string $email, string $token): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO registrations (event_id, name, email, token, registered_at)
            VALUES (:event_id, :name, :email, :token, NOW())');
        $stmt->execute([':event_id' => $eventId, ':name' => $name, ':email' => $email, ':token' => $token]);
        return (int)$this->pdo->lastInsertId();
    }

    public function existsByEmailAndEvent(int $eventId, string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM registrations WHERE event_id = :event_id AND email = :email');
        $stmt->execute([':event_id' => $eventId, ':email' => $email]);
        return (bool)$stmt->fetchColumn();
    }

    public function findByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare('SELECT r.*, e.title FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.token = :token');
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: null;
    }

    public function deleteByToken(string $token): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM registrations WHERE token = :token');
        $stmt->execute([':token' => $token]);
        return $stmt->rowCount() > 0;
    }

    public function getStatsByDay(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT DATE(registered_at) day, COUNT(*) total
            FROM registrations WHERE event_id = :event_id AND registered_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY DATE(registered_at) ORDER BY day');
        $stmt->execute([':event_id' => $eventId]);
        return $stmt->fetchAll();
    }

    public function listForEvent(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM registrations WHERE event_id = :event_id ORDER BY name ASC');
        $stmt->execute([':event_id' => $eventId]);
        return $stmt->fetchAll();
    }
}

