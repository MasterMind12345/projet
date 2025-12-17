<?php
session_start();

$host = 'sql313.infinityfree.com';
$dbname = 'if0_40380720_violet';
$username = 'if0_40380720';
$password = 'qjONYsPcfIPvst';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion: " . $e->getMessage());
}

function isLoggedIn() {
    return !empty($_SESSION['user_id']); // Meilleure vérification
}

function redirectToLogin() {
    if (!headers_sent()) {
        header('Location: login.php');
        exit;
    }
}

// Vérifier le chemin complet pour éviter les sous-dossiers
$current_script = $_SERVER['SCRIPT_NAME'];
if (strpos($current_script, 'login.php') === false && !isLoggedIn()) {
    redirectToLogin();
}
?>
