<?php
require_once __DIR__ . '/db.php';

$email = 'demo@example.com'; 
$new_password = 'MyNewPassword123!';

$hash = password_hash($new_password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
    $stmt->execute([$hash, $email]);
    
    echo "<h1 style='color: green;'>Успіх! Пароль змінено.</h1>";
    echo "<p>Тепер ти можеш увійти з новим паролем.</p>";
    echo "<h2 style='color: red;'>ОБОВ'ЯЗКОВО ВИДАЛІТЬ ЦЕЙ ФАЙЛ (reset.php) З ХОСТИНГУ!</h2>";
} catch (Exception $e) {
    echo "Помилка: " . $e->getMessage();
}
?>