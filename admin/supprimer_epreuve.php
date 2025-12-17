<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id'])) {
    $pdo = new PDO('mysql:host=localhost;dbname=gestion_epreuves;charset=utf8', 'root', '');
    
    // Récupérer le fichier avant suppression
    $stmt = $pdo->prepare("SELECT fichier_url FROM epreuves WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $epreuve = $stmt->fetch();
    
    if ($epreuve) {
        // Supprimer le fichier
        $file_path = '../upload/' . $epreuve['fichier_url'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Supprimer de la base
        $stmt = $pdo->prepare("DELETE FROM epreuves WHERE id = ?");
        $stmt->execute([$_GET['id']]);
    }
}

header('Location: epreuves.php');
exit;
?>