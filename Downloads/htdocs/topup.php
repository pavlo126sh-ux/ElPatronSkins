<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireAuth();

$user = currentUser($pdo);
$message = null;
$error = null;

// Якщо форму відправлено (натиснуто кнопку)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);

    // Дозволені суми для поповнення (щоб ніхто не підмінив значення в браузері)
    $allowedAmounts = [100, 500, 1000, 5000];

    if (in_array($amount, $allowedAmounts)) {
        try {
            // Додаємо гроші до балансу в базі даних
            $stmt = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
            $stmt->execute([$amount, (int)$user['id']]);
            
            $message = "Баланс успішно поповнено на " . number_format($amount, 2, '.', ' ') . " ₴!";
            
            // Оновлюємо дані користувача, щоб відразу показати новий баланс
            $user = currentUser($pdo); 
        } catch (Throwable $e) {
            $error = 'Помилка поповнення: ' . $e->getMessage();
        }
    } else {
        $error = 'Невірна сума поповнення.';
    }
}

$pageTitle = 'Поповнення балансу';
include __DIR__ . '/includes/header.php';
?>

<div class="card p24">
    <h1>💳 Банк (Демо-поповнення)</h1>
    <p class="muted" style="font-size: 18px;">Ваш поточний баланс: <strong style="color: #7cff6b;"><?= number_format((float)$user['balance'], 2, '.', ' ') ?> ₴</strong></p>

    <?php if ($message): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <p style="margin-top: 24px;">Виберіть суму для поповнення тестового балансу:</p>

    <div style="display: flex; gap: 16px; margin-top: 16px; flex-wrap: wrap;">
        <?php foreach ([100, 500, 1000, 5000] as $val): ?>
            <form method="post">
                <input type="hidden" name="amount" value="<?= $val ?>">
                <button type="submit" class="btn-primary" style="font-size: 20px; padding: 16px 32px; background: linear-gradient(135deg, #24c679, #138850); box-shadow: 0 4px 15px rgba(36, 198, 121, 0.3); border: none; border-radius: 12px; cursor: pointer;">
                    + <?= $val ?> ₴
                </button>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>