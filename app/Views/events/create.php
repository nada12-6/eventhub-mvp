<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="max-w-3xl mx-auto px-6 py-10">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h1 class="font-display font-extrabold text-3xl text-slate-900 mb-6">Creer un evenement</h1>
        <form id="create-form" class="grid gap-4" action="<?= app_url('/events/create') ?>" method="post" onsubmit="createEvent(event)">
            <input class="form-input" name="title" placeholder="Titre" required>
            <textarea class="form-input" name="description" placeholder="Description" required></textarea>
            <input class="form-input" name="date" type="datetime-local" required>
            <input class="form-input" name="location" placeholder="Lieu" required>
            <input class="form-input" name="capacity" type="number" min="1" placeholder="Capacite" required>
            <select class="form-input" name="category" required>
                <option value="tech">Tech</option><option value="design">Design</option>
                <option value="business">Business</option><option value="science">Science</option>
            </select>
            <input class="form-input" name="organizer_email" type="email" placeholder="Email organisateur" required>
            <button class="py-3 rounded-xl text-white font-display font-bold" style="background:#0f1f3d">Enregistrer</button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
