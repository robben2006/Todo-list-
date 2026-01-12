<?php
/**
 * =====================================
 * DÉCONNEXION SÉCURISÉE
 * Task Pro - v2.0
 * =====================================
 */

session_start();

// Enregistrer des infos avant destruction (optionnel, pour logs)
$username = $_SESSION['username'] ?? 'unknown';
$user_id = $_SESSION['id'] ?? 0;

// Logger la déconnexion (optionnel)
if ($user_id > 0) {
    try {
        require_once __DIR__ . "/../config/DB_connection.php";
        
        // Log simple de déconnexion
        error_log("[" . date('Y-m-d H:i:s') . "] Déconnexion de l'utilisateur: $username (ID: $user_id)");
        
        // Si vous avez une table de logs
        /*
        $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, created_at) VALUES (?, 'logout', NOW())");
        $stmt->execute([$user_id]);
        */
    } catch (Exception $e) {
        // Ignorer les erreurs de log pour ne pas bloquer la déconnexion
        error_log("Erreur lors du log de déconnexion : " . $e->getMessage());
    }
}

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session si existant
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/');
}

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion avec message de succès
header("Location: login.php?success=" . urlencode("Vous avez été déconnecté avec succès"));
exit();