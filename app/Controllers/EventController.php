<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\RegistrationModel;
use Core\Controller;
use Mail\AlertMailer;
use Mail\SendConfirmation;
use Throwable;

final class EventController extends Controller
{
    public function index(): void
    {
        $this->view('events/index', ['title' => 'EventHub Pro']);
    }

    public function dashboard(): void
    {
        $_SESSION['user_role'] ??= 'organizer';
        if (($_SESSION['user_role'] ?? '') !== 'organizer') {
            http_response_code(403);
            echo 'Acces reserve aux organisateurs.';
            return;
        }
        $this->view('dashboard/index', ['title' => 'Dashboard']);
    }

    public function demoLogin(): void
    {
        $_SESSION['user_role'] = 'organizer';
        $_SESSION['user_name'] = 'Organisateur demo';
        $this->json(['success' => true, 'redirect' => $this->baseUrl() . '/dashboard']);
    }

    public function createForm(): void
    {
        $this->view('events/create', ['title' => 'Creer un evenement']);
    }

    public function create(): void
    {
        $isJson = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
        $data = $isJson ? (json_decode(file_get_contents('php://input') ?: '[]', true) ?: []) : $_POST;
        $required = ['title', 'description', 'date', 'location', 'capacity', 'category', 'organizer_email'];
        foreach ($required as $field) {
            if (trim((string)($data[$field] ?? '')) === '') {
                $this->json(['success' => false, 'error' => "Champ obligatoire manquant: $field"], 422);
            }
        }
        if (!filter_var($data['organizer_email'], FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'error' => 'Email organisateur invalide.'], 422);
        }
        if ((int)$data['capacity'] < 1) {
            $this->json(['success' => false, 'error' => 'La capacite doit etre positive.'], 422);
        }

        try {
            $id = (new EventModel($this->pdo))->create($data);
            if (!$isJson) {
                header('Location: ' . $this->baseUrl() . '/');
                return;
            }
            $this->json(['success' => true, 'event_id' => $id, 'message' => 'Evenement cree avec succes.']);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function register(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '[]', true) ?: $_POST;
        $eventId = (int)($data['event_id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));

        if ($eventId < 1 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'error' => 'Donnees inscription invalides.'], 422);
        }

        $events = new EventModel($this->pdo);
        $registrations = new RegistrationModel($this->pdo);
        $event = $events->findById($eventId);
        if (!$event) {
            $this->json(['success' => false, 'error' => 'Evenement introuvable.'], 404);
        }
        if ((int)$event['available_places'] <= 0) {
            $this->json(['success' => false, 'error' => 'Evenement complet.'], 409);
        }
        if ($registrations->existsByEmailAndEvent($eventId, $email)) {
            $this->json(['success' => false, 'error' => 'Email deja inscrit a cet evenement.'], 409);
        }

        $token = bin2hex(random_bytes(32));
        $registrationId = $registrations->insert($eventId, $name, $email, $token);
        $mailSent = SendConfirmation::send($this->pdo, $event, $name, $email, $token, $registrationId);
        $updated = $events->findById($eventId);
        $capacityPct = (int)$updated['fill_percentage'];
        $alertSent = false;
        if ($capacityPct >= 80) {
            $alertSent = AlertMailer::sendCapacityAlert($this->pdo, $updated);
        }

        $this->json([
            'success' => true,
            'registration_id' => $registrationId,
            'token' => $token,
            'capacity_pct' => $capacityPct,
            'registered' => (int)$updated['registered_count'],
            'capacity' => (int)$updated['capacity'],
            'is_full' => (int)$updated['available_places'] <= 0,
            'alert_sent' => $alertSent,
            'mail_sent' => $mailSent,
        ]);
    }

    public function unsubscribe(): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $registrations = new RegistrationModel($this->pdo);
        $row = $token ? $registrations->findByToken($token) : null;
        $ok = $row ? $registrations->deleteByToken($token) : false;
        $this->view('events/unsubscribe', ['ok' => $ok, 'registration' => $row]);
    }

    private function baseUrl(): string
    {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        return $base === '/' ? '' : $base;
    }
}
