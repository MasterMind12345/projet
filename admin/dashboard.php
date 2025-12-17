<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Connexion à la base de données
$pdo = new PDO('mysql:host=localhost;dbname=gestion_epreuves;charset=utf8', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Statistiques
$stats = [
    'matieres' => $pdo->query("SELECT COUNT(*) FROM matieres")->fetchColumn(),
    'epreuves' => $pdo->query("SELECT COUNT(*) FROM epreuves")->fetchColumn(),
    'cours' => $pdo->query("SELECT COUNT(*) FROM cours_condenses")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Administration</h2>
                <p>Gestion des contenus</p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">
                    <span>📊 Tableau de bord</span>
                </a>
                <a href="matieres.php" class="nav-link">
                    <span>📚 Matières</span>
                </a>
                <a href="epreuves.php" class="nav-link">
                    <span>📝 Épreuves</span>
                </a>
                <a href="cours.php" class="nav-link">
                    <span>📖 Cours condensés</span>
                </a>
                <a href="logout.php" class="nav-link logout">
                    <span>🚪 Déconnexion</span>
                </a>
            </nav>
        </div>

        <!-- Main content -->
        <div class="main-content">
            <header class="header">
                <h1>Tableau de bord</h1>
                <div class="user-info">
                    <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                </div>
            </header>

            <div class="content">
                <!-- Statistiques -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📚</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['matieres']; ?></h3>
                            <p>Matières</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📝</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['epreuves']; ?></h3>
                            <p>Épreuves</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📖</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['cours']; ?></h3>
                            <p>Cours condensés</p>
                        </div>
                    </div>
                </div>

                <!-- Actions rapides -->
                <div class="quick-actions">
                    <h2>Actions rapides</h2>
                    <div class="actions-grid">
                        <a href="matieres.php" class="action-card">
                            <div class="action-icon">➕</div>
                            <h3>Ajouter une matière</h3>
                            <p>Créer une nouvelle matière pour un niveau</p>
                        </a>
                        <a href="epreuves.php" class="action-card">
                            <div class="action-icon">📄</div>
                            <h3>Gérer les épreuves</h3>
                            <p>Ajouter ou modifier des épreuves</p>
                        </a>
                        <a href="cours.php" class="action-card">
                            <div class="action-icon">📚</div>
                            <h3>Cours condensés</h3>
                            <p>Ajouter des résumés de cours</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>