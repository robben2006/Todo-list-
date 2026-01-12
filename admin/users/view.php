<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once dirname(__DIR__, 2) . "/config/DB_connection.php";

$user_id = $_GET['id'] ?? 0;

try {
    $stmt = $conn->prepare("
        SELECT u.*, 
               COUNT(DISTINCT t.id) as total_tasks,
               SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
        FROM users u
        LEFT JOIN tasks t ON u.id = t.assigned_to
        WHERE u.id = ?
        GROUP BY u.id
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header("Location: index.php?error=" . urlencode("Utilisateur non trouvé"));
        exit();
    }
} catch (PDOException $e) {
    header("Location: index.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails Utilisateur | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<input type="checkbox" id="checkbox">
<?php include "../../includes/header.php"; ?>
<div class="body">
    <?php include "../../includes/nav.php"; ?>
    <main class="main-content">
        <h1 class="h3 mb-4">👤 Détails Utilisateur</h1>
        <div class="glass-card">
            <h4><?= htmlspecialchars($user['full_name']) ?></h4>
            <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
            <p><strong>Rôle:</strong> <?= $user['role'] === 'admin' ? 'Administrateur' : 'Employé' ?></p>
            <p><strong>Tâches assignées:</strong> <?= $user['total_tasks'] ?></p>
            <p><strong>Tâches complétées:</strong> <?= $user['completed_tasks'] ?></p>
            <a href="index.php" class="btn btn-secondary">Retour</a>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>