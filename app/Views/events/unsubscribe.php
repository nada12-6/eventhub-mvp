<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="max-w-2xl mx-auto px-6 py-16">
    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
        <?php if ($ok): ?>
            <h1 class="font-display font-bold text-3xl text-green-700">Desinscription confirmee</h1>
            <p class="mt-3">Votre inscription a <?= htmlspecialchars($registration['title']) ?> a ete supprimee.</p>
        <?php else: ?>
            <h1 class="font-display font-bold text-3xl text-red-700">Lien invalide</h1>
            <p class="mt-3">Aucune inscription ne correspond a ce token.</p>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>

