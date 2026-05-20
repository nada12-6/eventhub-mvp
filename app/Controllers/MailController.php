<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Mail\AlertMailer;
use Mail\SendConfirmation;

final class MailController extends Controller
{
    public function sendConfirmation(array $event, string $name, string $email, string $token, int $registrationId): bool
    {
        return SendConfirmation::send($this->pdo, $event, $name, $email, $token, $registrationId);
    }

    public function sendCapacityAlert(array $event): bool
    {
        return AlertMailer::sendCapacityAlert($this->pdo, $event);
    }
}

