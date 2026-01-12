<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$success = $error = "";

// Récupérer tous les utilisateurs
try {
    $stmt = $conn->prepare("
        SELECT u.*, 
               COUNT(DISTINCT t.id) as total_tasks,
               SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
        FROM users u
        LEFT JOIN tasks t ON u.id = t.assigned_to
        GROUP BY u.id
        ORDER BY u.id DESC
    ");
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur chargement utilisateurs: " . $e->getMessage();
    $users = [];
}

// Statistiques
$total_users = count($users);
$total_admins = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$total_employees = count(array_filter($users, fn($u) => $u['role'] === 'employee'));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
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
                <li class="breadcrumb-item active">Utilisateurs</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">👥 Gestion des Utilisateurs</h1>
                <p class="text-muted mb-0">Gérez les accès et permissions</p>
            </div>
            <a href="add.php" class="btn btn-gradient">
                <i class="bi bi-person-plus me-2"></i>Nouvel Utilisateur
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h3 class="stats-number"><?= $total_users ?></h3>
                    <p class="text-muted mb-0">Utilisateurs total</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h3 class="stats-number"><?= $total_admins ?></h3>
                    <p class="text-muted mb-0">Administrateurs</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <h3 class="stats-number"><?= $total_employees ?></h3>
                    <p class="text-muted mb-0">Employés</p>
                </div>
            </div>
        </div>

        <!-- Table des utilisateurs -->
        <div class="glass-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">
                    <i class="bi bi-table me-2"></i>Liste des Utilisateurs
                </h5>
                <input type="text" id="searchInput" class="form-control w-auto" placeholder="Rechercher...">
            </div>

            <?php if (count($users) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="usersTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Tâches</th>
                                <th>Inscription</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $u): ?>
                            <tr>
                                <td><strong>#<?= $u['id'] ?></strong></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar me-3" style="width: 40px; height: 40px;">
                                            <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?= htmlspecialchars($u['full_name']) ?></div>
                                            <small class="text-muted">@<?= htmlspecialchars($u['username']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-success' ?>">
                                        <?= $u['role'] === 'admin' ? '👑 Admin' : '👤 Employé' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['role'] === 'employee'): ?>
                                        <span class="badge bg-light text-dark">
                                            <?= $u['total_tasks'] ?> total
                                        </span>
                                        <span class="badge bg-success">
                                            <?= $u['completed_tasks'] ?> complétées
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="view.php?id=<?= $u['id'] ?>" 
                                           class="btn btn-sm btn-outline-info"
                                           title="Voir détails">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?= $u['id'] ?>" 
                                           class="btn btn-sm btn-outline-warning"
                                           title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($u['id'] != $_SESSION['id']): ?>
                                        <a href="delete.php?id=<?= $u['id'] ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           title="Supprimer"
                                           onclick="return confirm('Supprimer <?= addslashes($u['full_name']) ?> ?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary" 
                                                disabled 
                                                title="Vous ne pouvez pas vous supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <h4>Aucun utilisateur</h4>
                    <p>Commencez par ajouter votre premier utilisateur</p>
                    <a href="add.php" class="btn btn-gradient">
                        <i class="bi bi-person-plus me-2"></i>Ajouter un utilisateur
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Recherche dans le tableau
document.getElementById('searchInput')?.addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>
</body>
</html>