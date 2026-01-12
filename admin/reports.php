<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

// Récupérer les statistiques globales
try {
    // Tâches par statut
    $stmt = $conn->query("
        SELECT status, COUNT(*) as count 
        FROM tasks 
        GROUP BY status
    ");
    $tasks_by_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Tâches par priorité
    $stmt = $conn->query("
        SELECT priority, COUNT(*) as count 
        FROM tasks 
        GROUP BY priority
    ");
    $tasks_by_priority = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Performance des employés
    $stmt = $conn->query("
        SELECT u.full_name, u.username,
               COUNT(t.id) as total_tasks,
               SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
               SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks
        FROM users u
        LEFT JOIN tasks t ON u.id = t.assigned_to
        WHERE u.role = 'employee'
        GROUP BY u.id, u.full_name, u.username
        ORDER BY completed_tasks DESC
    ");
    $employee_performance = $stmt->fetchAll();
    
    // Total des tâches
    $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks");
    $total_tasks = $stmt->fetch()['count'];
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapports | Task Pro</title>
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
                <h1 class="h3 mb-1">📊 Rapports et Statistiques</h1>
                <p class="text-muted mb-0">Vue d'ensemble des performances</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-2"></i>Imprimer
            </button>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="glass-card">
                    <h5 class="mb-4">📈 Tâches par Statut</h5>
                    <canvas id="statusChart" height="200"></canvas>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="glass-card">
                    <h5 class="mb-4">📊 Tâches par Priorité</h5>
                    <canvas id="priorityChart" height="200"></canvas>
                </div>
            </div>
        </div>

        <div class="glass-card">
            <h5 class="mb-4">👥 Performance des Employés</h5>
            <?php if (empty($employee_performance)): ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <p>Aucun employé enregistré</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Employé</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Terminées</th>
                                <th class="text-center">En cours</th>
                                <th>Taux de complétion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employee_performance as $emp): 
                                $completion_rate = $emp['total_tasks'] > 0 
                                    ? round(($emp['completed_tasks'] / $emp['total_tasks']) * 100) 
                                    : 0;
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($emp['full_name']) ?></div>
                                        <small class="text-muted">@<?= htmlspecialchars($emp['username']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= $emp['total_tasks'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success"><?= $emp['completed_tasks'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning"><?= $emp['in_progress_tasks'] ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                <div class="progress-bar bg-success" 
                                                     style="width: <?= $completion_rate ?>%"></div>
                                            </div>
                                            <span class="fw-bold"><?= $completion_rate ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Graphique des statuts
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['En attente', 'En cours', 'Terminées'],
        datasets: [{
            data: [
                <?= $tasks_by_status['pending'] ?? 0 ?>,
                <?= $tasks_by_status['in_progress'] ?? 0 ?>,
                <?= $tasks_by_status['completed'] ?? 0 ?>
            ],
            backgroundColor: ['#94a3b8', '#fbbf24', '#10b981']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});

// Graphique des priorités
const priorityCtx = document.getElementById('priorityChart').getContext('2d');
new Chart(priorityCtx, {
    type: 'bar',
    data: {
        labels: ['Basse', 'Moyenne', 'Haute'],
        datasets: [{
            label: 'Nombre de tâches',
            data: [
                <?= $tasks_by_priority['low'] ?? 0 ?>,
                <?= $tasks_by_priority['medium'] ?? 0 ?>,
                <?= $tasks_by_priority['high'] ?? 0 ?>
            ],
            backgroundColor: ['#10b981', '#fbbf24', '#ef4444']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});
</script>
</body>
</html>
