<?php
declare(strict_types=1);

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'nadaflilis603@gmail.com');
define('SMTP_PASS', '');
define('SMTP_FROM_NAME', 'EventHub Pro - ENSA Marrakech');
define('SMTP_ENCRYPTION', 'tls');
define('TEST_RECIPIENT', 'walid.bouarifi@gmail.com');

require_once __DIR__ . '/../vendor/autoload.php';

function createMailer(): ?object
{
    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return null;
    }
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = SMTP_ENCRYPTION;
    $mail->Port = SMTP_PORT;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
    $mail->isHTML(true);
    return $mail;
}

function logMailError(PDO $pdo, string $type, string $to, string $error, ?int $eventId = null): void
{
    $stmt = $pdo->prepare('INSERT INTO mail_logs (type, recipient, event_id, error_message, created_at)
        VALUES (:type, :recipient, :event_id, :error, NOW())');
    $stmt->execute([
        ':type' => $type,
        ':recipient' => $to,
        ':event_id' => $eventId,
        ':error' => $error,
    ]);
}
