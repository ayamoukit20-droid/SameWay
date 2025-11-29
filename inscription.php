<?php
session_start();
require_once 'config.php'; // ta connexion PDO

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupérer et sécuriser les champs
    $nom        = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $telephone  = trim($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirmPassword'] ?? '';
    $type       = $_POST['userType'] ?? 'passager';
    $modele     = trim($_POST['carModel'] ?? null);
    $immatricu  = trim($_POST['carPlate'] ?? null);

    // 1. Validation des champs
    if (!$nom || !$email || !$telephone || !$password || !$confirm) {
        $errors[] = "Tous les champs obligatoires doivent être remplis.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    }

    if ($password !== $confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    }

    if ($type === 'conducteur') {
        if (!$modele || !$immatricu) {
            $errors[] = "Les champs modèle et immatriculation sont obligatoires pour les conducteurs.";
        }
    }

    // 2. Vérifier si l'email existe déjà
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Cet email est déjà utilisé.";
        }
    }

    // 3. Insérer l'utilisateur
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO utilisateurs 
            (nom, prenom, email, mot_de_passe, telephone, type, modele_voiture, immatriculation) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        // Séparer nom complet en nom/prénom simple
        $parts = explode(' ', $nom, 2);
        $prenom = $parts[1] ?? '';
        $nom    = $parts[0] ?? $nom;

        $stmt->execute([
            $nom,
            $prenom,
            $email,
            $hash,
            $telephone,
            $type,
            $modele,
            $immatricu
        ]);

        $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            font-family: "Poppins", sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 40px 10px;
            overflow-y: auto;
        }

        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 520px;
            padding: 40px 35px;
            transition: all 0.3s ease;
            opacity: 0;
            transform: scale(0.9);
            animation: appear 0.8s ease forwards;
        }

        @keyframes appear {
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .register-title {
            font-weight: 700;
            font-size: 1.8rem;
            color: #2c3e50;
            text-align: center;
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 500;
            color: #444;
        }

        .form-control,
        .form-select,
        textarea {
            border-radius: 12px;
            border: 1px solid #ced4da;
            padding: 10px 15px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus,
        .form-select:focus,
        textarea:focus {
            border-color: #38c177;
            box-shadow: 0 0 0 0.2rem rgba(56, 193, 119, 0.25);
        }

        .btn-register {
            width: 100%;
            background-color: #38c177;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: 0.3s;
            margin-top: 10px;
        }

        .btn-register:hover {
            background-color: #2fa864;
            transform: translateY(-2px);
        }

        .extra-link {
            text-align: center;
            margin-top: 15px;
            font-size: 0.9rem;
        }

        .extra-link a {
            color: #38c177;
            text-decoration: none;
            font-weight: 600;
        }

        .extra-link a:hover {
            text-decoration: underline;
        }

        .user-type-btns {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }

        .user-btn {
            flex: 1;
            text-align: center;
            border: 2px solid #38c177;
            border-radius: 12px;
            padding: 10px;
            margin: 0 5px;
            cursor: pointer;
            font-weight: 600;
            color: #38c177;
            background-color: white;
            transition: all 0.3s ease;
        }

        .user-btn:hover {
            background-color: #e8f5ec;
        }

        .user-btn.active {
            background-color: #38c177;
            color: white;
            box-shadow: 0 4px 10px rgba(56, 193, 119, 0.3);
        }

        /* Barre de force du mot de passe */
        .password-strength {
            height: 8px;
            border-radius: 4px;
            margin-top: 5px;
        }

        .strength-weak {
            background-color: #ff4d4d;
            width: 33%;
        }

        .strength-medium {
            background-color: #ff9900;
            width: 66%;
        }

        .strength-strong {
            background-color: #38c177;
            width: 100%;
        }
    </style>

</head>

<body>
    <div class="register-card">
        <h2 class="register-title">Créer un compte</h2>

        <div id="registerFeedbackContainer">
            <?php if ($errors): ?>
                <div class="alert alert-danger mt-3">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err) echo "<li>$err</li>"; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success mt-3">
                    <?= $success ?> 
                  
                </div>
            <?php endif; ?>
        </div>

        <form method="POST" id="registerForm">
            <input type="hidden" name="userType" id="userTypeInput" value="passager">

            <div class="mb-3">
                <label class="form-label">Nom complet</label>
                <input type="text" class="form-control" name="name" id="nameInput" placeholder="Entrez votre nom complet" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" name="email" id="emailInput" placeholder="exemple@gmail.com" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Numéro de téléphone</label>
                <input type="tel" class="form-control" name="phone" id="phoneInput" pattern="[0-9]{10}" placeholder="Ex : 0612345678" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Mot de passe</label>
                <input type="password" class="form-control" name="password" id="password" placeholder="Créez un mot de passe" required>
                <div id="passwordStrength" class="password-strength"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirmer le mot de passe</label>
                <input type="password" class="form-control" name="confirmPassword" id="confirmPassword" placeholder="Répétez votre mot de passe" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Vous êtes :</label>
                <div class="user-type-btns">
                    <div id="btnPassager" class="user-btn active" data-type="passager">Passager</div>
                    <div id="btnConducteur" class="user-btn" data-type="conducteur">Conducteur</div>
                </div>
            </div>

            <div id="driverFields" style="display: none;">
                <div class="mb-3 mt-3">
                    <label class="form-label">Modèle de voiture</label>
                    <input type="text" class="form-control" name="carModel" id="carModelInput" placeholder="Ex : Dacia Sandero">
                </div>

                <div class="mb-3">
                    <label class="form-label">Numéro d'immatriculation</label>
                    <input type="text" class="form-control" name="carPlate" id="carPlateInput" placeholder="Ex : 1234-A-56">
                </div>
            </div>

            <button type="submit" class="btn-register">S'inscrire</button>
            <p class="extra-link mt-3">
                Déjà inscrit ? <a href="connexion.php">Se connecter</a>
            </p>
        </form>
    </div>

    <script>
        const btnPassager = document.getElementById('btnPassager');
        const btnConducteur = document.getElementById('btnConducteur');
        const driverFields = document.getElementById('driverFields');
        const userTypeInput = document.getElementById('userTypeInput');

        function selectUserType(type) {
            userTypeInput.value = type;
            if (type === 'conducteur') {
                btnConducteur.classList.add('active');
                btnPassager.classList.remove('active');
                driverFields.style.display = 'block';
                document.getElementById('carModelInput').required = true;
                document.getElementById('carPlateInput').required = true;
            } else {
                btnPassager.classList.add('active');
                btnConducteur.classList.remove('active');
                driverFields.style.display = 'none';
                document.getElementById('carModelInput').required = false;
                document.getElementById('carPlateInput').required = false;
            }
        }

        btnPassager.addEventListener('click', () => selectUserType('passager'));
        btnConducteur.addEventListener('click', () => selectUserType('conducteur'));
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>