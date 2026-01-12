<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once __DIR__ . "/../config/DB_connection.php";

$user_id = $_SESSION['id'];
$success = $error = "";

// Récupérer les informations de l'utilisateur
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header("Location: ../auth/logout.php");
        exit();
    }
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

// Statistiques utilisateur
try {
    if ($user['role'] === 'admin') {
        $stmt = $conn->query("SELECT COUNT(*) as total FROM tasks");
        $total_tasks = $stmt->fetch()['total'];
        
        $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'employee'");
        $total_employees = $stmt->fetch()['total'];
        
        $stmt = $conn->query("SELECT COUNT(*) as total FROM categories");
        $total_categories = $stmt->fetch()['total'];
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ?");
        $stmt->execute([$user_id]);
        $total_tasks = $stmt->fetch()['total'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ? AND status = 'completed'");
        $stmt->execute([$user_id]);
        $completed_tasks = $stmt->fetch()['total'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE assigned_to = ? AND status = 'in_progress'");
        $stmt->execute([$user_id]);
        $in_progress_tasks = $stmt->fetch()['total'];
    }
} catch (PDOException $e) {
    $error = "Erreur lors du chargement des statistiques";
}

// Mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    
    if ($full_name && $email) {
        try {
            // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->fetch()) {
                $error = "Cet email est déjà utilisé par un autre utilisateur";
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$full_name, $email, $user_id]);
                
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $success = "✅ Profil mis à jour avec succès !";
                
                // Recharger les données
                $user['full_name'] = $full_name;
                $user['email'] = $email;
            }
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    } else {
        $error = "Tous les champs sont obligatoires";
    }
}

// Changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($current_password && $new_password && $confirm_password) {
        // Vérifier le mot de passe actuel
        if ($current_password !== $user['password']) {
            $error = "Le mot de passe actuel est incorrect";
        } elseif ($new_password !== $confirm_password) {
            $error = "Les nouveaux mots de passe ne correspondent pas";
        } elseif (strlen($new_password) < 4) {
            $error = "Le nouveau mot de passe doit contenir au moins 4 caractères";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_password, $user_id]);
                
                $success = "✅ Mot de passe modifié avec succès !";
                $user['password'] = $new_password;
            } catch (PDOException $e) {
                $error = "Erreur : " . $e->getMessage();
            }
        }
    } else {
        $error = "Tous les champs sont obligatoires";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            text-align: center;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            color: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }
    </style>
</head>
<body>

<input type="checkbox" id="checkbox">
<?php include "../includes/header.php"; ?>

<div class="body">
    <?php include "../includes/nav.php"; ?>

    <main class="main-content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Mon Profil</li>
            </ol>
        </nav>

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

        <!-- En-tête du profil -->
        <div class="profile-header">
            <div class="profile-avatar">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>
            <h2><?= htmlspecialchars($user['full_name']) ?></h2>
            <p class="mb-1">@<?= htmlspecialchars($user['username']) ?></p>
            <p class="mb-0">
                <span class="badge bg-light text-dark">
                    <?= $user['role'] === 'admin' ? '👑 Administrateur' : '👤 Employé' ?>
                </span>
            </p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <?php if ($user['role'] === 'admin'): ?>
                <div class="stat-card">
                    <h3><?= $total_tasks ?></h3>
                    <p class="text-muted mb-0">
                        <i class="bi bi-list-task me-2"></i>Tâches totales
                    </p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_employees ?></h3>
                    <p class="text-muted mb-0">
                        <i class="bi bi-people me-2"></i>Employés
                    </p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_categories ?></h3>
                    <p class="text-muted mb-0">
                        <i class="bi bi-folder me-2"></i>Catégories
                    </p>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <h3><?= $total_tasks ?></h3>
                    <p class="text-muted mb-0">
                        <i class="bi bi-list-task me-2"></i>Mes tâches
                    </p>
                </div>
                <div class="stat-card">
                    <h3><?= $completed_tasks ?></h3>
                    <p class="text-muted mb-0">
                        <i class="bi bi-check-circle me-2"></i>Terminées
                    </p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100) : 0 ?>%</h3>
                    <p class="text-muted mb-0">
                        <i class="bi bi-graph-up me-2"></i>Taux de complétion
                    </p>
                </div>
            <?php endif; ?>
            <div class="stat-card">
                <h3><?= date('d/m/Y', strtotime($user['created_at'])) ?></h3>
                <p class="text-muted mb-0">
                    <i class="bi bi-calendar me-2"></i>Membre depuis
                </p>
            </div>
        </div>

        <div class="row">
            <!-- Informations du profil -->
            <div class="col-md-6 mb-4">
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-person-circle me-2"></i>Informations personnelles
                    </h3>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nom complet</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nom d'utilisateur</label>
                            <input type="text" class="form-control" 
                                   value="<?= htmlspecialchars($user['username']) ?>" disabled>
                            <small class="text-muted">Le nom d'utilisateur ne peut pas être modifié</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Rôle</label>
                            <input type="text" class="form-control" 
                                   value="<?= $user['role'] === 'admin' ? 'Administrateur' : 'Employé' ?>" disabled>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-gradient">
                            <i class="bi bi-save me-2"></i>Enregistrer les modifications
                        </button>
                    </form>
                </div>
            </div>

            <!-- Changement de mot de passe -->
            <div class="col-md-6 mb-4">
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-shield-lock me-2"></i>Sécurité
                    </h3>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mot de passe actuel</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nouveau mot de passe</label>
                            <input type="password" name="new_password" class="form-control" 
                                   minlength="4" required>
                            <small class="text-muted">Minimum 4 caractères</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Confirmer le nouveau mot de passe</label>
                            <input type="password" name="confirm_password" class="form-control" 
                                   minlength="4" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="bi bi-key me-2"></i>Changer le mot de passe
                        </button>
                    </form>
                </div>

                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-info-circle me-2"></i>Informations du compte
                    </h3>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted">Date de création</label>
                        <div class="p-3 bg-light rounded">
                            <i class="bi bi-calendar-plus me-2"></i>
                            <?= date('d/m/Y à H:i', strtotime($user['created_at'])) ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted">Dernière mise à jour</label>
                        <div class="p-3 bg-light rounded">
                            <i class="bi bi-clock-history me-2"></i>
                            <?= isset($user['updated_at']) ? date('d/m/Y à H:i', strtotime($user['updated_at'])) : 'Jamais mis à jour' ?>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Besoin d'aide ?</strong><br>
                        Contactez l'administrateur pour toute question concernant votre compte.
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>