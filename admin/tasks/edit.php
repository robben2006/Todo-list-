<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once dirname(__DIR__, 2) . "/config/DB_connection.php";


$task_id = $_GET['id'] ?? 0;
$success = $error = "";

// Récupérer la tâche
try {
    $stmt = $conn->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        header("Location: ../../common/tasks.php?error=" . urlencode("Tâche introuvable"));
        exit();
    }
} catch (PDOException $e) {
    header("Location: ../../common/tasks.php?error=" . urlencode($e->getMessage()));
    exit();
}

// Récupérer les employés et catégories
$stmt = $conn->query("SELECT id, full_name FROM users WHERE role = 'employee' ORDER BY full_name");
$employees = $stmt->fetchAll();

$stmt = $conn->query("SELECT id, name, color, icon FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $assigned_to = $_POST['assigned_to'];
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $priority = $_POST['priority'];
    $status = $_POST['status'];
    $due_date = $_POST['due_date'] ?: null;
    
    if ($title && $assigned_to && $priority && $status) {
        try {
            $stmt = $conn->prepare("
                UPDATE tasks 
                SET title = ?, description = ?, assigned_to = ?, category_id = ?, priority = ?, status = ?, due_date = ? 
                WHERE id = ?
            ");
            
            $stmt->execute([$title, $description, $assigned_to, $category_id, $priority, $status, $due_date, $task_id]);
            
            $success = "✅ Tâche modifiée avec succès !";
            
            // Recharger les données
            $task['title'] = $title;
            $task['description'] = $description;
            $task['assigned_to'] = $assigned_to;
            $task['category_id'] = $category_id;
            $task['priority'] = $priority;
            $task['status'] = $status;
            $task['due_date'] = $due_date;
            
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    } else {
        $error = "Tous les champs obligatoires doivent être remplis !";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Tâche | Task Pro</title>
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
        <h1 class="h3 mb-4">✏️ Modifier la Tâche</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="glass-card" style="max-width: 800px;">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Titre *</label>
                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($task['title']) ?>" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Description</label>
                    <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($task['description']) ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Assigner à *</label>
                        <select name="assigned_to" class="form-select" required>
                            <?php foreach($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>" <?= $task['assigned_to'] == $emp['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($emp['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Catégorie</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Aucune --</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $task['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Priorité *</label>
                        <select name="priority" class="form-select" required>
                            <option value="low" <?= $task['priority'] === 'low' ? 'selected' : '' ?>>🟢 Basse</option>
                            <option value="medium" <?= $task['priority'] === 'medium' ? 'selected' : '' ?>>🟡 Moyenne</option>
                            <option value="high" <?= $task['priority'] === 'high' ? 'selected' : '' ?>>🔴 Haute</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Statut *</label>
                        <select name="status" class="form-select" required>
                            <option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>⏸ En attente</option>
                            <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>⏳ En cours</option>
                            <option value="completed" <?= $task['status'] === 'completed' ? 'selected' : '' ?>>✓ Terminée</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Date limite</label>
                        <input type="datetime-local" name="due_date" class="form-control" 
                               value="<?= $task['due_date'] ? date('Y-m-d\TH:i', strtotime($task['due_date'])) : '' ?>">
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-save me-2"></i>Enregistrer
                    </button>
                    <a href="../../common/tasks.php" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>