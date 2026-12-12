<?php
function optimize_uploaded_photo(string $path, string $ext): void
{
    if (!function_exists('imagecreatetruecolor')) {
        return;
    }
    $info = @getimagesize($path);
    if (!$info) {
        return;
    }
    [$width, $height] = $info;
    $max = 400;
    if ($width <= $max && $height <= $max) {
        return;
    }
    $ratio = min($max / $width, $max / $height);
    $newW = max(1, (int) round($width * $ratio));
    $newH = max(1, (int) round($height * $ratio));
    $source = match ($ext) {
        'jpg' => @imagecreatefromjpeg($path),
        'png' => @imagecreatefrompng($path),
        'webp' => @imagecreatefromwebp($path),
        default => null,
    };
    if (!$source) {
        return;
    }
    $canvas = imagecreatetruecolor($newW, $newH);
    if ($ext === 'png' || $ext === 'webp') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefilledrectangle($canvas, 0, 0, $newW, $newH, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
    }
    imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);
    match ($ext) {
        'jpg' => imagejpeg($canvas, $path, 82),
        'png' => imagepng($canvas, $path, 7),
        'webp' => imagewebp($canvas, $path, 82),
        default => null,
    };
    imagedestroy($source);
    imagedestroy($canvas);
}

$err = [];
$photo_ext = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'] ?? '';
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $email = $_POST['email'] ?? '';
    $filiere = $_POST['filiere'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms = $_POST['terms'] ?? '';
    $err = [];
    if (!in_array($role, ['stagiaire', 'formateur'], true))$err["role"] = "le rôle est obligatoire";
    if (!isset($nom) || $nom == "")$err["nom"] = "le nom est obligatoire";
    else if (!preg_match("/^[a-zA-Z]+$/", $nom))$err["nom"] = "le nom ne doit contenir que des lettres";
    if (!isset($prenom) || $prenom == "")$err["prenom"] = "le prénom est obligatoire";
    else if (!preg_match("/^[a-zA-Z]+$/", $prenom))$err["prenom"] = "le prénom ne doit contenir que des lettres";
    if (!isset($email) || $email == "")$err["email"] = "l'email est obligatoire";
    else if (!preg_match("/^[a-zA-Z0-9._%+-]+@ismo\.ma$/", $email))$err["email"] = "l'email doit être au format ismo.ma";
    else {
        include("../../database/config.php");
        $req = $db->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $req->execute([$email]);
        if ($req->rowCount() > 0)$err["email"] = "cet email est déjà utilisé";
    }
    if (strtolower($role) == "stagiaire" && (!isset($filiere) || $filiere == ""))$err["filiere"] = "la filière est obligatoire";
    if (!isset($password) || $password == "")$err["password"] = "le mot de passe est obligatoire";
    else if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/", $password))$err["password"] = "le mot de passe doit contenir au moins une lettre majuscule et une lettre minuscule, un chiffre et doit être d'au moins 8 caractères";
    if (!isset($confirm_password) || $confirm_password == "")$err["confirm_password"] = "la confirmation du mot de passe est obligatoire";
    else if ($confirm_password != $password)$err["confirm_password"] = "la confirmation ne correspond pas au mot de passe";
    if (!isset($terms) || !$terms)$err["terms"] = "vous devez accepter les conditions d'utilisation";
    if (!empty($_FILES['photo']['name'])) {
        $allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $imageInfo = @getimagesize($_FILES['photo']['tmp_name']);
        if (!$imageInfo || !isset($allowedTypes[$imageInfo[2]])) {
            $err['photo'] = "le format de la photo doit être jpg, jpeg, png ou webp";
        } elseif ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
            $err['photo'] = "la taille de la photo doit être inférieure ou égale à 2Mo";
        } else {
            $photo_ext = $allowedTypes[$imageInfo[2]];
        }
    }
    if (empty($err)) {
        $nom = htmlspecialchars(trim($nom));
        $prenom = htmlspecialchars(trim($prenom));
        $email = htmlspecialchars(trim($email));
        $password = trim($password);
        $confirm_password = trim($confirm_password);
        $filiere = htmlspecialchars(trim($filiere));
        $role = htmlspecialchars(trim($role));
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $date = date('Y-m-d H:i:s');
        $statut = "en_attente";
        #deplacement de la photo de profil dans le dossier photos
        $photo_path = '';
        if (!empty($_FILES['photo']['name']) && $photo_ext !== '') {
            if (!is_dir('../photo')) {
                mkdir('../photo', 0775, true);
            }
            $photo_path = bin2hex(random_bytes(8)) . '.' . $photo_ext;
            $destination = "../photo/" . $photo_path;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                header("Location: ../connexion/index.php?error=Erreur lors de l'upload de la photo");
                exit();
            }
            optimize_uploaded_photo($destination, $photo_ext);
        }
        try {
            $req = $db->prepare("INSERT INTO utilisateurs(nom, prenom, email, motdepasse,role,photo, filiere,statut, date_inscription) VALUES(?,?,?,?,?,?,?,?,?)");
            $req->execute([$nom, $prenom, $email, $password_hash, $role, $photo_path, $filiere, $statut, $date]);
            if ($req == false) {
                header("Location: ../connexion/index.php?error=Erreur lors de l'inscription");
                exit();
            } else {
                header("Location: ../connexion/index.php?msg=Inscription réussie, en attente de validation par l'administrateur");
                exit();
            }
        } catch (PDOException $e) {
            die("Erreur lors de l'inscription : " . $e->getMessage());
        }
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>ISMO-SkillSwap – Inscription</title>
    <link rel="stylesheet" href="../../1-css/style.css">
    <link rel="stylesheet" href="../../1-css/auth.css">
    <link rel="stylesheet" href="inscription.css">
</head>

<body class="auth">
    <?php include __DIR__ . '/../../partials/auth-panel.php'; ?>

    <main class="right">
        <div class="step <?= !empty($err) ? '' : 'active' ?>" id="step-role">
            <div class="role-step">
                <h1>Inscription</h1>
                <p class="subtitle">Choisissez votre rôle pour commencer</p>
                <div class="role-cards">
                    <button type="button" class="role-card" data-role="stagiaire" aria-pressed="false" onclick="selectRole(this)">
                        <span class="role-icon"><?= icon('graduation') ?></span>
                        <span class="role-info"><strong>Stagiaire</strong><span>Apprenez, échangez des compétences et progressez avec vos pairs</span></span>
                        <span class="role-check" aria-hidden="true"></span>
                    </button>

                    <button type="button" class="role-card" data-role="formateur" aria-pressed="false" onclick="selectRole(this)">
                        <span class="role-icon"><?= icon('presentation') ?></span>
                        <span class="role-info"><strong>Formateur</strong><span>Encadrez les stagiaires et partagez votre expertise professionnelle</span></span>
                        <span class="role-check" aria-hidden="true"></span>
                    </button>

                </div>

                <button class="btn-continue" id="btn-continue" type="button" disabled onclick="goToForm()">Continuer →</button>
                <p class="login-link" style="margin-top:20px">Déjà un compte ? <a href="../connexion/index.php">Se
                        connecter</a></p>
            </div>
        </div>

        <div class="step <?= !empty($err) ? 'active' : '' ?>" id="step-form">
            <div class="card">
                <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" enctype="multipart/form-data">
                    <div class="card-header">
                        <h1>Inscription</h1>
                        <p class="subtitle">Créez votre compte SkillSwap</p>
                    </div>

                    <button type="button" class="role-badge" onclick="goBack()" aria-label="Changer de rôle">
                        <?= icon('arrow-left') ?>
                        <span id="badge-label">Stagiaire</span>
                    </button>

                    <div class="row-2">
                        <div class="field">
                            <label for="nom">Nom</label>
                            <input type="text" name="nom" id="nom" value="<?php if (isset($_POST['nom']))
                                echo htmlspecialchars($_POST['nom']); ?>"
                                placeholder="Nom de famille" />
                            <?php if (isset($err["nom"]))
                                echo "<div style='color:red'>" . $err["nom"] . "</div>"; ?>
                        </div>
                        <div class="field">
                            <label for="prenom">Prénom</label>
                            <input type="text" name="prenom" id="prenom"
                                value="<?php if (isset($_POST['prenom']))
                                    echo htmlspecialchars($_POST['prenom']); ?>"
                                placeholder="Prénom" />
                            <?php if (isset($err["prenom"]))
                                echo "<div style='color:red'>" . $err["prenom"] . "</div>"; ?>
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email"
                            value="<?php if (isset($_POST['email']))
                                echo htmlspecialchars($_POST['email']); ?>"
                            placeholder="votre.email@ismo.ma" />
                        <?php if (isset($err["email"]))
                            echo "<div style='color:red'>" . $err["email"] . "</div>"; ?>
                    </div>

                    <div class="field filiere-field" id="filiere-field">
                        <label for="filiere">Filière</label>
                        <div class="select-wrap">

                            <select name="filiere" id="filiere">
                                <option value="">-- les choix --</option>
                                <option value="DEV 101">DEV 101 - Développement Digital</option>
                                <option value="INF 201">INF 201 - Infrastructure & Cloud</option>
                                <option value="AI 101">AI 101 - Intelligence Artificielle</option>
                                <option value="SEC 501">SEC 501 - Cybersécurité</option>
                            </select>
                            <?php if (isset($err["filiere"]))
                                echo "<div style='color:red'>" . $err["filiere"] . "</div>"; ?>
                        </div>
                    </div>
                    <div class="field photo-field">
                        <label for="photoInput">Photo de profil</label>
                        <button type="button" class="photo-upload" id="photoUpload" onclick="document.getElementById('photoInput').click()">
                            <span class="photo-upload-content" id="photoContent">
                                <span class="photo-icon">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" />
                                        <circle cx="12" cy="13" r="4" />
                                    </svg></span>
                                <span class="photo-text">Ajouter une photo</span>
                                <span class="photo-hint">JPG, PNG ou WEBP - Max 2 Mo</span></span>
                        </button>
                        <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp" hidden onchange="previewPhoto(event)" />
                        <?php if (isset($err["photo"]))
                            echo "<div style='color:red'>" . $err["photo"] . "</div>"; ?>
                    </div>
                    <div class="field">
                        <label for="password">Mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password"
                                value="<?php if (isset($_POST['password']))
                                    echo htmlspecialchars($_POST['password']); ?>"
                                placeholder="••••••••" />
                            <button type="button" class="toggle-pw" onclick="togglePassword('password', this)"
                                aria-label="Afficher le mot de passe">
                                <?= icon('eye') ?>
                            </button>
                        </div>
                        <?php if (isset($err["password"]))
                            echo "<div style='color:red'>" . $err["password"] . "</div>"; ?>
                    </div>

                    <div class="field">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password"
                                value="<?php if (isset($_POST['confirm_password']))
                                    echo htmlspecialchars($_POST['confirm_password']); ?>"
                                placeholder="••••••••" />
                            <button type="button" class="toggle-pw" onclick="togglePassword('confirm_password', this)"
                                aria-label="Afficher le mot de passe">
                                <?= icon('eye') ?>
                            </button>
                        </div>
                        <?php if (isset($err["confirm_password"]))
                            echo "<div style='color:red'>" . $err["confirm_password"] . "</div>"; ?>
                    </div>

                    <div class="terms">
                        <input type="checkbox" name="terms" id="terms-check" aria-label="Accepter les conditions d’utilisation et la politique de confidentialité" />
                        <span>J'accepte les <a href="#">conditions d'utilisation</a> et la <a href="#">politique
                                deconfidentialité</a></span>
                        <?php if (isset($err["terms"]))
                            echo "<div style='color:red'>" . $err["terms"] . "</div>"; ?>
                    </div>

                    <input type="hidden" name="role" id="role-input"
                        value="<?php if (isset($_POST['role']))
                            echo htmlspecialchars($_POST['role']); ?>" />
                    <input type="submit" name="cre" class="btn-primary" id="btn-create-account"
                        value="Créer mon compte" />
                    <p class="login-link">Déjà un compte ? <a href="../connexion/index.php">Se connecter</a></p>
                    <?php if (isset($_GET['error']))
                        echo "<div style='color:red;text-align:center;margin-top:10px'>" . htmlspecialchars($_GET['error']) . "</div>"; ?>
                </form>
            </div>
        </div>

    </main>


    <script>
        let selectedRole = null;

        const roleLabels = {
            stagiaire: {
                label: 'Stagiaire'
            },
            formateur: {
                label: 'Formateur'
            },
            admin: {
                label: 'Administrateur'
            }
        };

        function selectRole(card) {
            document.querySelectorAll('.role-card').forEach(option => {
                option.classList.toggle('selected', option === card);
                option.setAttribute('aria-pressed', String(option === card));
            });
            selectedRole = card.dataset.role;
            const btn = document.getElementById('btn-continue');
            btn.classList.add('enabled');
            btn.disabled = false;
        }

        function goToForm() {
            if (!selectedRole) return;

            document.getElementById('badge-label').textContent = roleLabels[selectedRole].label;
            document.getElementById('role-input').value = selectedRole;

            const filiereField = document.getElementById('filiere-field');
            filiereField.classList.toggle('hidden', selectedRole !== 'stagiaire');


            document.getElementById('step-role').classList.remove('active');
            document.getElementById('step-form').classList.add('active');
            document.getElementById('nom').focus();
        }

        function goBack() {
            document.getElementById('step-form').classList.remove('active');
            document.getElementById('step-role').classList.add('active');
            const selectedCard = Array.from(document.querySelectorAll('.role-card')).find(card => card.dataset.role === selectedRole);
            if (selectedCard) {
                selectRole(selectedCard);
                selectedCard.focus();
            }
        }

        window.addEventListener('DOMContentLoaded', function () {
            var stepForm = document.getElementById('step-form');
            if (stepForm.classList.contains('active')) {
                var roleInput = document.getElementById('role-input');
                if (Object.hasOwn(roleLabels, roleInput.value)) {
                    selectedRole = roleInput.value;

                    document.getElementById('badge-label').textContent = roleLabels[selectedRole].label;
                    document.getElementById('filiere-field').classList.toggle('hidden', selectedRole !== 'stagiaire');
                }
            }
        });
        function togglePassword(inputId, btnEl) {
            var inp = document.getElementById(inputId);
            if (inp.type === 'password') {
                inp.type = 'text';
                btnEl.classList.add('visible');
            } else {
                inp.type = 'password';
                btnEl.classList.remove('visible');
            }
        }

        function previewPhoto(event) {
            var file = event.target.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                const upload = document.getElementById('photoUpload');
                let preview = upload.querySelector('.photo-preview');
                if (!preview) {
                    preview = new Image();
                    preview.className = 'photo-preview';
                    preview.alt = 'Aperçu de la photo';
                    upload.appendChild(preview);
                }
                preview.src = e.target.result;
                upload.classList.add('has-image');
            };
            reader.readAsDataURL(file);
        }

    </script>
</body>

</html>
