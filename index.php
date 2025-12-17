<?php
// Inclure le fichier de configuration de la base de données
// Assurez-vous que config.php est correctement configuré et disponible
require_once 'config.php';

try {
    // 1. Statistiques générales
    $stmt = $pdo->query("SELECT COUNT(*) as total_epreuves FROM epreuves");
    $total_epreuves = $stmt->fetch()['total_epreuves'];

    $stmt = $pdo->query("SELECT COUNT(*) as total_cours FROM cours_condenses");
    $total_cours = $stmt->fetch()['total_cours'];

    $stmt = $pdo->query("SELECT COUNT(*) as total_matieres FROM matieres");
    $total_matieres = $stmt->fetch()['total_matieres'];

    // 2. Dernières épreuves ajoutées (Limit 5)
    $stmt = $pdo->query("SELECT e.*, m.nom as matiere_nom, n.nom as niveau_nom 
                         FROM epreuves e 
                         JOIN matieres m ON e.matiere_id = m.id 
                         JOIN niveaux n ON m.niveau_id = n.id 
                         ORDER BY e.created_at DESC LIMIT 5");
    $dernieres_epreuves = $stmt->fetchAll();

    // 3. Derniers cours ajoutés (Limit 5)
    $stmt = $pdo->query("SELECT c.*, m.nom as matiere_nom, n.nom as niveau_nom 
                         FROM cours_condenses c 
                         JOIN matieres m ON c.matiere_id = m.id 
                         JOIN niveaux n ON m.niveau_id = n.id 
                         ORDER BY c.created_at DESC LIMIT 5");
    $derniers_cours = $stmt->fetchAll();

    // 4. Données pour les graphiques (CC vs SN)
    $stmt = $pdo->query("SELECT grade, COUNT(*) as count FROM epreuves GROUP BY grade");
    $epreuves_grades = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $cc_count = $epreuves_grades['CC'] ?? 0;
    $sn_count = $epreuves_grades['SN'] ?? 0;

    // 5. Données pour les graphiques (Cours par Niveau)
    $stmt = $pdo->query("SELECT n.nom, COUNT(c.id) as count
                         FROM cours_condenses c
                         JOIN matieres m ON c.matiere_id = m.id
                         JOIN niveaux n ON m.niveau_id = n.id
                         GROUP BY n.nom
                         ORDER BY n.id");
    $cours_niveaux_raw = $stmt->fetchAll();
    
    $cours_niveaux_labels = json_encode(array_column($cours_niveaux_raw, 'nom'));
    $cours_niveaux_data = json_encode(array_column($cours_niveaux_raw, 'count'));


} catch (PDOException $e) {
    // En cas d'erreur de base de données (pour ne pas bloquer le front-end)
    error_log("Database error: " . $e->getMessage());
    $total_epreuves = $total_cours = $total_matieres = 0;
    $dernieres_epreuves = $derniers_cours = [];
    $cc_count = $sn_count = 0;
    $cours_niveaux_labels = json_encode(['Niveau 1', 'Niveau 2', 'Niveau 3']);
    $cours_niveaux_data = json_encode([0, 0, 0]);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste Violette 💜 - Plateforme d'Épreuves IUT</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --violet-primary: #8B5FBF; /* Base Violet */
            --violet-dark: #6B46C1;   /* Violet Profond */
            --violet-light: #9F7AEA;  /* Violet Clair */
            --violet-neon: #b967ff;   /* Violet Néon/Éclatant */
            --violet-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --violet-gradient-neon: linear-gradient(135deg, #8B5FBF 0%, #b967ff 100%);
            --green-primary: #10B981; /* Vert pour CC/Action */
            --green-dark: #059669;
            --white: #FFFFFF;
            --black: #1F2937;
            --gray-light: #F8F9FA;
            --gray-dark: #6B7280;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--gray-light);
            min-height: 100vh;
            overflow-x: hidden;
            padding-top: 75px; /* Pour éviter que le contenu ne soit caché par la barre de navigation fixe */
        }

        /* --- Navbar Améliorée --- */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(15px);
            box-shadow: 0 2px 15px rgba(139, 95, 191, 0.1);
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            padding-top: 10px;
            padding-bottom: 10px;
            box-shadow: 0 4px 20px rgba(139, 95, 191, 0.25);
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.8rem;
            color: var(--violet-dark) !important;
            text-shadow: 0 0 5px rgba(185, 103, 255, 0.2);
        }

        .navbar-brand i {
            margin-right: 8px;
            color: var(--violet-neon);
        }

        .navbar-nav .nav-link {
            font-weight: 600;
            color: var(--black) !important;
            margin: 0 8px;
            padding: 10px 18px !important;
            border-radius: 50px; /* Style plus moderne */
            transition: all 0.3s ease;
            position: relative;
        }

        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            color: var(--white) !important;
            background: var(--violet-gradient-neon);
            box-shadow: 0 4px 15px rgba(139, 95, 191, 0.4);
            transform: translateY(-1px);
        }
        
        /* --- Hero Section Améliorée --- */
        .hero-section {
            background: var(--violet-gradient);
            color: var(--white);
            padding: 120px 0 80px 0;
            position: relative;
            overflow: hidden;
            border-radius: 0 0 50px 50px;
            margin-bottom: 40px;
        }

        #particles-js {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
        }

        .hero-title {
            font-size: 3.8rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 2px 4px 10px rgba(0,0,0,0.3);
        }

        .hero-subtitle {
            font-size: 1.4rem;
            margin-bottom: 3rem;
            opacity: 0.9;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.2);
            padding: 1.5rem;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            text-align: center;
            margin-top: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stat-card:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        }

        .stat-card h3 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            line-height: 1;
        }
        
        /* --- Sections Générales --- */
        .section-card {
            background: var(--white);
            margin: 20px auto 40px auto;
            padding: 40px 30px;
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            border-top: 5px solid var(--violet-neon);
        }
        
        h2 {
            font-weight: 700;
            color: var(--violet-dark);
            margin-bottom: 1.5rem;
        }

        /* --- Marketing Section --- */
        .marketing-section {
            background: var(--violet-gradient-neon);
            color: var(--white);
            border-top: none;
            box-shadow: 0 10px 30px rgba(139, 95, 191, 0.2);
        }

        .feature-card {
            text-align: center;
            padding: 2rem 1.5rem;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            height: 100%;
        }

        .feature-card:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .feature-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            display: block;
            color: var(--white);
            text-shadow: 0 0 15px rgba(185, 103, 255, 0.9);
        }
        
        /* --- Cartes de Ressources Récentes --- */
        .recent-card {
            background: var(--gray-light);
            padding: 30px;
            border-radius: 18px;
            box-shadow: inset 0 0 15px rgba(0,0,0,0.05);
            height: 100%;
        }

        .resource-item {
            background: var(--white);
            border: 1px solid #e0e0e0;
            border-left: 5px solid var(--violet-primary);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .resource-item:hover {
            box-shadow: 0 5px 15px rgba(139, 95, 191, 0.1);
            transform: translateX(5px);
        }
        
        .resource-info h5 {
            font-weight: 600;
            color: var(--violet-dark);
        }
        
        .resource-info p {
            font-size: 0.9rem;
            color: var(--gray-dark);
        }

        /* --- Bouton de Téléchargement --- */
        .download-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--green-primary);
            color: var(--white);
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            min-width: 120px; /* S'assure qu'ils ne sont pas trop petits sur mobile */
            font-size: 0.9rem;
        }

        .download-btn:hover {
            background: var(--green-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4);
            color: var(--white);
        }

        .download-btn i {
            margin-right: 5px;
        }
        
        /* --- Graphiques --- */
        .chart-container {
            background: var(--gray-light);
            padding: 20px;
            border-radius: 18px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 400px; /* Hauteur fixe pour une meilleure visualisation */
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* --- Footer Amélioré --- */
        .footer {
            background: var(--black);
            color: rgba(255, 255, 255, 0.7);
            padding: 2.5rem 0;
            margin-top: 60px;
        }

        .footer a {
            color: var(--violet-neon);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer a:hover {
            color: var(--violet-light);
        }

        /* --- Animations Personnalisées --- */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        /* --- Responsive Adjustments --- */
        @media (max-width: 991.98px) {
            .hero-title {
                font-size: 2.8rem;
            }
            
            .hero-subtitle {
                font-size: 1.2rem;
            }
            
            .navbar-nav .nav-link {
                text-align: center;
                margin: 5px 0;
            }
        }
        
        @media (max-width: 767.98px) {
            .hero-title {
                font-size: 2.2rem;
            }
            .stat-card h3 {
                font-size: 2.5rem;
            }
            .resource-item {
                flex-direction: column;
                align-items: stretch;
            }
            .download-btn {
                margin-top: 10px;
            }
            .chart-container {
                height: 350px;
                margin-bottom: 20px;
            }
            body {
                padding-top: 70px;
            }
        }
        
        /* Ajustements pour la notification de téléchargement */
        .alert-download {
            background-color: var(--green-primary);
            border-color: var(--green-dark);
            color: var(--white);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.5);
        }

    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php" data-aos="fade-right">
                <i class="fas fa-book-open"></i> Liste Violette
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto" data-aos="fade-left">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="epreuves.php">Épreuves</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cours.php">Cours Condensés</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="hero-section">
        <div id="particles-js"></div>
        <div class="container">
            <div class="row align-items-center hero-content">
                <div class="col-lg-10 mx-auto text-center">
                    <h1 class="hero-title" data-aos="fade-up">Bienvenue sur la Plateforme d'Épreuves de l'IUT</h1>
                    <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="200">Votre succès académique commence ici ! Accédez à toutes les ressources nécessaires pour exceller dans vos études.</p>
                    
                    <div class="row justify-content-center mt-5">
                        <div class="col-md-4" data-aos="zoom-in" data-aos-delay="400">
                            <div class="stat-card floating">
                                <i class="fas fa-file-alt fa-2x mb-2"></i>
                                <h3 id="epreuves-count"><?php echo $total_epreuves; ?></h3>
                                <p>Épreuves Disponibles</p>
                            </div>
                        </div>
                        <div class="col-md-4" data-aos="zoom-in" data-aos-delay="500">
                            <div class="stat-card floating" style="animation-delay: 0.1s;">
                                <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                                <h3 id="cours-count"><?php echo $total_cours; ?></h3>
                                <p>Cours Condensés</p>
                            </div>
                        </div>
                        <div class="col-md-4" data-aos="zoom-in" data-aos-delay="600">
                            <div class="stat-card floating" style="animation-delay: 0.2s;">
                                <i class="fas fa-book-reader fa-2x mb-2"></i>
                                <h3 id="matieres-count"><?php echo $total_matieres; ?></h3>
                                <p>Matières Couvertes</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="marketing-section container section-card">
        <div class="row">
            <div class="col-lg-10 mx-auto text-center">
                <h2 class="mb-4 text-white" data-aos="fade-up">💜 Initiative de la Liste Violette</h2>
                <p class="lead mb-5 text-white-50" data-aos="fade-up" data-aos-delay="200">Présidée par <strong>DIBIE MBENDOU CARMENE JENNY</strong>, la Liste Violette s'engage à faciliter votre parcours académique à l'IUT.</p>
                
                <div class="row mt-5">
                    <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="400">
                        <div class="feature-card">
                            <i class="fas fa-cloud-upload-alt feature-icon"></i>
                            <h4 class="text-white">Ressources Pédagogiques de Qualité</h4>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="500">
                        <div class="feature-card">
                            <i class="fas fa-fast-forward feature-icon"></i>
                            <h4 class="text-white">Accès Instantané et Rapide</h4>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="600">
                        <div class="feature-card">
                            <i class="fas fa-users-cog feature-icon"></i>
                            <h4 class="text-white">Plateforme Gérée et Maintenue</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-card container">
        <h2 class="text-center mb-5" data-aos="fade-up">📊 Statistiques des Ressources</h2>
        <div class="row">
            <div class="col-lg-6" data-aos="fade-right">
                <div class="chart-container">
                    <canvas id="epreuvesChart"></canvas>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <div class="chart-container">
                    <canvas id="coursChart"></canvas>
                </div>
            </div>
        </div>
    </section>

    <section class="section-card container">
        <div class="row">
            <div class="col-lg-6 mb-4" data-aos="fade-right">
                <div class="recent-card">
                    <h3 class="mb-4 text-center">📝 Dernières Épreuves</h3>
                    <div class="resources-list">
                        <?php if (empty($dernieres_epreuves)): ?>
                            <p class="text-center text-muted">Aucune épreuve récente disponible.</p>
                        <?php else: ?>
                            <?php foreach($dernieres_epreuves as $epreuve): ?>
                            <div class="resource-item">
                                <div class="resource-info">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($epreuve['titre']); ?></h5>
                                    <p class="mb-0 text-muted">
                                        <span class="badge rounded-pill <?php echo ($epreuve['grade'] == 'CC' ? 'text-bg-success' : 'text-bg-primary'); ?> me-2"><?php echo htmlspecialchars($epreuve['grade']); ?></span>
                                        <?php echo htmlspecialchars($epreuve['matiere_nom']); ?> - <?php echo htmlspecialchars($epreuve['niveau_nom']); ?>
                                    </p>
                                </div>
                                <a href="upload/<?php echo htmlspecialchars($epreuve['fichier_url']); ?>" class="download-btn mt-2 mt-sm-0" download>
                                    <i class="fas fa-file-download me-1"></i> Télécharger
                                </a>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4" data-aos="fade-left">
                <div class="recent-card">
                    <h3 class="mb-4 text-center">📚 Derniers Cours Condensés</h3>
                    <div class="resources-list">
                        <?php if (empty($derniers_cours)): ?>
                            <p class="text-center text-muted">Aucun cours récent disponible.</p>
                        <?php else: ?>
                            <?php foreach($derniers_cours as $cours): ?>
                            <div class="resource-item">
                                <div class="resource-info">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($cours['titre']); ?></h5>
                                    <p class="mb-0 text-muted">
                                        <span class="badge rounded-pill text-bg-info me-2"><?php echo htmlspecialchars(ucfirst($cours['langue'])); ?></span>
                                        <?php echo htmlspecialchars($cours['matiere_nom']); ?> - <?php echo htmlspecialchars($cours['niveau_nom']); ?>
                                    </p>
                                </div>
                                <a href="upload/<?php echo htmlspecialchars($cours['fichier_url']); ?>" class="download-btn mt-2 mt-sm-0" download>
                                    <i class="fas fa-file-download me-1"></i> Télécharger
                                </a>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container text-center">
            <p>&copy; 2025 Liste Violette - Plateforme d'Épreuves IUT. Tous droits réservés.</p>
            <p>Présidente : <a href="#" class="text-decoration-none">DIBIE MBENDOU CARMENE JENNY</a></p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    
    <script>
        // Initialiser AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 120,
            easing: 'ease-in-out'
        });

        // Initialiser Particles.js
        particlesJS('particles-js', {
            // Configuration de particles.js (simplifiée pour l'exemple)
            particles: {
                number: { value: 60, density: { enable: true, value_area: 800 } },
                color: { value: "#ffffff" },
                shape: { type: "circle" },
                opacity: { value: 0.5, random: true },
                size: { value: 3, random: true },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: "#ffffff",
                    opacity: 0.4,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 2,
                    direction: "none",
                    random: true,
                    straight: false,
                    out_mode: "out",
                    bounce: false
                }
            },
            interactivity: {
                detect_on: "canvas",
                events: {
                    onhover: { enable: true, mode: "repulse" },
                    onclick: { enable: true, mode: "push" },
                    resize: true
                }
            },
            retina_detect: true
        });

        // Graphiques avec Chart.js
        document.addEventListener('DOMContentLoaded', function() {
            
            // Données PHP passées au JavaScript
            const ccCount = <?php echo $cc_count; ?>;
            const snCount = <?php echo $sn_count; ?>;
            const coursNiveauxLabels = <?php echo $cours_niveaux_labels; ?>;
            const coursNiveauxData = <?php echo $cours_niveaux_data; ?>;
            
            // --- Graphique des épreuves par type (Doughnut Chart) ---
            const epreuvesCtx = document.getElementById('epreuvesChart').getContext('2d');
            const epreuvesChart = new Chart(epreuvesCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Contrôle Continu (CC)', 'Session Normale/Finale (SN)'],
                    datasets: [{
                        data: [ccCount, snCount],
                        backgroundColor: [
                            '#10B981', // Vert pour CC
                            '#8B5FBF'  // Violet pour SN
                        ],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 20
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 25,
                                usePointStyle: true,
                                font: { size: 14, weight: '500' }
                            }
                        },
                        title: {
                            display: true,
                            text: 'Répartition des Épreuves par Type (CC vs SN)',
                            font: { size: 18, weight: 'bold' },
                            padding: { top: 10, bottom: 20 }
                        }
                    },
                    cutout: '65%',
                }
            });

            // --- Graphique des cours par niveau (Bar Chart) ---
            const coursCtx = document.getElementById('coursChart').getContext('2d');
            const coursChart = new Chart(coursCtx, {
                type: 'bar',
                data: {
                    labels: coursNiveauxLabels,
                    datasets: [{
                        label: 'Nombre de Cours Condensés',
                        data: coursNiveauxData,
                        backgroundColor: '#9F7AEA',
                        borderColor: '#6B46C1',
                        borderWidth: 1,
                        borderRadius: 6,
                        hoverBackgroundColor: '#b967ff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: {
                            display: true,
                            text: 'Cours Condensés par Niveau',
                            font: { size: 18, weight: 'bold' },
                            padding: { top: 10, bottom: 20 }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    },
                    animation: { duration: 1500, easing: 'easeOutQuart' }
                }
            });
        });

        // Animation du header au scroll
        $(window).scroll(function() {
            if ($(window).scrollTop() > 80) {
                $('.navbar').addClass('scrolled');
            } else {
                $('.navbar').removeClass('scrolled');
            }
        });

        // Compteur animé pour les statistiques
        function animateCounter(id, target) {
            const $this = $('#' + id);
            let start = 0;
            const duration = 1500;
            const step = Math.ceil(target / (duration / 16));
            
            const updateCount = () => {
                start += step;
                if (start < target) {
                    $this.text(Math.ceil(start));
                    requestAnimationFrame(updateCount);
                } else {
                    $this.text(target);
                }
            };
            
            if (target > 0) {
                 // Check if stat-card is visible before starting animation
                const statCardTop = $this.closest('.stat-card').offset().top;
                const windowBottom = $(window).scrollTop() + $(window).height();

                if (statCardTop < windowBottom) {
                    updateCount();
                }
            } else {
                 $this.text(target);
            }
        }

        function animateAllCounters() {
            animateCounter('epreuves-count', <?php echo $total_epreuves; ?>);
            animateCounter('cours-count', <?php echo $total_cours; ?>);
            animateCounter('matieres-count', <?php echo $total_matieres; ?>);
        }

        // Lancer l'animation des compteurs quand la section est visible
        $(window).on('load scroll', function() {
            if ($('#epreuves-count').length) {
                const statCardTop = $('.hero-stats').offset().top;
                const windowBottom = $(window).scrollTop() + $(window).height();
                
                if (statCardTop < windowBottom) {
                    // Petite astuce pour s'assurer qu'elle n'est appelée qu'une fois
                    if (!window.countersAnimated) {
                        animateAllCounters();
                        window.countersAnimated = true;
                    }
                }
            }
        });

        // Notification de téléchargement (au clic)
        $('.download-btn').on('click', function(e) {
            // Créer une notification
            const notification = $('<div class="alert alert-download alert-dismissible fade show position-fixed" role="alert" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">')
                .html('<i class="fas fa-check-circle me-2"></i> Téléchargement commencé !')
                .hide()
                .fadeIn(400);
            
            $('body').append(notification);
            
            // Disparition automatique
            setTimeout(() => {
                notification.alert('close');
            }, 3000);
            
            // Disparition après l'animation
            setTimeout(() => {
                notification.remove();
            }, 3500);
        });
    </script>
</body>
</html>