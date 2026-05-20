<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;

final class PdfController extends Controller
{
    public function ticket(string $id): void
    {
        require_once dirname(__DIR__, 2) . '/pdf/ticket.php';
        generateTicketPDF($this->pdo, (int)$id, (string)($_GET['token'] ?? ''), 'D');
    }

    public function report(string $id): void
    {
        require_once dirname(__DIR__, 2) . '/pdf/report.php';
        generateReportPDF($this->pdo, (int)$id, 'D');
    }
}

