<?php
session_start();
require_once 'config.php';

// Vérification de connexion
if (!isset($_SESSION['user_id'])) {
 header('Location: login.php');
 exit;
}

$id_user = $_SESSION['user_id'];
$type_user = $_SESSION['user_type'] ?? 'passager'; // "passager" ou "conducteur"

// 🔹 GESTION de l'ANNULATION (Logique conservée ici car c'est la cible du POST)
if (isset($_POST['annuler_id'])) {
 $id_reservation = $_POST['annuler_id'];
 
 $stmt = $pdo->prepare("UPDATE reservations SET statut = 'annulée' WHERE id = ?");
 $stmt->execute([$id_reservation]);
 
    // Redirection avec un message de succès
    header("Location: reservations.php?msg=Réservation+annulée+avec+succès.");
    exit;
}

// 🔹 Récupération de TOUTES les réservations (pour les passagers et les conducteurs)
if ($type_user === 'passager') {
 $sql = "
  SELECT r.id, r.statut, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.prix, 
   u.nom AS conducteur_nom, u.prenom AS conducteur_prenom
  FROM reservations r
  JOIN trajets t ON r.id_trajet = t.id
  JOIN utilisateurs u ON t.id_conducteur = u.id
  WHERE r.id_passager = ?
  ORDER BY t.date_depart DESC, t.heure_depart DESC
 ";
} else {
 // Logique pour le conducteur (voir ses réservations reçues pour ses trajets)
 $sql = "
  SELECT r.id, r.statut, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.prix,
   u.nom AS passager_nom, u.prenom AS passager_prenom
  FROM trajets t
  JOIN reservations r ON t.id = r.id_trajet
  JOIN utilisateurs u ON r.id_passager = u.id
  WHERE t.id_conducteur = ?
  ORDER BY t.date_depart DESC, t.heure_depart DESC
 ";
}

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_user]);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d'); // Utilisé pour le style (trajet passé)

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Réservations - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-green: #38c177;
            --light-green: #e6ffe6;
            --dark-gray: #444444;
        }
        body { background-color: #f8f9fa; font-family: "Poppins", sans-serif; color: var(--dark-gray); }

        /* --- Navbar & Thème --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-navbar .nav-link { color: var(--dark-gray); margin: 0 10px; }
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green)!important; border-radius: 5px; padding: 8px 15px!important; }
        .custom-connexion-btn { background-color: var(--primary-green)!important; border-color: var(--primary-green)!important; color: white!important; font-weight: bold; }

        /* --- Tableau de Bord --- */
        .reservation-container { background: #fff; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 30px; }
        .nav-tabs .nav-link { color: var(--dark-gray); font-weight: bold; border-color: #eee; }
        
        /* Style des lignes de réservation */
        .reservation-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 15px 20px; 
            margin-bottom: 15px; 
            background: #fff; 
            border: 1px solid #eee; 
            border-left: 5px solid var(--primary-green); 
            border-radius: 10px; 
            transition: all 0.3s; 
        }
        .reservation-item.passed { border-left-color: #ccc; opacity: 0.8; }

        .reservation-item:hover { box-shadow: 0 4px 10px rgba(0,0,0,0.1); transform: translateY(-2px); border-left-color: var(--dark-gray); }
        .item-info { flex-grow: 1; }
        .item-route { font-weight: bold; font-size: 1.1rem; }
        .item-date-time { font-size: 0.9rem; color: #555; }
        
        /* Statuts */
        .badge-status-confirmed { background-color: var(--primary-green); color: white; }
        .badge-status-waiting { background-color: #ffc107; color: #333; }
        .badge-status-done { background-color: #6c757d; color: white; }
        .badge-status-cancelled { background-color: #dc3545; color: white; }
        
        /* Actions (Simplifié pour ce fichier) */
        .item-actions { min-width: 120px; text-align: right; }
        .item-actions .btn { font-size: 0.9rem; padding: 8px 15px; }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .reservation-item { flex-direction: column; align-items: flex-start; }
            .item-actions { width: 100%; text-align: left; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #eee; }
            .item-status { margin-bottom: 10px; }
        }
        
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg custom-navbar">
    <div class="container">
        <a class="navbar-brand text-success fw-bold fs-4" href="index.php"><i class="fas fa-car"></i> SameWay</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="rechercher.php"><i class="fas fa-search"></i> Recherche</a></li>
                <?php if($type_user === 'conducteur'): ?>
                    <li class="nav-item"><a class="nav-link" href="proposer.php"><i class="fas fa-plus"></i> Proposer</a></li>
                    <li class="nav-item"><a class="nav-link" href="trajets.php"><i class="fas fa-route"></i> Mes Trajets</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link custom-active-link" href="#"><i class="fas fa-list-alt"></i> Réservations</a></li>
                <li class="nav-item"><a class="nav-link" href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
            </ul>
            <a href="deconnexion.php" class="btn btn-success custom-connexion-btn">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-5 mb-5">
    <h1 class="fw-bold mb-4 text-center"><i class="fas fa-list-alt me-2 text-success"></i> Mon Historique de Réservations</h1>
    
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success text-center mb-4">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="reservation-container">
                
                <!-- AFFICHAGE DE LA LISTE UNIQUE -->
                <h3 class="fw-bold text-secondary mb-4">Toutes mes réservations (<?= count($reservations) ?>)</h3>
                
                <div class="tab-content">
                    
                    <?php if (empty($reservations)): ?>
                        <p class="text-center text-muted">Aucune réservation trouvée.</p>
                    <?php else: ?>
                        <?php foreach ($reservations as $r): ?>
                            <?php
                            // DÉTERMINATION DE L'ÉTAT PASSÉ
                            $is_passed = ($r['date_depart'] < $today) || ($r['statut'] === 'annulée') || ($r['statut'] === 'terminée');
                            
                            // Logique pour les badges
                            $badge = match ($r['statut']) {
                                'confirmée' => 'badge-status-confirmed',
                                'en attente' => 'badge-status-waiting',
                                'terminée' => 'badge-status-done',
                                'annulée' => 'badge-status-cancelled',
                                default => 'badge-status-done'
                            };
                            
                            // Détermination des noms
                            if ($type_user === 'passager') {
                                $contact_name = "{$r['conducteur_prenom']} {$r['conducteur_nom']}";
                            } else {
                                $contact_name = "{$r['passager_prenom']} {$r['passager_nom']}";
                            }
                            // Affichage du prix unitaire
                            $price_display = number_format($r['prix'], 2); 
                            ?>
                            <div class="reservation-item <?= $is_passed ? 'passed' : '' ?>">
                                <div class="item-info">
                                    <div class="item-route"><?= $r['ville_depart'] ?> → <?= $r['ville_arrivee'] ?></div>
                                    <div class="item-date-time">
                                        <i class="far fa-calendar-alt"></i> <?= $r['date_depart'] ?> à <?= substr($r['heure_depart'], 0, 5) ?> 
                                        | <?= $price_display ?> DH 
                                    </div>
                                    <div class="small mt-1">
                                        <?= ($type_user === 'passager') ? "Conducteur : {$contact_name}" : "Passager : {$contact_name}" ?>
                                    </div>
                                </div>
                                <div class="item-status text-center mx-3">
                                    <span class="badge rounded-pill <?= $badge ?>"><?= ucfirst($r['statut']) ?></span>
                                </div>
                                <div class="item-actions">
                                    
                                    <!-- BOUTON DÉTAILS -->
                                    <a href="details_reservation.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-info-circle"></i> Détails
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<footer class="py-3 text-center small text-muted mt-5">&copy; 2025 SameWay. Tous droits réservés.</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


</body>
</html>
