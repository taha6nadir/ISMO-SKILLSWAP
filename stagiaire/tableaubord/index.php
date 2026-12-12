<?php
$base = '../../';
require_once __DIR__ . '/../../partials/bootstrap.php';
require_role(['stagiaire', 'mentor']);
try {
  include('../../database/config.php');
  $stmtScore = $db->prepare("SELECT score FROM utilisateurs WHERE id_user = ?");
  $stmtScore->execute([$id_user]);
  $_SESSION['score'] = $stmtScore->fetchColumn();

  $aidesDonnees = $db->prepare("SELECT COUNT(*) FROM aide_effectuee WHERE id_mentor = ?");
  $aidesDonnees->execute([$id_user]);
  $aidesDonnees = $aidesDonnees->fetchColumn();

  $competencesVal = $db->prepare("SELECT COUNT(*) FROM validation_competence WHERE id_user = ? AND status = 'validee'");
  $competencesVal->execute([$id_user]);
  $competencesVal = $competencesVal->fetchColumn();

  $noteMoy = $db->prepare("SELECT note_moyenne FROM utilisateurs WHERE id_user = ? and `role` != 'admin'");
  $noteMoy->execute([$id_user]);
  $noteMoy = $noteMoy->fetchColumn();

  $mesBadges = $db->prepare("SELECT b.*, ob.date_obtention FROM obtention_badges ob JOIN badges b ON b.id_badge = ob.id_badge WHERE ob.id_user = ? ORDER BY ob.date_obtention DESC");
  $mesBadges->execute([$id_user]);
  $mesBadges = $mesBadges->fetchAll(PDO::FETCH_ASSOC);

  $topMentors = $db->query("SELECT u.id_user, u.nom, u.prenom, u.photo, COUNT(ae.id_proposition) AS nb_aides, COALESCE(ROUND(AVG(ae.note_mentor), 1), 0) AS note FROM aide_effectuee ae JOIN utilisateurs u ON ae.id_mentor = u.id_user WHERE u.statut = 'actif' GROUP BY u.id_user ORDER BY nb_aides DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

  $demandesRecentes = $db->prepare("SELECT id_demande, titre, status, date_pub FROM aide WHERE id_user = ? ORDER BY date_pub DESC LIMIT 5");
  $demandesRecentes->execute([$id_user]);
  $demandesRecentes = $demandesRecentes->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $aidesDonnees = 0;
  $competencesVal = 0;
  $noteMoy = 0;
  $mesBadges = [];
  $topMentors = [];
  $demandesRecentes = [];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ISMO-SkillSwap – Tableau de bord</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="../../1-css/style.css">
  <link rel="stylesheet" href="../../1-css/dashboard.css">
</head>

<body class="app dashboard-page">

  <div class="layout">

    <?php
$base = '../../';
$activeNav = 'dashboard';
?>
<?php include __DIR__ . '/../../partials/sidebar.php'; ?>
<?php include __DIR__ . '/../../partials/header.php'; ?>

  <main id="main-content" tabindex="-1" class="main">
      <div class="dashboard-intro">
        <h1>Tableau de bord</h1>
        <p>Vue d’ensemble de vos activités</p>
      </div>

      <?php
      $metrics = [
          ['label' => 'Aides données', 'value' => $aidesDonnees, 'icon' => 'handshake'],
          ['label' => 'Compétences validées', 'value' => $competencesVal, 'icon' => 'tag'],
          ['label' => 'Points', 'value' => $_SESSION['score'], 'icon' => 'target'],
          ['label' => 'Note moyenne', 'value' => $noteMoy, 'icon' => 'star'],
      ];
      include __DIR__ . '/../../partials/metrics.php';
      ?>

    <div class="bottom-grid">

      <div class="card">
        <h2 class="card-title"><?= icon('award') ?> Mes Badges</h2>
        <?php if (count($mesBadges) == 0): ?>
          <div style="font-size:0.85rem; color:var(--gray-text); text-align:center; padding:20px 0;">
            Aucun badge confirmé pour le moment.<br />Votre formateur vous en attribuera.
          </div>
        <?php else: ?>
          <div class="badge-list">
            <?php foreach ($mesBadges as $b): ?>
              <div class="badge-item" title="Obtenu le <?php echo $b['date_obtention']; ?>">
                <span class="badge-emoji"><?php echo $b['icone']; ?></span>
                <div style="flex:1">
                  <div style="font-weight:600"><?php echo $b['nom']; ?></div>
                  <?php
                  $date = new DateTime($b['date_obtention']);
                  $date_formatee = $date->format('d/m/Y');
                  ?>
                   <div style="font-size:0.75rem;color:var(--gray-text)">Obtenu le <?php echo htmlspecialchars($date_formatee); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>


      <div class="card">
        <h2 class="card-title"><?= icon('users') ?> Top Mentors</h2>
        <?php if (count($topMentors) == 0): ?>
          <div style="font-size:0.85rem; color:var(--gray-text); text-align:center; padding:20px 0;">
            Aucun mentor pour le moment.
          </div>
        <?php else: ?>
          <div class="mentor-list">
            <?php $i = 1;
            $colors = ['#7c3aed', '#8b5cf6', '#10b981', '#f59e0b', '#f43f5e']; ?>
            <?php foreach ($topMentors as $m): ?>
              <div class="mentor-item">
                <span class="mentor-rank">#<?php echo $i; ?></span>
                <div class="mentor-avatar" style="background:<?php echo $colors[($i - 1) % 5]; ?>"><?php echo substr($m['prenom'], 0, 1) . substr($m['nom'], 0, 1); ?></div>
                <div class="mentor-info">
                  <div class="mentor-name"><?php echo htmlspecialchars($m['prenom'] . ' ' . $m['nom']); ?></div>
                  <div class="mentor-aides"><?php echo $m['nb_aides']; ?> aide<?php echo $m['nb_aides'] > 1 ? 's' : ''; ?></div>
                </div>
                <div class="mentor-rating">
                  <svg class="star-icon" viewBox="0 0 24 24">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                  </svg>
                  <?php echo $m['note']; ?>
                </div>
              </div>
            <?php $i++; endforeach; ?>
          </div>
        <?php endif; ?>
      </div>


      <div class="card">
        <h2 class="card-title"><?= icon('clipboard') ?> Demandes récentes</h2>
        <?php if (count($demandesRecentes) == 0): ?>
          <div style="font-size:0.85rem; color:var(--gray-text); text-align:center; padding:20px 0;">
            Aucune demande pour le moment.
          </div>
        <?php else: ?>
          <div class="demande-list">
            <?php foreach ($demandesRecentes as $d):
              $now = new DateTime();
              $dt = new DateTime($d['date_pub']);
              $diff = $now->getTimestamp() - $dt->getTimestamp();
              if ($diff < 60) $timeAgo = "il y a $diff s";
              elseif ($diff < 3600) $timeAgo = "il y a " . floor($diff / 60) . " min";
              elseif ($diff < 86400) $timeAgo = "il y a " . floor($diff / 3600) . " h";
              elseif ($diff < 604800) $timeAgo = "il y a " . floor($diff / 86400) . " j";
              else $timeAgo = "il y a " . floor($diff / 604800) . " sem";
              $statusClass = match ($d['status']) {
                'resolu' => 'resolu',
                'en_coure' => 'en_coure',
                default => 'ouvert'
              };
            ?>
              <div class="demande-item">
                <div class="demande-row">
                  <span class="demande-title"><?php echo htmlspecialchars($d['titre']); ?></span>
                  <span class="badge-status <?php echo $statusClass; ?>"><?php echo ucfirst($d['status']); ?></span>
                </div>
                <div class="demande-time"><?php echo $timeAgo; ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </main>

  </div>


  <script>
    function setPage(el, page) {
      document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
      el.classList.add('active');
    }
  </script>
  <script src="../../2-script/profile-menu.js"></script>
  
</body>

</html>