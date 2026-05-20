<?php
declare(strict_types=1);

namespace Mail;

use PDO;
use Throwable;

final class AlertMailer
{
    public static function sendCapacityAlert(PDO $pdo, array $event): bool
    {
        require_once dirname(__DIR__) . '/config/mailer.php';
        require_once dirname(__DIR__) . '/pdf/report.php';

        // Anti-doublon choisi: la colonne events.alert_sent est transactionnelle et reste dans la BD,
        // contrairement a un fichier lock fragile; elle est aussi plus simple qu'une table mail_logs
        // pour repondre a une question binaire: l'alerte 80% de cet evenement est-elle deja partie ?
        if ((int)($event['alert_sent'] ?? 0) === 1) {
            return false;
        }

        $tempPdf = sys_get_temp_dir() . '/eventhub_report_' . (int)$event['id'] . '_' . bin2hex(random_bytes(4)) . '.pdf';
        generateReportPDF($pdo, (int)$event['id'], 'F', $tempPdf);

        $html = file_get_contents(dirname(__DIR__) . '/mail/templates/alert.html');
        $html = str_replace(
            ['{{EVENT_TITLE}}', '{{FILL_PERCENTAGE}}', '{{REGISTERED}}', '{{CAPACITY}}', '{{DASHBOARD_LINK}}', '{{YEAR}}'],
            [$event['title'], (string)$event['fill_percentage'], (string)$event['registered_count'], (string)$event['capacity'], self::baseUrl() . '/dashboard', date('Y')],
            $html
        );

        try {
            $mail = \createMailer();
            if (!$mail) {
                \logMailError($pdo, 'capacity_alert', TEST_RECIPIENT, 'PHPMailer absent ou lib/ non fourni.', (int)$event['id']);
                @unlink($tempPdf);
                return false;
            }
            $mail->addAddress(TEST_RECIPIENT, $event['organizer_email']);
            $mail->Subject = 'Alerte capacite 80% - ' . $event['title'];
            $mail->Body = $html;
            $mail->AltBody = 'Alerte capacite 80%';
            if (is_file($tempPdf)) {
                $mail->addAttachment($tempPdf);
            }
            $ok = $mail->send();
            if ($ok) {
                $stmt = $pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id');
                $stmt->execute([':id' => (int)$event['id']]);
            }
            @unlink($tempPdf);
            return $ok;
        } catch (Throwable $e) {
            \logMailError($pdo, 'capacity_alert', TEST_RECIPIENT, $e->getMessage(), (int)$event['id']);
            @unlink($tempPdf);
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

