<?php $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'EventHub Pro') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">
</head>
<body>
<nav class="hero-bg dot-bg sticky top-0 z-40 shadow-lg">
    <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
        <a href="<?= app_url('/') ?>" class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:#f59e0b">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </span>
            <span class="font-display text-white text-xl font-bold">EventHub <span style="color:#f59e0b">Pro</span></span>
        </a>
        <div class="hidden md:flex items-center gap-7">
            <a class="nav-link <?= str_ends_with($currentPath, '/public/') || str_ends_with($currentPath, '/public') ? 'active' : '' ?>" href="<?= app_url('/') ?>">Evenements</a>
            <a class="nav-link <?= str_contains($currentPath, '/dashboard') ? 'active' : '' ?>" href="<?= app_url('/dashboard') ?>">Dashboard</a>
            <a class="nav-link <?= str_contains($currentPath, '/events/create') ? 'active' : '' ?>" href="<?= app_url('/events/create') ?>">Creer</a>
        </div>
        <div class="flex items-center gap-3">
            <div class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></div>
            <span class="text-white/55 text-xs font-display">Live</span>
            <button type="button" onclick="openLoginModal()"
                    class="ml-3 px-6 py-3 rounded-xl text-xs font-display font-bold tracking-widest uppercase"
                    style="background:#f59e0b;color:#0f1f3d">Connexion</button>
        </div>
    </div>
</nav>

<?php
function app_url(string $path = ''): string {
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($base === '/' ? '' : $base) . $path;
}
function asset_url(string $path): string {
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($base === '/' ? '' : $base) . '/' . ltrim($path, '/');
}
?>
