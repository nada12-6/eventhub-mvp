<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="hero-bg dot-bg py-14 px-6">
    <div class="max-w-6xl mx-auto grid md:grid-cols-2 gap-12 items-center">
        <div>
            <span class="inline-block badge mb-4 text-xs" style="background:rgba(245,158,11,.2);color:#f59e0b">
                MVP - Examen PHP Avance - ENSA Marrakech
            </span>
            <h1 class="text-4xl md:text-5xl font-display font-extrabold text-white leading-tight mb-4">
                Gerez vos<br><span style="color:#f59e0b">evenements</span><br>intelligemment
            </h1>
            <p class="text-slate-300 text-sm leading-relaxed mb-8">
                Plateforme de gestion d'evenements - Inscriptions, tickets PDF,<br>notifications email, statistiques temps reel.
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="#events-grid" class="px-6 py-3 rounded-xl font-display font-bold text-sm text-white" style="background:#2563eb">Voir les evenements -></a>
                <a href="<?= app_url('/events/create') ?>" class="px-6 py-3 rounded-xl font-display font-bold text-sm border border-white/20 text-white hover:bg-white/10 transition">+ Creer un evenement</a>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="glass"><span id="h-total" class="stat-num text-white">0</span><small>Evenements</small></div>
            <div class="glass"><span id="h-inscrits" class="stat-num text-white">0</span><small>Inscrits</small></div>
            <div class="glass"><span id="h-complets" class="stat-num" style="color:#f59e0b">0</span><small>Complets</small></div>
            <div class="glass"><span id="h-new24" class="stat-num text-teal-400">0</span><small>Nouvelles 24h</small></div>
        </div>
    </div>
</section>

<main class="max-w-6xl mx-auto px-6 py-10">
    <div class="flex flex-col md:flex-row gap-4 mb-8 items-start md:items-center">
        <div class="relative flex-1">
            <input id="search-input" oninput="debounceSearch()" class="form-input lg:max-w-sm" placeholder="Rechercher par titre ou description">
        </div>
        <div class="flex gap-2 flex-wrap">
            <select id="filter-category" onchange="loadEvents()" class="form-input lg:max-w-[180px]">
                <option value="">Toutes categories</option>
                <option value="tech">Tech</option><option value="design">Design</option>
                <option value="business">Business</option><option value="science">Science</option>
            </select>
            <select id="filter-places" onchange="loadEvents()" class="form-input lg:max-w-[220px]">
                <option value="0">Toutes places</option><option value="1">Avec places dispo</option>
            </select>
        </div>
    </div>
    <div class="flex gap-2 mb-7 bg-white border border-slate-200 p-1 rounded-full w-fit shadow-sm">
        <button class="tab-btn active" onclick="filterTab('all',this)">Tous</button>
        <button class="tab-btn" onclick="filterTab('upcoming',this)">A venir</button>
        <button class="tab-btn" onclick="filterTab('full',this)">Complets</button>
    </div>
    <div id="events-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6"></div>
</main>

<div id="modal-reg" class="modal-overlay hidden">
    <div class="modal-box">
        <button class="float-right text-slate-400" onclick="closeRegisterModal()">x</button>
        <h2 class="font-display font-bold text-2xl mb-1">Inscription</h2>
        <p id="reg-event-title" class="text-slate-500 text-sm mb-5"></p>
        <input id="reg-name" class="form-input mb-3" placeholder="Votre nom">
        <input id="reg-email" class="form-input mb-4" placeholder="Votre email">
        <button id="btn-register" class="w-full py-3 rounded-xl text-white font-display font-bold" style="background:#2563eb" onclick="submitRegistration()">S'inscrire</button>
    </div>
</div>

<div id="modal-details" class="modal-overlay hidden">
    <div class="modal-box">
        <button class="float-right text-slate-400 text-xl" onclick="closeDetailsModal()">x</button>
        <span id="details-category" class="badge"></span>
        <h2 id="details-title" class="font-display font-bold text-2xl mt-4 mb-2"></h2>
        <p id="details-date" class="text-sm text-slate-500 mb-1"></p>
        <p id="details-location" class="text-sm text-slate-500 mb-4"></p>
        <p id="details-description" class="text-slate-700 leading-relaxed mb-5"></p>
        <div class="rounded-xl p-4 bg-slate-50 border border-slate-200 mb-5">
            <div class="flex justify-between text-xs font-display font-bold mb-2">
                <span class="text-slate-500">Capacite</span>
                <span id="details-places" class="text-slate-900"></span>
            </div>
            <div class="cap-bar"><div id="details-bar" class="cap-bar-fill" style="width:0%;background:#2563eb"></div></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <button id="details-register" class="py-3 rounded-xl text-white font-display font-bold" style="background:#2563eb">S'inscrire</button>
            <button class="py-3 rounded-xl font-display font-bold border border-slate-200 text-slate-600" onclick="closeDetailsModal()">Fermer</button>
        </div>
    </div>
</div>

<div id="modal-login" class="modal-overlay hidden">
    <div class="modal-box" style="max-width:380px">
        <button class="float-right text-slate-400 text-xl" onclick="closeLoginModal()">x</button>
        <h2 class="font-display font-bold text-2xl mb-5">Connexion Organisateur</h2>
        <label class="block text-xs font-display font-bold text-slate-600 uppercase tracking-widest mb-1">Email</label>
        <input type="email" class="form-input mb-4" placeholder="orga@ensa.ma">
        <label class="block text-xs font-display font-bold text-slate-600 uppercase tracking-widest mb-1">Mot de passe</label>
        <input type="password" class="form-input mb-4" placeholder="********">
        <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 mb-4">
            <p class="text-xs text-blue-800 font-display">Demo locale: la session organisateur est simulee pour le dashboard.</p>
        </div>
        <button class="w-full py-3 rounded-xl font-display font-bold text-sm text-white" style="background:#0f1f3d" onclick="fakeLogin()">Se connecter</button>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
