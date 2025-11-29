<?php
// Démarrer la session
session_start();

// Inclure le fichier de connexion à la base de données
// Assurez-vous que 'config.php' est présent.
require_once 'config.php'; 

// --- Variables de session ---
$user_id = $_SESSION['user_id'] ?? null; // ID utilisateur
$user_type = $_SESSION['user_type'] ?? 'passager'; // Type d'utilisateur
$user_name = $_SESSION['user_name'] ?? 'Utilisateur'; // Nom utilisateur (pour le Navbar)
// ----------------------------

$message = '';

// Si l'utilisateur n'est pas un conducteur, rediriger vers l'index
if (!$user_id || $user_type !== 'conducteur') {
    header('Location: index.php');
    exit;
}


// 1. Gérer la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id && $user_type === 'conducteur' && $pdo) {
    
    // Récupération et validation des données du formulaire
    $ville_depart = trim($_POST['depart'] ?? '');
    $ville_arrivee = trim($_POST['destination'] ?? '');
    $date_depart = $_POST['date'] ?? '';
    $heure_depart = $_POST['heure'] ?? '';
    $places_disponibles = (int)($_POST['places'] ?? 0);
    $prix = (float)($_POST['prix'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    // Validation minimale côté serveur
    if (empty($ville_depart) || empty($ville_arrivee) || empty($date_depart) || empty($heure_depart) || $places_disponibles < 1 || $prix <= 0) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Tous les champs obligatoires (villes, date, heure, places, prix) doivent être remplis correctement.</div>';
    } else {
        try {
            // Insertion du nouveau trajet dans la table 'trajets'
            $stmt = $pdo->prepare("
                INSERT INTO trajets (
                    id_conducteur, ville_depart, ville_arrivee, date_depart, heure_depart, 
                    places_disponibles, prix, statut, date_creation
                ) VALUES (
                    :id_conducteur, :ville_depart, :ville_arrivee, :date_depart, :heure_depart, 
                    :places, :prix, :statut, NOW()
                )
            ");

            $stmt->execute([
                ':id_conducteur' => $user_id,
                ':ville_depart' => $ville_depart,
                ':ville_arrivee' => $ville_arrivee,
                ':date_depart' => $date_depart,
                ':heure_depart' => $heure_depart,
                ':places' => $places_disponibles,
                ':prix' => $prix,
                ':statut' => 'Actif' // Statut par défaut pour un nouveau trajet
            ]);

            $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Félicitations! Votre trajet de ' . htmlspecialchars($ville_depart) . ' à ' . htmlspecialchars($ville_arrivee) . ' a été publié.</div>';
            
            // Réinitialiser les variables du formulaire après succès (pour vider les champs)
            $_POST = array(); 
            
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Erreur lors de l\'insertion: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposer un trajet - CovoituRide</title>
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
            font-family: "Poppins", sans-serif;
            background-color: #f8f9fa;
            color: var(--dark-gray);
        }

        /* --- Navbar --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-navbar .nav-link { color: var(--dark-gray); margin: 0 10px; }
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green) !important; border-radius: 5px; padding: 8px 15px !important; }
        .custom-connexion-btn { background-color: var(--primary-green) !important; border-color: var(--primary-green) !important; color: white !important; font-weight: bold; }

        /* --- Formulaire proposer trajet --- */
        .proposer-block {
            background: #fff;
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 50px;
            max-width: 700px;
            margin: 50px auto; 
        }

        .proposer-block h2 {
            color: var(--primary-green);
            font-weight: bold;
            margin-bottom: 40px;
            text-align: center;
        }

        .modern-input {
            position: relative;
            background: var(--input-bg);
            border-radius: 12px;
            box-shadow: 0 3px 6px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .modern-input:hover { background: #ebf8ef; box-shadow: 0 5px 12px rgba(56,193,119,0.2); }
        .modern-input i { color: var(--primary-green); font-size: 1.2rem; margin-right: 10px; flex-shrink: 0; }
        .modern-input input, .modern-input select, .modern-input .flatpickr-input { 
            border: none; outline: none; background: transparent; width: 100%; font-size: 1rem; color: #333; padding: 0; 
        }
        .modern-input input::placeholder, .modern-input textarea::placeholder { color: #aaa; }

        textarea.form-control { 
            border-radius: 12px;
            padding: 1rem;
            min-height: 120px;
            border: 1px solid #ddd;
            background-color: var(--input-bg);
        }

        .btn-proposer {
            background-color: var(--primary-green);
            color: white;
            border-radius: 12px;
            padding: 14px 50px;
            font-size: 1.2rem;
            font-weight: bold;
            transition: all 0.3s ease;
            display: block;
            margin: 30px auto 0 auto;
        }
        .btn-proposer:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(56,193,119,0.4); }

        /* --- Styles Autocomplétion JS --- */
        .autocomplete-wrapper { position: relative; width: 100%; }
        .suggestions-list-custom {
            position: absolute; z-index: 1000; width: calc(100% - 20px); top: 2.7rem; left: 10px; 
            max-height: 200px; overflow-y: auto; border: 1px solid #ccc; background-color: white;
            border-radius: 0 0 12px 12px; box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1); list-style: none;
            padding: 0; margin: 0; display: none;
        }
        .suggestions-list-custom li { padding: 8px 15px; cursor: pointer; transition: background-color 0.2s; color: #444; }
        .suggestions-list-custom li:hover, .suggestions-list-custom li.active-suggestion { background-color: var(--light-green); color: var(--primary-green); font-weight: 500; }
        
        /* Responsive adjustments */
        @media (max-width: 576px) {
            .proposer-block { padding: 20px; margin: 20px auto; }
            .btn-proposer { font-size: 1rem; padding: 12px 30px; }
            .autocomplete-wrapper { width: 100%; }
            .suggestions-list-custom { width: calc(100% - 20px); }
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
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <!-- Lien Accueil -->
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                    <!-- Lien Recherche -->
                    <li class="nav-item"><a class="nav-link" href="rechercher.php"><i class="fas fa-search"></i> Recherche</a></li>
                    
                    <?php if($user_id && $user_type === 'conducteur'): ?>
                        <!-- LIENS CONDUCTEUR (Proposer et Mes Trajets) -->
                        <li class="nav-item"><a class="nav-link custom-active-link" href="proposer.php"><i class="fas fa-plus"></i> Proposer</a></li>
                        <li class="nav-item"><a class="nav-link" href="trajets.php"><i class="fas fa-route"></i> Mes Trajets</a></li>
                    <?php endif; ?>

                    <?php if($user_id): ?>
                        <!-- LIENS CONNECTÉS (Réservations et Profil) -->
                        <li class="nav-item"><a class="nav-link" href="reservations.php"><i class="fas fa-list-alt"></i> Réservations</a></li>
                        <li class="nav-item"><a class="nav-link" href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
                    <?php endif; ?>
                </ul>
                <?php if($user_id): ?>
                    <a href="deconnexion.php" class="btn btn-success custom-connexion-btn ms-2">Déconnexion</a>
                <?php else: ?>
                    <a href="connexion.php" class="btn btn-success custom-connexion-btn">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <!-- FIN NAVBAR -->

    <!-- FORMULAIRE PROPOSER TRAJET -->
    <div class="proposer-block">
        <h2>Proposer un trajet</h2>
        
        <?= $message ?>

        <!-- Note: L'action renvoie au même fichier pour le traitement POST -->
        <form method="POST" action="proposer.php">
            
            <div class="row g-3 mb-3">
                <!-- Ville de départ (JS Autocomplétion) -->
                <div class="col-md-6">
                    <div class="modern-input">
                        <i class="fas fa-location-dot"></i>
                        <div class="autocomplete-wrapper">
                            <input type="text" id="departInput" name="depart" placeholder="Ville de départ" value="<?= htmlspecialchars($_POST['depart'] ?? '') ?>" required>
                            <ul id="departSuggestions" class="suggestions-list-custom"></ul>
                        </div>
                    </div>
                </div>
                <!-- Ville d'arrivée (JS Autocomplétion) -->
                <div class="col-md-6">
                    <div class="modern-input">
                        <i class="fas fa-flag-checkered"></i>
                        <div class="autocomplete-wrapper">
                            <input type="text" id="destinationInput" name="destination" placeholder="Ville d'arrivée" value="<?= htmlspecialchars($_POST['destination'] ?? '') ?>" required>
                            <ul id="destinationSuggestions" class="suggestions-list-custom"></ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <!-- Date (Flatpickr) -->
                <div class="col-md-6">
                    <div class="modern-input">
                        <i class="far fa-calendar-alt"></i>
                        <input type="text" id="datepicker" name="date" placeholder="Date du trajet" value="<?= htmlspecialchars($_POST['date'] ?? '') ?>" required>
                    </div>
                </div>
                <!-- Heure (Flatpickr) -->
                <div class="col-md-6">
                    <div class="modern-input">
                        <i class="far fa-clock"></i>
                        <input type="text" id="timepicker" name="heure" placeholder="Heure de départ" value="<?= htmlspecialchars($_POST['heure'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="modern-input">
                        <i class="fas fa-users"></i>
                        <input type="number" name="places" id="places" min="1" max="8" placeholder="Places disponibles" value="<?= htmlspecialchars($_POST['places'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="modern-input">
                        <i class="fas fa-money-bill-wave"></i>
                        <input type="text" name="prix" id="prix" placeholder="Prix par passager (DH)" value="<?= htmlspecialchars($_POST['prix'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <textarea name="description" id="description" class="form-control" placeholder="Description optionnelle : partagez des détails sur votre trajet..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="form-check mb-3 text-center">
                <input class="form-check-input" type="checkbox" value="1" id="confirmCheck" required>
                <label class="form-check-label small" for="confirmCheck">
                    Je confirme que toutes les informations sont correctes
                </label>
            </div>

            <button type="submit" class="btn btn-proposer"><i class="fas fa-plus me-2"></i>Proposer le trajet</button>
        </form>
    </div>

    <!-- FOOTER (Ajouté pour la cohérence) -->
    <footer class="py-3 text-center small text-muted mt-5">&copy; 2025 SameWay. Tous droits réservés.</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/fr.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            
            // --- 1. Logique Flatpickr (Date/Heure) ---
            flatpickr("#datepicker", {
                "locale": "fr",
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "d/m/Y",
                placeholder: "Choisir la date",
                defaultDate: "<?= htmlspecialchars($_POST['date'] ?? '') ?>" || null 
            });
            flatpickr("#timepicker", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                time_24hr: true,
                placeholder: "Choisir l'heure",
                defaultDate: "<?= htmlspecialchars($_POST['heure'] ?? '') ?>" || null 
            });

            // --- 2. Logique Autocomplétion (Villes) ---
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

                    const filteredCities = CITIES.filter(city => 
                        city.toLowerCase().includes(inputValue)
                    ).slice(0, 10);

                    if (filteredCities.length > 0) {
                        filteredCities.forEach((city, index) => {
                            const listItem = document.createElement('li');
                            listItem.textContent = city;
                            
                            listItem.addEventListener('click', () => {
                                inputField.value = city;
                                suggestionsList.style.display = 'none';
                                inputField.focus();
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
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            activeSuggestionIndex = (activeSuggestionIndex < items.length - 1) ? activeSuggestionIndex + 1 : 0;
                            updateActiveSuggestion(items);
                        } else if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            activeSuggestionIndex = (activeSuggestionIndex > 0) ? activeSuggestionIndex - 1 : items.length - 1;
                            updateActiveSuggestion(items);
                        } else if (event.key === 'Enter' && activeSuggestionIndex !== -1) {
                            event.preventDefault();
                            items[activeSuggestionIndex].click();
                        }
                    }
                });
                document.addEventListener('click', (event) => {
                    if (!event.target.closest('.modern-input')) { suggestionsList.style.display = 'none'; }
                });
                inputField.addEventListener('focus', renderSuggestions); 
            }

            setupAutocomplete('departInput', 'departSuggestions');
            setupAutocomplete('destinationInput', 'destinationSuggestions');
        });
    </script>
</body>
</html>
