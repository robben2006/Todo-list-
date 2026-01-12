<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

// Statistiques globales
try {
    // Total des tâches
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tasks");
    $total_tasks = $stmt->fetch()['total'];
    
    // Tâches par statut
    $stmt = $conn->query("SELECT status, COUNT(*) as count FROM tasks GROUP BY status");
    $tasks_by_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Total des employés
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'employee'");
    $total_employees = $stmt->fetch()['total'];
    
    // Total des catégories
    $stmt = $conn->query("SELECT COUNT(*) as total FROM categories");
    $total_categories = $stmt->fetch()['total'];
    
    // Tâches en retard
    $stmt = $conn->query("
        SELECT COUNT(*) as total 
        FROM tasks 
        WHERE due_date < NOW() AND status != 'completed'
    ");
    $overdue_tasks = $stmt->fetch()['total'];
    
    // Tâches récentes (7 derniers jours)
    $stmt = $conn->query("
        SELECT t.*, u.full_name as assigned_name, c.name as category_name, c.color as category_color, c.icon as category_icon
        FROM tasks t
        LEFT JOIN users u ON t.assigned_to = u.id
        LEFT JOIN categories c ON t.category_id = c.id
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $recent_tasks = $stmt->fetchAll();
    
    // Performance par catégorie
    $stmt = $conn->query("
        SELECT c.name, c.color, c.icon,
               COUNT(t.id) as total,
               SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM categories c
        LEFT JOIN tasks t ON c.id = t.category_id
        GROUP BY c.id
        ORDER BY total DESC
        LIMIT 5
    ");
    $category_stats = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<input type="checkbox" id="checkbox">
<?php include "../includes/header.php"; ?>

<div class="body">
    <?php include "../includes/nav.php"; ?>

    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">👋 Bonjour, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
                <p class="text-muted mb-0">Voici un aperçu de vos activités</p>
            </div>
            <a href="tasks/create.php" class="btn btn-gradient">
                <i class="bi bi-plus-circle me-2"></i>Nouvelle Tâche
            </a>
        </div>

        <!-- Cartes de statistiques -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">Total Tâches</p>
                            <h2 class="mb-0"><?= $total_tasks ?></h2>
                            <small class="text-success">
                                <i class="bi bi-arrow-up"></i> Toutes catégories
                            </small>
                        </div>
                        <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-list-task"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">En cours</p>
                            <h2 class="mb-0"><?= $tasks_by_status['in_progress'] ?? 0 ?></h2>
                            <small class="text-warning">
                                <i class="bi bi-clock"></i> En progression
                            </small>
                        </div>
                        <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">Employés</p>
                            <h2 class="mb-0"><?= $total_employees ?></h2>
                            <small class="text-info">
                                <i class="bi bi-people"></i> Actifs
                            </small>
                        </div>
                        <div class="stats-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-person-badge"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted mb-1">En retard</p>
                            <h2 class="mb-0"><?= $overdue_tasks ?></h2>
                            <small class="text-danger">
                                <i class="bi bi-exclamation-triangle"></i> À traiter
                            </small>
                        </div>
                        <div class="stats-icon bg-danger bg-opacity-10 text-danger">
                            <i class="bi bi-alarm"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Tâches récentes -->
            <div class="col-md-8">
                <div class="glass-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history me-2"></i>Tâches Récentes
                        </h5>
                        <a href="../common/tasks.php" class="btn btn-sm btn-outline-primary">
                            Voir tout
                        </a>
                    </div>

                    <?php if (empty($recent_tasks)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                            <p class="mt-3">Aucune tâche récente</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_tasks as $task): ?>
                                <a href="../common/view-task.php?id=<?= $task['id'] ?>" 
                                   class="list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                        <?php if ($task['category_icon']): ?>
                                            <div class="me-3" style="color: <?= htmlspecialchars($task['category_color']) ?>;">
                                                <i class="<?= htmlspecialchars($task['category_icon']) ?>" style="font-size: 1.5rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold"><?= htmlspecialchars($task['title']) ?></div>
                                            <small class="text-muted">
                                                <i class="bi bi-person me-1"></i><?= htmlspecialchars($task['assigned_name']) ?>
                                                <?php if ($task['category_name']): ?>
                                                    <span class="mx-2">•</span>
                                                    <i class="bi bi-folder me-1"></i><?= htmlspecialchars($task['category_name']) ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'in_progress' ? 'warning' : 'secondary') ?>">
                                            <?= $task['status'] === 'completed' ? 'Terminée' : ($task['status'] === 'in_progress' ? 'En cours' : 'En attente') ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Performance par catégorie -->
            <div class="col-md-4">
                <div class="glass-card">
                    <h5 class="mb-4">
                        <i class="bi bi-folder2-open me-2"></i>Par Catégorie
                    </h5>
                    <?php if (empty($category_stats)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-folder" style="font-size: 3rem; opacity: 0.3;"></i>
                            <p class="mt-3">Aucune catégorie</p>
                            <a href="categories/add.php" class="btn btn-sm btn-primary">
                                Créer une catégorie
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($category_stats as $cat): 
                            $completion = $cat['total'] > 0 ? round(($cat['completed'] / $cat['total']) * 100) : 0;
                        ?>
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="me-2" style="color: <?= htmlspecialchars($cat['color']) ?>;">
                                        <i class="<?= htmlspecialchars($cat['icon']) ?>"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold"><?= htmlspecialchars($cat['name']) ?></div>
                                        <small class="text-muted"><?= $cat['total'] ?> tâches</small>
                                    </div>
                                    <span class="fw-bold"><?= $completion ?>%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" 
                                         style="width: <?= $completion ?>%; background: <?= htmlspecialchars($cat['color']) ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <a href="categories/index.php" class="btn btn-sm btn-outline-primary w-100 mt-3">
                            <i class="bi bi-gear me-2"></i>Gérer les catégories
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="glass-card">
                    <h5 class="mb-4">⚡ Actions Rapides</h5>
                    <div class="row text-center">
                        <div class="col-md-3">
                            <a href="tasks/create.php" class="text-decoration-none">
                                <div class="p-4 rounded hover-shadow">
                                    <i class="bi bi-plus-circle text-primary" style="font-size: 3rem;"></i>
                                    <h6 class="mt-3 mb-0">Créer une tâche</h6>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="users/index.php" class="text-decoration-none">
                                <div class="p-4 rounded hover-shadow">
                                    <i class="bi bi-people text-success" style="font-size: 3rem;"></i>
                                    <h6 class="mt-3 mb-0">Gérer les utilisateurs</h6>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="categories/index.php" class="text-decoration-none">
                                <div class="p-4 rounded hover-shadow">
                                    <i class="bi bi-folder text-warning" style="font-size: 3rem;"></i>
                                    <h6 class="mt-3 mb-0">Catégories</h6>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="reports.php" class="text-decoration-none">
                                <div class="p-4 rounded hover-shadow">
                                    <i class="bi bi-graph-up text-info" style="font-size: 3rem;"></i>
                                    <h6 class="mt-3 mb-0">Rapports</h6>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>