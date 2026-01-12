<?php
/**
 * =====================================
 * SCRIPT D'INSTALLATION AUTOMATIQUE
 * Task Pro v2.0
 * =====================================
 * 
 * Créez ce fichier : C:\xampp\htdocs\Taskmaster_Zangue\install.php
 * Puis accédez à : http://localhost/Taskmaster_Zangue/install.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$errors = [];
$success = [];
$warnings = [];

// =====================================
// VÉRIFICATION DE LA STRUCTURE
// =====================================

$required_dirs = [
    'config',
    'includes',
    'auth',
    'admin',
    'admin/users',
    'admin/tasks',
    'admin/categories',
    'employee',
    'common',
    'assets',
    'assets/css',
    'assets/js',
    'assets/images',
    'cron',
];

$required_files = [
    'index.php' => '<?php
session_start();
if (isset($_SESSION["role"])) {
    header("Location: " . ($_SESSION["role"] === "admin" ? "admin/index.php" : "employee/index.php"));
} else {
    header("Location: auth/login.php");
}
exit();
?>',
    '.htaccess' => '# Task Pro Security
RewriteEngine On
php_flag display_errors On
Options -Indexes
',
];

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Installation Task Pro</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
        }
        h2 {
            color: #764ba2;
            margin-top: 30px;
        }
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 5px 0;
            border-left: 4px solid #10b981;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 5px 0;
            border-left: 4px solid #ef4444;
        }
        .warning {
            background: #fef3c7;
            color: #92400e;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 5px 0;
            border-left: 4px solid #f59e0b;
        }
        .info {
            background: #dbeafe;
            color: #1e40af;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .step {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        code {
            background: #1e293b;
            color: #10b981;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🚀 Installation Task Pro v2.0</h1>";
echo "<p>Vérification et création de la structure du projet...</p>";

// =====================================
// VÉRIFIER ET CRÉER LES DOSSIERS
// =====================================

echo "<h2>📁 Vérification des Dossiers</h2>";

foreach ($required_dirs as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            $success[] = "✅ Dossier créé : <code>$dir</code>";
        } else {
            $errors[] = "❌ Impossible de créer : <code>$dir</code>";
        }
    } else {
        $warnings[] = "⚠️ Dossier existe déjà : <code>$dir</code>";
    }
}

// =====================================
// CRÉER LES FICHIERS ESSENTIELS
// =====================================

echo "<h2>📄 Création des Fichiers Essentiels</h2>";

foreach ($required_files as $file => $content) {
    if (!file_exists($file)) {
        if (file_put_contents($file, $content)) {
            $success[] = "✅ Fichier créé : <code>$file</code>";
        } else {
            $errors[] = "❌ Impossible de créer : <code>$file</code>";
        }
    } else {
        $warnings[] = "⚠️ Fichier existe déjà : <code>$file</code>";
    }
}

// =====================================
// VÉRIFIER LA BASE DE DONNÉES
// =====================================

echo "<h2>💾 Vérification Base de Données</h2>";

if (file_exists('config/DB_connection.php')) {
    try {
        include 'config/DB_connection.php';
        if (isset($conn)) {
            $success[] = "✅ Connexion à la base de données réussie";
            
            // Vérifier les tables
            $stmt = $conn->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $required_tables = ['users', 'tasks', 'categories', 'notifications'];
            $missing_tables = array_diff($required_tables, $tables);
            
            if (empty($missing_tables)) {
                $success[] = "✅ Toutes les tables existent";
            } else {
                $errors[] = "❌ Tables manquantes : " . implode(', ', $missing_tables);
                echo "<div class='info'>⚠️ <strong>Action requise :</strong> Importez le fichier <code>DB.sql</code> dans phpMyAdmin</div>";
            }
        }
    } catch (Exception $e) {
        $errors[] = "❌ Erreur DB : " . $e->getMessage();
    }
} else {
    $errors[] = "❌ Fichier <code>config/DB_connection.php</code> manquant";
}

// =====================================
// VÉRIFIER LES PERMISSIONS
// =====================================

echo "<h2>🔐 Vérification des Permissions</h2>";

$writable_dirs = ['assets', 'assets/css', 'assets/js', 'assets/images'];

foreach ($writable_dirs as $dir) {
    if (is_dir($dir)) {
        if (is_writable($dir)) {
            $success[] = "✅ Dossier <code>$dir</code> est accessible en écriture";
        } else {
            $errors[] = "❌ Dossier <code>$dir</code> n'est PAS accessible en écriture";
        }
    }
}

// =====================================
// AFFICHER LES RÉSULTATS
// =====================================

echo "<h2>📊 Résultat de l'Installation</h2>";

if (!empty($success)) {
    echo "<div class='step'>";
    echo "<h3 style='color: #10b981;'>✅ Succès (" . count($success) . ")</h3>";
    foreach ($success as $msg) {
        echo "<div class='success'>$msg</div>";
    }
    echo "</div>";
}

if (!empty($warnings)) {
    echo "<div class='step'>";
    echo "<h3 style='color: #f59e0b;'>⚠️ Avertissements (" . count($warnings) . ")</h3>";
    foreach ($warnings as $msg) {
        echo "<div class='warning'>$msg</div>";
    }
    echo "</div>";
}

if (!empty($errors)) {
    echo "<div class='step'>";
    echo "<h3 style='color: #ef4444;'>❌ Erreurs (" . count($errors) . ")</h3>";
    foreach ($errors as $msg) {
        echo "<div class='error'>$msg</div>";
    }
    echo "</div>";
}

// =====================================
// INSTRUCTIONS FINALES
// =====================================

echo "<h2>📝 Prochaines Étapes</h2>";

if (empty($errors)) {
    echo "<div class='info'>
        <h3 style='margin-top: 0;'>🎉 Installation réussie !</h3>
        <p><strong>Étapes suivantes :</strong></p>
        <ol>
            <li>Vérifiez que <code>config/DB_connection.php</code> contient les bons identifiants MySQL</li>
            <li>Importez <code>DB.sql</code> dans phpMyAdmin si pas encore fait</li>
            <li>Configurez vos identifiants SMTP dans <code>config/email_config.php</code></li>
            <li>Supprimez ce fichier <code>install.php</code> par sécurité</li>
        </ol>
        <p><strong>Identifiants par défaut :</strong></p>
        <ul>
            <li>Username : <code>admin</code></li>
            <li>Password : <code>admin123</code></li>
        </ul>
    </div>";
    
    echo "<a href='index.php' class='btn'>🚀 Accéder à Task Pro</a>";
    echo "<a href='auth/login.php' class='btn'>🔐 Page de connexion</a>";
    
} else {
    echo "<div class='error'>
        <h3 style='margin-top: 0;'>⚠️ Des erreurs ont été détectées</h3>
        <p>Corrigez les erreurs ci-dessus avant de continuer.</p>
        <p><strong>Aide :</strong></p>
        <ul>
            <li>Vérifiez les permissions des dossiers (chmod 755)</li>
            <li>Vérifiez que MySQL est démarré</li>
            <li>Vérifiez que tous les fichiers sont bien uploadés</li>
        </ul>
    </div>";
    
    echo "<a href='install.php' class='btn'>🔄 Réessayer</a>";
}

// =====================================
// CHECKLIST TECHNIQUE
// =====================================

echo "<h2>✅ Checklist Technique</h2>";

$checklist = [
    'PHP Version >= 7.4' => version_compare(PHP_VERSION, '7.4.0', '>='),
    'Extension PDO MySQL' => extension_loaded('pdo_mysql'),
    'Extension OpenSSL' => extension_loaded('openssl'),
    'Extension mbstring' => extension_loaded('mbstring'),
    'Dossier config/ existe' => is_dir('config'),
    'Fichier DB_connection.php existe' => file_exists('config/DB_connection.php'),
    'Fichier index.php existe' => file_exists('index.php'),
    'Dossier assets/ accessible en écriture' => is_writable('assets'),
];

echo "<div class='step'>";
foreach ($checklist as $item => $status) {
    $class = $status ? 'success' : 'error';
    $icon = $status ? '✅' : '❌';
    echo "<div class='$class'>$icon $item</div>";
}
echo "</div>";

echo "</div></body></html>";
?>