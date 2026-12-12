<?php
$base = '';
require_once __DIR__ . '/partials/bootstrap.php';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$users = [];
if ($q !== '') {
  try {
    include 'database/config.php';
    $stmt = $db->prepare("SELECT id_user, nom, prenom, email, role, filiere, photo FROM utilisateurs WHERE role != 'admin' and `statut` !='suspendu' AND (CONCAT(nom, ' ', prenom) LIKE ? OR role LIKE ? OR filiere LIKE ?) LIMIT 30");
    $like = '%' . $q . '%';
    $stmt->execute([$like, $like, $like]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ISMO-SkillSwap – Recherche</title>
  <style>
    .search-page { padding: 24px 32px; max-width: 800px; margin: 0 auto; width: 100%; }
    .search-page h1 { font-family: var(--font-ui); font-size: 22px; margin-bottom: 24px; }
    .search-page .search-count { color: var(--muted); font-size: 14px; margin-bottom: 16px; }
    .search-user-card { display: flex; align-items: center; gap: 16px; padding: 16px; background: #fff; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 12px; text-decoration: none; color: inherit; transition: box-shadow .15s; }
    .search-user-card:hover { box-shadow: 0 2px 12px rgba(0,0,0,.08); }
    .search-user-card .ava { width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg,var(--accent),var(--accent-soft)); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 16px; flex-shrink: 0; overflow: hidden; }
    .search-user-card .ava img { width: 100%; height: 100%; object-fit: cover; }
    .search-user-card .info .name { font-weight: 600; font-size: 15px; }
    .search-user-card .info .detail { font-size: 13px; color: var(--muted); margin-top: 2px; }
    .search-page .empty { text-align: center; padding: 60px 20px; color: var(--muted); }
    .search-page .empty-icon { font-size: 48px; margin-bottom: 12px; }
    .search-page .form-inline { display: flex; gap: 12px; margin-bottom: 24px; }
    .search-page .form-inline input { flex: 1; padding: 10px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 15px; }
    .search-page .form-inline button { padding: 10px 24px; background: var(--accent); color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
    .search-page .form-inline button:hover { background: #4f46e5; }
  </style>
  <link rel="stylesheet" href="1-css/style.css" />
</head>
<body class="app">
  <div class="layout">
    <?php
$base = '';
$activeNav = 'search';
$publicNav = true;
?>
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<?php include __DIR__ . '/partials/header.php'; ?>

    <main id="main-content" tabindex="-1" class="main">
      <section class="search-page">
        <h1>Recherche de profils</h1>
        <form class="form-inline" action="search.php" method="GET">
          <input type="search" name="q" aria-label="Nom, rôle ou filière" placeholder="Nom, rôle ou filière" value="<?= htmlspecialchars($q) ?>">
          <button type="submit">Rechercher</button>
        </form>

        <?php if ($q === ''): ?>
          <div class="empty-state">
            <p>Tapez un nom, un rôle ou une filière pour commencer la recherche.</p>
          </div>
        <?php elseif (empty($users)): ?>
          <div class="empty-state">
            <p>Aucun résultat pour "<strong><?= htmlspecialchars($q) ?></strong>"</p>
          </div>
        <?php else: ?>
          <div class="search-count"><?= count($users) ?> résultat<?= count($users) > 1 ? 's' : '' ?> pour "<strong><?= htmlspecialchars($q) ?></strong>"</div>
          <div class="search-results">
            <?php foreach ($users as $u): ?>
              <a href="public_profile/public_profile.php?id=<?= $u['id_user'] ?>" class="search-user-card">
                <div class="ava">
                  <?php if ($u['photo']): ?>
                    <img src="pagelogin/photo/<?= htmlspecialchars($u['photo']) ?>" alt="">
                  <?php else: ?>
                    <?= strtoupper(substr($u['nom'], 0, 1) . substr($u['prenom'], 0, 1)) ?>
                  <?php endif; ?>
                </div>
                <div class="info">
                  <div class="name"><?= htmlspecialchars($u['nom'] . ' ' . $u['prenom']) ?></div>
                  <div class="detail"><?= htmlspecialchars(ucfirst($u['role'])) . ($u['filiere'] ? ' — ' . htmlspecialchars($u['filiere']) : '') ?></div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </div>
  <script src="2-script/profile-menu.js"></script>
</body>
</html>
