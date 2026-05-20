<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="max-w-7xl mx-auto px-6 py-10">
    <div class="flex items-end justify-between mb-6">
        <div><h1 class="font-display font-extrabold text-4xl">Dashboard organisateur</h1><p id="last-update" class="text-slate-500 text-sm mt-1">En attente...</p></div>
        <span id="dash-error" class="text-red-600 text-sm"></span>
    </div>
    <section class="grid md:grid-cols-4 gap-4 mb-8">
        <div class="kpi"><span id="kpi-total">0</span><small>Total inscrits</small></div>
        <div class="kpi"><span id="kpi-new-24h">0</span><small>Nouveaux 24h</small></div>
        <div class="kpi"><span id="kpi-alertes">0</span><small>Alertes 80%</small></div>
        <div class="kpi"><span id="kpi-taux">0%</span><small>Taux moyen</small></div>
    </section>
    <section class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-display font-bold text-xl mb-4">Top 3 - evenements les plus remplis</h2>
        <div id="top3-container" class="grid md:grid-cols-3 gap-4"></div>
    </section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
