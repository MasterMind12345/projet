<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$message = '';
$message_type = '';

if (isset($_GET['id'])) {
    $pdo = new PDO('mysql:host=localhost;dbname=gestion_epreuves;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $matiere_id = $_GET['id'];
    
    try {
        // Commencer une transaction
        $pdo->beginTransaction();
        
        // 1. Vérifier si la matière existe
        $stmt = $pdo->prepare("SELECT * FROM matieres WHERE id = ?");
        $stmt->execute([$matiere_id]);
        $matiere = $stmt->fetch();
        
        if (!$matiere) {
            $message = "Matière non trouvée";
            $message_type = 'error';
        } else {
            // 2. Récupérer et supprimer les fichiers des épreuves associées
            $stmt = $pdo->prepare("SELECT fichier_url FROM epreuves WHERE matiere_id = ?");
            $stmt->execute([$matiere_id]);
            $epreuves = $stmt->fetchAll();
            
            foreach ($epreuves as $epreuve) {
                $file_path = '../upload/' . $epreuve['fichier_url'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            // 3. Récupérer et supprimer les fichiers des cours condensés associés
            $stmt = $pdo->prepare("SELECT fichier_url FROM cours_condenses WHERE matiere_id = ?");
            $stmt->execute([$matiere_id]);
            $cours = $stmt->fetchAll();
            
            foreach ($cours as $cours_item) {
                $file_path = '../upload/' . $cours_item['fichier_url'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            // 4. Supprimer les épreuves de la base
            $stmt = $pdo->prepare("DELETE FROM epreuves WHERE matiere_id = ?");
            $stmt->execute([$matiere_id]);
            
            // 5. Supprimer les cours condensés de la base
            $stmt = $pdo->prepare("DELETE FROM cours_condenses WHERE matiere_id = ?");
            $stmt->execute([$matiere_id]);
            
            // 6. Supprimer la matière elle-même
            $stmt = $pdo->prepare("DELETE FROM matieres WHERE id = ?");
            $stmt->execute([$matiere_id]);
            
            // Valider la transaction
            $pdo->commit();
            
            $message = "Matière et tous ses contenus associés ont été supprimés avec succès!";
            $message_type = 'success';
        }
        
    } catch (PDOException $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        $message = "Erreur lors de la suppression: " . $e->getMessage();
        $message_type = 'error';
    }
} else {
    $message = "ID de matière non spécifié";
    $message_type = 'error';
}

// Stocker le message dans la session pour l'afficher après redirection
$_SESSION['message'] = $message;
$_SESSION['message_type'] = $message_type;

header('Location: matieres.php');
exit;
?>