<?php
session_start();
require_once 'config.php';

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

// --- Initialisation des variables pour le Navbar et le reste du script ---
$id_user = $_SESSION['user_id']; // Variable de connexion principale (ID)
$type_user = $_SESSION['user_type'] ?? 'passager';
$user_name = $_SESSION['user_name'] ?? 'Utilisateur'; // Pour le message de bienvenue (si nécessaire)
// ------------------------------------------------------------------------

$message = '';
$user_data = [];

// 1. Récupération des données utilisateur (y compris les infos véhicule)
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
        // Devrait rarement arriver si l'utilisateur est connecté
        session_destroy();
        header('Location: connexion.php');
        exit;
    }
    
    // 2. Préparation des données spécifiques au Conducteur
    $driver_info = [];
    if ($type_user === 'conducteur') {
        // Les informations sont directement dans $user_data
        $driver_info['modele'] = $user_data['modele_voiture']; 
        $driver_info['immatriculation'] = $user_data['immatriculation'];
        // Note: La description n'existe pas dans la table
        $driver_info['description'] = 'N/A'; 
        
        // Simulation de la note (cette partie sera remplacée par le calcul des avis)
        $driver_info['note_moyenne'] = 4.5;
        
        if (empty($driver_info['modele'])) {
             $driver_info['modele'] = 'Non renseigné'; 
             $driver_info['immatriculation'] = 'N/A';
        }
    }
    
} catch (PDOException $e) {
    $message = '<div class="alert alert-danger">Erreur BDD: Impossible de charger le profil. ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fonction pour générer les étoiles
function renderStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating)) {
            $stars .= '<i class="fas fa-star"></i>'; // Étoile pleine
        } else if ($i - 0.5 <= $rating) {
            $stars .= '<i class="fas fa-star-half-alt"></i>'; // Demi-étoile
        } else {
            $stars .= '<i class="far fa-star"></i>'; // Étoile vide
        }
    }
    return $stars;
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-green: #38c177;
            --light-green: #e6ffe6;
            --dark-gray: #444444;
            --star-color: #ffc107;
        }
        body { background-color: #f8f9fa; font-family: "Poppins", sans-serif; color: var(--dark-gray); }

        /* --- Navbar & Thème --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-navbar .nav-link { color: var(--dark-gray); margin: 0 10px; }
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green)!important; border-radius: 5px; padding: 8px 15px!important; }
        .custom-connexion-btn { background-color: var(--primary-green)!important; color: white!important; font-weight: bold; }
        
        /* --- Conteneur de Profil --- */
        .profile-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 40px;
            margin: 50px auto;
        }
        .profile-header {
            text-align: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 25px;
            margin-bottom: 25px;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background-color: var(--light-green);
            color: var(--primary-green);
            border-radius: 50%;
            font-size: 40px;
            line-height: 100px;
            margin: 0 auto 15px auto;
        }
        .profile-name {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-green);
        }
        .profile-role {
            font-weight: 500;
            color: #777;
        }

        /* --- Blocs d'Information --- */
        .info-section {
            margin-bottom: 30px;
            padding: 15px;
            border: 1px solid var(--light-green);
            border-radius: 10px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #f0f0f0;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 500;
            color: #555;
        }
        .info-value {
            font-weight: bold;
        }
        
        /* --- Évaluation --- */
        .rating-stars {
            color: var(--star-color);
            font-size: 1.4rem;
        }

        /* Responsive Adjustments */
        @media (max-width: 576px) {
            .profile-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg custom-navbar">
    <div class="container">
        <a class="navbar-brand text-success fw-bold fs-4" href="index.php"><i class="fas fa-car"></i> SameWay</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="rechercher.php"><i class="fas fa-search"></i> Recherche</a></li>
                
                <?php if($id_user && $type_user === 'conducteur'): ?>
                    <li class="nav-item"><a class="nav-link" href="proposer.php"><i class="fas fa-plus"></i> Proposer</a></li>
                    <li class="nav-item"><a class="nav-link" href="trajets.php"><i class="fas fa-route"></i> Mes Trajets</a></li>
                <?php endif; ?>

                <?php if($id_user): ?>
                    <li class="nav-item"><a class="nav-link" href="reservations.php"><i class="fas fa-list-alt"></i> Réservations</a></li>
                    <li class="nav-item"><a class="nav-link custom-active-link" href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
                <?php endif; ?>
            </ul>
            <?php if($id_user): ?>
                <a href="deconnexion.php" class="btn btn-success custom-connexion-btn ms-2">Déconnexion</a>
            <?php else: ?>
                <a href="connexion.php" class="btn btn-success custom-connexion-btn">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <?= $message ?>
            <div class="profile-card">

                <!-- EN-TÊTE DU PROFIL -->
                <div class="profile-header">
                    <div class="profile-avatar"><i class="fas fa-user"></i></div>
                    <div class="profile-name"><?= htmlspecialchars($user_data['prenom'] . ' ' . $user_data['nom']) ?></div>
                    <div class="profile-role">
                        <?= ($type_user === 'conducteur') ? 'Conducteur certifié' : 'Passager enregistré' ?>
                    </div>
                    
                    <?php if ($type_user === 'conducteur'): ?>
                        <div class="mt-3">
                            <span class="rating-stars">
                                <?= renderStars($driver_info['note_moyenne'] ?? 0) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- BOUTONS D'ACTION RAPIDES -->
                <div class="d-flex justify-content-between mb-4 flex-wrap">
                    <a href="modifier_profil.php" class="btn btn-sm btn-outline-secondary mb-2 flex-grow-1 mx-1">
                        <i class="fas fa-edit me-1"></i> Modifier Infos
                    </a>
                    <?php if ($type_user === 'conducteur'): ?>
                        <a href="trajets.php" class="btn btn-sm btn-outline-success mb-2 flex-grow-1 mx-1">
                            <i class="fas fa-route me-1"></i> Mes Trajets
                        </a>
                    <?php endif; ?>
                    <a href="reservations.php" class="btn btn-sm btn-outline-primary mb-2 flex-grow-1 mx-1">
                        <i class="fas fa-list-alt me-1"></i> Mes Réservations
                    </a>
                </div>

                <!-- 1. BLOC D'INFORMATIONS DE BASE (Commun à tous) -->
                <div class="info-section">
                    <h4 class="fw-bold text-secondary mb-3"><i class="fas fa-info-circle me-2"></i> Coordonnées</h4>
                    <div class="info-item">
                        <span class="info-label">Email :</span>
                        <span class="info-value"><?= htmlspecialchars($user_data['email']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Téléphone :</span>
                        <span class="info-value"><?= htmlspecialchars($user_data['telephone']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Type de compte :</span>
                        <span class="info-value"><?= ($type_user === 'conducteur') ? 'Conducteur' : 'Passager' ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ville :</span>
                        <span class="info-value"><?= htmlspecialchars($user_data['ville'] ?? 'Non spécifiée') ?></span>
                    </div>
                </div>

                <!-- 2. BLOC SPÉCIFIQUE AU CONDUCTEUR (Données DYNAMIQUES) -->
                <?php if ($type_user === 'conducteur'): ?>
                    <div class="info-section">
                        <h4 class="fw-bold text-secondary mb-3"><i class="fas fa-car me-2"></i> Mon Véhicule</h4>
                        <div class="info-item">
                            <span class="info-label">Modèle :</span>
                            <span class="info-value"><?= htmlspecialchars($user_data['modele_voiture'] ?? 'Non renseigné') ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Immatriculation :</span>
                            <span class="info-value"><?= htmlspecialchars($user_data['immatriculation'] ?? 'N/A') ?></span>
                        </div>
                        <!-- Note: 'description' est simulée car elle n'est pas dans la table -->
                        <div class="info-item">
                            <span class="info-label">Description :</span>
                            <span class="info-value"><?= htmlspecialchars($driver_info['description'] ?? 'N/A') ?></span>
                        </div>
                        
                    </div>
                <?php endif; ?>
                
                <!-- LE BLOC STATISTIQUES EST RETIRÉ -->

            </div>
        </div>
    </div>
</div>

<footer class="py-3 text-center small text-muted mt-5">&copy; 2025 SameWay. Tous droits réservés.</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
