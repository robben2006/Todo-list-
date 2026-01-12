<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Installation - Task Pro</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .success { 
            background: #d1fae5; 
            color: #065f46; 
            padding: 10px; 
            border-radius: 5px; 
            margin: 10px 0;
            border-left: 4px solid #10b981;
        }
        .error { 
            background: #fee2e2; 
            color: #991b1b; 
            padding: 10px; 
            border-radius: 5px; 
            margin: 10px 0;
            border-left: 4px solid #ef4444;
        }
        .info { 
            background: #dbeafe; 
            color: #1e40af; 
            padding: 10px; 
            border-radius: 5px; 
            margin: 10px 0;
            border-left: 4px solid #3b82f6;
        }
        code {
            background: #1e293b;
            color: #10b981;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .test-item {
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 Test d'Installation - Task Pro</h1>
    
    <h2>1️⃣ Informations Système</h2>
    <div class="info">
        <strong>Répertoire actuel :</strong> <?= __DIR__ ?><br>
        <strong>PHP Version :</strong> <?= PHP_VERSION ?><br>
        <strong>Serveur :</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu' ?>
    </div>

    <h2>2️⃣ Vérification des Fichiers</h2>
    <?php
    $required_files = [
        'index.php' => 'Fichier de redirection principal',
        'config/DB_connection.php' => 'Configuration base de données',
        'config/email_config.php' => 'Configuration emails',
        'auth/login.php' => 'Page de connexion',
        'auth/logout.php' => 'Page de déconnexion',
        'includes/header.php' => 'En-tête commun',
        'includes/nav.php' => 'Navigation',
        'assets/css/style.css' => 'Feuille de style',
        'DB.sql' => 'Schéma de base de données',
    ];

    foreach ($required_files as $file => $description) {
        $exists = file_exists($file);
        $class = $exists ? 'success' : 'error';
        $icon = $exists ? '✅' : '❌';
        echo "<div class='test-item $class'>$icon <code>$file</code> - $description</div>";
    }
    ?>

    <h2>3️⃣ Vérification des Dossiers</h2>
    <?php
    $required_dirs = [
        'config' => 'Configuration',
        'includes' => 'Composants réutilisables',
        'auth' => 'Authentification',
        'admin' => 'Espace administrateur',
        'employee' => 'Espace employé',
        'common' => 'Pages communes',
        'assets/css' => 'Feuilles de style',
    ];

    foreach ($required_dirs as $dir => $description) {
        $exists = is_dir($dir);
        $class = $exists ? 'success' : 'error';
        $icon = $exists ? '✅' : '❌';
        echo "<div class='test-item $class'>$icon <code>$dir/</code> - $description</div>";
    }
    ?>

    <h2>4️⃣ Test de Connexion Base de Données</h2>
    <?php
    $config_file = 'config/DB_connection.php';
    
    if (file_exists($config_file)) {
        try {
            require_once $config_file;
            
            if (isset($conn) && $conn instanceof PDO) {
                echo "<div class='test-item success'>✅ Connexion à la base de données réussie !</div>";
                
                // Vérifier les tables
                try {
                    $stmt = $conn->query("SHOW TABLES");
                    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    echo "<div class='info'><strong>Tables trouvées :</strong> " . count($tables) . "</div>";
                    
                    $required_tables = ['users', 'tasks', 'categories', 'notifications'];
                    
                    foreach ($required_tables as $table) {
                        $exists = in_array($table, $tables);
                        $class = $exists ? 'success' : 'error';
                        $icon = $exists ? '✅' : '❌';
                        echo "<div class='test-item $class'>$icon Table <code>$table</code></div>";
                    }
                    
                    // Vérifier l'utilisateur admin
                    if (in_array('users', $tables)) {
                        $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
                        $admin_count = $stmt->fetch()['count'];
                        
                        if ($admin_count > 0) {
                            echo "<div class='test-item success'>✅ Compte administrateur trouvé ($admin_count)</div>";
                        } else {
                            echo "<div class='test-item error'>❌ Aucun compte administrateur trouvé</div>";
                            echo "<div class='info'>⚠️ Importez le fichier <code>DB.sql</code> pour créer l'utilisateur admin par défaut</div>";
                        }
                    }
                    
                } catch (PDOException $e) {
                    echo "<div class='test-item error'>❌ Erreur lors de la vérification des tables : " . $e->getMessage() . "</div>";
                    echo "<div class='info'>⚠️ <strong>Action requise :</strong> Importez le fichier <code>DB.sql</code> dans phpMyAdmin</div>";
                }
                
            } else {
                echo "<div class='test-item error'>❌ Variable \$conn non définie dans DB_connection.php</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='test-item error'>❌ Erreur de connexion : " . $e->getMessage() . "</div>";
            echo "<div class='info'>
                <strong>Vérifiez :</strong><br>
                1. MySQL est démarré<br>
                2. Les identifiants dans <code>config/DB_connection.php</code> sont corrects<br>
                3. La base de données <code>todo_list_db</code> existe
            </div>";
        }
    } else {
        echo "<div class='test-item error'>❌ Fichier <code>$config_file</code> introuvable</div>";
    }
    ?>

    <h2>5️⃣ Prochaines Étapes</h2>
    <div class="info">
        <strong>Si tous les tests sont ✅ :</strong><br>
        1. Supprimez ce fichier <code>test.php</code><br>
        2. Accédez à la page de connexion<br>
        3. Connectez-vous avec : <code>admin</code> / <code>admin123</code>
    </div>

    <div style="margin-top: 20px;">
        <a href="index.php" class="btn">🏠 Accueil</a>
        <a href="auth/login.php" class="btn">🔐 Connexion</a>
        <a href="test.php" class="btn">🔄 Actualiser le test</a>
    </div>

    <hr style="margin: 30px 0;">
    
    <div style="text-align: center; color: #64748b;">
        <small>Task Pro v2.0 - Test d'Installation</small>
    </div>
</div>
</body>
</html>