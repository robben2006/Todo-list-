<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";
require_once "../../config/email_config.php";

$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $email     = trim($_POST['email']);
    $password  = trim($_POST['password']);
    $role      = $_POST['role'];

    if (empty($full_name) || empty($username) || empty($email) || empty($password) || empty($role)) {
        $error = "Tous les champs sont obligatoires !";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide !";
    } elseif (strlen($password) < 4) {
        $error = "Le mot de passe doit contenir au moins 4 caractères !";
    } else {
        try {
            // Vérifier si username existe
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = "Ce nom d'utilisateur existe déjà !";
            } else {
                // Vérifier si email existe
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "Cet email est déjà utilisé !";
                } else {
                    // Insérer l'utilisateur
                    $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$full_name, $username, $email, $password, $role]);
                    
                    // Envoyer email de bienvenue
                    send_welcome_email($email, $full_name, $username, $password);
                    
                    $success = "Utilisateur ajouté avec succès !";
                    header("refresh:2;url=index.php?success=" . urlencode($success));
                    exit();
                }
            }
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter Utilisateur | Task Pro</title>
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
                <li class="breadcrumb-item"><a href="index.php">Utilisateurs</a></li>
                <li class="breadcrumb-item active">Ajouter</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">➕ Nouvel Utilisateur</h1>
                <p class="text-muted mb-0">Créer un nouveau compte utilisateur</p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary">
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

        <div class="glass-card" style="max-width: 600px; margin: 0 auto;">
            <form method="POST" id="addUserForm">
                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="bi bi-person-circle me-2"></i>Nom Complet *
                    </label>
                    <input type="text" 
                           name="full_name" 
                           class="form-control" 
                           required
                           placeholder="Ex: Jean Dupont"
                           value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="bi bi-at me-2"></i>Nom d'utilisateur *
                    </label>
                    <input type="text" 
                           name="username" 
                           class="form-control" 
                           required
                           placeholder="Ex: jean.dupont"
                           pattern="[a-zA-Z0-9._]+"
                           title="Lettres, chiffres, points et underscores uniquement"
                           value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="bi bi-envelope me-2"></i>Email *
                    </label>
                    <input type="email" 
                           name="email" 
                           class="form-control" 
                           required
                           placeholder="Ex: jean.dupont@example.com"
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="bi bi-lock me-2"></i>Mot de passe *
                    </label>
                    <div class="input-group">
                        <input type="password" 
                               name="password" 
                               id="passwordInput"
                               class="form-control" 
                               required
                               minlength="4"
                               placeholder="Minimum 4 caractères">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <small class="text-muted">Minimum 4 caractères</small>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">
                        <i class="bi bi-shield-check me-2"></i>Rôle *
                    </label>
                    <select name="role" class="form-select" required>
                        <option value="">-- Sélectionner un rôle --</option>
                        <option value="employee" selected>👤 Employé</option>
                        <option value="admin">👑 Administrateur</option>
                    </select>
                </div>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Note :</strong> Un email de bienvenue sera envoyé automatiquement avec les identifiants.
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-person-plus me-2"></i>Créer l'utilisateur
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle me-2"></i>Annuler
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle password visibility
document.getElementById('togglePassword')?.addEventListener('click', function() {
    const passwordInput = document.getElementById('passwordInput');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
});

// Validation
document.getElementById('addUserForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('passwordInput').value;
    if (password.length < 4) {
        e.preventDefault();
        alert('Le mot de passe doit contenir au moins 4 caractères !');
        return false;
    }
});
</script>
</body>
</html>