<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$task_id = $_GET['id'] ?? 0;
$new_status = $_GET['status'] ?? '';
$user_id = $_SESSION['id'];
$user_role = $_SESSION['role'];

// Statuts autorisés
$allowed_statuses = ['pending', 'in_progress', 'completed'];

if (!$task_id || !in_array($new_status, $allowed_statuses)) {
    header("Location: tasks.php?error=" . urlencode("Paramètres invalides"));
    exit();
}

try {
    // Vérifier que la tâche existe
    $stmt = $conn->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();

    if (!$task) {
        header("Location: tasks.php?error=" . urlencode("Tâche introuvable"));
        exit();
    }

    // Vérifier les permissions
    if ($user_role !== 'admin' && $task['assigned_to'] != $user_id) {
        header("Location: tasks.php?error=" . urlencode("Vous n'êtes pas autorisé à modifier cette tâche"));
        exit();
    }

    // Mettre à jour le statut
    $stmt = $conn->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $task_id]);

    // Labels de statut
    $status_labels = [
        'pending' => 'En attente',
        'in_progress' => 'En cours',
        'completed' => 'Terminée'
    ];

    // Créer une notification pour le créateur de la tâche
    $message = "La tâche '{$task['title']}' a été marquée comme : {$status_labels[$new_status]}";

    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, task_id, message)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$task['created_by'], $task_id, $message]);

    $success_message = "Statut mis à jour : {$status_labels[$new_status]}";

    header("Location: tasks.php?success=" . urlencode($success_message));
    exit();

} catch (PDOException $e) {
    header("Location: tasks.php?error=" . urlencode("Erreur : " . $e->getMessage()));
    exit();
}
?>