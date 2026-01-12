<?php
session_start();

if (!isset($_SESSION['role']) || !isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$userRole = $_SESSION['role'];
$userId = $_SESSION['id'];

// Récupérer les filtres
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';
$filter_category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';

// Construction de la requête
$conditions = [];
$params = [];

if ($userRole === 'employee') {
    $conditions[] = "t.assigned_to = ?";
    $params[] = $userId;
}

if (!empty($search)) {
    $conditions[] = "(t.title LIKE ? OR t.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_status)) {
    $conditions[] = "t.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_priority)) {
    $conditions[] = "t.priority = ?";
    $params[] = $filter_priority;
}

if (!empty($filter_category)) {
    $conditions[] = "t.category_id = ?";
    $params[] = $filter_category;
}

$where = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Colonnes de tri autorisées
$allowed_sort = ['created_at', 'due_date', 'priority', 'status', 'title'];
$sort = in_array($sort, $allowed_sort) ? $sort : 'created_at';
$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';



try {
    $sql = "SELECT t.*, 
            u.full_name as assigned_name, 
            u2.full_name as creator_name,
            c.name as category_name,
            c.color as category_color,
            c.icon as category_icon
            FROM tasks t 
            LEFT JOIN users u ON t.assigned_to = u.id 
            LEFT JOIN users u2 ON t.created_by = u2.id
            LEFT JOIN categories c ON t.category_id = c.id
            $where
            ORDER BY t.$sort $order";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();
    
    // Récupérer toutes les catégories pour le filtre
    $stmt = $conn->query("SELECT id, name, color, icon FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
    $tasks = [];
    $categories = [];
}

// Statistiques rapides
$total = count($tasks);
$pending = count(array_filter($tasks, fn($t) => $t['status'] === 'pending'));
$in_progress = count(array_filter($tasks, fn($t) => $t['status'] === 'in_progress'));
$completed = count(array_filter($tasks, fn($t) => $t['status'] === 'completed'));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Tâches | Task Pro</title>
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
            <div>
                <h1 class="h3 mb-1">📋 <?= $userRole === 'admin' ? 'Toutes les Tâches' : 'Mes Tâches' ?></h1>
                <p class="text-muted mb-0">Gérez vos tâches efficacement</p>
            </div>
            <?php if ($userRole === 'admin'): ?>
                <a href="../admin/tasks/create.php" class="btn btn-gradient">
                    <i class="bi bi-plus-circle me-2"></i>Nouvelle Tâche
                </a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="stats-number"><?= $total ?></h3>
                    <p class="mb-0"><i class="bi bi-list-task me-2"></i>Total</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="border-left: 4px solid #94a3b8;">
                    <h3 class="stats-number text-secondary"><?= $pending ?></h3>
                    <p class="mb-0"><i class="bi bi-clock me-2"></i>En attente</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="border-left: 4px solid #f59e0b;">
                    <h3 class="stats-number text-warning"><?= $in_progress ?></h3>
                    <p class="mb-0"><i class="bi bi-hourglass-split me-2"></i>En cours</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="border-left: 4px solid #10b981;">
                    <h3 class="stats-number text-success"><?= $completed ?></h3>
                    <p class="mb-0"><i class="bi bi-check-circle me-2"></i>Terminées</p>
                </div>
            </div>
        </div>

        <!-- Barre de filtres -->
        <div class="glass-card mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">🔍 Recherche</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Rechercher une tâche..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">Statut</label>
                    <select name="status" class="form-select">
                        <option value="">Tous</option>
                        <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>En attente</option>
                        <option value="in_progress" <?= $filter_status === 'in_progress' ? 'selected' : '' ?>>En cours</option>
                        <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Terminées</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">Priorité</label>
                    <select name="priority" class="form-select">
                        <option value="">Toutes</option>
                        <option value="low" <?= $filter_priority === 'low' ? 'selected' : '' ?>>Basse</option>
                        <option value="medium" <?= $filter_priority === 'medium' ? 'selected' : '' ?>>Moyenne</option>
                        <option value="high" <?= $filter_priority === 'high' ? 'selected' : '' ?>>Haute</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">Catégorie</label>
                    <select name="category" class="form-select">
                        <option value="">Toutes</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $filter_category == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">Trier par</label>
                    <select name="sort" class="form-select">
                        <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Date création</option>
                        <option value="due_date" <?= $sort === 'due_date' ? 'selected' : '' ?>>Date échéance</option>
                        <option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priorité</option>
                        <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Statut</option>
                        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Titre</option>
                    </select>
                </div>
                
                <div class="col-md-1 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i>
                    </button>
                    <?php if ($search || $filter_status || $filter_priority || $filter_category): ?>
                    <a href="tasks.php" class="btn btn-outline-secondary" title="Réinitialiser">
                        <i class="bi bi-x-lg"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Liste des tâches -->
        <?php if (empty($tasks)): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h4>Aucune tâche trouvée</h4>
                <p>
                    <?php if ($search || $filter_status || $filter_priority || $filter_category): ?>
                        Essayez de modifier vos filtres de recherche
                    <?php else: ?>
                        <?= $userRole === 'admin' ? 'Commencez par créer une nouvelle tâche' : 'Vous n\'avez aucune tâche assignée pour le moment' ?>
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <?php foreach ($tasks as $task): 
                $priority_class = "priority-" . $task['priority'];
                $is_overdue = $task['due_date'] && new DateTime($task['due_date']) < new DateTime() && $task['status'] !== 'completed';
            ?>
                <div class="task-card <?= $priority_class ?>">
                    <div class="d-flex align-items-start">
                        <?php if ($task['category_icon']): ?>
                            <div class="me-3" style="color: <?= htmlspecialchars($task['category_color']) ?>;">
                                <i class="<?= htmlspecialchars($task['category_icon']) ?>" style="font-size: 2rem;"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="mb-1">
                                        <?= htmlspecialchars($task['title']) ?>
                                        <?php if ($is_overdue): ?>
                                            <span class="badge bg-danger ms-2">
                                                <i class="bi bi-exclamation-triangle me-1"></i>En retard
                                            </span>
                                        <?php endif; ?>
                                    </h5>
                                    <div class="text-muted small mb-2">
                                        <i class="bi bi-person me-1"></i><?= htmlspecialchars($task['assigned_name']) ?>
                                        <?php if ($task['category_name']): ?>
                                            <span class="mx-2">•</span>
                                            <i class="bi bi-folder me-1"></i>
                                            <span style="color: <?= htmlspecialchars($task['category_color']) ?>;">
                                                <?= htmlspecialchars($task['category_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($task['due_date']): ?>
                                            <span class="mx-2">•</span>
                                            <i class="bi bi-calendar-event me-1"></i>
                                            <?= date('d/m/Y', strtotime($task['due_date'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="btn-group">
                                    <a href="view-task.php?id=<?= $task['id'] ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($userRole === 'admin'): ?>
                                        <a href="../admin/tasks/edit.php?id=<?= $task['id'] ?>" 
                                           class="btn btn-sm btn-outline-warning">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="../admin/tasks/delete.php?id=<?= $task['id'] ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Supprimer cette tâche ?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($task['description']): ?>
                                <p class="text-muted mb-2" style="font-size: 0.9rem;">
                                    <?= htmlspecialchars(substr($task['description'], 0, 150)) ?>
                                    <?= strlen($task['description']) > 150 ? '...' : '' ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="d-flex gap-2 align-items-center">
                                <span class="badge bg-<?= $task['priority'] === 'high' ? 'danger' : ($task['priority'] === 'medium' ? 'warning' : 'success') ?>">
                                    <?= $task['priority'] === 'high' ? '🔴 Haute' : ($task['priority'] === 'medium' ? '🟡 Moyenne' : '🟢 Basse') ?>
                                </span>
                                
                                <span class="badge bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'in_progress' ? 'warning' : 'secondary') ?>">
                                    <?= $task['status'] === 'completed' ? '✓ Terminée' : ($task['status'] === 'in_progress' ? '⏳ En cours' : '⏸ En attente') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="text-center mt-4 text-muted">
                <small>Affichage de <?= count($tasks) ?> tâche(s)</small>
            </div>
        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>