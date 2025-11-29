<?php
session_start();
require_once 'config.php';

// 1. Vérification de connexion et du rôle (doit être conducteur)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? 'passager') !== 'conducteur') {
    header('Location: login.php');
    exit;
}

$id_user = $_SESSION['user_id'];
$type_user = $_SESSION['user_type'] ?? 'conducteur'; // Nécessaire pour le Navbar
$user_name = $_SESSION['user_name'] ?? 'Conducteur'; // Nécessaire pour le Navbar

$message = '';
$trajets = [];
$reviews_by_trajet = [];

try {
    // 2. Récupération de TOUS les trajets proposés par ce conducteur
    $stmt_trajets = $pdo->prepare("
        SELECT id, ville_depart, ville_arrivee, date_depart, heure_depart, prix 
        FROM trajets 
        WHERE id_conducteur = ? 
        ORDER BY date_depart DESC
    ");
    $stmt_trajets->execute([$id_user]);
    $trajets = $stmt_trajets->fetchAll(PDO::FETCH_ASSOC);

    // 3. Récupération de TOUS les avis concernant les trajets de ce conducteur
    $stmt_reviews = $pdo->prepare("
        SELECT 
            a.note, a.commentaire, a.date_avis,
            r.id_trajet,
            u.prenom AS passager_prenom, 
            u.nom AS passager_nom
        FROM avis a
        JOIN reservations r ON a.id_reservation = r.id
        JOIN utilisateurs u ON a.id_passager = u.id
        WHERE a.id_conducteur = ?
        ORDER BY r.id_trajet, a.date_avis DESC
    ");
    $stmt_reviews->execute([$id_user]);
    $raw_reviews = $stmt_reviews->fetchAll(PDO::FETCH_ASSOC);

    // 4. Groupement des avis par ID de trajet
    foreach ($raw_reviews as $review) {
        $trajet_id = $review['id_trajet'];
        if (!isset($reviews_by_trajet[$trajet_id])) {
            $reviews_by_trajet[$trajet_id] = [];
        }
        $reviews_by_trajet[$trajet_id][] = $review;
    }

} catch (PDOException $e) {
    $message = '<div class="alert alert-danger">Erreur BDD : ' . htmlspecialchars($e->getMessage()) . '</div>';
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Historique de Trajets & Avis</title>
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
        .custom-connexion-btn { background-color: var(--primary-green)!important; border-color: var(--primary-green)!important; color: white!important; font-weight: bold; }

        /* --- Style des Trajets --- */
        .trajet-card { 
            background: #fff; 
            border-radius: 15px; 
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); 
            margin-bottom: 30px; 
            overflow: hidden; 
            border: 1px solid #eee;
        }
        .trajet-header { 
            background-color: var(--primary-green); 
            color: white; 
            padding: 20px; 
            font-size: 1.2rem; 
            font-weight: bold;
        }
        .trajet-body { padding: 20px; }
        
        /* --- Style des Avis --- */
        .review-section { 
            background-color: #f7f7f7; 
            padding: 20px; 
            border-top: 2px solid var(--light-green);
        }
        .review-item { 
            border-left: 3px solid var(--star-color); 
            padding-left: 15px; 
            margin-bottom: 15px; 
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 1px 5px rgba(0,0,0,0.05);
        }
        .review-note { color: var(--star-color); font-size: 1.1rem; }
        .review-comment { font-style: italic; color: #555; margin-top: 5px; }
        
        .no-avis { font-style: italic; color: #888; }
        
        /* Utilitaires */
        .stars { color: var(--star-color); }

        /* Responsive */
        @media (max-width: 768px) {
            .trajet-header { font-size: 1rem; padding: 15px; }
            .trajet-body { font-size: 0.9rem; }
            .review-item { padding: 10px; }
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
                    <!-- LIEN ACTIF -->
                    <li class="nav-item"><a class="nav-link custom-active-link" href="trajets.php"><i class="fas fa-route"></i> Mes Trajets</a></li>
                <?php endif; ?>

                <?php if($id_user): ?>
                    <li class="nav-item"><a class="nav-link" href="reservations.php"><i class="fas fa-list-alt"></i> Réservations</a></li>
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
<!-- FIN NAVBAR ADAPTATIF -->

<div class="container mt-5 mb-5">
    <h1 class="fw-bold mb-5 text-center"><i class="fas fa-history me-2 text-success"></i> Mon Historique de Trajets & Avis</h1>
    
    <?= $message ?>

    <?php if (empty($trajets)): ?>
        <div class="alert alert-info text-center">
            <i class="fas fa-info-circle"></i> Vous n'avez proposé aucun trajet pour le moment.
            <?php if($type_user === 'conducteur'): ?>
                <p class="mt-2 mb-0"><a href="proposer.php" class="alert-link fw-bold">Cliquez ici pour publier votre premier trajet !</a></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <?php foreach ($trajets as $trajet): ?>
                    <?php 
                        $current_trajet_id = $trajet['id'];
                        $avis = $reviews_by_trajet[$current_trajet_id] ?? [];
                        $total_reviews = count($avis);
                        
                        // Calcul de la note moyenne (si des avis existent)
                        $average_note = 0;
                        if ($total_reviews > 0) {
                            $total_sum = array_sum(array_column($avis, 'note'));
                            $average_note = round($total_sum / $total_reviews, 1);
                        }
                    ?>
                    <div class="trajet-card">
                        <div class="trajet-header">
                            <i class="fas fa-route me-2"></i> 
                            <?= htmlspecialchars($trajet['ville_depart']) ?> &rarr; <?= htmlspecialchars($trajet['ville_arrivee']) ?>
                        </div>
                        <div class="trajet-body row">
                            <div class="col-md-6 mb-3">
                                <strong><i class="far fa-calendar-alt me-1"></i> Date & Heure:</strong> 
                                <?= htmlspecialchars($trajet['date_depart']) ?> à <?= htmlspecialchars(substr($trajet['heure_depart'], 0, 5)) ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong><i class="fas fa-money-bill-wave me-1"></i> Prix:</strong> 
                                <?= htmlspecialchars(number_format($trajet['prix'], 2)) ?> DH
                            </div>
                            <div class="col-12">
                                <strong><i class="fas fa-star me-1"></i> Avis:</strong> 
                                <?php if ($total_reviews > 0): ?>
                                    <span class="stars fw-bold me-2"><?= $average_note ?>/5</span> 
                                    (<?= $total_reviews ?> avis)
                                <?php else: ?>
                                    <span class="text-muted">Aucun avis reçu.</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Section des Avis détaillés -->
                        <div class="review-section">
                            <!-- TITRE AMÉLIORÉ POUR MONTRER LE NOMBRE DE COMMENTAIRES -->
                            <h5 class="fw-bold mb-3 text-secondary"><i class="fas fa-comment-dots me-2"></i> Commentaires des Passagers (<?= $total_reviews ?>)</h5>
                            
                            <?php if (!empty($avis)): ?>
                                <!-- BOUCLE POUR CHAQUE AVIS -->
                                <?php foreach ($avis as $review): ?>
                                    <div class="review-item">
                                        <div class="review-note">
                                            <?php for ($i = 0; $i < $review['note']; $i++): ?>
                                                <i class="fas fa-star"></i>
                                            <?php endfor; ?>
                                            <?php for ($i = $review['note']; $i < 5; $i++): ?>
                                                <i class="far fa-star text-muted"></i>
                                            <?php endfor; ?>
                                            <span class="float-end small text-muted">Par <?= htmlspecialchars($review['passager_prenom']) ?> le <?= date('d/m/Y', strtotime($review['date_avis'])) ?></span>
                                        </div>
                                        <?php if (!empty($review['commentaire'])): ?>
                                            <p class="review-comment">"<?= nl2br(htmlspecialchars($review['commentaire'])) ?>"</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <!-- FIN BOUCLE POUR CHAQUE AVIS -->
                            <?php else: ?>
                                <p class="no-avis text-center">Ce trajet n'a pas encore reçu de commentaires de la part des passagers.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<footer class="py-3 text-center small text-muted mt-5">&copy; 2025 SameWay. Tous droits réservés.</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
