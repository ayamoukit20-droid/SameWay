<?php
session_start();
require_once 'config.php';

$feedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $feedback = '<div class="alert alert-danger">Veuillez remplir tous les champs.</div>';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_type'] = $user['type'];
            $_SESSION['user_name'] = $user['nom'];


            header('Location: index.php');
            exit;
        } else {
            $feedback = '<div class="alert alert-danger">L\'e-mail ou le mot de passe est incorrect.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - SameWay</title>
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

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 420px;
            padding: 40px 35px;
        }

        .login-title {
            font-weight: 700;
            font-size: 1.8rem;
            color: #2c3e50;
            text-align: center;
            margin-bottom: 10px;
        }

        .login-subtitle {
            text-align: center;
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 500;
            color: #444;
        }

        .form-control {
            border-radius: 12px;
            border: 1px solid #ced4da;
            padding: 10px 15px;
            font-size: 0.95rem;
        }

        .form-control:focus {
            border-color: #38c177;
            box-shadow: 0 0 0 0.2rem rgba(56, 193, 119, 0.25);
        }

        .btn-login {
            width: 100%;
            background-color: #38c177;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            font-size: 1rem;
            margin-top: 10px;
        }

        .btn-login:hover {
            background-color: #2fa864;
            transform: translateY(-2px);
        }

        .forgot-link {
            text-align: right;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .forgot-link a {
            color: #38c177;
            text-decoration: none;
        }

        .forgot-link a:hover {
            text-decoration: underline;
        }

        .extra-link {
            text-align: center;
            margin-top: 20px;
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
    </style>
</head>

<body>

    <div class="login-card">
        <h2 class="login-title">Connexion</h2>
        <p class="login-subtitle">Connectez-vous à votre compte SameWay</p>

        <?php if ($feedback) echo $feedback; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" name="email" placeholder="exemple@email.com" required>
            </div>

            <div class="mb-2">
                <label class="form-label">Mot de passe</label>
                <input type="password" class="form-control" name="password" placeholder="••••••••" required>
            </div>

            <div class="forgot-link">
                <a href="#">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn-login">Se connecter</button>

            <p class="extra-link mt-3">
                Pas encore de compte ? <a href="inscription.php">Inscrivez-vous</a>
            </p>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>