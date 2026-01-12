<?php
session_start();

// Si déjà connecté, rediriger
if (isset($_SESSION['id'])) {
    header("Location: ../index.php");
    exit();
}

// CHEMIN CORRIGÉ - fonctionne partout
require_once __DIR__ . "/../config/DB_connection.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Tous les champs sont obligatoires.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && $password === $user['password']) {
                // Connexion réussie
                $_SESSION['id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];

                // Mettre à jour la dernière connexion
                $updateStmt = $conn->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);

                // Redirection selon le rôle
                if ($user['role'] === 'admin') {
                    header("Location: ../admin/index.php");
                } else {
                    header("Location: ../employee/index.php");
                }
                exit();
            } else {
                $error = "Nom d'utilisateur ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            $error = "Erreur de connexion : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

<div class="login-container">
    <!-- Partie gauche -->
    <div class="login-left">
        <div>
            <h1>📋 Task Pro ZANGUE</h1>
            <p class="mb-4">Gestionnaire de tâches professionnel pour équipes performantes</p>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <strong>Gestion efficace</strong><br>
                    <small>Organisez vos tâches par catégories</small>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="bi bi-bell"></i>
                </div>
                <div>
                    <strong>Notifications en temps réel</strong><br>
                    <small>Restez informé de toutes les mises à jour</small>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div>
                    <strong>Rapports détaillés</strong><br>
                    <small>Suivez la performance de votre équipe</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Partie droite -->
    <div class="login-right">
        <div class="login-form">
            <h2>Bienvenue !</h2>
            <p class="text-muted mb-4">Connectez-vous à votre compte</p>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i>
                    <?= htmlspecialchars($_GET['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= htmlspecialchars($_GET['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="bi bi-person me-2"></i>Nom d'utilisateur
                    </label>
                    <input type="text" 
                           name="username" 
                           class="form-control" 
                           placeholder="Entrez votre nom d'utilisateur"
                           required 
                           autofocus
                           value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">
                        <i class="bi bi-lock me-2"></i>Mot de passe
                    </label>
                    <input type="password" 
                           name="password" 
                           class="form-control" 
                           placeholder="Entrez votre mot de passe"
                           required>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    Se connecter
                </button>
            </form>

          

            <div class="mt-4 p-3 bg-light rounded text-center">
                <small class="text-muted">
                    © <?= date('Y') ?> Task Pro. Tous droits réservés.
                </small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>