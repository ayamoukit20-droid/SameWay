<?php
session_start();
require_once 'config.php';

// --- Variables de session pour la barre de navigation ---
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null; // 'conducteur' ou 'passager'
$user_name = $_SESSION['user_name'] ?? null;
// --------------------------------------------------------

// Récupération des filtres (GET)
$depart = $_GET['depart'] ?? '';
$destination = $_GET['destination'] ?? '';
$date = $_GET['date'] ?? '';
$heure = $_GET['heure'] ?? '';
$passagers = $_GET['passagers'] ?? 1; // Nombre de places sélectionné dans le formulaire

$trajets = [];
$nombre_trajets = 0;
$message = '';

// 🔹 1. GESTION DE LA RÉSERVATION (ACTION POSTÉE PAR LE BOUTON 'RÉSERVER')
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reserver' && $user_id) {
    
    $trajet_id = $_POST['trip_id'] ?? null;
    $places_reservees = (int)($_POST['reserved_passengers'] ?? 1); // Utiliser le passagers sélectionné, ou 1 par défaut
    
    if (!$trajet_id) {
        $message = '<div class="alert alert-danger">Erreur: ID du trajet manquant.</div>';
    } else {
        
        $pdo->beginTransaction();
        try {
            // A0. VÉRIFIER L'EXISTENCE D'UNE RÉSERVATION PRÉCÉDENTE POUR CET UTILISATEUR ET CE TRAJET
            $stmt_exists = $pdo->prepare("
                SELECT id 
                FROM reservations 
                WHERE id_trajet = :tid AND id_passager = :uid AND statut != 'annulée'
            ");
            $stmt_exists->execute([':tid' => $trajet_id, ':uid' => $user_id]);
            
            if ($stmt_exists->fetch()) {
                $pdo->rollBack();
                $message = '<div class="alert alert-warning">Vous avez déjà une réservation active pour ce trajet.</div>';
                
            } else {
                // A. Vérifier les places disponibles (sécurité)
                $stmt_check = $pdo->prepare("SELECT places_disponibles FROM trajets WHERE id = ?");
                $stmt_check->execute([$trajet_id]);
                $current_places = $stmt_check->fetchColumn();

                if ($current_places >= $places_reservees && $current_places >= 1) {
                    
                    // B. Insérer la réservation
                    $stmt_insert = $pdo->prepare("
                        INSERT INTO reservations (id_trajet, id_passager, places_reservees, date_reservation, statut)
                        VALUES (:tid, :uid, :places, NOW(), 'confirmée')
                    ");
                    $stmt_insert->execute([
                        ':tid' => $trajet_id,
                        ':uid' => $user_id,
                        ':places' => $places_reservees
                    ]);
                    
                    // C. Mettre à jour les places du trajet (LA LOGIQUE DE DIMINUTION EST MAINTENUE ET EXÉCUTÉE)
                    $stmt_update = $pdo->prepare("
                        UPDATE trajets 
                        SET places_disponibles = places_disponibles - :places 
                        WHERE id = :tid
                    ");
                    $stmt_update->execute([':places' => $places_reservees, ':tid' => $trajet_id]);

                    $pdo->commit();
                    
                    // CORRECTION : REDIRECTION IMMÉDIATE VERS L'HISTORIQUE
                    header('Location: reservations.php?msg=Réservation+confirmée+pour');
                    exit;
                    
                } else {
                    $pdo->rollBack();
                    $message = '<div class="alert alert-warning">Impossible de réserver : places insuffisantes.</div>';
                }
            } // Fin de la vérification de réservation précédente

        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = '<div class="alert alert-danger">Erreur BDD lors de la réservation : ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
// ---------------------------------------------------------


// 🔹 2. EXÉCUTION DE LA RECHERCHE (utilisée pour l'affichage des résultats)
if ($depart && $destination && $date && $heure && $passagers && $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT t.id, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.places_disponibles, t.prix, u.nom AS conducteur_nom, u.prenom as conducteur_prenom
            FROM trajets t
            JOIN utilisateurs u ON t.id_conducteur = u.id
            WHERE t.ville_depart = :depart
              AND t.ville_arrivee = :destination
              AND t.date_depart = :date
              AND t.heure_depart >= :heure
              AND t.places_disponibles >= :passagers
            ORDER BY t.heure_depart ASC
        ");
        $stmt->execute([
            ':depart' => $depart,
            ':destination' => $destination,
            ':date' => $date,
            ':heure' => $heure,
            ':passagers' => $passagers
        ]);
        $trajets = $stmt->fetchAll();
        $nombre_trajets = count($trajets);
    } catch (PDOException $e) {
         // En cas d'erreur de recherche, on affiche un message
        $message = '<div class="alert alert-danger">Erreur lors de la recherche : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de Recherche - SameWay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --primary-green: #38c177;
            --light-green: #e6ffe6;
            --dark-gray: #444444;
            --input-bg: #f5f7fa;
        }

        body {
            background-color: #f8f9fa;
            font-family: "Poppins", sans-serif;
            color: var(--dark-gray);
        }

        /* --- Styles de la Barre de Navigation --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-navbar .nav-link { color: var(--dark-gray); margin: 0 10px; }
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green) !important; border-radius: 5px; padding: 8px 15px !important; }
        .custom-connexion-btn { background-color: var(--primary-green) !important; border-color: var(--primary-green) !important; color: white !important; font-weight: bold; }

        /* --- Styles du Formulaire de Recherche (Accueil Style) --- */
        .search-block { background: #ffffff; border-radius: 25px; box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1); padding: 40px; margin-bottom: 50px; }
        .search-block h2 { color: var(--primary-green); font-weight: bold; margin-bottom: 35px; text-align: center; }
        .modern-input { position: relative; background: var(--input-bg); border-radius: 12px; box-shadow: 0 3px 6px rgba(0, 0, 0, 0.05); display: flex; align-items: center; padding: 0.8rem 1rem; transition: all 0.3s ease; flex-wrap: nowrap; }
        .modern-input:hover { background: #ebf8ef; box-shadow: 0 5px 12px rgba(56, 193, 119, 0.2); }
        .modern-input i { color: var(--primary-green); font-size: 1.2rem; margin-right: 10px; flex-shrink: 0; }
        .modern-input input, .modern-input select, .modern-input .flatpickr-input { border: none; outline: none; background: transparent; width: 100%; font-size: 1rem; color: #333; flex-grow: 1; padding: 0; }
        .btn-search { background-color: var(--primary-green); color: white; border-radius: 12px; padding: 12px 40px; font-size: 1.1rem; font-weight: bold; transition: all 0.3s ease; }
        .btn-search:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(56, 193, 119, 0.4); }

        /* --- Styles Autocomplétion JS --- */
        .autocomplete-wrapper { position: relative; width: 100%; }
        .suggestions-list-custom { position: absolute; z-index: 1000; width: calc(100% - 20px); top: 2.7rem; left: 10px; max-height: 200px; overflow-y: auto; border: 1px solid #ccc; background-color: white; border-radius: 0 0 12px 12px; box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1); list-style: none; padding: 0; margin: 0; display: none; }
        .suggestions-list-custom li { padding: 8px 15px; cursor: pointer; transition: background-color 0.2s; color: #444; }
        .suggestions-list-custom li:hover, .suggestions-list-custom li.active-suggestion { background-color: var(--light-green); color: var(--primary-green); font-weight: 500; }

        /* --- Styles des Cartes Trajet (Existants) --- */
        .trajet-card { background: linear-gradient(135deg, #ffffff 0%, #f0fff0 100%); border-radius: 15px; padding: 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); transition: all 0.3s ease; }
        .trajet-card:hover { transform: translateY(-3px); box-shadow: 0 12px 25px rgba(56, 193, 119, 0.25); }
        .trajet-info { display: flex; flex-direction: column; gap: 5px; }
        .trajet-location { font-weight: bold; font-size: 1.1rem; color: var(--primary-green); }
        .trajet-subinfo { display: flex; gap: 15px; font-size: 0.95rem; color: #555; align-items: center; }
        .trajet-subinfo i { color: var(--primary-green); }
        .price-action { text-align: right; min-width: 100px; }
        .price-action .price { font-weight: bold; font-size: 1.6rem; color: var(--primary-green); }
        .custom-reserver-btn { background-color: var(--primary-green) !important; border-color: var(--primary-green) !important; font-weight: bold; padding: 10px 20px; border-radius: 12px; }

        /* --- Styles Responsive (conservés) --- */
        @media (max-width: 992px) { .search-block .row>div { flex: 0 0 100%; max-width: 100%; } .search-block { padding: 30px 20px; } .btn-search { width: 100%; padding: 15px 0; } }
        @media (max-width: 576px) { .trajet-card { flex-direction: column; align-items: flex-start; gap: 15px; } .price-action { width: 100%; text-align: left; } .suggestions-list-custom { width: calc(100% - 20px); } }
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
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                    <li class="nav-item"><a class="nav-link custom-active-link" href="rechercher.php"><i class="fas fa-search"></i> Recherche</a></li>
                    <?php if ($user_id && $user_type === 'conducteur'): ?>
                        <li class="nav-item"><a class="nav-link" href="proposer.php"><i class="fas fa-plus"></i> Proposer</a></li>
                        <li class="nav-item"><a class="nav-link" href="trajets.php"><i class="fas fa-route"></i> Mes Trajets</a></li>
                    <?php endif; ?>
                    <?php if ($user_id): ?>
                        <li class="nav-item"><a class="nav-link" href="reservations.php"><i class="fas fa-list-alt"></i> Réservations</a></li>
                        <li class="nav-item"><a class="nav-link" href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
                    <?php endif; ?>
                </ul>
                <?php if ($user_id): ?>
                    <a href="deconnexion.php" class="btn btn-success custom-connexion-btn ms-2">Déconnexion</a>
                <?php else: ?>
                    <a href="connexion.php" class="btn btn-success custom-connexion-btn">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        
        <?= $message ?>

        <div class="search-block">
            <h2>Rechercher un trajet</h2>
            <form method="GET" action="rechercher.php">
                <div class="row g-3 justify-content-center">

                    <div class="col-md-3">
                        <div class="modern-input">
                            <i class="fas fa-location-dot"></i>
                            <div class="autocomplete-wrapper">
                                <input type="text" id="departInput" name="depart" placeholder="Ville de départ" value="<?= htmlspecialchars($depart) ?>" required>
                                <ul id="departSuggestions" class="suggestions-list-custom"></ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="modern-input">
                            <i class="fas fa-flag-checkered"></i>
                            <div class="autocomplete-wrapper">
                                <input type="text" id="destinationInput" name="destination" placeholder="Ville d'arrivée" value="<?= htmlspecialchars($destination) ?>" required>
                                <ul id="destinationSuggestions" class="suggestions-list-custom"></ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="modern-input">
                            <i class="far fa-calendar-alt"></i>
                            <input type="text" id="datepicker" name="date" placeholder="Date" value="<?= htmlspecialchars($date) ?>" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="modern-input">
                            <i class="far fa-clock"></i>
                            <input type="text" id="timepicker" name="heure" placeholder="Heure" value="<?= htmlspecialchars($heure) ?>" required>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="modern-input">
                            <i class="fas fa-users"></i>
                            <select name="passagers" id="passagersSelect" required>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?= $i ?>" <?= ($i == $passagers) ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-12 text-center mt-3">
                        <button type="submit" class="btn btn-search"><i class="fas fa-search me-2"></i>Rechercher</button>
                    </div>
                </div>
            </form>
        </div>

        <h4 class="my-4 fw-bold"><?= $nombre_trajets ?> trajets disponibles</h4>
        <p class="text-muted mb-4">De <strong><?= htmlspecialchars($depart) ?></strong> à <strong><?= htmlspecialchars($destination) ?></strong> le <?= htmlspecialchars($date) ?> à partir de <?= htmlspecialchars($heure) ?></p>

        <?php if (count($trajets) > 0): ?>
            <?php foreach ($trajets as $t): ?>
                <div class="trajet-card">
                    <div class="trajet-info">
                        <div class="trajet-location"><?= htmlspecialchars($t['ville_depart']) ?> → <?= htmlspecialchars($t['ville_arrivee']) ?></div>
                        <div class="trajet-subinfo">
                            <span><i class="far fa-clock"></i> <?= htmlspecialchars($t['heure_depart']) ?></span>
                            <span><i class="fas fa-users"></i> <?= htmlspecialchars($t['places_disponibles']) ?> places</span>
                        </div>
                        <div class="trajet-subinfo">
                            <span>Conducteur: <?= htmlspecialchars($t['conducteur_nom']) ?> <?= htmlspecialchars($t['conducteur_prenom']) ?></span>
                        </div>
                    </div>
                    <div class="price-action">
                        <div class="price"><?= htmlspecialchars($t['prix']) ?> DH</div>
                        <!-- FORMULAIRE POST POUR LA RÉSERVATION INSTANTANÉE -->
                        <form method="POST" action="rechercher.php" onsubmit="return validateReservation(this, <?= $t['places_disponibles'] ?>)">
                            <input type="hidden" name="action" value="reserver">
                            <input type="hidden" name="trip_id" value="<?= htmlspecialchars($t['id']) ?>">
                            <!-- Champ caché pour le nombre de passagers (récupéré par JS) -->
                            <input type="hidden" name="reserved_passengers" id="reserved_passengers_<?= $t['id'] ?>" value="1"> 
                            
                            <button type="submit" class="btn btn-success custom-reserver-btn" <?= $t['places_disponibles'] == 0 ? 'disabled' : '' ?>>
                                <?= $t['places_disponibles'] == 0 ? 'Complet' : 'Réserver' ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php elseif ($depart || $destination || $date || $heure || $passagers > 1): ?>
            <div class="alert alert-info text-center">Aucun trajet disponible pour ces critères.</div>
        <?php else: ?>
            <div class="alert alert-warning text-center">Veuillez effectuer une recherche pour afficher les trajets disponibles.</div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/fr.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            
            // Fonction JS pour copier le nombre de passagers sélectionné dans le champ caché
            window.updateReservedPassengers = function() {
                const selectedCount = document.getElementById('passagersSelect').value;
                document.querySelectorAll('input[name="reserved_passengers"]').forEach(input => {
                    input.value = selectedCount;
                });
            };

            // Événement pour mettre à jour les champs cachés à chaque changement de la sélection passagers
            document.getElementById('passagersSelect').addEventListener('change', window.updateReservedPassengers);

            // Appeler au chargement pour initialiser
            window.updateReservedPassengers();


            // Fonction de validation (Sécurité Front-End)
            window.validateReservation = function(form, availablePlaces) {
                const reservedInput = form.querySelector('input[name="reserved_passengers"]');
                const reservedCount = parseInt(reservedInput.value);
                
                if (!<?= json_encode((bool)$user_id) ?>) {
                    alert("Veuillez vous connecter pour réserver un trajet.");
                    return false;
                }

                if (reservedCount > availablePlaces || reservedCount <= 0 || isNaN(reservedCount)) {
                    alert(`Le nombre de places (${reservedCount}) est invalide ou dépasse la disponibilité (${availablePlaces}).`);
                    return false;
                }
                
                // Si la validation passe, le formulaire sera soumis (action='recherche.php')
                return true;
            };

            // --- Logique Autocomplétion et Flatpickr (Inchagée) ---
            const CITIES = [
                "Rabat", "Casablanca", "Fès", "Marrakech", "Salé", "Tanger", "Agadir",
                "Meknès", "Oujda", "Kenitra", "Tétouan", "Safi", "Beni Mellal", "Laâyoune",
                "Mohammédia", "El Jadida", "Essaouira", "Nador", "Témara", "Larache", "Al Hoceïma"
            ];

            function setupAutocomplete(inputId, listId) {
                const inputField = document.getElementById(inputId);
                const suggestionsList = document.getElementById(listId);
                let activeSuggestionIndex = -1;

                const renderSuggestions = () => {
                    const inputValue = inputField.value.toLowerCase();
                    suggestionsList.innerHTML = '';
                    activeSuggestionIndex = -1;

                    if (inputValue.length < 1) { suggestionsList.style.display = 'none'; return; }

                    const filteredCities = CITIES.filter(city => city.toLowerCase().includes(inputValue)).slice(0, 10);

                    if (filteredCities.length > 0) {
                        filteredCities.forEach((city, index) => {
                            const listItem = document.createElement('li');
                            listItem.textContent = city;
                            listItem.addEventListener('click', () => {
                                inputField.value = city; suggestionsList.style.display = 'none'; inputField.focus();
                            });
                            suggestionsList.appendChild(listItem);
                        });
                        suggestionsList.style.display = 'block';
                    } else { suggestionsList.style.display = 'none'; }
                };

                const updateActiveSuggestion = (items) => {
                    items.forEach((item, index) => {
                        item.classList.remove('active-suggestion');
                        if (index === activeSuggestionIndex) {
                            item.classList.add('active-suggestion');
                            item.scrollIntoView({ block: 'nearest' });
                        }
                    });
                };

                inputField.addEventListener('input', renderSuggestions);
                inputField.addEventListener('keydown', (event) => {
                    const items = Array.from(suggestionsList.children);
                    if (suggestionsList.style.display === 'block') {
                        if (event.key === 'ArrowDown') { event.preventDefault(); activeSuggestionIndex = (activeSuggestionIndex < items.length - 1) ? activeSuggestionIndex + 1 : 0; updateActiveSuggestion(items); } 
                        else if (event.key === 'ArrowUp') { event.preventDefault(); activeSuggestionIndex = (activeSuggestionIndex > 0) ? activeSuggestionIndex - 1 : items.length - 1; updateActiveSuggestion(items); } 
                        else if (event.key === 'Enter' && activeSuggestionIndex !== -1) { event.preventDefault(); items[activeSuggestionIndex].click(); }
                    }
                });
                document.addEventListener('click', (event) => {
                    if (!event.target.closest('.modern-input')) { suggestionsList.style.display = 'none'; }
                });
                inputField.addEventListener('focus', renderSuggestions);
            }

            // Initialisation Flatpickr
            flatpickr("#datepicker", { "locale": "fr", dateFormat: "Y-m-d", altInput: true, altFormat: "d/m/Y", placeholder: "Choisir la date", defaultDate: "<?= htmlspecialchars($date) ?>" || null });
            flatpickr("#timepicker", { enableTime: true, noCalendar: true, dateFormat: "H:i", time_24hr: true, placeholder: "Choisir l'heure", defaultDate: "<?= htmlspecialchars($heure) ?>" || "00:00" });

            // Initialisation de l'autocomplétion
            setupAutocomplete('departInput', 'departSuggestions');
            setupAutocomplete('destinationInput', 'destinationSuggestions');
        });
    </script>
</body>

</html>
