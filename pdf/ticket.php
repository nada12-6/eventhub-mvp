<?php
declare(strict_types=1);

// TCPDF est choisi plutot que Dompdf car ses primitives Rect(), Line() et SetFillColor()
// permettent de dessiner directement bandeaux, separateurs et QR/ticket sans image externe.
function generateTicketPDF(PDO $pdo, int $registrationId, string $token, string $output = 'D', string $filePath = ''): string
{
    $stmt = $pdo->prepare('SELECT r.*, e.title, e.event_date, e.location, e.category
        FROM registrations r JOIN events e ON e.id = r.event_id
        WHERE r.id = :id AND r.token = :token');
    $stmt->execute([':id' => $registrationId, ':token' => $token]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Ticket introuvable.');
    }

    require_once __DIR__ . '/../vendor/autoload.php';
    if (class_exists('TCPDF')) {
        $pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8');
        $pdf->SetCreator('EventHub Pro');
        $pdf->SetTitle('Ticket #' . $registrationId);
        $pdf->AddPage();
        $color = categoryColor($row['category']);
        $pdf->SetFillColor($color[0], $color[1], $color[2]);
        $pdf->Rect(0, 0, 210, 18, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 18);
        $pdf->Cell(0, 14, 'EventHub Pro - Ticket N ' . str_pad((string)$registrationId, 5, '0', STR_PAD_LEFT), 0, 1, 'C');
        $pdf->SetTextColor(15, 31, 61);
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Ln(12);
        $pdf->Cell(0, 10, $row['title'], 0, 1);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 8, 'Date: ' . $row['event_date'], 0, 1);
        $pdf->Cell(0, 8, 'Lieu: ' . $row['location'], 0, 1);
        $pdf->Cell(0, 8, 'Participant: ' . $row['name'] . ' - ' . $row['email'], 0, 1);
        $pdf->Line(12, 82, 198, 82);
        $qrPayload = $row['event_id'] . '|' . $registrationId . '|' . $token;
        $qrLib = dirname(__DIR__) . '/lib/phpqrcode/qrlib.php';
        $qrFile = '';
        if (is_file($qrLib) && function_exists('imagecreate')) {
            require_once $qrLib;
            $qrFile = sys_get_temp_dir() . '/eventhub_qr_' . $registrationId . '_' . bin2hex(random_bytes(4)) . '.png';
            QRcode::png($qrPayload, $qrFile, QR_ECLEVEL_M, 4);
            $pdf->Image($qrFile, 165, 42, 28, 28, 'PNG');
        } elseif (method_exists($pdf, 'write2DBarcode')) {
            $pdf->write2DBarcode($qrPayload, 'QRCODE,M', 165, 42, 28, 28);
        }
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetY(92);
        $pdf->MultiCell(0, 6, 'QR payload: ' . $qrPayload . "\nLien de desinscription: events/unsubscribe.php?token=" . $token);
        if ($qrFile) {
            @unlink($qrFile);
        }
        $target = $output === 'F' ? $filePath : 'ticket_' . $registrationId . '.pdf';
        $pdf->Output($target, $output);
        return $target;
    }

    $target = $filePath ?: sys_get_temp_dir() . '/ticket_' . $registrationId . '.pdf';
    file_put_contents($target, "EventHub Pro Ticket\nN $registrationId\n{$row['title']}\n{$row['name']} <{$row['email']}>\nToken: $token\n");
    if ($output === 'D') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="ticket_' . $registrationId . '.pdf"');
        readfile($target);
    }
    return $target;
}

function categoryColor(string $category): array
{
    return match ($category) {
        'design' => [124, 58, 237],
        'business' => [234, 88, 12],
        'science' => [22, 163, 74],
        default => [37, 99, 235],
    };
}
