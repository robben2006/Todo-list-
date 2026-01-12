<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../common/tasks.php?error=" . urlencode("Accès refusé"));
    exit();
}

require_once dirname(__DIR__, 2) . "/config/DB_connection.php";

$task_id = $_GET['id'] ?? 0;

if (!$task_id) {
    header("Location: ../../common/tasks.php?error=" . urlencode("ID de tâche invalide"));
    exit();
}

try {
    // Vérifier que la tâche existe
    $stmt = $conn->prepare("SELECT title FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        header("Location: ../../common/tasks.php?error=" . urlencode("Tâche introuvable"));
        exit();
    }
    
    // Supprimer les notifications liées
    $stmt = $conn->prepare("DELETE FROM notifications WHERE task_id = ?");
    $stmt->execute([$task_id]);
    
    // Supprimer la tâche
    $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    
    header("Location: ../../common/tasks.php?success=" . urlencode("✅ Tâche '{$task['title']}' supprimée"));
    exit();
    
} catch (PDOException $e) {
    header("Location: ../../common/tasks.php?error=" . urlencode("Erreur : " . $e->getMessage()));
    exit();
}
?>
