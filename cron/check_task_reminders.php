<?php
require_once __DIR__ . '/../config/DB_connection.php';
require_once __DIR__ . '/../config/email_config.php';

// Tâches dont la deadline est dans les 30 prochaines minutes
$sql = "
SELECT 
    t.id,
    t.title,
    t.due_date,
    u.email,
    u.full_name
FROM tasks t
JOIN users u ON u.id = t.assigned_to
WHERE 
    t.status != 'completed'
    AND t.due_date IS NOT NULL
    AND t.reminder_sent = 0
    AND TIMESTAMPDIFF(MINUTE, NOW(), t.due_date) BETWEEN 0 AND 30
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($tasks as $task) {

    $sent = send_task_notification_email(
        $task['email'],        // email de l'employé
        $task['full_name'],    // ✅ corrigé (pas name)
        $task['title'],        // titre de la tâche
        'high',                // priorité (ou adapte si tu veux)
        $task['due_date']      // deadline
    );

    if ($sent) {
        // Marquer le rappel comme envoyé
        $update = $conn->prepare(
            "UPDATE tasks SET reminder_sent = 1 WHERE id = ?"
        );
        $update->execute([$task['id']]);
    }
}
