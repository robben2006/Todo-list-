<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}


require_once __DIR__ . '/../../config/email_config.php';




include "../../config/DB_connection.php";

$success = $error = "";
$employees = [];
$categories = [];

// Récupérer les employés
try {
    $stmt = $conn->query("SELECT id, full_name, username, email FROM users WHERE role = 'employee' ORDER BY full_name");
    $employees = $stmt->fetchAll();

    if (empty($employees)) {
        $error = "Aucun employé trouvé. Veuillez en créer un.";
    }
} catch (PDOException $e) {
    $error = "Erreur de chargement des employés : " . $e->getMessage();
}

// Récupérer les catégories
try {
    $stmt = $conn->query("SELECT id, name, color, icon FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur de chargement des catégories : " . $e->getMessage();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $assigned_to = (int)$_POST['assigned_to'];
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $priority = $_POST['priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $created_by = (int)$_SESSION['id'];
    $user_id = (int)$_SESSION['id'];

    if (empty($title)) {
        $error = "Le titre est obligatoire.";
    } elseif ($assigned_to <= 0) {
        $error = "Veuillez sélectionner un employé.";
    } elseif (!in_array($priority, ['low', 'medium', 'high'])) {
        $error = "Priorité invalide.";
    } else {
        try {
            // Vérifier si l'employé existe
            $checkStmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = ? AND role = 'employee'");
            $checkStmt->execute([$assigned_to]);
            $employee = $checkStmt->fetch();

            if (!$employee) {
                $error = "L'employé sélectionné n'existe pas.";
            } else {
                // Insertion de la tâche
                $stmt = $conn->prepare("
                    INSERT INTO tasks (title, description, user_id, assigned_to, created_by, category_id, priority, due_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $result = $stmt->execute([
                    $title,
                    $description,
                    $user_id,
                    $assigned_to,
                    $created_by,
                    $category_id,
                    $priority,
                    $due_date
                ]);

                if ($result) {
                    $task_id = $conn->lastInsertId();

                    // Récupérer le nom de la catégorie si applicable
                    $category_name = null;
                    if ($category_id) {
                        $catStmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
                        $catStmt->execute([$category_id]);
                        $cat = $catStmt->fetch();
                        $category_name = $cat['name'] ?? null;
                    }

                    // Insérer une notification BDD
                    $notifMsg = "Nouvelle tâche assignée : " . $title;
                    if ($category_name) {
                        $notifMsg .= " (Catégorie: $category_name)";
                    }
                    
                    $notifStmt = $conn->prepare("
                        INSERT INTO notifications (user_id, task_id, message, notification_type)
                        VALUES (?, ?, ?, 'info')
                    ");
                    $notifStmt->execute([$assigned_to, $task_id, $notifMsg]);

                    // Envoyer un email
                    require_once "../../config/email_config.php";

                    $priority_labels = [
                        'low' => '🟢 Basse',
                        'medium' => '🟡 Moyenne',
                        'high' => '🔴 Haute'
                    ];

                    $email_subject = "📋 Nouvelle tâche : " . $title;

                    $email_content = "
                        <p>Bonjour <strong>{$employee['full_name']}</strong>,</p>
                        <p>Une nouvelle tâche vous a été assignée par <strong>{$_SESSION['full_name']}</strong>.</p>

                        <div style='background:#f8fafc; border-left:4px solid #3b82f6; padding:20px; border-radius:8px; margin:20px 0;'>
                            <h3 style='margin-top:0; color:#1e293b;'>📋 {$title}</h3>
                            " . ($description ? "<p style='color:#64748b;'>{$description}</p>" : "") . "
                            
                            <table style='width:100%; margin-top:15px;'>
                                <tr>
                                    <td style='padding:5px 0;'><strong>Priorité :</strong></td>
                                    <td>{$priority_labels[$priority]}</td>
                                </tr>
                    ";

                    if ($category_name) {
                        $email_content .= "
                                <tr>
                                    <td style='padding:5px 0;'><strong>Catégorie :</strong></td>
                                    <td>📁 {$category_name}</td>
                                </tr>
                        ";
                    }

                    if ($due_date) {
                        $email_content .= "
                                <tr>
                                    <td style='padding:5px 0;'><strong>Date limite :</strong></td>
                                    <td>🕐 " . date('d/m/Y à H:i', strtotime($due_date)) . "</td>
                                </tr>
                        ";
                    }

                    $email_content .= "
                            </table>
                        </div>
                        <p>Connectez-vous à Task Pro pour voir tous les détails.</p>
                    ";

                    $task_url = APP_BASE_URL . "/common/view-task.php?id={$task_id}";

                    $email_body = get_email_template(
                        "Nouvelle tâche assignée",
                        $email_content,
                        "Voir la tâche",
                        $task_url
                    );

                    send_email(
                        $employee['email'],
                        $employee['full_name'],
                        $email_subject,
                        $email_body
                    );

                    $success = "Tâche créée avec succès !";
                    header("refresh:2;url=../../common/tasks.php");
                    exit();
                } else {
                    $error = "Erreur lors de la création de la tâche.";
                }
            }

        } catch (PDOException $e) {
            $error = "Erreur SQL : " . $e->getMessage();
        }
    }
}



?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une Tâche | Task Pro</title>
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
                <li class="breadcrumb-item"><a href="../../common/tasks.php">Tâches</a></li>
                <li class="breadcrumb-item active">Créer</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">➕ Créer une Nouvelle Tâche</h1>
                <p class="text-muted mb-0">Assignez une tâche à un employé</p>
            </div>
            <a href="../../common/tasks.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-2"></i>Retour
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

        <div class="glass-card" style="max-width: 900px; margin: 0 auto;">
            <?php if (!empty($employees)): ?>
            <form method="POST" onsubmit="return validateForm()">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-card-heading me-2"></i>Titre de la tâche *
                        </label>
                        <input type="text" 
                               name="title" 
                               class="form-control form-control-lg" 
                               required 
                               placeholder="Ex: Finaliser le rapport mensuel"
                               minlength="3"
                               maxlength="255">
                        <small class="text-muted">Minimum 3 caractères</small>
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-text-paragraph me-2"></i>Description
                        </label>
                        <textarea name="description" 
                                  class="form-control" 
                                  rows="4" 
                                  placeholder="Décrivez la tâche en détail..."></textarea>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-person-check me-2"></i>Assigner à *
                        </label>
                        <select name="assigned_to" class="form-select form-select-lg" required>
                            <option value="">-- Sélectionner un employé --</option>
                            <?php foreach($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>">
                                    <?= htmlspecialchars($emp['full_name']) ?> 
                                    (@<?= htmlspecialchars($emp['username']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted"><?= count($employees) ?> employé(s) disponible(s)</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-folder me-2"></i>Catégorie
                        </label>
                        <select name="category_id" class="form-select form-select-lg" id="categorySelect">
                            <option value="">-- Aucune catégorie --</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" 
                                        data-color="<?= htmlspecialchars($cat['color']) ?>"
                                        data-icon="<?= htmlspecialchars($cat['icon']) ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($categories)): ?>
                            <small class="text-warning">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                <a href="../categories/add.php">Créer une catégorie</a>
                            </small>
                        <?php else: ?>
                            <small class="text-muted"><?= count($categories) ?> catégorie(s) disponible(s)</small>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-flag me-2"></i>Priorité *
                        </label>
                        <select name="priority" class="form-select form-select-lg" required>
                            <option value="low">🟢 Basse</option>
                            <option value="medium" selected>🟡 Moyenne</option>
                            <option value="high">🔴 Haute</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold">
                            <i class="bi bi-calendar-event me-2"></i>Date d'échéance
                        </label>
                        <input type="datetime-local" 
                               name="due_date" 
                               class="form-control form-control-lg" 
                               min="<?= date('Y-m-d\TH:i') ?>">
                        <small class="text-muted">Optionnel - Date et heure limite</small>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-gradient btn-lg">
                        <i class="bi bi-save me-2"></i>Créer la tâche
                    </button>
                    <a href="../../common/tasks.php" class="btn btn-secondary btn-lg">
                        <i class="bi bi-x-circle me-2"></i>Annuler
                    </a>
                </div>
            </form>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Aucun employé disponible !</strong><br>
                    Vous devez d'abord créer des employés avant de pouvoir leur assigner des tâches.
                </div>
                <a href="../users/add.php" class="btn btn-primary">
                    <i class="bi bi-person-plus me-2"></i>Ajouter un employé
                </a>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function validateForm() {
    const title = document.querySelector('input[name="title"]').value.trim();
    const assigned = document.querySelector('select[name="assigned_to"]').value;
    
    if (title.length < 3) {
        alert('Le titre doit contenir au moins 3 caractères !');
        return false;
    }
    
    if (!assigned || assigned === '') {
        alert('Veuillez sélectionner un employé !');
        return false;
    }
    
    return true;
}

// Prévisualisation visuelle de la catégorie sélectionnée
const categorySelect = document.getElementById('categorySelect');
if (categorySelect) {
    categorySelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const color = selectedOption.dataset.color;
        const icon = selectedOption.dataset.icon;
        
        if (color && icon) {
            this.style.borderLeftColor = color;
            this.style.borderLeftWidth = '4px';
        } else {
            this.style.borderLeftColor = '';
            this.style.borderLeftWidth = '';
        }
    });
}
</script>
</body>
</html>