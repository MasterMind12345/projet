<?php
require_once 'config.php';

// Récupérer les niveaux
$stmt = $pdo->query("SELECT * FROM niveaux ORDER BY id");
$niveaux = $stmt->fetchAll();

// Récupérer les matières selon le niveau sélectionné
$niveau_id = $_GET['niveau_id'] ?? '';
$matiere_id = $_GET['matiere_id'] ?? '';

if ($niveau_id) {
    $stmt = $pdo->prepare("SELECT * FROM matieres WHERE niveau_id = ? ORDER BY nom");
    $stmt->execute([$niveau_id]);
    $matieres = $stmt->fetchAll();
} else {
    $matieres = [];
}

// Construire la requête pour les cours
$sql = "SELECT c.*, m.nom as matiere_nom, n.nom as niveau_nom 
        FROM cours_condenses c 
        JOIN matieres m ON c.matiere_id = m.id 
        JOIN niveaux n ON m.niveau_id = n.id 
        WHERE 1=1";

$params = [];

if ($niveau_id) {
    $sql .= " AND m.niveau_id = ?";
    $params[] = $niveau_id;
}

if ($matiere_id) {
    $sql .= " AND c.matiere_id = ?";
    $params[] = $matiere_id;
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cours = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cours Condensés - Liste Violette</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- AOS (Animate On Scroll) -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* Le même CSS que dans index.php et epreuves.php */
        :root {
            --violet-primary: #8B5FBF;
            --violet-dark: #6B46C1;
            --violet-light: #9F7AEA;
            --violet-neon: #b967ff;
            --violet-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --violet-gradient-neon: linear-gradient(135deg, #8B5FBF 0%, #b967ff 100%);
            --green-primary: #10B981;
            --green-dark: #059669;
            --white: #FFFFFF;
            --black: #1F2937;
            --gray-light: #F3F4F6;
            --gray-dark: #6B7280;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Header amélioré */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            box-shadow: 0 4px 20px rgba(139, 95, 191, 0.15);
            padding: 15px 0;
            transition: all 0.3s ease;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--violet-dark) !important;
            display: flex;
            align-items: center;
        }

        .navbar-brand i {
            margin-right: 10px;
            color: var(--violet-neon);
            text-shadow: 0 0 10px rgba(185, 103, 255, 0.5);
        }

        .navbar-nav .nav-link {
            font-weight: 500;
            color: var(--black) !important;
            margin: 0 10px;
            padding: 8px 16px !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
        }

        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            color: var(--white) !important;
            background: var(--violet-gradient-neon);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 95, 191, 0.4);
        }

        .navbar-nav .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--violet-neon);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .navbar-nav .nav-link:hover::after,
        .navbar-nav .nav-link.active::after {
            width: 80%;
        }

        /* Sections générales améliorées */
        .section-card {
            background: var(--white);
            margin: 2rem auto;
            padding: 3rem 2rem;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .section-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--violet-gradient-neon);
        }

        /* Cartes de ressources améliorées */
        .resource-card {
            background: var(--white);
            border: none;
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .resource-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--violet-gradient-neon);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .resource-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(139, 95, 191, 0.2);
        }

        .resource-card:hover::before {
            transform: scaleX(1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .badge {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-cc {
            background: var(--green-primary);
            color: var(--white);
        }

        .badge-sn {
            background: var(--violet-primary);
            color: var(--white);
        }

        .badge-cours {
            background: var(--violet-light);
            color: var(--white);
        }

        .download-btn {
            display: inline-block;
            background: var(--violet-gradient-neon);
            color: var(--white);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            width: 100%;
            text-align: center;
        }

        .download-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(139, 95, 191, 0.4);
            color: var(--white);
        }

        /* Filtres améliorés */
        .filter-section {
            background: var(--white);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .form-select {
            border: 2px solid var(--violet-light);
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            border-color: var(--violet-neon);
            box-shadow: 0 0 0 0.25rem rgba(139, 95, 191, 0.25);
        }

        /* Footer amélioré */
        .footer {
            background: var(--black);
            color: var(--white);
            padding: 3rem 0;
            margin-top: 4rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-brand {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header amélioré avec Bootstrap -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-book-open"></i> Liste Violette
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="epreuves.php">Épreuves</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cours.php">Cours Condensés</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div style="padding-top: 100px;"></div>

    <section class="filter-section">
        <div class="container">
            <h2 class="mb-4" data-aos="fade-up">📚 Filtrez les Cours Condensés</h2>
            <form method="GET" class="filter-form">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label for="niveau" class="form-label fw-bold text-violet">Niveau :</label>
                            <select name="niveau_id" id="niveau" class="form-select" onchange="this.form.submit()">
                                <option value="">Tous les niveaux</option>
                                <?php foreach($niveaux as $niveau): ?>
                                <option value="<?php echo $niveau['id']; ?>" <?php echo $niveau_id == $niveau['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($niveau['nom']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label for="matiere" class="form-label fw-bold text-violet">Matière :</label>
                            <select name="matiere_id" id="matiere" class="form-select" onchange="this.form.submit()">
                                <option value="">Toutes les matières</option>
                                <?php foreach($matieres as $matiere): ?>
                                <option value="<?php echo $matiere['id']; ?>" <?php echo $matiere_id == $matiere['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($matiere['nom']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <section class="section-card">
        <div class="container">
            <h2 class="mb-4" data-aos="fade-up">📖 Cours Condensés Disponibles (<?php echo count($cours); ?>)</h2>
            
            <?php if (empty($cours)): ?>
                <div class="no-results text-center py-5" data-aos="fade-up">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <p class="fs-5 text-muted">📭 Aucun cours condensé trouvé avec les critères sélectionnés.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach($cours as $cours_item): ?>
                    <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up">
                        <div class="resource-card">
                            <div class="card-header">
                                <h5 class="fw-bold text-violet-dark"><?php echo htmlspecialchars($cours_item['titre']); ?></h5>
                                <span class="badge badge-cours">
                                    <i class="fas fa-book me-1"></i> Cours
                                </span>
                            </div>
                            <div class="card-body">
                                <p class="mb-2"><i class="fas fa-book me-2 text-violet"></i> <?php echo htmlspecialchars($cours_item['matiere_nom']); ?></p>
                                <p class="mb-2"><i class="fas fa-graduation-cap me-2 text-violet"></i> <?php echo htmlspecialchars($cours_item['niveau_nom']); ?></p>
                                <p class="mb-0"><i class="fas fa-globe me-2 text-violet"></i> <?php echo htmlspecialchars($cours_item['langue']); ?></p>
                            </div>
                            <div class="card-footer mt-3">
                                <a href="upload/<?php echo htmlspecialchars($cours_item['fichier_url']); ?>" 
                                   class="download-btn" 
                                   download>
                                    <i class="fas fa-download me-2"></i> Télécharger
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer amélioré -->
    <footer class="footer">
        <div class="container text-center">
            <p>&copy; 2025 Liste Violette - Plateforme d'Épreuves IUT</p>
        </div>
    </footer>

    <!-- Scripts -->
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- AOS (Animate On Scroll) -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
        // Initialiser AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Notification de téléchargement
        $('.download-btn').on('click', function(e) {
            // Créer une notification
            const notification = $('<div class="alert alert-success position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">')
                .html('<i class="fas fa-check-circle me-2"></i> Téléchargement commencé !')
                .hide()
                .fadeIn(500);
            
            $('body').append(notification);
            
            setTimeout(() => {
                notification.fadeOut(500, function() {
                    $(this).remove();
                });
            }, 3000);
        });
    </script>
</body>
</html>