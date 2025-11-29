<?php
session_start();
require_once 'config.php';

// Vérification de connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- Initialisation des variables pour le Navbar et le reste du script ---
$id_user = $_SESSION['user_id']; // Variable de connexion principale
$type_user = $_SESSION['user_type'] ?? 'passager'; 
$user_name = $_SESSION['user_name'] ?? 'Utilisateur'; 
// ------------------------------------------------------------------------

if (!isset($_GET['id'])) {
    die("Réservation non spécifiée.");
}

$id_reservation = $_GET['id'];

// Récupération des détails
if ($type_user === 'passager') {
    $sql = "
        SELECT 
            r.id, r.statut, 
            r.places_reservees, /* Colonne réelle utilisée */
            r.id_trajet,
            t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.prix,
            u.nom AS conducteur_nom, u.prenom AS conducteur_prenom, u.telephone AS conducteur_tel
        FROM reservations r
        JOIN trajets t ON r.id_trajet = t.id
        JOIN utilisateurs u ON t.id_conducteur = u.id
        WHERE r.id = :id_reservation AND r.id_passager = :id_user
    ";
} else {
    // Si c'est un conducteur, il voit la réservation de son passager
    $sql = "
        SELECT 
            r.id, r.statut, 
            r.places_reservees, /* Colonne réelle utilisée */
            r.id_trajet,
            t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.prix,
            u.nom AS passager_nom, u.prenom AS passager_prenom, u.telephone AS passager_tel
        FROM reservations r
        JOIN trajets t ON r.id_trajet = t.id
        JOIN utilisateurs u ON r.id_passager = u.id
        WHERE r.id = :id_reservation AND t.id_conducteur = :id_user
    ";
}

$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id_reservation', $id_reservation, PDO::PARAM_INT);
$stmt->bindParam(':id_user', $id_user, PDO::PARAM_INT);
$stmt->execute();

$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    die("Réservation introuvable ou vous n'avez pas l'autorisation.");
}

// Logique pour déterminer le statut et le badge
$badge = match ($reservation['statut']) {
    'confirmée' => 'badge-status-confirmed',
    'en attente' => 'badge-status-waiting',
    'terminée' => 'badge-status-done',
    'annulée' => 'badge-status-cancelled',
    default => 'badge-status-waiting'
};

$is_future = $reservation['date_depart'] >= date('Y-m-d');

// Calcul du prix total réel
$prix_total = $reservation['prix'] * $reservation['places_reservees'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Réservation #<?= $reservation['id'] ?> - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root { --primary-green:#38c177; --light-green:#e6ffe6; --dark-gray:#444444; }
        body{background:#f8f9fa;font-family:"Poppins",sans-serif;color:var(--dark-gray);}
        
        /* --- Styles du Thème --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-navbar .nav-link { color: var(--dark-gray); margin: 0 10px; }
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green)!important; border-radius: 5px; padding: 8px 15px!important; }
        .custom-connexion-btn { background-color: var(--primary-green)!important; color: white!important; font-weight: bold; }

        /* --- Carte de Détails --- */
        .detail-card { background: #fff; border-radius: 15px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .detail-header { border-bottom: 2px solid var(--light-green); padding-bottom: 15px; margin-bottom: 25px; }
        .detail-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px dashed #eee; }
        .detail-item:last-child { border-bottom: none; }
        .detail-label { font-weight: 500; color: #555; display: flex; align-items: center; }
        .detail-value { font-weight: bold; }
        .icon-circle-sm { width: 40px; height: 40px; line-height: 40px; border-radius: 50%; background-color: var(--light-green); color: var(--primary-green); font-size: 18px; margin-right: 15px; text-align: center; }

        /* --- Statuts et Boutons --- */
        .badge-status-confirmed { background-color: var(--primary-green); color: white; }
        .badge-status-waiting { background-color: #ffc107; color: #333; }
        .badge-status-done { background-color: #6c757d; color: white; }
        .badge-status-cancelled { background-color: #dc3545; color: white; }
        .btn-action { font-weight: bold; padding: 10px 20px; border-radius: 10px; }

        /* Responsive */
        @media (max-width: 576px) {
            .detail-card { padding: 20px; }
            .detail-item { flex-direction: column; align-items: flex-start; }
            .detail-value { margin-top: 5px; }
            .action-group .btn { width: 100%; margin-bottom: 10px; }
        }
    </style>
</head>
<body>
<!-- NAVBAR ADAPTATIF -->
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
                    <!-- LIEN RÉSERVATIONS (ACTIF SUR CETTE PAGE) -->
                    <li class="nav-item"><a class="nav-link custom-active-link" href="reservations.php"><i class="fas fa-list-alt"></i> Réservations</a></li>
                    <li class="nav-item"><a class="nav-link" href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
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

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="reservations.php" class="btn btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Retour aux Réservations</a>

            <div class="detail-card">
                
                <div class="detail-header d-flex justify-content-between align-items-center">
                    <h1 class="fs-3 fw-bold text-dark">Réservation</h1>
                    <span class="badge rounded-pill <?= $badge ?> fs-6"><?= ucfirst($reservation['statut']) ?></span>
                </div>

                <!-- 1. Détails du Trajet -->
                <h4 class="fw-bold mt-4 mb-3 text-secondary">Informations du Trajet</h4>
                <div class="info-group">
                    <div class="detail-item">
                        <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-route"></i></div> Itinéraire</span>
                        <span class="detail-value"><?= $reservation['ville_depart'] ?> → <?= $reservation['ville_arrivee'] ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><div class="icon-circle-sm"><i class="far fa-calendar-alt"></i></div> Date & Heure</span>
                        <span class="detail-value"><?= $reservation['date_depart'] ?> à <?= substr($reservation['heure_depart'], 0, 5) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-users"></i></div> Places réservées</span>
                        <span class="detail-value"><?= $reservation['places_reservees'] ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-money-bill-wave"></i></div> </span>
                        <span class="detail-value"><?= number_format($reservation['prix'], 2) ?> DH</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-calculator"></i></div> Total Payé</span>
                        <span class="detail-value text-success fs-5"><?= number_format($prix_total, 2) ?> DH</span>
                    </div>
                </div>

                <!-- 2. Contact & Profil Associé -->
                <h4 class="fw-bold mt-4 mb-3 text-secondary">Profil Associé</h4>
                <?php if ($type_user === 'passager'): ?>
                    <div class="info-group">
                        <div class="detail-item">
                            <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-user-circle"></i></div> Conducteur</span>
                            <span class="detail-value"><?= $reservation['conducteur_prenom'] ?> <?= $reservation['conducteur_nom'] ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-phone-alt"></i></div> Téléphone</span>
                            <span class="detail-value"><a href="tel:<?= $reservation['conducteur_tel'] ?>" class="text-success"><?= $reservation['conducteur_tel'] ?></a></span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="info-group">
                        <div class="detail-item">
                            <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-user-circle"></i></div> Passager</span>
                            <span class="detail-value"><?= $reservation['passager_prenom'] ?> <?= $reservation['passager_nom'] ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label"><div class="icon-circle-sm"><i class="fas fa-phone-alt"></i></div> Téléphone</span>
                            <span class="detail-value"><a href="tel:<?= $reservation['passager_tel'] ?>" class="text-success"><?= $reservation['passager_tel'] ?></a></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- 3. Actions Rapides -->
                <div class="action-group text-center pt-4 mt-4 border-top">
                    <?php 
                    $is_future = $reservation['date_depart'] >= date('Y-m-d');
                    
                    // Annulation (Seulement passager, future, non annulée/terminée)
                    if ($type_user === 'passager' && $is_future && $reservation['statut'] !== 'annulée' && $reservation['statut'] !== 'terminée'): ?>
                        <form method="POST" action="reservations.php" class="d-inline-block mx-2">
                            <input type="hidden" name="annuler_id" value="<?= $reservation['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-action"><i class="fas fa-times-circle"></i> Annuler la Réservation</button>
                        </form>
                    <?php endif; ?>

                    <?php 
                    // Avis (Seulement passager, terminé)
                    if ($type_user === 'passager' && $reservation['statut'] === 'terminée'): ?>
                        <a href="avis.php?id_trajet=<?= $reservation['id_trajet'] ?>" class="btn btn-warning btn-action mx-2">
                            <i class="fas fa-star"></i> Laisser un Avis
                        </a>
                    <?php endif; ?>

                    <?php 
                    // Bouton Contacter (Toujours affiché si non annulé)
                    if ($reservation['statut'] !== 'annulée'): 
                        $tel = ($type_user === 'passager') ? $reservation['conducteur_tel'] : $reservation['passager_tel'];
                    ?>
                        <a href="tel:<?= $tel ?>" class="btn btn-outline-secondary btn-action mx-2">
                            <i class="fas fa-phone-alt"></i> Appeler
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
