<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
session_start();
$_SESSION['user_role'] ??= 'organizer';
(new App\Controllers\EventController())->dashboard();

