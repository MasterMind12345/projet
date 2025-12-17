<?php
$host = 'sql204.infinityfree.com';
$dbname = 'if0_40380825_storage';
$username = 'if0_40380825';
$password = 'F0PdYs8vS34lZE1';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion: " . $e->getMessage());
}
?>