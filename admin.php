<?php
session_start();
require_once 'config.php';

// --- VÉRIFICATION DE SÉCURITÉ ADMIN ---
// Simulez un type d'utilisateur 'admin' ou vérifiez si l'ID utilisateur est un ID connu
$is_admin = ($_SESSION['user_type'] ?? null) === 'admin'; 

// Si non connecté ou pas administrateur, rediriger
if (!$is_admin) {
    header('Location: index.php');
    exit;
}

$message = '';
$stats = [];
$utilisateurs = [];
$trajets = [];

try {
    // 1. Récupération des statistiques générales
    $stats['total_users'] = $pdo->query("SELECT COUNT(id) FROM utilisateurs")->fetchColumn();
    $stats['total_conducteurs'] = $pdo->query("SELECT COUNT(id) FROM utilisateurs WHERE type = 'conducteur'")->fetchColumn();
    $stats['total_trajets'] = $pdo->query("SELECT COUNT(id) FROM trajets")->fetchColumn();
    $stats['trajets_actifs'] = $pdo->query("SELECT COUNT(id) FROM trajets WHERE date_depart >= CURDATE() AND places_disponibles > 0")->fetchColumn();

    // 2. Récupération de la liste des utilisateurs
    $stmt_users = $pdo->query("SELECT id, nom, prenom, email, telephone, type, date_inscription FROM utilisateurs ORDER BY date_inscription DESC");
    $utilisateurs = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

    // 3. Récupération de la liste des trajets
    $stmt_trajets = $pdo->query("SELECT id, ville_depart, ville_arrivee, date_depart, heure_depart, places_disponibles, prix, statut FROM trajets ORDER BY date_depart DESC");
    $trajets = $stmt_trajets->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = '<div class="alert alert-danger">Erreur BDD: Impossible de charger les données: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// 4. Gestion des actions ADMIN (Supprimer Utilisateur ou Trajet)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin) {
    if (isset($_POST['delete_user_id'])) {
        try {
            $id = $_POST['delete_user_id'];
            // Supprimer l'utilisateur et ses données associées (trajets, réservations, avis)
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM trajets WHERE id_conducteur = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM reservations WHERE id_passager = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $message = '<div class="alert alert-success">Utilisateur #'.$id.' et ses données supprimés.</div>';
            header('Location: admin.php?tab=users');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = '<div class="alert alert-danger">Erreur de suppression: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
    
    if (isset($_POST['delete_trajet_id'])) {
        try {
            $id = $_POST['delete_trajet_id'];
            // Supprimer le trajet et ses réservations associées
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM reservations WHERE id_trajet = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM trajets WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $message = '<div class="alert alert-success">Trajet #'.$id.' et réservations supprimés.</div>';
            header('Location: admin.php?tab=trajets');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = '<div class="alert alert-danger">Erreur de suppression: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Déterminer l'onglet actif pour la navigation
$active_tab = $_GET['tab'] ?? 'synth';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - SameWay</title>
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
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green)!important; border-radius: 5px; padding: 8px 15px!important; }
        .custom-connexion-btn { background-color: var(--primary-green)!important; color: white!important; font-weight: bold; }

        /* --- Admin Dashboard --- */
        .admin-card { background: #fff; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 40px; margin: 50px auto; }
        .nav-tabs .nav-link { color: var(--dark-gray); font-weight: bold; border-color: #eee; }
        .nav-tabs .nav-link.active { color: var(--primary-green); border-color: var(--primary-green) var(--primary-green) #fff; background-color: #fff; }

        /* Style des cartes de synthèse */
        .stat-box { background: var(--light-green); border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 15px; }
        .stat-box .icon { font-size: 3rem; color: var(--primary-green); }
        .stat-box .number { font-size: 2.5rem; font-weight: bold; color: var(--dark-gray); }
        .stat-box .label { font-size: 0.9rem; color: #555; margin-top: 5px; }

        /* Tableau */
        .table th { background-color: var(--light-green); color: var(--primary-green); border-bottom: 2px solid var(--primary-green); }
        .table td, .table th { vertical-align: middle; }
        .table-responsive { border-radius: 10px; overflow-x: auto; }
        
        /* Bouton de Suppression */
        .btn-delete { font-size: 0.8rem; padding: 5px 10px; }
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
                <li class="nav-item"><a class="nav-link" href="proposer.php"><i class="fas fa-plus"></i> Proposer</a></li>
                <li class="nav-item"><a class="nav-link" href="reservations.php"><i class="fas fa-list-alt"></i> Réservations</a></li>
                <li class="nav-item"><a class="nav-link" href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
            </ul>
            <a href="logout.php" class="btn btn-danger custom-connexion-btn">Déconnexion Admin</a>
        </div>
    </div>
</nav>

<div class="container mt-5 mb-5">
    <h1 class="fw-bold mb-4 text-center text-dark"><i class="fas fa-shield-alt me-2 text-danger"></i> Tableau de Bord Administrateur</h1>
    
    <?= $message ?>

    <div class="admin-card">
        
        <!-- Navigation par Onglets Admin -->
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
            <li class="nav-item"><button class="nav-link <?= $active_tab === 'synth' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#synth">Synthèse</button></li>
            <li class="nav-item"><button class="nav-link <?= $active_tab === 'users' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#users">Utilisateurs</button></li>
            <li class="nav-item"><button class="nav-link <?= $active_tab === 'trajets' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#trajets">Trajets</button></li>
        </ul>

        <div class="tab-content">
            
            <!-- 1. Synthèse (Statistiques) -->
            <div class="tab-pane fade <?= $active_tab === 'synth' ? 'show active' : '' ?>" id="synth" role="tabpanel">
                <h3 class="mb-4 text-secondary">Statistiques Générales</h3>
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="icon"><i class="fas fa-users"></i></div>
                            <div class="number"><?= htmlspecialchars($stats['total_users'] ?? 0) ?></div>
                            <div class="label">Utilisateurs enregistrés</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="icon"><i class="fas fa-car-side"></i></div>
                            <div class="number"><?= htmlspecialchars($stats['total_conducteurs'] ?? 0) ?></div>
                            <div class="label">Conducteurs</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="icon"><i class="fas fa-route"></i></div>
                            <div class="number"><?= htmlspecialchars($stats['total_trajets'] ?? 0) ?></div>
                            <div class="label">Total Trajets Publiés</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div class="number"><?= htmlspecialchars($stats['trajets_actifs'] ?? 0) ?></div>
                            <div class="label">Trajets Actifs</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Gestion des Utilisateurs -->
            <div class="tab-pane fade <?= $active_tab === 'users' ? 'show active' : '' ?>" id="users" role="tabpanel">
                <h3 class="mb-4 text-secondary">Liste des Utilisateurs</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom Complet</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Rôle</th>
                                <th>Date Insc.</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($utilisateurs as $u): ?>
                                <tr>
                                    <td><?= htmlspecialchars($u['id']) ?></td>
                                    <td><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><?= htmlspecialchars($u['telephone']) ?></td>
                                    <td><span class="badge bg-<?= $u['type'] === 'conducteur' ? 'success' : 'primary' ?>"><?= ucfirst(htmlspecialchars($u['type'])) ?></span></td>
                                    <td><?= date('Y-m-d', strtotime($u['date_inscription'])) ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Êtes-vous sûr de supprimer cet utilisateur? Cela est irréversible.');">
                                            <input type="hidden" name="delete_user_id" value="<?= $u['id'] ?>">
                                            <?php if ($u['id'] != $id_user): // Empêcher la suppression du compte admin actif ?>
                                                <button type="submit" class="btn btn-danger btn-delete">Supprimer</button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-outline-secondary btn-delete" disabled>Actif</button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Gestion des Trajets -->
            <div class="tab-pane fade <?= $active_tab === 'trajets' ? 'show active' : '' ?>" id="trajets" role="tabpanel">
                <h3 class="mb-4 text-secondary">Liste des Trajets</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Itinéraire</th>
                                <th>Date</th>
                                <th>Heure</th>
                                <th>Places</th>
                                <th>Prix</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($trajets as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['id']) ?></td>
                                    <td><?= htmlspecialchars($t['ville_depart']) ?> &rarr; <?= htmlspecialchars($t['ville_arrivee']) ?></td>
                                    <td><?= htmlspecialchars($t['date_depart']) ?></td>
                                    <td><?= substr(htmlspecialchars($t['heure_depart']), 0, 5) ?></td>
                                    <td><?= htmlspecialchars($t['places_disponibles']) ?></td>
                                    <td><?= htmlspecialchars($t['prix']) ?> DH</td>
                                    <td><span class="badge bg-<?= $t['places_disponibles'] > 0 ? 'success' : 'warning' ?>"><?= $t['places_disponibles'] > 0 ? 'Actif' : 'Complet' ?></span></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Supprimer ce trajet supprimera aussi toutes ses réservations. Continuer?');">
                                            <input type="hidden" name="delete_trajet_id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-delete">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<footer class="py-3 text-center small text-muted mt-5">&copy; 2025 SameWay. Tous droits réservés.</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Gérer l'état actif de l'onglet lors du chargement de la page après redirection
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab) {
            new bootstrap.Tab(document.querySelector(`button[data-bs-target="#${tab}"]`)).show();
        }
    });
</script>
</body>
</html>
