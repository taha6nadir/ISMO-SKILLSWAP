<?php
$base = '../../';
require_once __DIR__ . '/../../partials/bootstrap.php';
require_role(['formateur']);

include("../../database/config.php");
try {
    $stagiairesActifs = $db->query("SELECT COUNT(*) FROM utilisateurs WHERE (role='stagiaire' OR role='mentor') AND statut='actif'")->fetchColumn();
    $competencesEnAttente = $db->query("SELECT COUNT(*) FROM validation_competence WHERE status='en_attente'")->fetchColumn();
    $aidesEchangees = $db->query("SELECT COUNT(*) FROM aide_effectuee")->fetchColumn();
    $aidesSemaine = $db->query("SELECT COUNT(*) FROM aide_effectuee WHERE date_intervention >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)")->fetchColumn();

    $competencesAValider = $db->query("SELECT vc.*, u.nom, u.prenom, c.nom AS nom_competence, vc.niveau FROM validation_competence vc JOIN utilisateurs u ON vc.id_user = u.id_user JOIN competences c ON vc.id_competence = c.id_competence WHERE vc.status='en_attente' ORDER BY vc.date_demande DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    $topStagiaires = $db->query("SELECT nom, prenom, score, filiere FROM utilisateurs WHERE statut='actif' AND (role='stagiaire' OR role='mentor') ORDER BY score DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    $competencesDemandees = $db->query("SELECT c.nom, COUNT(vc.id_competence) AS total FROM competences c JOIN validation_competence vc ON vc.id_competence = c.id_competence GROUP BY c.id_competence ORDER BY total DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    $maxDemande = $competencesDemandees ? max(array_column($competencesDemandees, 'total')) : 1;
} catch (PDOException $e) {
    echo "Erreur: " . $e->getMessage();
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="tableaubord.css">
    <title>ISMO SkillSwap – Tableau de bord formateur</title>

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
        <h1>Tableau de bord formateur</h1>
        <p>Vue d’ensemble de l’activité des stagiaires</p>
      </div>

      <?php
      $metrics = [
          ['label' => 'Stagiaires actifs', 'value' => $stagiairesActifs, 'icon' => 'users'],
          ['label' => 'Compétences en attente', 'value' => $competencesEnAttente, 'icon' => 'clipboard'],
          ['label' => 'Aides échangées', 'value' => $aidesEchangees, 'icon' => 'handshake', 'note' => '+' . $aidesSemaine . ' cette semaine'],
      ];
      include __DIR__ . '/../../partials/metrics.php';
      ?>

            <div class="panels-grid">
                <div class="panel">
                    <div class="panel-h">
                        <h2>Compétences à valider</h2><a href="../validecompetence/validecompetence.php"
                            style="color:var(--accent); text-decoration:none; font-size:13px; font-weight:600;">Voir
                            tout</a>
                    </div>
                    <?php if (count($competencesAValider) == 0): ?>
                        <div style="text-align:center;padding:24px;color:#a5a3bf;">Aucune compétence en attente</div>
                    <?php else: ?>
                        <?php foreach ($competencesAValider as $c): ?>
                            <div class="item-box">
                                <div class="item-top">
                                    <span style="font-weight:600;"><?php echo htmlspecialchars($c['nom_competence']); ?></span>
                                    <span class="tag"><?php echo htmlspecialchars($c['niveau'] ?? 'N/A'); ?></span>
                                </div>
                                <span
                                    style="color:#a5a3bf; font-size:13px;"><?php echo htmlspecialchars($c['prenom'] . ' ' . $c['nom']); ?></span>
                                <div class="btn-group">
                                    <a href="../validecompetence/valider.php?iduser=<?php echo $c['id_user']; ?>&idcompetence=<?php echo $c['id_competence']; ?>&id_validateur=<?php echo $_SESSION['id_user']; ?>"
                                        class="btn-action"
                                        style="background:#10b981;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;"><?= icon('check') ?></a>
                                    <a href="../validecompetence/refuser.php?iduser=<?php echo $c['id_user']; ?>&idcompetence=<?php echo $c['id_competence']; ?>&id_validateur=<?php echo $_SESSION['id_user']; ?>"
                                        class="btn-action"
                                        style="background:#f43f5e;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;"><?= icon('x') ?></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <div class="panel-h">
                        <h2>Top Stagiaires</h2>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <?php if (count($topStagiaires) == 0): ?>
                            <div style="text-align:center;padding:24px;color:#a5a3bf;">Aucun stagiaire</div>
                        <?php else: ?>
                            <?php foreach ($topStagiaires as $s): ?>
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div
                                            style="width:34px; height:34px; border-radius:50%; background:var(--accent); color:white; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700;">
                                            <?php echo substr($s['prenom'], 0, 1) . substr($s['nom'], 0, 1); ?>
                                        </div>
                                        <div>
                                            <div style="font-size:14px; font-weight:600;">
                                                <?php echo htmlspecialchars($s['prenom'] . ' ' . $s['nom']); ?>
                                            </div>
                                            <div style="font-size:11px; color:#a5a3bf;">
                                                <?php echo htmlspecialchars($s['filiere'] ?? 'N/A'); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span
                                        style="color:var(--accent); font-weight:700;"><?php echo (int) $s['score']; ?>pts</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-h">
                        <h2>Compétences demandées</h2>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php if (count($competencesDemandees) == 0): ?>
                            <div style="text-align:center;padding:24px;color:#a5a3bf;">Aucune donnée</div>
                        <?php else: ?>
                            <?php foreach ($competencesDemandees as $c): ?>
                                <div class="item-box" style="display:flex; justify-content:space-between; align-items:center;">
                                    <span style="font-weight:600;font-size:14px;"><?php echo htmlspecialchars($c['nom']); ?></span>
                                    <span class="tag" style="margin:0;"><?php echo (int)$c['total']; ?> demande<?php echo (int)$c['total'] > 1 ? 's' : ''; ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="../../2-script/profile-menu.js"></script>
    
    <script src="tableaubord.js"></script>
</body>

</html>