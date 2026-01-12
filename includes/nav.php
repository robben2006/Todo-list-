<?php
/**
 * =====================================
 * MENU DE NAVIGATION LATÉRAL
 * Task Pro - v2.0 - CHEMINS CORRIGÉS
 * =====================================
 */

// Déterminer le chemin de base du projet
$base_path = '/Taskmaster_Zangue'; // MODIFIEZ SI VOTRE DOSSIER A UN AUTRE NOM

// Alternative automatique (plus flexible)
$script_path = $_SERVER['SCRIPT_NAME'];
$path_parts = explode('/', trim($script_path, '/'));
$base_path = '/' . ($path_parts[0] ?? 'Taskmaster_Zangue');

// Déterminer la page active
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Fonction pour vérifier si un lien est actif
function is_active($page, $dir = null) {
    global $current_page, $current_dir;
    if ($dir) {
        return ($current_dir === $dir) ? 'active' : '';
    }
    return ($current_page === $page) ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
   
    <link rel="stylesheet" href="../assets/css/nav.css">
</head>
<body>

<nav class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <i class="bi bi-clipboard-check"></i>
            <span>Task Pro</span>
        </div>
    </div>

    <div class="sidebar-menu">
        <!-- Menu commun -->
        <div class="menu-section">
            <div class="menu-section-title">Navigation</div>
            
            <a href="<?= $base_path ?>/index.php" class="menu-item <?= is_active('index') ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <a href="<?= $base_path ?>/common/tasks.php" class="menu-item <?= is_active('tasks') ?>">
                <i class="bi bi-list-task"></i>
                <span>Mes Tâches</span>
                <?php
                // Afficher le nombre de tâches en cours
                if (isset($conn)) {
                    try {
                        $role = $_SESSION['role'] ?? '';
                        $user_id = $_SESSION['id'] ?? 0;
                        
                        if ($role === 'employee') {
                            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE assigned_to = ? AND status != 'completed'");
                            $stmt->execute([$user_id]);
                        } else {
                            $stmt = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status != 'completed'");
                        }
                        $pending_count = $stmt->fetch()['count'] ?? 0;
                        if ($pending_count > 0):
                ?>
                    <span class="badge bg-warning"><?= $pending_count ?></span>
                <?php 
                        endif;
                    } catch (PDOException $e) {
                        // Ignorer l'erreur
                    }
                }
                ?>
            </a>

            <a href="<?= $base_path ?>/common/notifications.php" class="menu-item <?= is_active('notifications') ?>">
                <i class="bi bi-bell"></i>
                <span>Notifications</span>
                <?php if (isset($unread_notifications) && $unread_notifications > 0): ?>
                    <span class="badge bg-danger"><?= $unread_notifications > 9 ? '9+' : $unread_notifications ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= $base_path ?>/common/profile.php" class="menu-item <?= is_active('profile') ?>">
                <i class="bi bi-person-circle"></i>
                <span>Mon Profil</span>
            </a>
        </div>

        <!-- Menu Admin uniquement -->
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <div class="menu-section">
            <div class="menu-section-title">Administration</div>
            
            <a href="<?= $base_path ?>/admin/tasks/create.php" class="menu-item <?= is_active('create', 'tasks') ?>">
                <i class="bi bi-plus-circle"></i>
                <span>Créer une Tâche</span>
            </a>

            <a href="<?= $base_path ?>/admin/users/index.php" class="menu-item <?= is_active('index', 'users') ?>">
                <i class="bi bi-people"></i>
                <span>Utilisateurs</span>
            </a>

            <a href="<?= $base_path ?>/admin/categories/index.php" class="menu-item <?= is_active('index', 'categories') ?>">
                <i class="bi bi-folder2-open"></i>
                <span>Catégories</span>
            </a>

            <a href="<?= $base_path ?>/admin/reports.php" class="menu-item <?= is_active('reports') ?>">
                <i class="bi bi-graph-up"></i>
                <span>Rapports</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- Section aide -->
        <div class="menu-section">
            <div class="menu-section-title">Support</div>
            
            <a href="#" class="menu-item" data-bs-toggle="modal" data-bs-target="#helpModal">
                <i class="bi bi-question-circle"></i>
                <span>Aide</span>
            </a>
        </div>
    </div>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Utilisateur') ?></div>
                <div class="user-role">
                    <?= isset($_SESSION['role']) && $_SESSION['role'] === 'admin' ? '👑 Administrateur' : '👤 Employé' ?>
                </div>
            </div>
        </div>
        <a href="<?= $base_path ?>/auth/logout.php" class="btn btn-outline-danger btn-sm w-100 mt-3">
            <i class="bi bi-box-arrow-right me-2"></i>Déconnexion
        </a>
    </div>
</nav>

<!-- Modal d'aide -->
<div class="modal fade" id="helpModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-question-circle me-2"></i>Aide & Support
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold mb-3">🚀 Raccourcis clavier</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><kbd>Ctrl</kbd> + <kbd>N</kbd> - Nouvelle tâche (Admin)</li>
                    <li class="mb-2"><kbd>Ctrl</kbd> + <kbd>T</kbd> - Voir toutes les tâches</li>
                    <li class="mb-2"><kbd>Ctrl</kbd> + <kbd>P</kbd> - Mon profil</li>
                </ul>

                <h6 class="fw-bold mb-3 mt-4">📚 Ressources</h6>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <a href="#" class="text-decoration-none">
                            <i class="bi bi-book me-2"></i>Documentation
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="#" class="text-decoration-none">
                            <i class="bi bi-youtube me-2"></i>Tutoriels vidéo
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="#" class="text-decoration-none">
                            <i class="bi bi-envelope me-2"></i>Contacter le support
                        </a>
                    </li>
                </ul>

                <div class="alert alert-info mt-4 mb-0">
                    <small>
                        <i class="bi bi-info-circle me-2"></i>
                        Version 2.0 - © <?= date('Y') ?> Task Pro
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    width: 280px;
    height: calc(100vh - 70px);
    background: white;
    box-shadow: 2px 0 10px rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease;
    z-index: 999;
    overflow-y: auto;
}

.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid #f1f5f9;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 1.3rem;
    font-weight: 700;
    color: #1e293b;
}

.sidebar-brand i {
    font-size: 1.8rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.sidebar-menu {
    flex: 1;
    padding: 20px 0;
    overflow-y: auto;
}

.menu-section {
    margin-bottom: 30px;
    padding: 0 20px;
}

.menu-section-title {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #94a3b8;
    margin-bottom: 15px;
    letter-spacing: 0.5px;
}

.menu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    margin-bottom: 5px;
    border-radius: 10px;
    text-decoration: none;
    color: #64748b;
    transition: all 0.2s;
    position: relative;
}

.menu-item i {
    font-size: 1.2rem;
    width: 24px;
    text-align: center;
}

.menu-item span {
    flex: 1;
}

.menu-item .badge {
    font-size: 0.7rem;
    padding: 3px 8px;
}

.menu-item:hover {
    background: #f8fafc;
    color: #667eea;
    transform: translateX(5px);
}

.menu-item.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.menu-item.active i {
    color: white;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid #f1f5f9;
    background: #f8fafc;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
}

.user-details {
    flex: 1;
}

.user-name {
    font-weight: 600;
    color: #1e293b;
    font-size: 0.9rem;
}

.user-role {
    font-size: 0.75rem;
    color: #64748b;
}

/* Cache la sidebar sur mobile */
#checkbox {
    display: none;
}

@media (max-width: 768px) {
    .sidebar {
        left: -280px;
    }
    
    #checkbox:checked ~ .body .sidebar {
        left: 0;
    }
    
    #checkbox:checked ~ .body::before {
        content: '';
        position: fixed;
        top: 70px;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 998;
    }
}

@media (min-width: 769px) {
    #checkbox:checked ~ .body .sidebar {
        left: -280px;
    }
    
    #checkbox:checked ~ .body .main-content {
        margin-left: 0;
    }
}

.sidebar-menu::-webkit-scrollbar {
    width: 6px;
}

.sidebar-menu::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-menu::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}

.sidebar-menu::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>

<script>
// Raccourcis clavier
document.addEventListener('keydown', function(e) {
    const role = '<?= $_SESSION['role'] ?? '' ?>';
    const basePath = '<?= $base_path ?>';
    
    // Ctrl + N = Nouvelle tâche (Admin uniquement)
    if (e.ctrlKey && e.key === 'n' && role === 'admin') {
        e.preventDefault();
        window.location.href = basePath + '/admin/tasks/create.php';
    }
    
    // Ctrl + T = Toutes les tâches
    if (e.ctrlKey && e.key === 't') {
        e.preventDefault();
        window.location.href = basePath + '/common/tasks.php';
    }
    
    // Ctrl + P = Profil
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.location.href = basePath + '/common/profile.php';
    }
});
</script>

</body>
</html>