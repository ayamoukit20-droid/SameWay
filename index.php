<?php
session_start();

// --- Variables de session pour la barre de navigation ---
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null; // 'conducteur' ou 'passager'
$user_name = $_SESSION['user_name'] ?? null;
// --------------------------------------------------------

// Aucune connexion à la base de données n'est requise pour la page d'accueil,
// car nous ne faisons pas de recherche ici.

// Variables pour pré-remplir le formulaire (utilisées si l'utilisateur revient du formulaire)
$depart = $_GET['depart'] ?? '';
$destination = $_GET['destination'] ?? '';
$date = $_GET['date'] ?? date('Y-m-d'); // Date du jour par défaut
$heure = $_GET['heure'] ?? date('H:i'); // Heure actuelle par défaut
$passagers = $_GET['passagers'] ?? 1;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CovoituRide - Voyagez ensemble, économisez plus</title>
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
        body { font-family: "Poppins", sans-serif; background-color: #f8f9fa; color: var(--dark-gray); }

        /* --- Styles du Navbar (mis à jour avec icônes) --- */
        .custom-navbar { background-color: #fff; border-bottom: 1px solid #f0f0f0; }
        .custom-navbar .nav-link { color: var(--dark-gray); margin: 0 10px; }
        .custom-active-link { background-color: var(--light-green); color: var(--primary-green) !important; border-radius: 5px; padding: 8px 15px !important; }
        .custom-connexion-btn { background-color: var(--primary-green) !important; border-color: var(--primary-green) !important; color: white !important; font-weight: bold; }
        
        /* --- Styles Héros et Formulaire --- */
        .hero-section { background-color: var(--light-green); padding-bottom: 80px; }
        .hero-section .image-container { background-color: #ffffff; max-width: 450px; margin-left: auto; height: 300px; display: flex; align-items: center; justify-content: center; }
        .search-section { padding-top: 60px; padding-bottom: 60px; }
        
        .search-block {
            background: #ffffff;
            border-radius: 25px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1); 
            padding: 40px;
            margin-bottom: 50px;
        }
        .search-block h2 {
            color: var(--primary-green);
            font-weight: bold;
            margin-bottom: 35px;
            text-align: center;
        }
        .modern-input {
            position: relative;
            background: var(--input-bg);
            border-radius: 12px;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
            flex-wrap: nowrap;
        }
        .modern-input:hover { background: #ebf8ef; box-shadow: 0 5px 12px rgba(56, 193, 119, 0.2); }
        .modern-input i { color: var(--primary-green); font-size: 1.2rem; margin-right: 10px; flex-shrink: 0; }
        
        .modern-input input, .modern-input select, .modern-input .flatpickr-input { 
            border: none; outline: none; background: transparent; width: 100%; font-size: 1rem; color: #333; flex-grow: 1; 
            padding: 0;
        }
        .btn-search { background-color: var(--primary-green); color: white; border-radius: 12px; padding: 12px 40px; font-size: 1.1rem; font-weight: bold; transition: all 0.3s ease; }
        .btn-search:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(56, 193, 119, 0.4); }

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
        
        /* --- Autres Sections (Avantages, CTA, Footer) --- */
        .advantages-section { background-color: #f8f9fa; }
        .advantage-card { background-color: #fff; border: 1px solid #e0e0e0; transition: all 0.3s; min-height: 250px; }
        .icon-circle { width: 60px; height: 60px; line-height: 60px; border-radius: 50%; background-color: var(--light-green); color: var(--primary-green); font-size: 24px; margin: 0 auto; }
        .cta-section { background-color: #38c177; }
        footer { background-color: #fff; color: #666; border-top: 1px solid #eee; }

        /* --- Styles Responsive (conservés) --- */
        @media (max-width: 992px) {
            .hero-section .row { flex-direction: column-reverse; }
            .hero-section .image-container { margin: 20px auto; height: 250px; max-width: 90%; }
            .hero-section .text-start { text-align: center !important; }
            .hero-section .d-flex { justify-content: center !important; }
            .search-block .row > div { flex: 0 0 100%; max-width: 100%; }
            .search-block { padding: 30px 20px; }
            .btn-search { width: 100%; padding: 15px 0; }
        }
        @media (max-width: 768px){
            .hero-section .image-container { margin-bottom: 20px; height: 200px; }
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
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link custom-active-link" href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="rechercher.php"><i class="fas fa-search"></i> Recherche</a></li>
                
                <?php if($user_id && $user_type === 'conducteur'): ?>
                    <li class="nav-item"><a class="nav-link" href="proposer.php"><i class="fas fa-plus"></i> Proposer</a></li>
                    <!-- Ajout du lien Mes Trajets pour le CONDUCTEUR -->
                    <li class="nav-item"><a class="nav-link" href="trajets.php"><i class="fas fa-route"></i> Mes Trajets</a></li>
                <?php endif; ?>

                <?php if($user_id): ?>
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
<header class="hero-section py-5">
    <div class="container">
        <div class="row align-items-center mb-5">
            <div class="col-md-6 text-start">
                <?php if($user_id): ?>
                    <h2 class="fw-bold mb-3 text-success">Bienvenue, <?= htmlspecialchars($user_name) ?> !</h2>
                <?php endif; ?>
                <h1 class="display-4 fw-bold mb-4">Voyagez ensemble, économisez plus</h1>
                <p class="lead mb-4 text-muted">Partagez vos trajets quotidiens avec des voisins et réduisez votre empreinte carbone tout en économisant.</p>

                <?php if($user_id): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="rechercher.php" class="btn btn-success btn-lg custom-find-btn">Trouver un trajet</a>
                        <?php if($user_type === 'conducteur'): ?>
                            <a href="proposer.php" class="btn btn-outline-success btn-lg custom-propose-btn">Proposer un trajet</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#search-section" class="btn btn-success btn-lg custom-find-btn">Trouver un trajet</a>
                        <a href="inscription.php" class="btn btn-light btn-lg text-success fw-bold">Proposer un trajet</a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6 text-center">
                <div class="image-container p-3 rounded shadow-lg">
                    <img src="imgHome.jpg" class="img-fluid rounded" alt="Covoiturage">
                </div>
            </div>
        </div>
    </div>
</header>

<section id="search-section" class="search-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="search-block">
                    <h2>Rechercher un trajet</h2>
                    <form method="GET" action="rechercher.php">
                        <div class="row g-3 justify-content-center">
                            
                            <!-- VILLE DE DÉPART -->
                            <div class="col-md-3">
                                <div class="modern-input">
                                    <i class="fas fa-location-dot"></i>
                                    <div class="autocomplete-wrapper">
                                        <input type="text" id="departInput" name="depart" placeholder="Ville de départ" value="<?= htmlspecialchars($depart) ?>" required>
                                        <ul id="departSuggestions" class="suggestions-list-custom"></ul>
                                    </div>
                                </div>
                            </div>

                            <!-- VILLE D'ARRIVÉE -->
                            <div class="col-md-3">
                                <div class="modern-input">
                                    <i class="fas fa-flag-checkered"></i>
                                    <div class="autocomplete-wrapper">
                                        <input type="text" id="destinationInput" name="destination" placeholder="Ville d'arrivée" value="<?= htmlspecialchars($destination) ?>" required>
                                        <ul id="destinationSuggestions" class="suggestions-list-custom"></ul>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Date -->
                            <div class="col-md-2">
                                <div class="modern-input">
                                    <i class="far fa-calendar-alt"></i>
                                    <input type="text" id="datepicker" name="date" placeholder="Date" value="<?= htmlspecialchars($date) ?>" required>
                                </div>
                            </div>

                            <!-- Heure -->
                            <div class="col-md-2">
                                <div class="modern-input">
                                    <i class="far fa-clock"></i>
                                    <input type="text" id="timepicker" name="heure" placeholder="Heure" value="<?= htmlspecialchars($heure) ?>" required>
                                </div>
                            </div>

                            <!-- Passagers -->
                            <div class="col-md-2">
                                <div class="modern-input">
                                    <i class="fas fa-users"></i>
                                    <select name="passagers" required>
                                        <?php for($i=1;$i<=8;$i++): ?>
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
                </div>
        </div>
    </div>
</section>

<section class="advantages-section py-5">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">Pourquoi choisir SameWay ?</h2>
        <div class="row g-4">
            <div class="col-md-4 mb-4">
                <div class="advantage-card text-center p-4 rounded shadow-sm">
                    <div class="icon-circle mb-3"><i class="fas fa-leaf"></i></div>
                    <h3 class="fw-bold fs-5">Écologique</h3>
                    <p class="text-muted small">Réduisez votre empreinte carbone en partageant vos trajets avec d'autres passagers.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="advantage-card text-center p-4 rounded shadow-sm">
                    <div class="icon-circle mb-3"><i class="fas fa-users"></i></div>
                    <h3 class="fw-bold fs-5">Convivial</h3>
                    <p class="text-muted small">Rencontrez de nouvelles personnes et créez des liens avec votre communauté locale.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="advantage-card text-center p-4 rounded shadow-sm">
                    <div class="icon-circle mb-3"><i class="fas fa-shield-alt"></i></div>
                    <h3 class="fw-bold fs-5">Sécurisé</h3>
                    <p class="text-muted small">Profils vérifiés et système d'évaluation pour voyager en toute confiance.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if(!$user_id): ?>
<section class="cta-section py-5 bg-success text-white text-center">
    <div class="container">
        <h2 class="mb-3 fw-bold">Prêt à commencer ?</h2>
        <p class="lead mb-4">Inscrivez-vous gratuitement et trouvez votre prochain trajet dès aujourd'hui.</p>
        <a href="inscription.php" class="btn btn-light btn-lg text-success fw-bold">Créer un compte</a>
    </div>
</section>
<?php endif; ?>

<footer class="py-3 text-center small text-muted">&copy; 2025 CovoituRide. Tous droits réservés.</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/fr.js"></script> 
<script>
    // Liste des villes du Maroc pour l'autocomplétion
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
            } else {
                suggestionsList.style.display = 'none';
            }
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

        // Événements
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

        // Masquer la liste si l'utilisateur clique ailleurs
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.modern-input')) {
                suggestionsList.style.display = 'none';
            }
        });
        
        // Afficher la liste complète au focus (optionnel)
        inputField.addEventListener('focus', renderSuggestions); 
    }

    // Initialisation Flatpickr
    flatpickr("#datepicker", {
        "locale": "fr",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        placeholder: "Choisir la date",
        defaultDate: "<?= htmlspecialchars($date) ?>" || null
    });
    flatpickr("#timepicker", {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i",
        time_24hr: true,
        placeholder: "Choisir l'heure",
        defaultDate: "<?= htmlspecialchars($heure) ?>" || "00:00" 
    });

    // Initialisation de l'autocomplétion pour les deux champs de ville
    setupAutocomplete('departInput', 'departSuggestions');
    setupAutocomplete('destinationInput', 'destinationSuggestions');
</script>
</body>
</html>
