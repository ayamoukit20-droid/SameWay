<?php
session_start();
require_once 'config.php';

// Vérification de connexion et du rôle (seul le passager peut laisser un avis)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? 'passager') !== 'passager') {
    header('Location: login.php');
    exit;
}

$id_user = $_SESSION['user_id'];
$message = '';
$trajet = null;
$id_trajet = $_GET['id_trajet'] ?? null;

if (!$id_trajet) {
    die("Trajet non spécifié pour l'avis.");
}

// 1. Récupération des détails du trajet, de l'ID du conducteur ET de l'ID de la réservation
try {
    $stmt = $pdo->prepare("
        SELECT 
            t.id_conducteur, /* Ajout de l'ID du conducteur pour la table avis */
            t.ville_depart, t.ville_arrivee, 
            u.nom, u.prenom,
            r.id AS id_reservation /* Ajout de l'ID de la réservation */
        FROM trajets t
        JOIN utilisateurs u ON t.id_conducteur = u.id
        JOIN reservations r ON t.id = r.id_trajet
        WHERE t.id = ? AND r.id_passager = ? 
        /* On ne prend que la réservation confirmée pour ce trajet et cet utilisateur */
        AND (r.statut = 'terminée' OR r.statut = 'confirmée')
        ORDER BY r.id DESC 
        LIMIT 1
    ");
    $stmt->execute([$id_trajet, $id_user]);
    $trajet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$trajet) {
        die("Trajet introuvable ou réservation non trouvée pour cet utilisateur.");
    }
} catch (PDOException $e) {
    die("Erreur de base de données lors de la récupération du trajet.");
}

// Récupération des IDs nécessaires
$id_conducteur = $trajet['id_conducteur'];
$id_reservation = $trajet['id_reservation']; // ID de la ligne de la table 'reservations'

// 2. Gestion de la soumission de l'avis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_conducteur = (int)($_POST['note_conducteur'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');
    
    // Validation simple (Vérifiez que la note est > 0)
    if ($note_conducteur < 1) {
        $message = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Veuillez laisser une note au conducteur.</div>';
    } else {
        // --- LOGIQUE D'INSERTION DE L'AVIS DANS VOTRE TABLE ---
        try {
            // Vérifier si un avis existe déjà (pour éviter les doublons)
            $check_stmt = $pdo->prepare("SELECT id FROM avis WHERE id_reservation = ?");
            $check_stmt->execute([$id_reservation]);

            if ($check_stmt->rowCount() > 0) {
                 $message = '<div class="alert alert-warning">Un avis a déjà été soumis pour cette réservation.</div>';
            } else {
                $insert_stmt = $pdo->prepare("
                    INSERT INTO avis (id_reservation, id_passager, id_conducteur, note, commentaire, date_avis)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $insert_stmt->execute([
                    $id_reservation, 
                    $id_user, 
                    $id_conducteur, 
                    $note_conducteur, 
                    $commentaire
                ]);
                
                // CORRECTION ICI : Redirection immédiate
                header('Location: reservations.php?msg=Avis+soumis+avec+succès');
                exit;
            }
            
        } catch (PDOException $e) {
             // En cas d'erreur (ex: colonne manquante ou clé étrangère)
             $message = '<div class="alert alert-danger">Erreur BDD : ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laisser un Avis - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root { --primary-green:#38c177; --light-green:#e6ffe6; --dark-gray:#444444; }
        body { background-color: #f8f9fa; font-family: "Poppins", sans-serif; color: var(--dark-gray); }

        /* --- Style du Thème --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-connexion-btn { background-color: var(--primary-green)!important; color: white!important; font-weight: bold; }
        .review-card { background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .review-card h1 { color: var(--primary-green); font-weight: bold; margin-bottom: 25px; }

        /* --- Style de notation par étoiles (CSS) --- */
        .rating-container {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            margin-bottom: 25px;
            background-color: var(--light-green);
            border-radius: 10px;
        }

        .rating { display: inline-block; direction: rtl; unicode-bidi: bidi-override; font-size: 35px; color: #ddd; }
        .rating input { display: none; }
        .rating label { cursor: pointer; padding: 0 3px; color: #ccc; transition: color 0.2s; }
        .rating > label:before { content: "\2605"; } /* Étoile pleine */
        
        /* Logique de notation (survol et sélection) */
        .rating > input:checked ~ label, 
        .rating:not(:checked) > label:hover,
        .rating:not(:checked) > label:hover ~ label {
            color: #ffc107; /* Couleur jaune */
        }
        
        .btn-submit-review {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
            font-weight: bold;
            padding: 12px 30px;
        }
        .btn-submit-review:hover {
            background-color: #2fa864;
            border-color: #2fa864;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .review-card { padding: 20px; }
            .rating { font-size: 30px; }
            .btn-submit-review { width: 100%; }
        }
    </style>
</head>
<body>


<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="review-card">
                <h1 class="text-center"><i class="fas fa-star me-2"></i> Laisser un Avis</h1>
                <p class="text-center text-muted mb-4">
                    Évaluez votre trajet <?= htmlspecialchars($trajet['ville_depart']) ?> → <?= htmlspecialchars($trajet['ville_arrivee']) ?> avec le conducteur <?= htmlspecialchars($trajet['prenom']) ?> <?= htmlspecialchars($trajet['nom']) ?>
                </p>
                
                <?= $message ?>

                <form method="POST" action="avis.php?id_trajet=<?= $id_trajet ?>">
                    
                    <div class="rating-container">
                        <div class="rating">
                            <input type="radio" id="star5" name="note_conducteur" value="5" /><label for="star5" title="Excellent"></label>
                            <input type="radio" id="star4" name="note_conducteur" value="4" /><label for="star4" title="Très bien"></label>
                            <input type="radio" id="star3" name="note_conducteur" value="3" /><label for="star3" title="Moyen"></label>
                            <input type="radio" id="star2" name="note_conducteur" value="2" /><label for="star2" title="Peut mieux faire"></label>
                            <input type="radio" id="star1" name="note_conducteur" value="1" /><label for="star1" title="Terrible"></label>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="commentaire" class="form-label fw-bold">Commentaire (Optionnel)</label>
                        <textarea class="form-control" id="commentaire" name="commentaire" rows="4" placeholder="Laissez vos impressions détaillées sur le trajet et le conducteur..."></textarea>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-success btn-lg btn-submit-review"><i class="fas fa-paper-plane me-2"></i> Soumettre mon Avis</button>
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
