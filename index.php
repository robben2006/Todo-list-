<?php


// IMPORTANT : session_start() DOIT être avant toute utilisation de $_SESSION
session_start();

// Exécuter le cron de notifications toutes les 5 minutes max
$last_run = $_SESSION['last_cron'] ?? 0;
if (time() - $last_run > 300) {
    // Utiliser un chemin absolu pour éviter les problèmes
    $cron_file = __DIR__ . '/cron/cron_notifications.php';
    if (file_exists($cron_file)) {
        include $cron_file;
        $_SESSION['last_cron'] = time();
    }
}

// Vérifier si l'utilisateur est connecté
if (isset($_SESSION['id']) && isset($_SESSION['role'])) {
    
    // Redirection selon le rôle
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/index.php");
            break;
            
        case 'employee':
            header("Location: employee/index.php");
            break;
            
        default:
            // Rôle inconnu, déconnecter par sécurité
            session_destroy();
            header("Location: auth/login.php?error=" . urlencode("Rôle utilisateur invalide"));
            break;
    }
    
} else {
    // Utilisateur non connecté, rediriger vers login
    header("Location: auth/login.php");
}

exit();
?>