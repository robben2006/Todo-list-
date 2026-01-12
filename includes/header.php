<?php


// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id'])) {
    header("Location: " . $_SERVER['REQUEST_SCHEME'] . "://" . $_SERVER['HTTP_HOST'] . "/Taskmaster_Zangue/auth/login.php");
    exit();
}

// Déterminer le chemin de base du projet
$base_path = '/Taskmaster_Zangue'; // MODIFIEZ SI VOTRE DOSSIER A UN AUTRE NOM

// Charger la connexion DB si pas déjà chargée
if (!isset($conn)) {
    $config_path = $_SERVER['DOCUMENT_ROOT'] . $base_path . '/config/DB_connection.php';
    if (file_exists($config_path)) {
        include $config_path;
    }
}

// Récupérer le nombre de notifications non lues
$unread_notifications = 0;
if (isset($conn)) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['id']]);
        $unread_notifications = $stmt->fetch()['count'];
    } catch (PDOException $e) {
        // Ignorer l'erreur silencieusement
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
   
    <link rel="stylesheet" href="../assets/css/head.css">
</head>
<body>
<header class="header">
    <div class="header-content">
        <div class="header-left">
            <label for="checkbox" class="menu-toggle">
                <i class="bi bi-list"></i>
            </label>
            <div class="header-brand">
                <i class="bi bi-clipboard-check text-primary me-2"></i>
                <span class="fw-bold">Task Pro</span>
                <span class="badge bg-primary bg-opacity-10 text-primary ms-2">v2.0</span>
            </div>
        </div>

        <div class="header-right">
            <!-- Notifications -->
            <div class="dropdown me-3">
                <button class="btn btn-link text-decoration-none position-relative" 
                        type="button" 
                        id="notificationsDropdown" 
                        data-bs-toggle="dropdown" 
                        aria-expanded="false">
                    <i class="bi bi-bell" style="font-size: 1.3rem;"></i>
                    <?php if ($unread_notifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $unread_notifications > 9 ? '9+' : $unread_notifications ?>
                            <span class="visually-hidden">notifications non lues</span>
                        </span>
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow" style="min-width: 350px;">
                    <li>
                        <div class="dropdown-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Notifications</span>
                            <?php if ($unread_notifications > 0): ?>
                                <a href="<?= $base_path ?>/common/notifications.php?mark_all_read=1" 
                                   class="badge bg-primary text-decoration-none">
                                    Tout marquer comme lu
                                </a>
                            <?php endif; ?>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    
                    <?php
                    // Récupérer les 5 dernières notifications
                    if (isset($conn)) {
                        try {
                            $stmt = $conn->prepare("
                                SELECT n.*, t.title as task_title 
                                FROM notifications n
                                LEFT JOIN tasks t ON n.task_id = t.id
                                WHERE n.user_id = ?
                                ORDER BY n.created_at DESC
                                LIMIT 5
                            ");
                            $stmt->execute([$_SESSION['id']]);
                            $recent_notifications = $stmt->fetchAll();
                            
                            if (empty($recent_notifications)): ?>
                                <li class="text-center py-4 text-muted">
                                    <i class="bi bi-bell-slash" style="font-size: 2rem; opacity: 0.3;"></i>
                                    <p class="mb-0 mt-2">Aucune notification</p>
                                </li>
                            <?php else:
                                foreach ($recent_notifications as $notif): ?>
                                    <li>
                                        <a class="dropdown-item <?= !$notif['is_read'] ? 'bg-light' : '' ?>" 
                                           href="<?= $base_path ?>/common/notifications.php">
                                            <div class="d-flex">
                                                <div class="flex-shrink-0">
                                                    <i class="bi bi-<?= $notif['notification_type'] === 'warning' ? 'exclamation-triangle text-warning' : ($notif['notification_type'] === 'success' ? 'check-circle text-success' : 'info-circle text-primary') ?>"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <p class="mb-1 small"><?= htmlspecialchars(substr($notif['message'], 0, 60)) ?><?= strlen($notif['message']) > 60 ? '...' : '' ?></p>
                                                    <small class="text-muted">
                                                        <?php
                                                        $created = new DateTime($notif['created_at']);
                                                        $now = new DateTime();
                                                        $diff = $now->diff($created);
                                                        
                                                        if ($diff->days > 0) {
                                                            echo "Il y a " . $diff->days . " jour" . ($diff->days > 1 ? 's' : '');
                                                        } elseif ($diff->h > 0) {
                                                            echo "Il y a " . $diff->h . " heure" . ($diff->h > 1 ? 's' : '');
                                                        } elseif ($diff->i > 0) {
                                                            echo "Il y a " . $diff->i . " minute" . ($diff->i > 1 ? 's' : '');
                                                        } else {
                                                            echo "À l'instant";
                                                        }
                                                        ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach;
                            endif;
                        } catch (PDOException $e) {
                            echo '<li class="text-center py-3 text-danger">Erreur de chargement</li>';
                        }
                    }
                    ?>
                    
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-center text-primary" href="<?= $base_path ?>/common/notifications.php">
                            Voir toutes les notifications
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Profil utilisateur -->
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none d-flex align-items-center" 
                        type="button" 
                        id="userDropdown" 
                        data-bs-toggle="dropdown" 
                        aria-expanded="false">
                    <div class="avatar me-2">
                        <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                    </div>
                    <div class="text-start d-none d-md-block">
                        <div class="fw-bold"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                        <small class="text-muted"><?= $_SESSION['role'] === 'admin' ? '👑 Admin' : '👤 Employé' ?></small>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li>
                        <div class="dropdown-header">
                            <div class="fw-bold"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                            <small class="text-muted">@<?= htmlspecialchars($_SESSION['username']) ?></small>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="<?= $base_path ?>/common/profile.php">
                            <i class="bi bi-person-circle me-2"></i>Mon Profil
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= $base_path ?>/common/notifications.php">
                            <i class="bi bi-bell me-2"></i>Notifications
                            <?php if ($unread_notifications > 0): ?>
                                <span class="badge bg-danger ms-2"><?= $unread_notifications ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= $base_path ?>/admin/users/index.php">
                                <i class="bi bi-people me-2"></i>Gérer les utilisateurs
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= $base_path ?>/admin/categories/index.php">
                                <i class="bi bi-folder me-2"></i>Gérer les catégories
                            </a>
                        </li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="<?= $base_path ?>/auth/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>

<style>
.header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    z-index: 1000;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 100%;
    padding: 0 30px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

.header-brand {
    display: flex;
    align-items: center;
    font-size: 1.3rem;
}

.menu-toggle {
    font-size: 1.5rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    padding: 10px;
    border-radius: 8px;
    transition: background 0.3s;
}

.menu-toggle:hover {
    background: #f1f5f9;
}

.header-right {
    display: flex;
    align-items: center;
}

.avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.1rem;
}

.dropdown-menu {
    border: none;
    min-width: 250px;
}

.dropdown-item {
    padding: 10px 20px;
    transition: all 0.2s;
}

.dropdown-item:hover {
    background: #f8fafc;
    padding-left: 25px;
}

@media (max-width: 768px) {
    .header-content {
        padding: 0 15px;
    }
    
    .header-brand span:not(.badge) {
        display: none;
    }
}
</style>

</body>
</html>