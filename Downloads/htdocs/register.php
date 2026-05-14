<?php
// Підключаємо базу даних
require_once __DIR__ . '/includes/auth.php'; 

// Якщо користувач вже увійшов — перекидаємо на головну
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// Змінні для Sticky Form (щоб не очищати форму при помилці)
$oldUsername = '';
$oldEmail = '';

// Обробка форми реєстрації
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Зберігаємо введені дані для виводу у форму
    $oldUsername = $_POST['username'] ?? '';
    $oldEmail = $_POST['email'] ?? '';
    
    // BUG-1 FIX: Санітизація нікнейму (захист від XSS)
    // Видаляємо всі HTML-теги та скрипти перед перевірками і збереженням
    $username = htmlspecialchars(trim($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8');
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Базові перевірки
    if (!$username || !$email || !$password) {
        $error = 'Будь ласка, заповніть всі поля.';
    } elseif ($password !== $password_confirm) {
        $error = 'Паролі не співпадають!';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль має містити щонайменше 6 символів.';
    } else {
        // Перевіряємо, чи немає вже такого email в базі
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Користувач з таким Email вже існує!';
        } else {
            // Реєструємо нового користувача (хешуємо пароль для безпеки)
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password, balance) VALUES (?, ?, ?, 0)');
            
            if ($stmt->execute([$username, $email, $hash])) {
                $success = 'Акаунт успішно створено! Тепер ви можете увійти.';
                // Очищаємо змінні, бо реєстрація успішна
                $oldUsername = '';
                $oldEmail = '';
            } else {
                $error = 'Сталася помилка при реєстрації. Спробуйте пізніше.';
            }
        }
    }
}

$pageTitle = 'Реєстрація';
include __DIR__ . '/includes/header.php';
?>

<style>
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
    font-size: 28px;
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
}

.auth-links a:hover {
    text-decoration: underline;
}
</style>

<div class="auth-page">
    <div class="auth-container">
        <h1>Реєстрація</h1>
        
        <?php if ($error): ?>
            <div style="background: #4b1f35; color: #ffd5e4; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                ❌ <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: #1d4d34; color: #d6ffe6; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                ✅ <?= e($success) ?>
            </div>
            <a href="login.php" class="btn-auth" style="display: block; text-align: center; text-decoration: none; box-sizing: border-box;">Перейти до входу</a>
        <?php else: ?>
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label>Нікнейм (Username)</label>
                    <!-- BUG-2 FIX: Додано value з oldUsername -->
                    <input type="text" name="username" class="form-control" required placeholder="Наприклад: ElPatron" value="<?= htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <!-- BUG-2 FIX: Додано value з oldEmail -->
                    <input type="email" name="email" class="form-control" required placeholder="your@email.com" value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                
                <div class="form-group">
                    <label>Пароль</label>
                    <!-- Паролі завжди залишаємо порожніми для безпеки -->
                    <input type="password" name="password" class="form-control" required placeholder="Мінімум 6 символів">
                </div>
                
                <div class="form-group">
                    <label>Підтвердіть пароль</label>
                    <input type="password" name="password_confirm" class="form-control" required placeholder="Повторіть пароль">
                </div>
                
                <button type="submit" class="btn-auth">Створити акаунт</button>
            </form>
            
            <div class="auth-links">
                Вже маєте акаунт? <a href="login.php">Увійти тут</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php 
if (file_exists(__DIR__ . '/includes/footer.php')) {
    include __DIR__ . '/includes/footer.php'; 
} else {
    echo '</body></html>';
}
?>