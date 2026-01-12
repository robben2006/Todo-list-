<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || !isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

require_once dirname(__DIR__, 2) . "/config/DB_connection.php";

$user_id = $_GET['id'];

// Ne pas permettre la suppression de soi-même
if ($user_id == $_SESSION['id']) {
    header("Location: index.php?error=" . urlencode("Vous ne pouvez pas vous supprimer vous-même"));
    exit();
}

try {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    header("Location: index.php?success=" . urlencode("Utilisateur supprimé"));
} catch (PDOException $e) {
    header("Location: index.php?error=" . urlencode("Erreur : " . $e->getMessage()));
}
exit();
?>