<header class="dashboard-header">

    <span>
        Espace de gestion
        <span class="muted">/ <?= e($title) ?></span>
    </span>

    <div class="profile-menu">

        <button
    type="button"
    class="profile profile-trigger"
    id="profile-toggle"
    aria-expanded="false"
    aria-controls="profile-dropdown"
>
    <div class="profile-text">
        <strong><?= e($user['nom']) ?></strong>
        <small><?= e(ucfirst($user['nom_role'])) ?></small>
    </div>

    <span class="avatar">
        <?= e(strtoupper(substr($user['nom'], 0, 1))) ?>
    </span>

    <span class="profile-arrow">⌄</span>
</button>

        <div
            class="profile-dropdown"
            id="profile-dropdown"
            hidden
        >
            <div class="profile-dropdown-info">
                <strong><?= e($user['nom']) ?></strong>
                <small><?= e(ucfirst($user['nom_role'])) ?></small>
            </div>

            <form method="post" action="<?= e(url('/deconnexion')) ?>">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e($csrfToken) ?>"
                >

                <button type="submit" class="profile-logout">
                    Se déconnecter ↗
                </button>

            </form>
        </div>

    </div>

</header>