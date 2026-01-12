<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$user_id = $_SESSION['id'];


try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ?");
    $stmt->execute([$user_id]);
    $total_tasks = $stmt->fetch()['total'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ? AND status = 'pending'");
    $stmt->execute([$user_id]);
    $pending_tasks = $stmt->fetch()['total'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ? AND status = 'in_progress'");
    $stmt->execute([$user_id]);
    $in_progress_tasks = $stmt->fetch()['total'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $completed_tasks = $stmt->fetch()['total'];
    
    // Tâches récentes
    $stmt = $conn->prepare("
        SELECT t.*, c.name as category_name, c.color as category_color, c.icon as category_icon
        FROM tasks t
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.assigned_to = ?
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_tasks = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Dashboard | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<input type="checkbox" id="checkbox">
<?php include "../includes/header.php"; ?>
<div class="body">
    <?php include "../includes/nav.php"; ?>
    <main class="main-content">
        <h1 class="h3 mb-4">👋 Bonjour, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="stats-number"><?= $total_tasks ?></h3>
                    <p class="text-muted mb-0"><i class="bi bi-list-task me-2"></i>Mes tâches</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="stats-number"><?= $pending_tasks ?></h3>
                    <p class="text-muted mb-0"><i class="bi bi-clock me-2"></i>En attente</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="stats-number"><?= $in_progress_tasks ?></h3>
                    <p class="text-muted mb-0"><i class="bi bi-hourglass-split me-2"></i>En cours</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="stats-number"><?= $completed_tasks ?></h3>
                    <p class="text-muted mb-0"><i class="bi bi-check-circle me-2"></i>Terminées</p>
                </div>
            </div>
        </div>

        <!-- Tâches récentes -->
        <div class="glass-card">
            <h5 class="mb-4">📋 Mes Tâches Récentes</h5>
            <?php if (empty($recent_tasks)): ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <p>Aucune tâche assignée</p>
                </div>
            <?php else: ?>
                <?php foreach ($recent_tasks as $task): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded">
                        <div class="flex-grow-1">
                            <h6 class="mb-1"><?= htmlspecialchars($task['title']) ?></h6>
                            <small class="text-muted">
                                <?php if ($task['category_name']): ?>
                                    <span style="color: <?= htmlspecialchars($task['category_color']) ?>;">
                                        <i class="<?= htmlspecialchars($task['category_icon']) ?>"></i>
                                        <?= htmlspecialchars($task['category_name']) ?>
                                    </span>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div>
                            <span class="badge bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'in_progress' ? 'warning' : 'secondary') ?>">
                                <?= $task['status'] === 'completed' ? '✓ Terminée' : ($task['status'] === 'in_progress' ? '⏳ En cours' : '⏸ En attente') ?>
                            </span>
                            <a href="../common/view-task.php?id=<?= $task['id'] ?>" class="btn btn-sm btn-outline-primary ms-2">
                                <i class="bi bi-eye"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
                <a href="../common/tasks.php" class="btn btn-primary mt-3">Voir toutes mes tâches</a>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

