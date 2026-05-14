<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireAuth();

$user = currentUser($pdo);
$error = '';
$success = '';

// --- ОБРОБКА ЗАВАНТАЖЕННЯ АВАТАРКИ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        
        if (in_array($file['type'], $allowedTypes)) {
            // Створюємо папку, якщо її немає
            $uploadDir = __DIR__ . '/uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Унікальне ім'я файлу
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user['id'] . '_' . time() . '.' . $ext;
            $targetPath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                // Зберігаємо в базу (в папку trade-sim)
                // Зберігаємо в базу без зайвих папок
				$dbPath = 'uploads/avatars/' . $filename;
                $stmt = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                $stmt->execute([$dbPath, $user['id']]);
                
                $success = 'Аватарку успішно оновлено!';
                $user['avatar'] = $dbPath; 
            } else {
                $error = 'Помилка при збереженні файлу.';
            }
        } else {
            $error = 'Дозволені тільки зображення (JPG, PNG, WEBP, GIF).';
        }
    } else {
        $error = 'Виберіть файл для завантаження.';
    }
}

$stmt = $pdo->prepare('SELECT ui.id, i.* FROM user_inventory ui JOIN items i ON i.id = ui.item_id WHERE ui.user_id = ? ORDER BY ui.id DESC');
$stmt->execute([(int)$user['id']]);
$inventory = $stmt->fetchAll();

$pageTitle = 'Профіль';
include __DIR__ . '/includes/header.php';
?>

<style>
/* --- ПРЕМІУМ СТИЛІ ПРОФІЛЮ --- */
.profile-page {
    padding: 20px 0;
}

.profile-card {
    background: #14101d;
    border-radius: 16px;
    border: 1px solid rgba(123, 92, 255, 0.15);
    padding: 40px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    display: flex;
    gap: 40px;
    align-items: center;
    margin-bottom: 40px;
    flex-wrap: wrap;
}

.profile-avatar-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 15px;
}

.profile-avatar-img {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #7b5cff;
    box-shadow: 0 0 30px rgba(123, 92, 255, 0.3);
}

.upload-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
    align-items: center;
}

.file-upload-wrapper {
    position: relative;
    overflow: hidden;
    display: inline-block;
}

.btn-choose {
    background: #1b1729;
    border: 1px solid #2c2540;
    color: #c9c1ea;
    padding: 8px 16px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    font-family: 'Montserrat', sans-serif;
    transition: all 0.2s;
}

.file-upload-wrapper input[type=file] {
    font-size: 100px;
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    cursor: pointer;
}

.file-upload-wrapper:hover .btn-choose {
    border-color: #7b5cff;
    color: #fff;
}

.btn-save-avatar {
    background: linear-gradient(135deg, #7b5cff 0%, #5b3fe5 100%);
    color: white;
    border: none;
    padding: 8px 24px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
    font-family: 'Montserrat', sans-serif;
    transition: transform 0.2s;
}

.btn-save-avatar:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(123, 92, 255, 0.4);
}

.profile-info h1 {
    margin: 0 0 20px 0;
    font-size: 38px;
    color: #fff;
    font-weight: 900;
}

.profile-info p {
    font-size: 18px;
    margin: 12px 0;
    color: #a099b0;
}

.profile-info p strong {
    color: #fff;
}

.balance-highlight {
    color: #4ade80 !important;
    font-weight: 900;
    font-size: 24px;
}

@media (max-width: 768px) {
    .profile-card {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<div class="profile-page">
    
    <?php if ($error): ?>
        <div class="alert" style="background: #4b1f35; color: #ffd5e4; padding: 14px; border-radius: 12px; margin-bottom: 20px;">❌ <?= e($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert" style="background: #1d4d34; color: #d6ffe6; padding: 14px; border-radius: 12px; margin-bottom: 20px;">✅ <?= e($success) ?></div>
    <?php endif; ?>

    <div class="profile-card">
        
        <div class="profile-avatar-section">
            <?php $avatarUrl = !empty($user['avatar']) ? $user['avatar'] : 'https://placehold.co/200x200/1e1830/7b5cff?text=User'; ?>
            <img src="<?= e($avatarUrl) ?>" alt="Avatar" class="profile-avatar-img" id="avatar-preview">
            
            <form action="profile.php" method="POST" enctype="multipart/form-data" class="upload-form">
                <div class="file-upload-wrapper">
                    <button type="button" class="btn-choose">Вибрати фото</button>
                    <input type="file" name="avatar" accept="image/png, image/jpeg, image/webp, image/gif" onchange="document.getElementById('avatar-preview').src = window.URL.createObjectURL(this.files[0])">
                </div>
                <button type="submit" class="btn-save-avatar">Зберегти аватарку</button>
            </form>
        </div>

        <div class="profile-info">
            <h1>Профіль</h1>
            <p>Користувач: <strong><?= e($user['username']) ?></strong></p>
            <p>Email: <strong><?= e($user['email']) ?></strong></p>
            <p>Баланс: <span class="balance-highlight"><?= number_format((float)$user['balance'], 2, '.', ' ') ?> ₴</span></p>
        </div>
    </div>

    <h2 style="color: #fff; margin-bottom: 20px;">Ваш інвентар</h2>
    <div class="card p24" style="background: #14101d;">
        <div class="items-grid">
            <?php foreach ($inventory as $item): ?>
                <div class="item-card static-card" style="text-align: center; padding: 15px;">
                    <div style="color: #4ade80; font-weight: bold; margin-bottom: 10px;"><?= number_format((float)$item['price'], 2, '.', '') ?> ₴</div>
                    <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>" style="height: 100px; object-fit: contain;" onerror="this.onerror=null; this.src='https://placehold.co/200x150/2a2140/8ea8d8?text=No+Photo';">
                    <div style="color: #c9c1ea; font-size: 13px; font-weight: bold; margin-top: 10px;"><?= e($item['name']) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($inventory)): ?>
                <p style="color:#a099b0; width: 100%;">Інвентар порожній.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>