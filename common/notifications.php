<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$user_id = $_SESSION['id'];

// Marquer une notification comme lue
if (isset($_GET['mark_read'])) {
    $notif_id = $_GET['mark_read'];
    try {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notif_id, $user_id]);
        header("Location: notifications.php");
        exit();
    } catch (PDOException $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Marquer toutes comme lues
if (isset($_GET['mark_all_read'])) {
    try {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        header("Location: notifications.php?success=" . urlencode("Toutes les notifications ont été marquées comme lues"));
        exit();
    } catch (PDOException $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Supprimer une notification
if (isset($_GET['delete'])) {
    $notif_id = $_GET['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notif_id, $user_id]);
        header("Location: notifications.php?success=" . urlencode("Notification supprimée"));
        exit();
    } catch (PDOException $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Récupérer toutes les notifications
try {
    $stmt = $conn->prepare("
        SELECT n.*, t.title as task_title 
        FROM notifications n
        LEFT JOIN tasks t ON n.task_id = t.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
    
    // Compter les non lues
    $unread_count = count(array_filter($notifications, fn($n) => !$n['is_read']));
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
    $notifications = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Notifications | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<input type="checkbox" id="checkbox">
<?php include "../includes/header.php"; ?>
<div class="body">
    <?php include "../includes/nav.php"; ?>
    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">🔔 Notifications</h1>
                <p class="text-muted mb-0">
                    <?php if ($unread_count > 0): ?>
                        Vous avez <strong><?= $unread_count ?></strong> notification(s) non lue(s)
                    <?php else: ?>
                        Vous êtes à jour !
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($unread_count > 0): ?>
                <a href="?mark_all_read" class="btn btn-outline-primary">
                    <i class="bi bi-check-double me-2"></i>Tout marquer comme lu
                </a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <i class="bi bi-bell-slash"></i>
                <h4>Aucune notification</h4>
                <p>Vous n'avez reçu aucune notification pour le moment</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="glass-card mb-3 <?= !$notif['is_read'] ? 'border-start border-primary border-5' : '' ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <p class="mb-2"><?= htmlspecialchars($notif['message']) ?></p>
                            <small class="text-muted">
                                <?php if ($notif['task_title']): ?>
                                    <i class="bi bi-briefcase me-1"></i>
                                    <strong><?= htmlspecialchars($notif['task_title']) ?></strong>
                                    <span class="mx-2">•</span>
                                <?php endif; ?>
                                <i class="bi bi-clock me-1"></i>
                                <?= date('d/m/Y à H:i', strtotime($notif['created_at'])) ?>
                            </small>
                        </div>
                        <div class="btn-group">
                            <?php if ($notif['task_id']): ?>
                                <a href="view-task.php?id=<?= $notif['task_id'] ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!$notif['is_read']): ?>
                                <a href="?mark_read=<?= $notif['id'] ?>" 
                                   class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-check"></i>
                                </a>
                            <?php endif; ?>
                            
                            <a href="?delete=<?= $notif['id'] ?>" 
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Supprimer cette notification ?');">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

