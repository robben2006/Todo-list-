document.addEventListener('keydown', function(e) {
    const role = '<?= $_SESSION['role'] ?? '' ?>';
    const basePath = '<?= $base_path ?>';
    
    // Ctrl + N = Nouvelle tâche (Admin uniquement)
    if (e.ctrlKey && e.key === 'n' && role === 'admin') {
        e.preventDefault();
        window.location.href = basePath + '/admin/tasks/create.php';
    }
    
    // Ctrl + T = Toutes les tâches
    if (e.ctrlKey && e.key === 't') {
        e.preventDefault();
        window.location.href = basePath + '/common/tasks.php';
    }
    
    // Ctrl + P = Profil
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.location.href = basePath + '/common/profile.php';
    }
});