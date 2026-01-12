<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$task_id = $_GET['id'] ?? 0;

// Récupérer la tâche avec les noms
try {
    $sql = "SELECT t.*, 
            u1.full_name as assigned_name, u1.username as assigned_username,
            u2.full_name as creator_name, u2.username as creator_username,
            c.name as category_name, c.color as category_color, c.icon as category_icon
            FROM tasks t
            LEFT JOIN users u1 ON t.assigned_to = u1.id
            LEFT JOIN users u2 ON t.created_by = u2.id
            LEFT JOIN categories c ON t.category_id = c.id
            WHERE t.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        header("Location: tasks.php?error=" . urlencode("Tâche introuvable"));
        exit();
    }
} catch (PDOException $e) {
    header("Location: tasks.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails Tâche | Task Pro</title>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">📄 Détails de la Tâche</h1>
            <div class="d-flex gap-2">
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="../admin/tasks/edit.php?id=<?= $task['id'] ?>" class="btn btn-warning">
                        <i class="bi bi-pencil me-2"></i>Modifier
                    </a>
                    <a href="../admin/tasks/delete.php?id=<?= $task['id'] ?>" 
                       class="btn btn-danger"
                       onclick="return confirm('Supprimer cette tâche ?');">
                        <i class="bi bi-trash me-2"></i>Supprimer
                    </a>
                <?php endif; ?>
                <a href="tasks.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="glass-card">
                    <?php if ($task['category_icon']): ?>
                        <div class="mb-3">
                            <span style="color: <?= htmlspecialchars($task['category_color']) ?>; font-size: 2rem;">
                                <i class="<?= htmlspecialchars($task['category_icon']) ?>"></i>
                            </span>
                            <span class="badge" style="background: <?= htmlspecialchars($task['category_color']) ?>;">
                                <?= htmlspecialchars($task['category_name']) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <h4 class="mb-4"><?= htmlspecialchars($task['title']) ?></h4>
                    
                    <div class="mb-4">
                        <label class="fw-bold text-muted">Description</label>
                        <p><?= $task['description'] ? nl2br(htmlspecialchars($task['description'])) : '<em class="text-muted">Aucune description</em>' ?></p>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="fw-bold text-muted">Statut</label>
                            <div>
                                <span class="badge bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'in_progress' ? 'warning' : 'secondary') ?>">
                                    <?= $task['status'] === 'completed' ? '✓ Terminée' : ($task['status'] === 'in_progress' ? '⏳ En cours' : '⏸ En attente') ?>
                                </span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="fw-bold text-muted">Priorité</label>
                            <div>
                                <span class="badge bg-<?= $task['priority'] === 'high' ? 'danger' : ($task['priority'] === 'medium' ? 'warning' : 'success') ?>">
                                    <?= $task['priority'] === 'high' ? '🔴 Haute' : ($task['priority'] === 'medium' ? '🟡 Moyenne' : '🟢 Basse') ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <?php if ($task['due_date']): ?>
                    <div class="mb-3">
                        <label class="fw-bold text-muted">Date d'échéance</label>
                        <div>
                            <i class="bi bi-calendar-event me-2"></i>
                            <?= date('d/m/Y à H:i', strtotime($task['due_date'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <div class="glass-card">
                    <h5 class="mb-3">👥 Informations</h5>
                    
                    <div class="mb-3">
                        <label class="fw-bold text-muted">Assigné à</label>
                        <div class="d-flex align-items-center">
                            <div class="avatar me-2">
                                <?= strtoupper(substr($task['assigned_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div><?= htmlspecialchars($task['assigned_name']) ?></div>
                                <small class="text-muted">@<?= htmlspecialchars($task['assigned_username']) ?></small>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="fw-bold text-muted">Créé par</label>
                        <div><?= htmlspecialchars($task['creator_name']) ?></div>
                    </div>

                    <div class="mb-3">
                        <label class="fw-bold text-muted">Date de création</label>
                        <div><?= date('d/m/Y à H:i', strtotime($task['created_at'])) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
