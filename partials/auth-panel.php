<?php require_once __DIR__ . '/icons.php'; ?>
<aside class="auth-panel">
    <div class="auth-brand"><?php include __DIR__ . '/brand.php'; ?></div>
    <div class="auth-intro">
        <p class="auth-institute">ISMO Tétouan</p>
        <p class="auth-headline">Partagez vos compétences. Progressez ensemble.</p>
        <p class="auth-description">L’espace d’entraide des stagiaires et formateurs de l’ISMO Tétouan.</p>
        <ul class="auth-features">
            <li><?= icon('handshake') ?> Échanger de l’aide avec vos pairs</li>
            <li><?= icon('tag') ?> Faire valider vos compétences</li>
            <li><?= icon('award') ?> Valoriser vos acquis dans votre passeport</li>
        </ul>
    </div>
    <div class="auth-art" aria-hidden="true">
        <div class="auth-art-symbol"><?= icon('swap') ?></div>
        <div class="auth-art-node"><?= icon('tag') ?></div>
        <div class="auth-art-node"><?= icon('award') ?></div>
    </div>
</aside>
