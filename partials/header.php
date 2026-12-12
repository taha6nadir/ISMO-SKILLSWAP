<?php
$base = $base ?? '';
$headerNom = $viewer['nom'] ?? '';
$headerPrenom = $viewer['prenom'] ?? '';
$headerPhoto = $viewer['photo'] ?? null;
$viewerName = trim($headerNom . ' ' . $headerPrenom);
$viewerInitials = strtoupper(substr($headerNom, 0, 1) . substr($headerPrenom, 0, 1));
?>
<header class="header">
    <button type="button" class="nav-toggle" aria-label="Navigation principale" aria-expanded="false" aria-controls="app-sidebar">
        <?= icon('menu') ?>
    </button>
    <form class="header-search" action="<?= e($base) ?>search.php" method="GET" role="search" aria-label="Recherche globale">
        <?= icon('search') ?>
        <input name="q" class="header-search-input" type="search" placeholder="Rechercher un utilisateur"
            aria-label="Rechercher un utilisateur" value="<?= e($_GET['q'] ?? '') ?>">
    </form>
    <?php if ($viewer): ?>
        <div class="profile-wrapper">
            <button type="button" class="user-pill" aria-label="Menu de profil" aria-expanded="false" aria-controls="profile-menu">
                <?php if ($headerPhoto): ?>
                    <img class="user-avatar" src="<?= e($base) ?>pagelogin/photo/<?= e($headerPhoto) ?>" alt="" width="36" height="36">
                <?php else: ?>
                    <span class="user-avatar" aria-hidden="true"><?= e($viewerInitials) ?></span>
                <?php endif; ?>
                <span class="user-info">
                    <span class="user-name"><?= e($viewerName) ?></span>
                    <span class="user-role"><?= e($viewerRole) ?></span>
                </span>
                <?= icon('chevron-down') ?>
            </button>
            <div class="profile-menu" id="profile-menu" hidden>
                <div class="profile-menu-header">
                    <div class="profile-menu-user">
                        <div class="profile-menu-name"><?= e($viewerName) ?></div>
                        <div class="profile-menu-email"><?= e($viewer['email']) ?></div>
                    </div>
                </div>
                <a class="profile-menu-item" href="<?= e($base) ?>public_profile/public_profile.php?id=<?= e($viewer['id_user']) ?>">
                    <span class="profile-menu-icon"><?= icon('user') ?></span> Mon profil
                </a>
                <a class="profile-menu-item danger" href="<?= e($base) ?>pagelogin/deconnexion/deco.php">
                    <span class="profile-menu-icon"><?= icon('logout') ?></span> Déconnexion
                </a>
            </div>
        </div>
    <?php else: ?>
        <a href="<?= e($base) ?>pagelogin/connexion/index.php">Connexion</a>
    <?php endif; ?>
</header>
