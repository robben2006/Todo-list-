[file name]: config/email_config.php
[file content begin]
<?php
// ============================================
// CONFIGURATION DES EMAILS
// ============================================

// Configuration SMTP (PHPMailer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Charger PHPMailer
require_once __DIR__ . '/../vendor/autoload.php'; // Si vous utilisez Composer

// Configuration de l'application
define('APP_NAME', 'Task Pro');
define('APP_BASE_URL', 'http://localhost/Taskmaster_Zangue');

// Configuration SMTP
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'votre_email@gmail.com');
define('SMTP_PASSWORD', 'votre_mot_de_passe_app');
define('SMTP_SECURE', 'tls');
define('SMTP_FROM_EMAIL', 'no-reply@taskpro.com');
define('SMTP_FROM_NAME', 'Task Pro');

/**
 * Fonction pour envoyer un email
 */
function send_email($to_email, $to_name, $subject, $body, $attachments = []) {
    try {
        $mail = new PHPMailer(true);
        
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        
        // En-têtes
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        
        // Pièces jointes
        foreach ($attachments as $attachment) {
            if (file_exists($attachment)) {
                $mail->addAttachment($attachment);
            }
        }
        
        // Envoyer
        return $mail->send();
        
    } catch (Exception $e) {
        error_log("Erreur envoi email: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Template d'email standard
 */
function get_email_template($title, $content, $button_text = null, $button_url = null) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .header h1 { color: white; margin: 0; }
            .content { background: #f8fafc; padding: 30px; }
            .footer { background: #1e293b; color: #cbd5e1; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; }
            .btn { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .alert { background: #fff; border-left: 4px solid #3b82f6; padding: 20px; margin: 20px 0; border-radius: 8px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>📋 ' . htmlspecialchars(APP_NAME) . '</h1>
            </div>
            <div class="content">
                <h2>' . htmlspecialchars($title) . '</h2>
                ' . $content . '
                ' . ($button_text && $button_url ? '
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . $button_url . '" class="btn">' . htmlspecialchars($button_text) . '</a>
                </div>
                ' : '') . '
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' ' . APP_NAME . '. Tous droits réservés.</p>
                <p style="font-size: 12px; color: #94a3b8;">
                    Cet email a été envoyé automatiquement. Merci de ne pas y répondre.
                </p>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Email de bienvenue pour les nouveaux utilisateurs
 */
function send_welcome_email($email, $name, $username, $password) {
    $subject = "👋 Bienvenue sur " . APP_NAME . " !";
    
    $content = '
        <p>Bonjour <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p>Votre compte a été créé avec succès sur <strong>' . APP_NAME . '</strong>.</p>
        
        <div class="alert">
            <h3>🎯 Vos identifiants :</h3>
            <p><strong>Nom d\'utilisateur :</strong> ' . htmlspecialchars($username) . '</p>
            <p><strong>Mot de passe :</strong> ' . htmlspecialchars($password) . '</p>
            <p><strong>URL de connexion :</strong> <a href="' . APP_BASE_URL . '/auth/login.php">' . APP_BASE_URL . '/auth/login.php</a></p>
        </div>
        
        <p>Nous vous recommandons de changer votre mot de passe après votre première connexion.</p>
        <p>Bienvenue dans l\'équipe !</p>
    ';
    
    $body = get_email_template(
        "Bienvenue sur Task Pro",
        $content,
        "Se connecter maintenant",
        APP_BASE_URL . "/auth/login.php"
    );
    
    return send_email($email, $name, $subject, $body);
}

/**
 * Email de notification de tâche
 */
function send_task_notification_email($email, $name, $task_title, $task_priority, $task_due_date = null) {
    $priority_labels = [
        'low' => '🟢 Basse priorité',
        'medium' => '🟡 Priorité moyenne',
        'high' => '🔴 Haute priorité'
    ];
    
    $subject = "📋 Nouvelle tâche : " . $task_title;
    
    $content = '
        <p>Bonjour <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p>Une nouvelle tâche vous a été assignée.</p>
        
        <div class="alert">
            <h3>' . htmlspecialchars($task_title) . '</h3>
            <p><strong>Priorité :</strong> ' . ($priority_labels[$task_priority] ?? 'Moyenne') . '</p>
            ' . ($task_due_date ? '<p><strong>Date limite :</strong> ' . date('d/m/Y', strtotime($task_due_date)) . '</p>' : '') . '
        </div>
        
        <p>Connectez-vous à la plateforme pour voir les détails complets.</p>
    ';
    
    $body = get_email_template(
        "Nouvelle tâche assignée",
        $content,
        "Voir la tâche",
        APP_BASE_URL . "/common/tasks.php"
    );
    
    return send_email($email, $name, $subject, $body);
}

// Vérification de la configuration
function check_email_config() {
    return defined('SMTP_HOST') && defined('SMTP_USERNAME') && defined('SMTP_PASSWORD');
}

// Mode de secours (log dans un fichier si SMTP échoue)
function log_email($to, $subject, $message) {
    $log_file = __DIR__ . '/../logs/emails.log';
    $log_entry = "[" . date('Y-m-d H:i:s') . "] To: $to | Subject: $subject\nMessage: $message\n\n";
    
    // Créer le dossier logs s'il n'existe pas
    if (!is_dir(dirname($log_file))) {
        mkdir(dirname($log_file), 0777, true);
    }
    
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}
?>
[file content end]