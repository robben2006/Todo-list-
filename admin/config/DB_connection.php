[file name]: config/DB_connection.php
[file content begin]
<?php
// ============================================
// CONFIGURATION DE LA BASE DE DONNÉES
// ============================================

// Paramètres de connexion
$host = 'localhost';
$dbname = 'todo_list_db';
$username = 'root';
$password = '';

// Options PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];

// Connexion à la base de données
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, $options);
} catch (PDOException $e) {
    // Erreur de connexion
    die("❌ ERREUR DE CONNEXION : " . $e->getMessage());
}

// Fonctions utilitaires
function db_query($sql, $params = []) {
    global $conn;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_fetch($sql, $params = []) {
    return db_query($sql, $params)->fetch();
}

function db_fetch_all($sql, $params = []) {
    return db_query($sql, $params)->fetchAll();
}

function db_last_insert_id() {
    global $conn;
    return $conn->lastInsertId();
}

function db_escape($str) {
    global $conn;
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Fonction pour vérifier si une table existe
function table_exists($table_name) {
    global $conn;
    try {
        $result = $conn->query("SHOW TABLES LIKE '$table_name'");
        return $result->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Fonction pour créer les tables si elles n'existent pas
function create_tables_if_not_exist() {
    global $conn;
    
    $sql = [];

    // Table users
    $sql[] = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'employee') DEFAULT 'employee',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Table categories
    $sql[] = "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) UNIQUE NOT NULL,
        description TEXT,
        color VARCHAR(7) DEFAULT '#667eea',
        icon VARCHAR(50) DEFAULT 'bi-folder',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Table tasks
    $sql[] = "CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        user_id INT NOT NULL,
        assigned_to INT NOT NULL,
        created_by INT NOT NULL,
        category_id INT NULL,
        priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
        status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
        due_date DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Table notifications
    $sql[] = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        task_id INT NULL,
        message TEXT NOT NULL,
        notification_type ENUM('info', 'warning', 'success', 'danger') DEFAULT 'info',
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Exécution des requêtes
    foreach ($sql as $query) {
        try {
            $conn->exec($query);
        } catch (PDOException $e) {
            // On ignore les erreurs "table already exists"
            if (strpos($e->getMessage(), 'already exists') === false) {
                error_log("Erreur création table: " . $e->getMessage());
            }
        }
    }

    // Insertion des utilisateurs par défaut
    $default_users = [
        ['admin', 'admin@taskpro.com', 'admin', 'admin'],
        ['employee', 'employee@taskpro.com', 'employee', 'employee123']
    ];

    foreach ($default_users as $user) {
        $check = db_fetch("SELECT id FROM users WHERE username = ?", [$user[0]]);
        if (!$check) {
            db_query("INSERT INTO users (full_name, email, username, password, role) VALUES (?, ?, ?, ?, ?)", 
                [$user[0], $user[1], $user[0], $user[3], $user[0]]);
        }
    }
}

// Créer les tables automatiquement
create_tables_if_not_exist();

// Message de débogage (à commenter en production)
// error_log("✅ Connexion DB établie avec succès");
?>
[file content end]