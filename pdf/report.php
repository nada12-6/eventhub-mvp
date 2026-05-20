<?php
declare(strict_types=1);

// TCPDF est retenu plutot que Dompdf: Rect(), Line(), SetFillColor() dessinent le graphique
// en barres en PHP pur sur la page 3, sans image externe ni JavaScript.
function generateReportPDF(PDO $pdo, int $eventId, string $output = 'D', string $filePath = ''): string
{
    $eventStmt = $pdo->prepare('SELECT e.*, u.name organizer_name, COUNT(r.id) registered
        FROM events e LEFT JOIN users u ON u.id = e.organizer_id LEFT JOIN registrations r ON r.event_id = e.id
        WHERE e.id = :id GROUP BY e.id');
    $eventStmt->execute([':id' => $eventId]);
    $event = $eventStmt->fetch();
    if (!$event) {
        throw new RuntimeException('Evenement introuvable.');
    }

    $regStmt = $pdo->prepare('SELECT * FROM registrations WHERE event_id = :id ORDER BY name ASC');
    $regStmt->execute([':id' => $eventId]);
    $registrants = $regStmt->fetchAll();

    $statsStmt = $pdo->prepare('SELECT DATE(registered_at) day, COUNT(*) total
        FROM registrations WHERE event_id = :id AND registered_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(registered_at) ORDER BY day');
    $statsStmt->execute([':id' => $eventId]);
    $statsByDay = $statsStmt->fetchAll();

    require_once __DIR__ . '/../vendor/autoload.php';
    if (class_exists('TCPDF')) {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('EventHub Pro');
        $pdf->SetTitle('Rapport - ' . $event['title']);
        $pdf->SetAutoPageBreak(true, 18);

        $pdf->AddPage();
        reportHeader($pdf, 'Resume executif');
        $registered = (int)$event['registered'];
        $available = (int)$event['capacity'] - $registered;
        $pct = (int)round($registered / (int)$event['capacity'] * 100);
        $pdf->SetFont('helvetica', 'B', 18);
        $pdf->Cell(0, 12, $event['title'], 0, 1);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->MultiCell(0, 8, "Date: {$event['event_date']}\nLieu: {$event['location']}\nOrganisateur: {$event['organizer_name']}\nCapacite: {$event['capacity']}\nInscrits: $registered\nPlaces disponibles: $available\nTaux: $pct%\nGenere le: " . date('d/m/Y H:i'));

        $pdf->AddPage();
        reportHeader($pdf, 'Liste des inscrits');
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(12, 8, 'N', 1);
        $pdf->Cell(55, 8, 'Nom', 1);
        $pdf->Cell(75, 8, 'Email', 1);
        $pdf->Cell(42, 8, 'Date inscription', 1, 1);
        $pdf->SetFont('helvetica', '', 9);
        foreach ($registrants as $i => $r) {
            $pdf->SetFillColor($i % 2 ? 245 : 255, $i % 2 ? 247 : 255, $i % 2 ? 250 : 255);
            $pdf->Cell(12, 7, (string)($i + 1), 1, 0, '', true);
            $pdf->Cell(55, 7, $r['name'], 1, 0, '', true);
            $pdf->Cell(75, 7, $r['email'], 1, 0, '', true);
            $pdf->Cell(42, 7, $r['registered_at'], 1, 1, '', true);
        }

        $pdf->AddPage();
        reportHeader($pdf, 'Graphique inscriptions 7 jours');
        drawBars($pdf, $statsByDay);
        $target = $output === 'F' ? $filePath : 'rapport_event_' . $eventId . '.pdf';
        $pdf->Output($target, $output);
        return $target;
    }

    $target = $filePath ?: sys_get_temp_dir() . '/rapport_event_' . $eventId . '.pdf';
    file_put_contents($target, "EventHub Pro Report\n{$event['title']}\nInscrits: " . count($registrants) . "\n");
    if ($output === 'D') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="rapport_event_' . $eventId . '.pdf"');
        readfile($target);
    }
    return $target;
}

function reportHeader(object $pdf, string $title): void
{
    $pdf->SetFillColor(15, 31, 61);
    $pdf->Rect(0, 0, 210, 18, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 13);
    $pdf->Cell(0, 12, 'EventHub Pro - ' . $title, 0, 1, 'C');
    $pdf->SetY(25);
    $pdf->SetTextColor(30, 41, 59);
}

function drawBars(object $pdf, array $statsByDay): void
{
    if (!$statsByDay) {
        $pdf->Cell(0, 10, 'Aucune inscription recente', 0, 1);
        return;
    }
    $originX = 25; $originY = 160; $chartH = 80; $barW = 16; $gap = 8;
    $max = max(array_map(fn($r) => (int)$r['total'], $statsByDay));
    $pdf->Line($originX, $originY, $originX + 170, $originY);
    $pdf->Line($originX, $originY, $originX, $originY - $chartH);
    foreach ($statsByDay as $i => $row) {
        $h = $max ? ((int)$row['total'] / $max) * $chartH : 0;
        $x = $originX + 12 + $i * ($barW + $gap);
        $pdf->SetFillColor(37, 99, 235);
        $pdf->Rect($x, $originY - $h, $barW, $h, 'F');
        $pdf->Text($x + 3, $originY - $h - 6, (string)$row['total']);
        $pdf->Text($x - 2, $originY + 3, date('d/m', strtotime($row['day'])));
    }
}
