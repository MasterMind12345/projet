<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$pdo = new PDO('mysql:host=localhost;dbname=gestion_epreuves;charset=utf8', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$message = '';
$message_type = '';

// Ajouter une matière
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_matiere'])) {
    $nom = trim($_POST['nom']);
    $niveau_id = $_POST['niveau_id'];
    
    if (!empty($nom) && !empty($niveau_id)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO matieres (nom, niveau_id) VALUES (?, ?)");
            $stmt->execute([$nom, $niveau_id]);
            $message = "Matière ajoutée avec succès!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur lors de l'ajout: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = "Veuillez remplir tous les champs";
        $message_type = 'error';
    }
}

// Récupérer les matières avec leurs niveaux
$matieres = $pdo->query("
    SELECT m.*, n.nom as niveau_nom 
    FROM matieres m 
    JOIN niveaux n ON m.niveau_id = n.id 
    ORDER BY m.niveau_id, m.nom
")->fetchAll(PDO::FETCH_ASSOC);

$niveaux = $pdo->query("SELECT * FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Matières</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar (identique au dashboard) -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Administration</h2>
                <p>Gestion des contenus</p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link">
                    <span>📊 Tableau de bord</span>
                </a>
                <a href="matieres.php" class="nav-link active">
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

        <div class="main-content">
            <header class="header">
                <h1>Gestion des Matières</h1>
                <div class="user-info">
                    <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                </div>
            </header>

            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Formulaire d'ajout -->
                <div class="card">
                    <h2>Ajouter une nouvelle matière</h2>
                    <form method="POST" class="form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom">Nom de la matière</label>
                                <input type="text" id="nom" name="nom" required 
                                       class="form-input" placeholder="Ex: Mathématiques">
                            </div>
                            <div class="form-group">
                                <label for="niveau_id">Niveau</label>
                                <select id="niveau_id" name="niveau_id" required class="form-input">
                                    <option value="">Sélectionnez un niveau</option>
                                    <?php foreach ($niveaux as $niveau): ?>
                                        <option value="<?php echo $niveau['id']; ?>">
                                            <?php echo htmlspecialchars($niveau['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" name="ajouter_matiere" class="btn btn-primary">
                            Ajouter la matière
                        </button>
                    </form>
                </div>

                <!-- Liste des matières -->
                <div class="card">
                    <h2>Liste des matières</h2>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Matière</th>
                                    <th>Niveau</th>
                                    <th>Date d'ajout</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($matieres)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Aucune matière trouvée</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($matieres as $matiere): ?>
                                        <tr>
                                            <td><?php echo $matiere['id']; ?></td>
                                            <td><?php echo htmlspecialchars($matiere['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($matiere['niveau_nom']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($matiere['created_at'])); ?></td>
                                            <td>
<td>
    <div class="action-buttons">
        <a href="epreuves.php?matiere_id=<?php echo $matiere['id']; ?>" 
           class="btn btn-sm btn-info">Voir épreuves</a>
        <button class="btn btn-sm btn-danger" 
                onclick="supprimerMatiere(<?php echo $matiere['id']; ?>, '<?php echo addslashes($matiere['nom']); ?>')">
            Supprimer
        </button>
    </div>
</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
function supprimerMatiere(id, nom) {
    if (confirm('Êtes-vous sûr de vouloir supprimer la matière "' + nom + '" ?\n\nCette action supprimera également :\n• Toutes les épreuves associées\n• Tous les cours condensés associés\n• Tous les fichiers uploadés\n\nCette action est irréversible !')) {
        window.location.href = 'supprimer_matiere.php?id=' + id;
    }
}
</script>
</body>
</html>