<?php
// ============================================
// CONFIGURATION DES EMAILS
// ============================================

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Charger PHPMailer (Composer)
require_once __DIR__ . '/../vendor/autoload.php';

// ============================================
// CONFIG APPLICATION
// ============================================
define('APP_NAME', 'Task Pro');
define('APP_BASE_URL', 'http://localhost/Taskmaster_Zangue');

// ============================================
// CONFIG SMTP
// ============================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tsaguerobben@gmail.com');
define('SMTP_PASSWORD', 'pawsvqhfnnjbqdej'); // ⚠️ à mettre en variable d’environnement en prod
define('SMTP_SECURE', 'tls');

define('SMTP_FROM_EMAIL', SMTP_USERNAME);
define('SMTP_FROM_NAME', 'Task Pro');

// ============================================
// FONCTION D’ENVOI D’EMAIL
// ============================================
function send_email($to_email, $to_name, $subject, $body, $attachments = []) {

    if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        error_log("EMAIL INVALID : $to_email");
        return false;
    }

    try {
        $mail = new PHPMailer(true);

        // ⚠️ DEBUG DÉSACTIVÉ
        $mail->SMTPDebug = 0;

        // SMTP
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Headers
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        // Pièces jointes
        foreach ($attachments as $file) {
            if (file_exists($file)) {
                $mail->addAttachment($file);
            }
        }

        return $mail->send();

    } catch (Exception $e) {
        error_log('EMAIL ERROR : ' . $mail->ErrorInfo);
        return false;
    }
}

// ============================================
// TEMPLATE EMAIL
// ============================================
function get_email_template($title, $content, $button_text = null, $button_url = null) {

    return '
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body { font-family: Arial, sans-serif; background:#f1f5f9; color:#333; }
            .container { max-width:600px; margin:auto; background:#fff; border-radius:8px; overflow:hidden; }
            .header { background:#667eea; color:white; padding:20px; text-align:center; }
            .content { padding:20px; }
            .btn { display:inline-block; background:#667eea; color:white; padding:12px 25px; border-radius:5px; text-decoration:none; }
            .footer { background:#1e293b; color:#cbd5e1; padding:15px; text-align:center; font-size:12px; }
            .alert { background:#f8fafc; border-left:4px solid #3b82f6; padding:15px; margin:20px 0; }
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
                <p style="text-align:center;">
                    <a href="' . $button_url . '" class="btn">' . htmlspecialchars($button_text) . '</a>
                </p>' : '') . '
            </div>
            <div class="footer">
                © ' . date('Y') . ' ' . APP_NAME . ' — Email automatique
            </div>
        </div>
    </body>
    </html>';
}

// ============================================
// EMAIL BIENVENUE
// ============================================
function send_welcome_email($email, $name, $username, $password) {

    $content = '
        <p>Bonjour <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p>Votre compte a été créé avec succès.</p>

        <div class="alert">
            <p><strong>Login :</strong> ' . htmlspecialchars($username) . '</p>
            <p><strong>Mot de passe :</strong> ' . htmlspecialchars($password) . '</p>
        </div>
    ';

    return send_email(
        $email,
        $name,
        '👋 Bienvenue sur ' . APP_NAME,
        get_email_template(
            'Bienvenue 🎉',
            $content,
            'Se connecter',
            APP_BASE_URL . '/auth/login.php'
        )
    );
}

// ============================================
// EMAIL NOTIFICATION TÂCHE
// ============================================
function send_task_notification_email($email, $name, $task_title, $task_priority, $task_due_date = null) {

    $priority_labels = [
        'low' => '🟢 Basse',
        'medium' => '🟡 Moyenne',
        'high' => '🔴 Haute'
    ];

    $content = '
        <p>Bonjour <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p>Une nouvelle tâche vous a été assignée.</p>

        <div class="alert">
            <p><strong>Tâche :</strong> ' . htmlspecialchars($task_title) . '</p>
            <p><strong>Priorité :</strong> ' . ($priority_labels[$task_priority] ?? 'Moyenne') . '</p>
            ' . ($task_due_date ? '<p><strong>Date limite :</strong> ' . date('d/m/Y H:i', strtotime($task_due_date)) . '</p>' : '') . '
        </div>
    ';

    return send_email(
        $email,
        $name,
        '📋 Nouvelle tâche : ' . $task_title,
        get_email_template(
            'Nouvelle tâche assignée',
            $content,
            'Voir la tâche',
            APP_BASE_URL . '/common/tasks.php'
        )
    );
}

// ============================================
// CHECK CONFIG
// ============================================
function check_email_config() {
    return SMTP_HOST && SMTP_USERNAME && SMTP_PASSWORD;
}

// ============================================
// FALLBACK LOG
// ============================================
function log_email($to, $subject, $message) {
    $file = __DIR__ . '/../logs/emails.log';

    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0777, true);
    }

    file_put_contents(
        $file,
        '[' . date('Y-m-d H:i:s') . "] To: $to | $subject\n$message\n\n",
        FILE_APPEND
    );
}




function send_task_30min_reminder_email($email, $name, $task_title, $due_date) {
    $subject = "⏰ Rappel urgent : plus que 30 minutes";

    $content = '
        <p>Salut <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p>
            ⏳ Il ne reste plus que <strong style="color:red;">30 minutes</strong>
            avant la fin de la tâche suivante :
        </p>

        <div class="alert" style="border-left-color:#dc2626;">
            <h3>' . htmlspecialchars($task_title) . '</h3>
            <p><strong>Échéance :</strong> ' . date('d/m/Y H:i', strtotime($due_date)) . '</p>
        </div>
    ';

    return send_email(
        $email,
        $name,
        $subject,
        get_email_template(
            "Rappel urgent",
            $content,
            "Voir la tâche",
            APP_BASE_URL . "/common/tasks.php"
        )
    );
}

