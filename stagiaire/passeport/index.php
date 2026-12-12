<?php
$base = '../../';
require_once __DIR__ . '/../../partials/bootstrap.php';
require_role(['stagiaire', 'mentor']);
try{
  include('../../database/config.php');
    $nbaide = $db->prepare("SELECT COUNT(*) FROM aide_effectuee WHERE id_mentor = ?");
    $nbaide->execute([$id_user]);
    $nbaide = $nbaide->fetchColumn();

    $competencesvalidees = $db->prepare("SELECT * FROM validation_competence JOIN competences ON validation_competence.id_competence = competences.id_competence WHERE id_user = ? AND `status` = 'validee'");
    $competencesvalidees->execute([$id_user]);
    $competencesvalidees = $competencesvalidees->fetchAll(PDO::FETCH_ASSOC);

    $badges = $db->prepare("SELECT * FROM obtention_badges JOIN badges ON obtention_badges.id_badge = badges.id_badge WHERE id_user = ?");
    $badges->execute([$id_user]);
    $badges = $badges->fetchAll(PDO::FETCH_ASSOC);

    $rank = $db->prepare("SELECT COUNT(*) + 1 FROM utilisateurs WHERE score > (SELECT score FROM utilisateurs WHERE id_user = ?)");
    $rank->execute([$id_user]);
    $userRank = $rank->fetchColumn();
}catch(PDOException $e){
  echo "Erreur :".$e->getMessage();
  exit();
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ISMO-SkillSwap – Passeport</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="../../1-css/style.css" />
</head>

<body class="app">
  <div class="layout">
    <?php
$base = '../../';
$activeNav = 'passport';
?>
<?php include __DIR__ . '/../../partials/sidebar.php'; ?>
<?php include __DIR__ . '/../../partials/header.php'; ?>

    <main id="main-content" tabindex="-1" class="main">
      <section class="passport-top">
        <div>
          <h1 class="page-title">Passeport de compétences</h1>
          <p class="page-label">Retrouvez vos compétences validées et vos badges.</p>
        </div>
        <button class="export-btn" onclick="window.print()"><?= icon('download') ?> Exporter en PDF</button>
      </section>

      <section class="passport-summary">
        <div class="profile-card">

          <?php
          if ($photo) {
            echo '<img class="profile-badge" src="../../pagelogin/photo/' . htmlspecialchars($photo) . '" alt="Photo de profil" loading="lazy" decoding="async" width="72" height="72">';
          } else {
            echo '<div class="profile-badge">' . substr($nom, 0, 1) . substr($prenom, 0, 1) . '</div>';
          }
          ?>
          <div class="profile-info">
            <div class="profile-name"><?php echo htmlspecialchars($nom . " " . $prenom); ?></div>
            <div class="profile-role"><?php echo htmlspecialchars($role) . " - " . htmlspecialchars($filiere ?? ''); ?></div>
          </div>
        </div>
        <div class="summary-stats">
          <div class="stat-block">
            <div class="stat-label">Points</div>
            <div class="stat-value"><?php echo htmlspecialchars($score); ?></div>
          </div>
          <div class="stat-block">
            <div class="stat-label">Rang</div>
            <div class="stat-value">#<?= htmlspecialchars($userRank) ?></div>
          </div>
          <div class="stat-block">
            <div class="stat-label">Aides</div>
            <div class="stat-value"><?php echo htmlspecialchars($nbaide); ?></div>
          </div>
          <?php if ($_SESSION["role"] == "mentor"): ?>
            <div class="stat-block">
              <div class="stat-label">Note moyenne</div>
              <div class="stat-value" id="avgRating"><?php echo htmlspecialchars($_SESSION['note_moyenne']); ?></div>
            </div>
          <?php endif; ?>

        </div>
      </section>

      <section class="passport-grid">
        <article class="card competencies-card">
          <h2 class="card-title">Compétences validées</h2>
          <div class="competence-list">
            <?php if (empty($competencesvalidees)): ?>
              <div class="no-competences">Aucune compétence validée pour le moment.</div>
            <?php else: ?>
            <?php foreach ($competencesvalidees as $competence): ?>
              <div class="comp-item">
                <span><?php echo htmlspecialchars($competence['nom']); ?></span>
                <span class="comp-level <?php echo strtolower(htmlspecialchars($competence['niveau'])); ?>"><?php echo htmlspecialchars($competence['niveau']); ?></span>
              </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </article>

        <article class="card badges-card">
          <h2 class="card-title">Badges obtenus</h2>
          <div class="badge-grid">
            <?php if (empty($badges)): ?>
              <div class="no-badges">Aucun badge obtenu pour le moment.</div>
            <?php else: ?>
            <?php foreach ($badges as $badge): ?>
              <div class="badge-card">
                <div class="badge-icon"><?php echo htmlspecialchars($badge['icone']); ?></div>
                <div>
                  <div class="badge-name"><?php echo htmlspecialchars($badge['nom']); ?></div>
                  <div class="badge-date"><?php echo htmlspecialchars(date('d/m/Y', strtotime($badge['date_obtention']))); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </article>
      </section>
    </main>
  </div>
  <script src="../../2-script/profile-menu.js"></script>
  
</body>
</html>