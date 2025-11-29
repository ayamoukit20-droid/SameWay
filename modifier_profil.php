<?php
session_start();
require_once 'config.php';

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

$id_user = $_SESSION['user_id'];
$type_user = $_SESSION['user_type'] ?? 'passager';
$message = '';
$user_data = [];

// 1. Récupération des données utilisateur (pour pré-remplir le formulaire)
try {
    $stmt = $pdo->prepare("
        SELECT 
            nom, prenom, email, telephone, type, 
            modele_voiture, immatriculation, ville 
        FROM utilisateurs 
        WHERE id = ?
    ");
    $stmt->execute([$id_user]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_data) {
        session_destroy();
        header('Location: connexion.php');
        exit;
    }
    
} catch (PDOException $e) {
    $message = '<div class="alert alert-danger">Erreur BDD: Impossible de charger le profil.</div>';
}

// 2. Gestion de la soumission du formulaire (Mise à jour)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_data) {
    
    // Nettoyage et récupération des champs communs
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    // NOTE: Le mot de passe n'est plus traité ici

    $errors = [];

    // Validation des champs obligatoires
    if (empty($nom) || empty($prenom) || empty($email) || empty($telephone)) {
        $errors[] = "Tous les champs de contact doivent être remplis.";
    }

    // Champs spécifiques au conducteur
    $modele_voiture = null;
    $immatriculation = null;
    
    if ($type_user === 'conducteur') {
        $modele_voiture = trim($_POST['modele_voiture'] ?? '');
        $immatriculation = trim($_POST['immatriculation'] ?? '');

        if (empty($modele_voiture) || empty($immatriculation)) {
             $errors[] = "Le modèle de voiture et l'immatriculation sont requis pour les conducteurs.";
        }
    }

    if (empty($errors)) {
        try {
            $fields = [
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'ville' => $ville,
                'id' => $id_user
            ];
            
            // Requête SQL sans la colonne mot_de_passe
            $sql = "UPDATE utilisateurs SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, ville = :ville";
            
            // Ajouter les champs spécifiques au conducteur
            if ($type_user === 'conducteur') {
                $sql .= ", modele_voiture = :modele_voiture, immatriculation = :immatriculation";
                $fields['modele_voiture'] = $modele_voiture;
                $fields['immatriculation'] = $immatriculation;
            }
            
            $sql .= " WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($fields);
            
            $message = '<div class="alert alert-success">Vos informations ont été mises à jour avec succès.</div>';
            
            // Recharger les données pour que le formulaire soit à jour
            $user_data['nom'] = $nom;
            $user_data['prenom'] = $prenom;
            $user_data['email'] = $email;
            $user_data['telephone'] = $telephone;
            $user_data['ville'] = $ville;
            $user_data['modele_voiture'] = $modele_voiture;
            $user_data['immatriculation'] = $immatriculation;

        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Erreur de mise à jour : ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        // Si erreur, on recharge les données POST pour que l'utilisateur ne perde pas sa saisie
        $message = '<div class="alert alert-danger"><ul><li>' . implode('</li><li>', $errors) . '</li></ul></div>';
        $user_data['nom'] = $nom;
        $user_data['prenom'] = $prenom;
        $user_data['email'] = $email;
        $user_data['telephone'] = $telephone;
        $user_data['ville'] = $ville;
        $user_data['modele_voiture'] = $modele_voiture;
        $user_data['immatriculation'] = $immatriculation;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le Profil - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-green: #38c177;
            --light-green: #e6ffe6;
            --dark-gray: #444444;
            --input-bg: #f5f7fa;
        }
        body { background-color: #f8f9fa; font-family: "Poppins", sans-serif; color: var(--dark-gray); }

        /* --- Navbar & Thème --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-connexion-btn { background-color: var(--primary-green)!important; color: white!important; font-weight: bold; }

        /* --- Carte de Formulaire --- */
        .form-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 40px;
            margin: 50px auto;
        }
        .form-card h1 {
            color: var(--primary-green);
            font-weight: bold;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px;
            background-color: var(--input-bg);
            border: 1px solid #ddd;
        }
        .form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(56, 193, 119, 0.25);
        }
        .btn-save {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
            font-weight: bold;
            padding: 12px;
            border-radius: 10px;
        }
        .btn-save:hover {
            background-color: #2fa864;
            border-color: #2fa864;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .form-card { padding: 20px; }
            .btn-save { width: 100%; }
        }
    </style>
</head>
<body>



<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="profil.php" class="btn btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Retour au Profil</a>

            <div class="form-card">
                <h1 class="mb-4 text-center">Modifier mes informations</h1>
                
                <?= $message ?>

                <form method="POST" action="modifier_profil.php">
                    
                    <h4 class="fw-bold text-secondary mb-3"><i class="fas fa-user me-2"></i> Informations personnelles</h4>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="prenom" class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($user_data['prenom']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="nom" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($user_data['nom']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user_data['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="telephone" class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($user_data['telephone']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="ville" class="form-label">Ville</label>
                            <input type="text" class="form-control" id="ville" name="ville" value="<?= htmlspecialchars($user_data['ville'] ?? '') ?>" placeholder="Votre ville actuelle">
                        </div>
                    </div>

                    <!-- BLOC SPÉCIFIQUE AU CONDUCTEUR -->
                    <?php if ($type_user === 'conducteur'): ?>
                        <h4 class="fw-bold text-secondary mb-3"><i class="fas fa-car me-2"></i> Informations du Véhicule</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="modele_voiture" class="form-label">Modèle de Voiture</label>
                                <input type="text" class="form-control" id="modele_voiture" name="modele_voiture" value="<?= htmlspecialchars($user_data['modele_voiture'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="immatriculation" class="form-label">Immatriculation</label>
                                <input type="text" class="form-control" id="immatriculation" name="immatriculation" value="<?= htmlspecialchars($user_data['immatriculation'] ?? '') ?>" required>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- MODIFICATION DU MOT DE PASSE (Optionnel) -->
                    <!-- SECTION RETIRÉE COMME DEMANDÉ -->

                    <div class="text-center">
                        <button type="submit" class="btn btn-success btn-lg btn-save"><i class="fas fa-save me-2"></i> Enregistrer les modifications</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<footer class="py-3 text-center small text-muted mt-5">&copy; 2025 SameWay. Tous droits réservés.</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
