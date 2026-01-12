<?php


// Définir le fuseau horaire
date_default_timezone_set('Africa/Douala');

// Activer l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Chemins absolus pour éviter les problèmes de cron
define('ROOT_PATH', dirname(__DIR__));
define('LOG_FILE', ROOT_PATH . '/logs/cron.log');

// Fonction de logging
function logMessage($message) {
    $log_dir = dirname(LOG_FILE);
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $message\n";
    file_put_contents(LOG_FILE, $log_entry, FILE_APPEND);
    echo $log_entry; // Afficher aussi dans la console
}

logMessage("=== DÉBUT CRON NOTIFICATIONS ===");

// Charger la connexion à la base de données avec chemin absolu
$db_config = ROOT_PATH . '/config/DB_connection.php';
if (!file_exists($db_config)) {
    logMessage("ERREUR : Fichier DB_connection.php introuvable : $db_config");
    exit(1);
}

require_once $db_config;

// Vérifier la connexion DB
if (!isset($conn)) {
    logMessage("ERREUR : Variable \$conn non définie");
    exit(1);
}

logMessage("Connexion DB réussie");

// Charger la configuration email avec chemin absolu
$email_config = ROOT_PATH . '/config/email_config.php';
if (!file_exists($email_config)) {
    logMessage("ERREUR : Fichier email_config.php introuvable : $email_config");
    exit(1);
}

require_once $email_config;
logMessage("Configuration email chargée");

// Charger PHPMailer avec chemin absolu
$phpmailer_path = ROOT_PATH . '/vendor/autoload.php';
if (!file_exists($phpmailer_path)) {
    logMessage("ERREUR : Composer autoload introuvable : $phpmailer_path");
    logMessage("Exécutez : composer install");
    exit(1);
}

require_once $phpmailer_path;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

logMessage("PHPMailer chargé");

// =====================================
// 1. TÂCHES ARRIVANT À ÉCHÉANCE (30 minutes)
// =====================================

try {
    $stmt = $conn->prepare("
        SELECT t.id, t.title, t.due_date, 
               u.full_name, u.email, u.username
        FROM tasks t
        INNER JOIN users u ON t.assigned_to = u.id
        WHERE t.status != 'completed'
          AND t.due_date IS NOT NULL
          AND t.due_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 MINUTE)
          AND NOT EXISTS (
              SELECT 1 FROM notifications n 
              WHERE n.task_id = t.id 
              AND n.message LIKE '%arrive à échéance%'
              AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
          )
    ");
    
    $stmt->execute();
    $upcoming_tasks = $stmt->fetchAll();
    
    logMessage("Tâches arrivant à échéance : " . count($upcoming_tasks));
    
    foreach ($upcoming_tasks as $task) {
        try {
            // Créer la notification en BDD
            $notif_stmt = $conn->prepare("
                INSERT INTO notifications (user_id, task_id, message, is_read)
                SELECT assigned_to, id, ?, FALSE
                FROM tasks WHERE id = ?
            ");
            
            $message = "⏰ La tâche '{$task['title']}' arrive à échéance dans moins de 30 minutes !";
            $notif_stmt->execute([$message, $task['id']]);
            
            logMessage("Notification BDD créée pour tâche #{$task['id']}");
            
            // Envoyer l'email
            $mail = new PHPMailer(true);
            
            // Configuration SMTP
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';
            
            // Destinataire
            $mail->setFrom(SMTP_USERNAME, 'Task Pro');
            $mail->addAddress($task['email'], $task['full_name']);
            
            // Contenu
            $mail->isHTML(true);
            $mail->Subject = "⏰ Rappel : Tâche arrivant à échéance";
            
            $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; text-align: center;'>
                    <h1 style='color: white; margin: 0;'>⏰ Rappel de Tâche</h1>
                </div>
                <div style='padding: 30px; background: #f8f9fa;'>
                    <p>Bonjour <strong>{$task['full_name']}</strong>,</p>
                    <p>La tâche suivante arrive à échéance dans <strong style='color: #f59e0b;'>moins de 30 minutes</strong> :</p>
                    
                    <div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #f59e0b;'>
                        <h2 style='margin-top: 0; color: #667eea;'>{$task['title']}</h2>
                        <p><strong>Échéance :</strong> " . date('d/m/Y à H:i', strtotime($task['due_date'])) . "</p>
                    </div>
                    
                    <p style='text-align: center;'>
                        <a href='" . APP_BASE_URL . "/common/view-task.php?id={$task['id']}' 
                           style='display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                  color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;'>
                            📋 Voir la tâche
                        </a>
                    </p>
                </div>
                <div style='padding: 20px; text-align: center; color: #666; font-size: 12px;'>
                    <p>Task Pro - Gestionnaire de tâches professionnel</p>
                </div>
            </div>
            ";
            
            $mail->send();
            logMessage("Email envoyé à {$task['email']} pour tâche #{$task['id']}");
            
        } catch (Exception $e) {
            logMessage("ERREUR envoi email tâche #{$task['id']} : {$mail->ErrorInfo}");
        }
    }
    
} catch (PDOException $e) {
    logMessage("ERREUR SQL (tâches à échéance) : " . $e->getMessage());
}

// =====================================
// 2. TÂCHES EN RETARD
// =====================================

try {
    $stmt = $conn->prepare("
        SELECT t.id, t.title, t.due_date, 
               u.full_name, u.email, u.username
        FROM tasks t
        INNER JOIN users u ON t.assigned_to = u.id
        WHERE t.status != 'completed'
          AND t.due_date IS NOT NULL
          AND t.due_date < NOW()
          AND NOT EXISTS (
              SELECT 1 FROM notifications n 
              WHERE n.task_id = t.id 
              AND n.message LIKE '%en retard%'
              AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
          )
    ");
    
    $stmt->execute();
    $overdue_tasks = $stmt->fetchAll();
    
    logMessage("Tâches en retard : " . count($overdue_tasks));
    
    foreach ($overdue_tasks as $task) {
        try {
            // Calculer le nombre de jours de retard
            $now = new DateTime();
            $due = new DateTime($task['due_date']);
            $interval = $now->diff($due);
            $days_overdue = $interval->days;
            
            // Créer la notification en BDD
            $notif_stmt = $conn->prepare("
                INSERT INTO notifications (user_id, task_id, message, is_read)
                SELECT assigned_to, id, ?, FALSE
                FROM tasks WHERE id = ?
            ");
            
            $message = "🚨 La tâche '{$task['title']}' est en retard de {$days_overdue} jour(s) !";
            $notif_stmt->execute([$message, $task['id']]);
            
            logMessage("Notification BDD créée pour tâche en retard #{$task['id']}");
            
            // Envoyer l'email
            $mail = new PHPMailer(true);
            
            // Configuration SMTP
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';
            
            // Destinataire
            $mail->setFrom(SMTP_USERNAME, 'Task Pro');
            $mail->addAddress($task['email'], $task['full_name']);
            
            // Contenu
            $mail->isHTML(true);
            $mail->Subject = "🚨 URGENT : Tâche en retard";
            
            $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); padding: 20px; text-align: center;'>
                    <h1 style='color: white; margin: 0;'>🚨 Tâche en Retard</h1>
                </div>
                <div style='padding: 30px; background: #f8f9fa;'>
                    <p>Bonjour <strong>{$task['full_name']}</strong>,</p>
                    <p>La tâche suivante est <strong style='color: #ef4444;'>EN RETARD de {$days_overdue} jour(s)</strong> :</p>
                    
                    <div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #ef4444;'>
                        <h2 style='margin-top: 0; color: #ef4444;'>{$task['title']}</h2>
                        <p><strong>Échéance dépassée :</strong> " . date('d/m/Y à H:i', strtotime($task['due_date'])) . "</p>
                        <p><strong>Retard :</strong> {$days_overdue} jour(s)</p>
                    </div>
                    
                    <p>⚠️ Merci de traiter cette tâche en priorité.</p>
                    
                    <p style='text-align: center;'>
                        <a href='" . APP_BASE_URL . "/common/view-task.php?id={$task['id']}' 
                           style='display: inline-block; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); 
                                  color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;'>
                            📋 Voir la tâche
                        </a>
                    </p>
                </div>
                <div style='padding: 20px; text-align: center; color: #666; font-size: 12px;'>
                    <p>Task Pro - Gestionnaire de tâches professionnel</p>
                </div>
            </div>
            ";
            
            $mail->send();
            logMessage("Email d'alerte envoyé à {$task['email']} pour tâche en retard #{$task['id']}");
            
        } catch (Exception $e) {
            logMessage("ERREUR envoi email tâche en retard #{$task['id']} : {$mail->ErrorInfo}");
        }
    }
    
} catch (PDOException $e) {
    logMessage("ERREUR SQL (tâches en retard) : " . $e->getMessage());
}

logMessage("=== FIN CRON NOTIFICATIONS ===");
logMessage("");

?>