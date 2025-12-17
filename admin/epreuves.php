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

// Ajouter une épreuve
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_epreuve'])) {
    $matiere_id = $_POST['matiere_id'];
    $titre = trim($_POST['titre']);
    $grade = $_POST['grade'];
    $langue_epreuve = $_POST['langue_epreuve'];
    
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
                        INSERT INTO epreuves (matiere_id, titre, grade, langue_epreuve, fichier_url) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$matiere_id, $titre, $grade, $langue_epreuve, $filename]);
                    $message = "Épreuve ajoutée avec succès!";
                    $message_type = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur lors de l'ajout: " . $e->getMessage();
                    $message_type = 'error';
                    unlink($file_path); // Supprimer le fichier en cas d'erreur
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

// Récupérer les épreuves avec leurs matières et niveaux
$epreuves = $pdo->query("
    SELECT e.*, m.nom as matiere_nom, m.niveau_id, n.nom as niveau_nom
    FROM epreuves e 
    JOIN matieres m ON e.matiere_id = m.id 
    JOIN niveaux n ON m.niveau_id = n.id 
    ORDER BY e.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Épreuves</title>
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
                <a href="epreuves.php" class="nav-link active">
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
                <h1>Gestion des Épreuves</h1>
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
                    <h2>Ajouter une nouvelle épreuve</h2>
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
                                <label for="titre">Titre de l'épreuve</label>
                                <input type="text" id="titre" name="titre" required 
                                       class="form-input" placeholder="Ex: Examen final 2024">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="grade">Grade</label>
                                <select id="grade" name="grade" required class="form-input">
                                    <option value="">Sélectionnez un grade</option>
                                    <option value="CC">Contrôle Continu (CC)</option>
                                    <option value="SN">Session Normale (SN)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="langue_epreuve">Langue de l'épreuve</label>
                                <select id="langue_epreuve" name="langue_epreuve" required class="form-input">
                                    <option value="">Sélectionnez une langue</option>
                                    <option value="français">Français</option>
                                    <option value="anglais">Anglais</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="fichier">Fichier de l'épreuve</label>
                            <input type="file" id="fichier" name="fichier" required 
                                   class="form-input" accept=".pdf,.docx,.jpg,.jpeg,.png">
                            <small>Types acceptés: PDF, DOCX, JPG, JPEG, PNG (Max: 10MB)</small>
                        </div>
                        
                        <button type="submit" name="ajouter_epreuve" class="btn btn-primary">
                            Ajouter l'épreuve
                        </button>
                    </form>
                </div>

                <!-- Liste des épreuves -->
                <div class="card">
                    <h2>Liste des épreuves</h2>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Matière</th>
                                    <th>Niveau</th>
                                    <th>Grade</th>
                                    <th>Langue</th>
                                    <th>Fichier</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($epreuves)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">Aucune épreuve trouvée</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($epreuves as $epreuve): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($epreuve['titre']); ?></td>
                                            <td><?php echo htmlspecialchars($epreuve['matiere_nom']); ?></td>
                                            <td><?php echo htmlspecialchars($epreuve['niveau_nom']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $epreuve['grade'] === 'CC' ? 'info' : 'warning'; ?>">
                                                    <?php echo $epreuve['grade']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?php echo ucfirst($epreuve['langue_epreuve']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="../upload/<?php echo htmlspecialchars($epreuve['fichier_url']); ?>" 
                                                   target="_blank" class="btn btn-sm btn-outline">
                                                    📄 Voir
                                                </a>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($epreuve['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="supprimerEpreuve(<?php echo $epreuve['id']; ?>)">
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
    function supprimerEpreuve(id) {
        if (confirm('Êtes-vous sûr de vouloir supprimer cette épreuve ?')) {
            window.location.href = 'supprimer_epreuve.php?id=' + id;
        }
    }
    </script>
</body>
</html>