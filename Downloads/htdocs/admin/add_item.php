<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAuth();

// Отримуємо всі дані поточного користувача
$user = currentUser($pdo);

// --- БРОНЕБІЙНИЙ ЗАХИСТ АДМІНКИ ---
if (!$user || $user['email'] !== 'demo@example.com') {
    header('Location: /trade-sim/index.php');
    exit;
}
// -----------------------------------

$error = null;
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $rarity = trim($_POST['rarity'] ?? '');
    $image = trim($_POST['image'] ?? '');
    $price = (float)($_POST['price'] ?? 0);

    if ($name === '' || $category === '' || $rarity === '' || $price <= 0) {
        $error = 'Заповни всі обов’язкові поля.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO items (name, category, rarity, image, price, is_market_item) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([$name, $category, $rarity, $image, $price]);
        $message = 'Предмет додано.';
    }
}

$pageTitle = 'Додати предмет';
include __DIR__ . '/../includes/header.php';
?>

<div class="card p24">
    <h1>Додати предмет</h1>
    <?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="form-grid">
        <input type="text" name="name" placeholder="Назва предмета" required>
        <input type="text" name="category" placeholder="Категорія" required>
        <input type="text" name="rarity" placeholder="Рідкість" required>
        <input type="text" name="image" placeholder="URL картинки">
        <input type="number" step="0.01" name="price" placeholder="Ціна" required>
        <button type="submit" class="btn-primary">Додати</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>