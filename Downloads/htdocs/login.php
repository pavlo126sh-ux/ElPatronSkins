<?php
// Підключаємо auth.php (він підтягує і базу, і сесії)
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // БЕЗПЕКА: Залишаємо ТІЛЬКИ надійну перевірку хешу (password_verify).
    // Старі "дірки" з тестовими паролями прибрані.
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = (int)$user['id'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Невірний email або пароль!';
    }
}

$pageTitle = 'Вхід';
include __DIR__ . '/includes/header.php';
?>

<style>
/* --- ПРЕМІУМ ДИЗАЙН АВТОРИЗАЦІЇ --- */
.auth-page {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 70vh;
}

.auth-container {
    background: #14101d;
    width: 100%;
    max-width: 420px;
    padding: 40px;
    border-radius: 16px;
    border: 1px solid rgba(123, 92, 255, 0.15);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
}

.auth-container h1 {
    text-align: center;
    margin: 0 0 30px 0;
    font-weight: 900;
    color: #fff;
    font-size: 32px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #a099b0;
    font-size: 14px;
}

.form-control {
    width: 100%;
    padding: 14px;
    background: #1b1729;
    border: 1px solid #2c2540;
    border-radius: 10px;
    color: #fff;
    font-family: 'Montserrat', sans-serif;
    font-size: 15px;
    box-sizing: border-box;
    transition: all 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #7b5cff;
    box-shadow: 0 0 15px rgba(123, 92, 255, 0.2);
}

.btn-auth {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #7b5cff 0%, #5b3fe5 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-family: 'Montserrat', sans-serif;
    font-weight: bold;
    font-size: 16px;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    margin-top: 10px;
}

.btn-auth:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(123, 92, 255, 0.4);
}

.auth-links {
    text-align: center;
    margin-top: 25px;
    font-size: 14px;
    color: #a099b0;
}

.auth-links a {
    color: #7b5cff;
    text-decoration: none;
    font-weight: bold;
    transition: color 0.2s;
}

.auth-links a:hover {
    color: #a691ff;
    text-decoration: underline;
}
</style>

<div class="auth-page">
    <div class="auth-container">
        <h1>Вхід</h1>
        
        <?php if ($error): ?>
            <div style="background: #4b1f35; color: #ffd5e4; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                ❌ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="Введіть ваш email" required autocomplete="off">
            </div>

            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" class="form-control" placeholder="Введіть ваш пароль" required autocomplete="off">
            </div>

            <button type="submit" class="btn-auth">Увійти</button>
        </form>

        <div class="auth-links">
            Немає акаунту? <a href="register.php">Створити новий</a>
        </div>
    </div>
</div>

<?php 
if (file_exists(__DIR__ . '/includes/footer.php')) {
    include __DIR__ . '/includes/footer.php'; 
} else {
    echo '</body></html>';
}
?>