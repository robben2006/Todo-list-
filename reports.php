<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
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
               SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
               SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
        FROM users u
        LEFT JOIN tasks t ON u.id = t.assigned_to
        WHERE u.role = 'employee'
        GROUP BY u.id, u.full_name, u.username
        ORDER BY completed_tasks DESC
    ");
    $employee_performance = $stmt->fetchAll();
    
    // Tâches en retard
    $stmt = $conn->query("
        SELECT COUNT(*) as count 
        FROM tasks 
        WHERE due_date < NOW() AND status != 'completed'
    ");
    $overdue_tasks = $stmt->fetch()['count'];
    
    // Tâches créées cette semaine
    $stmt = $conn->query("
        SELECT COUNT(*) as count 
        FROM tasks 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $tasks_this_week = $stmt->fetch()['count'];
    
    // Tâches terminées cette semaine
    $stmt = $conn->query("
        SELECT COUNT(*) as count 
        FROM tasks 
        WHERE status = 'completed' 
        AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $completed_this_week = $stmt->fetch()['count'];
    
    // Total des employés
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'employee'");
    $total_employees = $stmt->fetch()['count'];
    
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .report-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }
        .metric-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            padding: 25px;
            color: white;
            text-align: center;
            transition: transform 0.3s ease;
        }
        .metric-card:hover {
            transform: translateY(-5px);
        }
        .metric-card h2 {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .metric-card.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .metric-card.success {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: #333;
        }
        .metric-card.info {
            background: linear-gradient(135deg, #fad0c4 0%, #ffd1ff 100%);
            color: #333;
        }
        .employee-row {
            padding: 15px;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s;
        }
        .employee-row:hover {
            background: #f8fafc;
        }
        .progress-thin {
            height: 8px;
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
    </style>
</head>
<body>

<input type="checkbox" id="checkbox">
<?php include "inc/header.php"; ?>

<div class="body">
    <?php include "inc/nav.php"; ?>

    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">📊 Rapports et Statistiques</h1>
                <p class="text-muted mb-0">Vue d'ensemble des performances</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="fa fa-print me-2"></i>Imprimer
            </button>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Métriques clés -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="metric-card">
                    <h2><?= $total_tasks ?></h2>
                    <p class="mb-0"><i class="fa fa-tasks me-2"></i>Tâches totales</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card warning">
                    <h2><?= $overdue_tasks ?></h2>
                    <p class="mb-0"><i class="fa fa-exclamation-triangle me-2"></i>En retard</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card success">
                    <h2><?= $completed_this_week ?></h2>
                    <p class="mb-0"><i class="fa fa-check-circle me-2"></i>Terminées (7j)</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card info">
                    <h2><?= $total_employees ?></h2>
                    <p class="mb-0"><i class="fa fa-users me-2"></i>Employés actifs</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Graphiques -->
            <div class="col-md-6">
                <div class="report-card">
                    <h3><i class="bi bi-pie-chart me-2"></i>Tâches par Statut</h3>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="report-card">
                    <h3><i class="bi bi-bar-chart me-2"></i>Tâches par Priorité</h3>
                    <div class="chart-container">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance des employés -->
        <div class="report-card">
            <h3><i class="bi bi-people me-2"></i>Performance des Employés</h3>
            
            <?php if (empty($employee_performance)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fa fa-users" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mt-3">Aucun employé enregistré</p>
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
                                <th class="text-center">En attente</th>
                                <th>Taux de complétion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employee_performance as $emp): 
                                $completion_rate = $emp['total_tasks'] > 0 
                                    ? round(($emp['completed_tasks'] / $emp['total_tasks']) * 100) 
                                    : 0;
                            ?>
                                <tr class="employee-row">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                 style="width: 40px; height: 40px;">
                                                <?= strtoupper(substr($emp['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($emp['full_name']) ?></div>
                                                <small class="text-muted">@<?= htmlspecialchars($emp['username']) ?></small>
                                            </div>
                                        </div>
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
                                    <td class="text-center">
                                        <span class="badge bg-info"><?= $emp['pending_tasks'] ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2 progress-thin">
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

        <!-- Activité récente -->
        <div class="report-card">
            <h3><i class="bi bi-clock-history me-2"></i>Activité Récente (7 derniers jours)</h3>
            <div class="row text-center">
                <div class="col-md-4">
                    <div class="p-3">
                        <h2 class="text-primary"><?= $tasks_this_week ?></h2>
                        <p class="text-muted mb-0">Nouvelles tâches</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3">
                        <h2 class="text-success"><?= $completed_this_week ?></h2>
                        <p class="text-muted mb-0">Tâches terminées</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3">
                        <h2 class="text-danger"><?= $overdue_tasks ?></h2>
                        <p class="text-muted mb-0">Tâches en retard</p>
                    </div>
                </div>
            </div>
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
            backgroundColor: [
                '#94a3b8',
                '#fbbf24',
                '#10b981'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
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
            backgroundColor: [
                '#10b981',
                '#fbbf24',
                '#ef4444'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>
</body>
</html>