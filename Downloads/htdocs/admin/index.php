<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAuth();

// Отримуємо всі дані поточного користувача
$user = currentUser($pdo);

if (!$user || $user['email'] !== 'demo@example.com') {
    header('Location: /index.php'); 
    exit;
}
// -----------------------------------

$pageTitle = 'Адмінка';
include __DIR__ . '/../includes/header.php';
?>

<div class="card p24">
    <h1>Адмінка</h1>
    <p style="color: #a099b0; margin-bottom: 20px;">Керування предметами та імпортом через API.</p>
    <div style="display: flex; gap: 16px;">
        <a class="btn-primary" href="add_item.php">Додати предмет вручну</a>
        <a class="btn-secondary" href="import_api.php" style="background: linear-gradient(135deg, #7b5cff, #5b3fe5); border: none;">🔥 Імпорт з API</a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>