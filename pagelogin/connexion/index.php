<?php
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';
$rememberedEmail = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = $_POST['remember'] ?? '';
  $err = [];
  if (!isset($email) || empty($email))
    $err["email"] = "Veuillez remplir le champ email.";
  if (!isset($password) || empty($password))
    $err["password"] = "Veuillez remplir le champ mot de passe.";
  if (empty($err)) {
    include('../../database/config.php');
    $stmt = $db->prepare("SELECT * FROM utilisateurs  WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password, $user['motdepasse'])) {
      session_start();
      if ($user['statut'] === 'suspendu') {
        header("Location: index.php?error=Votre compte a été suspendu. Veuillez contacter l'administrateur.");
        exit();
      } elseif ($user['statut'] === 'en_attente') {
        header("Location: index.php?error=Votre compte est en attente de validation. Veuillez patienter ou contacter l'administrateur.");
        exit();
      }
      if (!empty($remember))
        setcookie('remember_email', $email, time() + 86400 * 30, '/', '', false, true);
      else
        setcookie('remember_email', '', time() - 3600, '/', '', false, true);
      $_SESSION['id_user'] = $user['id_user'];
      $_SESSION['nom'] = $user['nom'];
      $_SESSION['prenom'] = $user['prenom'];
      $_SESSION['email'] = $user['email'];
      $_SESSION['role'] = $user['role'];
      $_SESSION['score'] = $user['score'];
      $_SESSION['photo'] = $user['photo'];
      $_SESSION['filiere'] = $user['filiere'];
      $_SESSION['statut'] = $user['statut'];
      $_SESSION['note_moyenne'] = $user['note_moyenne'];
      $_SESSION['date_inscription'] = $user['date_inscription'];
      $redirect = match ($user['role']) {
        'stagiaire','mentor' => '../../stagiaire/tableaubord/index.php',
        'admin' => '../../admin/tableaubord/table.php',
        'formateur' => '../../formateur/tableaubord/tableaubord.php',
        default => '../../stagiaire/tableaubord/index.php'
      };
      header("Location: $redirect?msg=Connexion réussie !");
      exit();
    } else {
      header("Location: index.php?error=Email ou mot de passe incorrect.");
      exit();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ISMO-SkillSwap – Connexion</title>
  <link rel="stylesheet" href="../../1-css/style.css" />
  <link rel="stylesheet" href="../../1-css/auth.css" />
</head>

<body class="auth">
  <?php include __DIR__ . '/../../partials/auth-panel.php'; ?>

  <main class="right">
    <div class="card">
      <?php if ($msg): ?>
        <div id="toastMsg" class="toast success" role="status"><?php echo htmlspecialchars($msg); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div id="toastMsg" class="toast error" role="alert"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <h1>Connexion</h1>
      <p class="subtitle">Accédez à votre espace personnel</p>

      <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST">
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="votre.email@ismo.ma" autocomplete="email" value="<?= htmlspecialchars($rememberedEmail) ?>"
            <?= isset($err['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?> />
          <?php if (isset($err['email'])): ?>
            <div id="email-error" class="field-error" role="alert"><?= htmlspecialchars($err['email']) ?></div>
          <?php endif; ?>
        </div>
        <div class="field">
          <label for="password">Mot de passe</label>
          <div class="password-wrapper">
            <input type="password" id="password" name="password" placeholder="••••••••"
              autocomplete="current-password" <?= isset($err['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?> />
            <button type="button" class="toggle-pw" onclick="togglePassword('password', this)"
              aria-label="Afficher le mot de passe" aria-pressed="false">
              <?= icon('eye') ?>
            </button>
          </div>
          <?php if (isset($err['password'])): ?>
            <div id="password-error" class="field-error" role="alert"><?= htmlspecialchars($err['password']) ?></div>
          <?php endif; ?>
        </div>

        <div class="row-options">
          <label class="remember">
            <input type="checkbox" name="remember" id="remember" <?= $rememberedEmail ? 'checked' : '' ?> />
            <span>Se souvenir de moi</span>
          </label>
        </div>
        <button class="btn-primary">Se connecter</button>
        <p class="register">Pas encore de compte ? <a href="../inscription/inscription.php">S'inscrire</a></p>
      </form>
    </div>
  </main>


  <script>
    function dismissToast() {
      var t = document.getElementById('toastMsg');
      if (t) {
        t.classList.add('toast-hide');
        setTimeout(function () {
          t.remove();
        }, 400);
      }
    }
    <?php if ($msg || $error): ?>
      setTimeout(dismissToast, 4500);
    <?php endif; ?>
    function togglePassword(inputId, btnEl) {
      const input = document.getElementById(inputId);
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      btnEl.classList.toggle('visible', visible);
      btnEl.setAttribute('aria-pressed', String(visible));
    }
  </script>

</body>

</html>
