<?php
declare(strict_types=1);

namespace Mail;

use PDO;
use Throwable;

final class SendConfirmation
{
    public static function send(PDO $pdo, array $event, string $name, string $email, string $token, int $registrationId = 0): bool
    {
        require_once dirname(__DIR__) . '/config/mailer.php';
        require_once dirname(__DIR__) . '/pdf/ticket.php';

        $ticketLink = self::baseUrl() . '/pdf/ticket/' . $registrationId . '?token=' . urlencode($token);
        $unsubscribeLink = self::baseUrl() . '/events/unsubscribe?token=' . urlencode($token);
        $html = file_get_contents(dirname(__DIR__) . '/mail/templates/confirmation.html');
        $html = str_replace(
            ['{{PARTICIPANT_NAME}}', '{{EVENT_TITLE}}', '{{EVENT_DATE}}', '{{EVENT_LOCATION}}', '{{TICKET_LINK}}', '{{UNSUBSCRIBE_LINK}}', '{{YEAR}}'],
            [$name, $event['title'], $event['event_date'], $event['location'], $ticketLink, $unsubscribeLink, date('Y')],
            $html
        );

        try {
            $mail = \createMailer();
            if (!$mail) {
                \logMailError($pdo, 'confirmation', TEST_RECIPIENT, 'PHPMailer absent ou lib/ non fourni.', (int)$event['id']);
                return false;
            }
            $ticketPdf = sys_get_temp_dir() . '/eventhub_ticket_' . $registrationId . '_' . bin2hex(random_bytes(4)) . '.pdf';
            generateTicketPDF($pdo, $registrationId, $token, 'F', $ticketPdf);
            $mail->addAddress(TEST_RECIPIENT, $name);
            $mail->Subject = 'Confirmation - ' . $event['title'];
            $mail->Body = $html;
            $mail->AltBody = "Confirmation d'inscription: {$event['title']}";
            if (is_file($ticketPdf)) {
                $mail->addAttachment($ticketPdf, 'ticket_eventhub_' . $registrationId . '.pdf');
            }
            $ok = $mail->send();
            if (isset($ticketPdf) && is_file($ticketPdf)) {
                @unlink($ticketPdf);
            }
            return $ok;
        } catch (Throwable $e) {
            if (isset($ticketPdf) && is_file($ticketPdf)) {
                @unlink($ticketPdf);
            }
            \logMailError($pdo, 'confirmation', TEST_RECIPIENT, $e->getMessage(), (int)$event['id']);
            return false;
        }
    }

    private static function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }
}
