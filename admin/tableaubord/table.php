<?php
$base = '../../';
require_once __DIR__ . '/../../partials/bootstrap.php';
require_role(['admin']);

function timeAgo($date) {
    if (!$date) return '';
    $now = new DateTime();
    $dt = new DateTime($date);
    $diff = $now->getTimestamp() - $dt->getTimestamp();
    if ($diff < 60) return "il y a $diff s";
    if ($diff < 3600) return "il y a " . floor($diff / 60) . " min";
    if ($diff < 86400) return "il y a " . floor($diff / 3600) . " h";
    if ($diff < 604800) return "il y a " . floor($diff / 86400) . " j";
    return "il y a " . floor($diff / 604800) . " sem";
}

$activities = [];
$req_roles = [];
$total_users = 0;
$conic_gradient = 'conic-gradient(#e9e5fa 0deg 360deg)';
$colors = ['stagiaire' => '#7c3aed', 'formateur' => '#059669', 'mentor' => '#f59e0b', 'admin' => '#8b5cf6'];
$labels = ['stagiaire' => 'Stagiaires', 'formateur' => 'Formateurs', 'mentor' => 'Mentors', 'admin' => 'Admins'];
$utiinscrit = 0;
$utiinscritce_mois = 0;
$utiactif = 0;
$utisuspendu = 0;
$pubsignal = 0;
$utienattente = 0;
try{
    include('../../database/config.php');
    $utiinscrit = $db->query("SELECT COUNT(*) AS total FROM utilisateurs")->fetchColumn();
    $utiinscritce_mois = $db->query("SELECT COUNT(*) AS total FROM utilisateurs WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)")->fetchColumn();
    $utiactif = $db->query("SELECT COUNT(*) AS total FROM utilisateurs WHERE statut = 'actif'")->fetchColumn();
    $utisuspendu = $db->query("SELECT COUNT(*) AS total FROM utilisateurs WHERE statut = 'suspendu'")->fetchColumn();
    $pubsignal = $db->query("SELECT COUNT(*) AS total FROM aide WHERE `signal` > 0")->fetchColumn();
    $utienattente = $db->query("SELECT COUNT(*) AS total FROM utilisateurs WHERE statut = 'en_attente'")->fetchColumn();


    $req_act = $db->prepare("
        (SELECT 'inscription' AS type, u.id_user, u.date_inscription AS date_action, CONCAT(u.nom, ' ', u.prenom) AS user_name, NULL AS details1, NULL AS details2 FROM utilisateurs u WHERE u.date_inscription >= NOW() - INTERVAL 15 HOUR)
        UNION ALL
        (SELECT 'publication' AS type, a.id_user, a.date_pub AS date_action, CONCAT(u.nom, ' ', u.prenom) AS user_name, a.titre AS details1, NULL AS details2 FROM aide a JOIN utilisateurs u ON a.id_user = u.id_user WHERE a.date_pub >= NOW() - INTERVAL 15 HOUR)
        UNION ALL
        (SELECT 'proposition' AS type, p.id_user, p.date_prop AS date_action, CONCAT(u.nom, ' ', u.prenom) AS user_name, a.titre AS details1, NULL AS details2 FROM propositions_aide p JOIN utilisateurs u ON p.id_user = u.id_user JOIN aide a ON p.id_demande = a.id_demande WHERE p.date_prop >= NOW() - INTERVAL 15 HOUR)
        UNION ALL
        (SELECT 'badge' AS type, o.id_user, o.date_obtention AS date_action, CONCAT(u.nom, ' ', u.prenom) AS user_name, b.nom AS details1, NULL AS details2 FROM obtention_badges o JOIN utilisateurs u ON o.id_user = u.id_user JOIN badges b ON o.id_badge = b.id_badge WHERE o.date_obtention >= NOW() - INTERVAL 15 HOUR)
        UNION ALL
        (SELECT 'validation' AS type, v.id_user, v.date_validation AS date_action, CONCAT(u.nom, ' ', u.prenom) AS user_name, c.nom AS details1, v.niveau AS details2 FROM validation_competence v JOIN utilisateurs u ON v.id_user = u.id_user JOIN competences c ON v.id_competence = c.id_competence WHERE v.date_validation >= NOW() - INTERVAL 15 HOUR AND v.status = 'validee')
        ORDER BY date_action DESC
    ");

    $req_act->execute();
    $activities = $req_act->fetchAll(PDO::FETCH_ASSOC);
    # Répartition par rôle
    $req_roles = $db->query("SELECT role, COUNT(*) AS total FROM utilisateurs GROUP BY role")->fetchAll(PDO::FETCH_ASSOC);
    $total_users = array_sum(array_column($req_roles, 'total'));
    $deg = 0;
    $gradient_parts = [];
    $colors = ['stagiaire' => '#7c3aed', 'formateur' => '#059669', 'mentor' => '#f59e0b', 'admin' => '#8b5cf6'];
    $labels = ['stagiaire' => 'Stagiaires', 'formateur' => 'Formateurs', 'mentor' => 'Mentors', 'admin' => 'Admins'];
    foreach ($req_roles as $r) {
        $angle = $total_users > 0 ? round(($r['total'] / $total_users) * 360) : 0;
        if ($angle > 0) {
            $gradient_parts[] = $colors[$r['role']] . " {$deg}deg " . ($deg + $angle) . "deg";
            $deg += $angle;
        }
    }
    if ($deg < 360) {
        $gradient_parts[] = '#e9e5fa ' . $deg . 'deg 360deg';
    }
    $conic_gradient = 'conic-gradient(' . implode(',', $gradient_parts) . ')';
}catch(PDOException $e){
    echo "ERREUR DE CONNEXION À LA BASE DE DONNÉES: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ISMO-SkillSwap – Tableau de bord Admin</title>
  <link rel="stylesheet" href="table.css" />
  <link rel="stylesheet" href="../../1-css/style.css" />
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

    <main id="main-content" tabindex="-1" class="content-area">
      <div class="dashboard-intro">
        <h1>Tableau de bord admin</h1>
        <p>Vue d’ensemble de la plateforme</p>
      </div>

      <?php
      $metrics = [
          ['label' => 'Utilisateurs inscrits', 'value' => $utiinscrit, 'icon' => 'users', 'note' => '+' . $utiinscritce_mois . ' ce mois'],
          ['label' => 'Utilisateurs actifs', 'value' => $utiactif, 'icon' => 'check'],
          ['label' => 'Comptes suspendus', 'value' => $utisuspendu, 'icon' => 'lock'],
      ];
      if ($pubsignal > 0) {
          $metrics[] = ['label' => 'Publications signalées', 'value' => $pubsignal, 'icon' => 'alert'];
      }
      include __DIR__ . '/../../partials/metrics.php';
      ?>

      <?php if ($pubsignal > 0 || $utienattente > 0): ?>
      <section class="alert-panel">
        <div class="alert-header">
          <span class="alert-label">Alertes</span>
          <span class="alert-badge">!</span>
        </div>
        <ul class="alert-list">
          <?php if ($pubsignal > 0): ?>
          <li><?php echo $pubsignal; ?> publications signalées en attente de modération</li>
          <?php endif; ?>
          <?php if ($utienattente > 0): ?>
          <li><?php echo $utienattente; ?> nouvelles demandes de compte à approuver</li>
          <?php endif; ?>
        </ul>
      </section>
      <?php endif; ?>
      <section class="bottom-cards">
        <article class="chart-card">
          <div class="card-title">Répartition par rôle</div>
          <div class="donut-chart" style="background:<?= $conic_gradient ?>" aria-hidden="true"></div>
          <div class="chart-legend">
            <?php foreach ($req_roles as $r):
              $pct = $total_users > 0 ? round(($r['total'] / $total_users) * 100) : 0;
            ?>
            <div class="legend-item">
              <span class="legend-color" style="background:<?= $colors[$r['role']] ?>"></span>
              <span><?= $labels[$r['role']] ?> (<?= $pct ?>%)</span>
            </div>
            <?php endforeach; ?>
          </div>
        </article>

        <article class="activity-card">
          <div class="card-title">Activité récente</div>
          <?php if (count($activities) == 0): ?>
            <div class="activity-item"><p>Aucune activité récente</p></div>
          <?php else: ?>
          <?php foreach ($activities as $act):
            $msg = match ($act['type']) {
              'inscription' => "s'est inscrit",
              'publication' => 'a publié une demande d\'aide : ' . htmlspecialchars($act['details1']),
              'proposition' => 'a proposé son aide sur : ' . htmlspecialchars($act['details1']),
              'badge'       => 'a obtenu le badge ' . htmlspecialchars($act['details1']),
              'validation'  => 'a validé la compétence ' . htmlspecialchars($act['details1']),
              default       => 'a fait une action'
            };
          ?>
          <div class="activity-item">
            <p><strong><?= htmlspecialchars($act['user_name']) ?></strong> <?= $msg ?></p>
            <span><?= timeAgo($act['date_action']) ?></span>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </article>
      </section>
    </main>
  </div>
  <script src="../../2-script/profile-menu.js"></script>
  
</body>

</html>