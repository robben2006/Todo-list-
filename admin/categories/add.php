<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once dirname(__DIR__) . "/config/DB_connection.php";

$success = $error = "";

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $color = $_POST['color'];
    $icon = $_POST['icon'];
    $created_by = $_SESSION['id'];

    if (empty($name)) {
        $error = "Le nom de la catégorie est obligatoire.";
    } elseif (strlen($name) < 3) {
        $error = "Le nom doit contenir au moins 3 caractères.";
    } else {
        try {
            // Vérifier si le nom existe déjà
            $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
            $stmt->execute([$name]);
            
            if ($stmt->fetch()) {
                $error = "Cette catégorie existe déjà.";
            } else {
                // Insérer la nouvelle catégorie
                $stmt = $conn->prepare("
                    INSERT INTO categories (name, description, color, icon, created_by) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $description, $color, $icon, $created_by]);
                
                $success = "Catégorie créée avec succès !";
                header("refresh:2;url=index.php");
            }
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    }
}

// Icônes disponibles (Bootstrap Icons)
$available_icons = [
    'bi-folder' => 'Dossier',
    'bi-folder2-open' => 'Dossier ouvert',
    'bi-briefcase' => 'Mallette',
    'bi-code-slash' => 'Code',
    'bi-megaphone' => 'Mégaphone',
    'bi-headset' => 'Casque',
    'bi-people' => 'Personnes',
    'bi-cash-stack' => 'Argent',
    'bi-palette' => 'Palette',
    'bi-file-text' => 'Document',
    'bi-graph-up' => 'Graphique',
    'bi-cart' => 'Panier',
    'bi-lightbulb' => 'Ampoule',
    'bi-heart' => 'Cœur',
    'bi-star' => 'Étoile',
    'bi-gear' => 'Paramètres',
    'bi-shield-check' => 'Bouclier',
    'bi-globe' => 'Globe',
    'bi-phone' => 'Téléphone',
    'bi-envelope' => 'Enveloppe',
];

// Couleurs prédéfinies
$preset_colors = [
    '#3b82f6' => 'Bleu',
    '#10b981' => 'Vert',
    '#f59e0b' => 'Orange',
    '#ef4444' => 'Rouge',
    '#8b5cf6' => 'Violet',
    '#ec4899' => 'Rose',
    '#06b6d4' => 'Cyan',
    '#84cc16' => 'Lime',
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Catégorie | Task Pro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .icon-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            gap: 10px;
            max-height: 400px;
            overflow-y: auto;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
        }
        .icon-option {
            aspect-ratio: 1;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        .icon-option:hover {
            border-color: #667eea;
            transform: scale(1.05);
        }
        .icon-option.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .icon-option i {
            font-size: 2rem;
            margin-bottom: 5px;
        }
        .icon-option span {
            font-size: 0.7rem;
            text-align: center;
        }
        .color-option {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.3s;
        }
        .color-option:hover {
            transform: scale(1.1);
        }
        .color-option.selected {
            border-color: #1e293b;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.3);
        }
        .preview-box {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .preview-icon {
            width: 100px;
            height: 100px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin-bottom: 20px;
        }
    </style>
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
                <li class="breadcrumb-item"><a href="index.php">Catégories</a></li>
                <li class="breadcrumb-item active">Nouvelle</li>
            </ol>
        </nav>

        <div class="form-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-1">➕ Créer une Catégorie</h1>
                    <p class="text-muted mb-0">Organisez vos tâches par catégories personnalisées</p>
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

            <form method="POST" id="categoryForm">
                <div class="row">
                    <!-- Formulaire -->
                    <div class="col-md-7">
                        <div class="glass-card mb-4">
                            <h5 class="mb-4">📝 Informations</h5>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nom de la catégorie *</label>
                                <input type="text" 
                                       name="name" 
                                       id="categoryName"
                                       class="form-control" 
                                       required 
                                       minlength="3"
                                       placeholder="Ex: Développement Web"
                                       value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                                <small class="text-muted">Minimum 3 caractères</small>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Description</label>
                                <textarea name="description" 
                                          id="categoryDescription"
                                          class="form-control" 
                                          rows="3"
                                          placeholder="Décrivez cette catégorie..."><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                            </div>

                            <!-- Sélection de couleur -->
                            <div class="mb-4">
                                <label class="form-label fw-bold mb-3">🎨 Couleur</label>
                                <div class="d-flex gap-3 flex-wrap mb-3">
                                    <?php foreach ($preset_colors as $hex => $label): ?>
                                        <div class="color-option" 
                                             style="background: <?= $hex ?>;"
                                             data-color="<?= $hex ?>"
                                             title="<?= $label ?>"></div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text">Personnalisé</span>
                                    <input type="color" 
                                           name="color" 
                                           id="colorPicker"
                                           class="form-control form-control-color" 
                                           value="#667eea">
                                </div>
                            </div>

                            <!-- Sélection d'icône -->
                            <div class="mb-4">
                                <label class="form-label fw-bold mb-3">🎯 Icône</label>
                                <input type="hidden" name="icon" id="selectedIcon" value="bi-folder">
                                <div class="icon-selector" id="iconSelector">
                                    <?php foreach ($available_icons as $icon_class => $icon_label): ?>
                                        <div class="icon-option" data-icon="<?= $icon_class ?>">
                                            <i class="<?= $icon_class ?>"></i>
                                            <span><?= $icon_label ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-gradient">
                                    <i class="bi bi-save me-2"></i>Créer la catégorie
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle me-2"></i>Annuler
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Aperçu -->
                    <div class="col-md-5">
                        <div class="preview-box sticky-top" style="top: 20px;">
                            <h5 class="mb-4">👁️ Aperçu en direct</h5>
                            <div class="preview-icon" id="previewIcon" style="background: #667eea;">
                                <i class="bi-folder"></i>
                            </div>
                            <h4 id="previewName">Nom de la catégorie</h4>
                            <p class="text-muted" id="previewDescription">Description de la catégorie</p>
                            
                            <div class="mt-4 p-3 bg-light rounded">
                                <small class="text-muted d-block mb-2">Exemple de tâche :</small>
                                <div class="text-start p-3 bg-white rounded border-start" 
                                     style="border-left-width: 4px !important;"
                                     id="previewTask">
                                    <div class="d-flex align-items-center">
                                        <i id="previewTaskIcon" class="bi-folder me-2" style="font-size: 1.5rem;"></i>
                                        <span class="fw-bold">Exemple de tâche</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Gestion de la sélection d'icône
const iconOptions = document.querySelectorAll('.icon-option');
const selectedIconInput = document.getElementById('selectedIcon');
const previewIcon = document.getElementById('previewIcon');
const previewTaskIcon = document.getElementById('previewTaskIcon');

// Sélectionner la première icône par défaut
iconOptions[0].classList.add('selected');

iconOptions.forEach(option => {
    option.addEventListener('click', function() {
        iconOptions.forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        
        const iconClass = this.dataset.icon;
        selectedIconInput.value = iconClass;
        
        // Mettre à jour l'aperçu
        previewIcon.querySelector('i').className = iconClass;
        previewTaskIcon.className = iconClass + ' me-2';
    });
});

// Gestion de la sélection de couleur
const colorOptions = document.querySelectorAll('.color-option');
const colorPicker = document.getElementById('colorPicker');
const previewTask = document.getElementById('previewTask');

colorOptions.forEach(option => {
    option.addEventListener('click', function() {
        colorOptions.forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        
        const color = this.dataset.color;
        colorPicker.value = color;
        updateColorPreview(color);
    });
});

colorPicker.addEventListener('input', function() {
    colorOptions.forEach(opt => opt.classList.remove('selected'));
    updateColorPreview(this.value);
});

function updateColorPreview(color) {
    previewIcon.style.background = color;
    previewTask.style.borderLeftColor = color;
    previewTaskIcon.style.color = color;
}

// Mise à jour de l'aperçu en temps réel
const categoryNameInput = document.getElementById('categoryName');
const categoryDescInput = document.getElementById('categoryDescription');
const previewName = document.getElementById('previewName');
const previewDescription = document.getElementById('previewDescription');

categoryNameInput.addEventListener('input', function() {
    previewName.textContent = this.value || 'Nom de la catégorie';
});

categoryDescInput.addEventListener('input', function() {
    previewDescription.textContent = this.value || 'Description de la catégorie';
});

// Validation du formulaire
document.getElementById('categoryForm').addEventListener('submit', function(e) {
    const name = categoryNameInput.value.trim();
    if (name.length < 3) {
        e.preventDefault();
        alert('Le nom doit contenir au moins 3 caractères !');
        categoryNameInput.focus();
    }
});
</script>
</body>
</html>