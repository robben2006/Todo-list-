<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$success = $error = "";

// Supprimer une catégorie
if (isset($_GET['delete'])) {
    $category_id = $_GET['delete'];
    try {
        // Vérifier si des tâches utilisent cette catégorie
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $task_count = $stmt->fetch()['count'];
        
        if ($task_count > 0) {
            $error = "Impossible de supprimer cette catégorie car elle est utilisée par $task_count tâche(s).";
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            $success = "Catégorie supprimée avec succès !";
        }
    } catch (PDOException $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Récupérer toutes les catégories avec statistiques
try {
    $stmt = $conn->query("
        SELECT c.*, 
               u.full_name as creator_name,
               COUNT(t.id) as task_count,
               SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_count
        FROM categories c
        LEFT JOIN users u ON c.created_by = u.id
        LEFT JOIN tasks t ON c.id = t.category_id
        GROUP BY c.id
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur de chargement : " . $e->getMessage();
    $categories = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .category-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border-left: 5px solid;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .category-card:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .category-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            margin-right: 20px;
        }
        .stats-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 3px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>

<input type="checkbox" id="checkbox">
<?php include "../../includes/header.php"; ?>

<div class="body">
    <?php include "../../includes/nav.php"; ?>

    <main class="main-content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Catégories</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">🗂️ Gestion des Catégories</h1>
                <p class="text-muted mb-0">Organisez vos tâches par catégories</p>
            </div>
            <a href="add.php" class="btn btn-gradient">
                <i class="bi bi-plus-circle me-2"></i>Nouvelle Catégorie
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistiques rapides -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stats-icon">
                        <i class="bi bi-folder2-open"></i>
                    </div>
                    <h3 class="stats-number"><?= count($categories) ?></h3>
                    <p class="text-muted mb-0">Catégories totales</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stats-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <h3 class="stats-number"><?= array_sum(array_column($categories, 'task_count')) ?></h3>
                    <p class="text-muted mb-0">Tâches assignées</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stats-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <h3 class="stats-number"><?= array_sum(array_column($categories, 'completed_count')) ?></h3>
                    <p class="text-muted mb-0">Tâches complétées</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stats-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <h3 class="stats-number">
                        <?php 
                        $total = array_sum(array_column($categories, 'task_count'));
                        $completed = array_sum(array_column($categories, 'completed_count'));
                        echo $total > 0 ? round(($completed / $total) * 100) : 0;
                        ?>%
                    </h3>
                    <p class="text-muted mb-0">Taux de complétion</p>
                </div>
            </div>
        </div>

        <!-- Liste des catégories -->
        <?php if (empty($categories)): ?>
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="bi bi-folder2-open" style="font-size: 5rem; color: #cbd5e1;"></i>
                </div>
                <h4 class="text-muted">Aucune catégorie</h4>
                <p class="text-muted">Commencez par créer votre première catégorie</p>
                <a href="add.php" class="btn btn-gradient mt-3">
                    <i class="bi bi-plus-circle me-2"></i>Créer une catégorie
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($categories as $cat): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="category-card" style="border-left-color: <?= htmlspecialchars($cat['color']) ?>;">
                            <div class="d-flex align-items-start">
                                <div class="category-icon" style="background: <?= htmlspecialchars($cat['color']) ?>;">
                                    <i class="<?= htmlspecialchars($cat['icon']) ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h5 class="mb-2"><?= htmlspecialchars($cat['name']) ?></h5>
                                    <p class="text-muted small mb-3">
                                        <?= htmlspecialchars($cat['description'] ?: 'Aucune description') ?>
                                    </p>
                                    
                                    <div class="d-flex gap-2 mb-3">
                                        <span class="stats-badge bg-light text-dark">
                                            <i class="bi bi-list-task me-1"></i>
                                            <?= $cat['task_count'] ?> tâches
                                        </span>
                                        <span class="stats-badge bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-check-circle me-1"></i>
                                            <?= $cat['completed_count'] ?> complétées
                                        </span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="color-preview" style="background: <?= htmlspecialchars($cat['color']) ?>;"></div>
                                            <small class="text-muted">
                                                Par <?= htmlspecialchars($cat['creator_name']) ?>
                                            </small>
                                        </div>
                                        
                                        <div class="btn-group">
                                            <a href="edit.php?id=<?= $cat['id'] ?>" 
                                               class="btn btn-sm btn-outline-primary"
                                               title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?delete=<?= $cat['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               title="Supprimer"
                                               onclick="return confirm('Supprimer cette catégorie ?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>