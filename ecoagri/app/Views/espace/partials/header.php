<header class="dashboard-header">
    <span><?= ($user['nom_role'] ?? '') === 'conseiller' ? 'Espace conseiller' : 'Espace agriculteur' ?> <span class="muted">/ <?= e($title ?? '') ?></span></span>
    <div class="profile">
        <div><strong><?= e($user['nom'] ?? '') ?></strong><small><?= e(ucfirst($user['nom_role'] ?? '')) ?></small></div>
        <span class="avatar"><?= e(strtoupper(substr((string)($user['nom'] ?? '?'), 0, 1))) ?></span>
    </div>
</header>
