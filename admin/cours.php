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

// Ajouter un cours condensé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_cours'])) {
    $matiere_id = $_POST['matiere_id'];
    $titre = trim($_POST['titre']);
    $langue = $_POST['langue'];
    
    // Gestion du fichier
    if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['pdf', 'docx', 'jpg', 'jpeg', 'png'];
        $file_extension = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $upload_dir = '../upload/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['fichier']['name']);
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['fichier']['tmp_name'], $file_path)) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO cours_condenses (matiere_id, titre, langue, fichier_url) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$matiere_id, $titre, $langue, $filename]);
                    $message = "Cours condensé ajouté avec succès!";
                    $message_type = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur lors de l'ajout: " . $e->getMessage();
                    $message_type = 'error';
                    unlink($file_path);
                }
            } else {
                $message = "Erreur lors du téléchargement du fichier";
                $message_type = 'error';
            }
        } else {
            $message = "Type de fichier non autorisé. Types acceptés: " . implode(', ', $allowed_types);
            $message_type = 'error';
        }
    } else {
        $message = "Veuillez sélectionner un fichier";
        $message_type = 'error';
    }
}

// Récupérer les données
$matieres = $pdo->query("SELECT m.*, n.nom as niveau_nom FROM matieres m JOIN niveaux n ON m.niveau_id = n.id ORDER BY n.id, m.nom")->fetchAll(PDO::FETCH_ASSOC);

$cours = $pdo->query("
    SELECT c.*, m.nom as matiere_nom, m.niveau_id, n.nom as niveau_nom
    FROM cours_condenses c 
    JOIN matieres m ON c.matiere_id = m.id 
    JOIN niveaux n ON m.niveau_id = n.id 
    ORDER BY c.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cours Condensés</title>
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
                <a href="dashboard.php" class="nav-link">
                    <span>📊 Tableau de bord</span>
                </a>
                <a href="matieres.php" class="nav-link">
                    <span>📚 Matières</span>
                </a>
                <a href="epreuves.php" class="nav-link">
                    <span>📝 Épreuves</span>
                </a>
                <a href="cours.php" class="nav-link active">
                    <span>📖 Cours condensés</span>
                </a>
                <a href="logout.php" class="nav-link logout">
                    <span>🚪 Déconnexion</span>
                </a>
            </nav>
        </div>

        <div class="main-content">
            <header class="header">
                <h1>Cours Condensés</h1>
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
                    <h2>Ajouter un cours condensé</h2>
                    <form method="POST" enctype="multipart/form-data" class="form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="matiere_id">Matière</label>
                                <select id="matiere_id" name="matiere_id" required class="form-input">
                                    <option value="">Sélectionnez une matière</option>
                                    <?php foreach ($matieres as $matiere): ?>
                                        <option value="<?php echo $matiere['id']; ?>">
                                            <?php echo htmlspecialchars($matiere['niveau_nom'] . ' - ' . $matiere['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="titre">Titre du cours condensé</label>
                                <input type="text" id="titre" name="titre" required 
                                       class="form-input" placeholder="Ex: Résumé de mathématiques">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="langue">Langue du cours</label>
                            <select id="langue" name="langue" required class="form-input">
                                <option value="">Sélectionnez une langue</option>
                                <option value="français">Français</option>
                                <option value="anglais">Anglais</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="fichier">Fichier du cours condensé</label>
                            <input type="file" id="fichier" name="fichier" required 
                                   class="form-input" accept=".pdf,.docx,.jpg,.jpeg,.png">
                            <small>Types acceptés: PDF, DOCX, JPG, JPEG, PNG (Max: 10MB)</small>
                        </div>
                        
                        <button type="submit" name="ajouter_cours" class="btn btn-primary">
                            Ajouter le cours condensé
                        </button>
                    </form>
                </div>

                <!-- Liste des cours condensés -->
                <div class="card">
                    <h2>Liste des cours condensés</h2>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Matière</th>
                                    <th>Niveau</th>
                                    <th>Langue</th>
                                    <th>Fichier</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cours)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Aucun cours condensé trouvé</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($cours as $cours_item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cours_item['titre']); ?></td>
                                            <td><?php echo htmlspecialchars($cours_item['matiere_nom']); ?></td>
                                            <td><?php echo htmlspecialchars($cours_item['niveau_nom']); ?></td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?php echo ucfirst($cours_item['langue']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="../upload/<?php echo htmlspecialchars($cours_item['fichier_url']); ?>" 
                                                   target="_blank" class="btn btn-sm btn-outline">
                                                    📄 Voir
                                                </a>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($cours_item['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="supprimerCours(<?php echo $cours_item['id']; ?>)">
                                                    Supprimer
                                                </button>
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
    function supprimerCours(id) {
        if (confirm('Êtes-vous sûr de vouloir supprimer ce cours condensé ?')) {
            window.location.href = 'supprimer_cours.php?id=' + id;
        }
    }
    </script>
</body>
</html>