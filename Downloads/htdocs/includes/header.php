<?php
if (!isset($pageTitle)) {
    $pageTitle = 'ElPatronSkins';
}
$config = require __DIR__ . '/../config.php';
require_once __DIR__ . '/helpers.php';

// Перевіряємо чи є змінна $user
$currentUser = $user ?? null;
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e($config['site_name']) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cdefs%3E%3ClinearGradient id='f' x1='0%25' y1='100%25' x2='0%25' y2='0%25'%3E%3Cstop offset='0%25' stop-color='%23f30'/%3E%3Cstop offset='50%25' stop-color='%23f60'/%3E%3Cstop offset='100%25' stop-color='%23fc0'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath fill='url(%23f)' d='M11.25,23.5c-4.5-1.5-7-5.5-7-9.5c0-1.5,0.25-3,1-4.5c-1,1.5-1.75,3.25-1.75,5c0,3,1.5,6.5,4.75,8.5 c-1.25-1.5-1.75-3.5-1.5-5.5c2.5,3.5,6,4.25,9,2.75c-1.5-0.75-2.75-2-3.25-3.5c1.25,0.75,2.75,1,4.25,0.5 c-1.75-1.5-2.5-3.5-2-5.5c1.5,1,3.25,1.25,4.75,0.5c-2.5-4-6.5-5-9.5-2.5c1,1.5,1.5,3.5,0.75,5.5c-1.25-2.5-3.75-4-6.5-3.5 C5.75,10,4.75,8,5.25,6c1.5,1,3.5,1,5-0.25C8.75,4,8,2,8.5,0C15,1,19,5.5,19,10c0,2.5-1.25,4.5-3,5.5C18.5,15,20,13,20,10.5 c1.25,2,1.75,4.5,1,7C19.5,21.5,15.5,25,11.25,23.5z'/%3E%3C/svg%3E">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($config['base_url']) ?>/assets/style.css?v=4">
    
    <style>
  
    .mobile-menu-toggle {
        display: none;
        font-size: 28px;
        color: white;
        cursor: pointer;
        margin-left: auto;
        user-select: none;
    }

    @media (max-width: 992px) {
        /* Ховаємо статистику на планшетах та телефонах, щоб звільнити місце */
        .header-stats { display: none !important; } 
    }

    @media (max-width: 768px) {
        .topbar {
            flex-wrap: wrap; /* Дозволяємо перенесення елементів */
            padding: 15px;
        }
        
        .mobile-menu-toggle {
            display: block; /* Показуємо кнопку-гамбургер */
        }

        .nav {
            display: none; /* Сховано за замовчуванням */
            flex-direction: column;
            width: 100%;
            background: #14101d;
            margin-top: 15px;
            border-radius: 8px;
            border: 1px solid rgba(123, 92, 255, 0.2);
            padding: 10px 0;
        }

        .nav.active {
            display: flex; /* Показуємо при кліку */
        }

        .nav a {
            margin: 0 !important;
            padding: 15px !important;
            border-left: none !important;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            text-align: center;
            justify-content: center;
        }
        
        .nav a:last-child {
            border-bottom: none;
        }

        /* Аватарка по центру */
        .nav a img {
            margin: 0 auto;
        }

        /* Горизонтальний скрол для стрічки дропів */
        .live-drop-feed {
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch; /* Плавний скрол для iOS */
        }
        
        .feed-track {
            display: inline-flex;
            width: max-content;
        }
    }
    </style>
</head>
<body>
<div class="topbar">
    
    <div style="display: flex; align-items: center; gap: 24px;">
        <a href="/index.php" class="brand" style="display: flex; align-items: center; gap: 8px; text-decoration: none;">
            <svg width="30" height="30" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="fire-grad" x1="0%" y1="100%" x2="0%" y2="0%">
                        <stop offset="0%" stop-color="#ff3300" />
                        <stop offset="50%" stop-color="#ff6600" />
                        <stop offset="100%" stop-color="#ffcc00" />
                    </linearGradient>
                </defs>
                <path fill="url(#fire-grad)" d="M11.25,23.5c-4.5-1.5-7-5.5-7-9.5c0-1.5,0.25-3,1-4.5c-1,1.5-1.75,3.25-1.75,5c0,3,1.5,6.5,4.75,8.5 c-1.25-1.5-1.75-3.5-1.5-5.5c2.5,3.5,6,4.25,9,2.75c-1.5-0.75-2.75-2-3.25-3.5c1.25,0.75,2.75,1,4.25,0.5 c-1.75-1.5-2.5-3.5-2-5.5c1.5,1,3.25,1.25,4.75,0.5c-2.5-4-6.5-5-9.5-2.5c1,1.5,1.5,3.5,0.75,5.5c-1.25-2.5-3.75-4-6.5-3.5 C5.75,10,4.75,8,5.25,6c1.5,1,3.5,1,5-0.25C8.75,4,8,2,8.5,0C15,1,19,5.5,19,10c0,2.5-1.25,4.5-3,5.5C18.5,15,20,13,20,10.5 c1.25,2,1.75,4.5,1,7C19.5,21.5,15.5,25,11.25,23.5z"/>
            </svg>
            <div style="font-family: 'Montserrat', sans-serif; font-weight: 900; letter-spacing: 1px; color: #fff;">
                <span style="color: #7b5cff;">El</span>Patron<span style="color: #7b5cff;">Skins</span>
            </div>
        </a>

        <div class="header-stats" style="display: flex; gap: 16px; font-size: 14px; color: #a099b0; border-left: 1px solid rgba(255,255,255,0.1); padding-left: 20px;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="color: #4ade80;">🟢</span> <strong style="color: #fff;">2 848</strong>
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="color: #ff6600;">👥</span> <strong style="color: #fff;">18 017 905</strong> Users
            </div>
        </div>
    </div>
    
    <!-- Кнопка мобільного меню -->
    <div class="mobile-menu-toggle" id="mobile-menu-toggle">☰</div>
    
    <nav class="nav">
        <a href="/index.php">Головна</a>
        <a href="/trade.php">Обмін</a>
        <a href="/cases.php">Кейси</a>
        <a href="/wheel.php">Колесо бонусів</a>
        <a href="/history.php">Історія</a>
        <?php if (isset($currentUser) && isset($currentUser['email']) && $currentUser['email'] === 'demo@example.com'): ?>
            <a href="/admin/index.php">Адмінка</a>
        <?php endif; ?>
        <a href="/topup.php" style="color: #7cff6b; font-weight: bold; background: rgba(124, 255, 107, 0.1); padding: 4px 10px; border-radius: 4px;">Поповнити</a>
        
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="/profile.php" style="display: flex; align-items: center; gap: 10px; margin-left: 16px; padding-left: 24px; border-left: 1px solid rgba(255, 255, 255, 0.1); text-decoration: none;">
                <?php $avatarUrl = !empty($currentUser['avatar']) ? $currentUser['avatar'] : 'https://placehold.co/100x100/1e1830/7b5cff?text=User'; ?>
                <img src="<?= e($avatarUrl) ?>" alt="Avatar" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #7b5cff; box-shadow: 0 0 10px rgba(123, 92, 255, 0.3); transition: transform 0.2s;">
            </a>
            
            <a href="/logout.php" style="margin-left: 12px; color: #ff4b4b; font-weight: bold;">Вийти</a>
        <?php else: ?>
            <a href="/login.php" style="margin-left: 16px; padding-left: 24px; border-left: 1px solid rgba(255, 255, 255, 0.1);">Увійти</a>
        <?php endif; ?>
    </nav>
</div>

<div class="live-drop-feed">
    <div class="feed-track">
        <?php
        if (isset($pdo)) {
            $stmt = $pdo->query('SELECT name, image, rarity FROM items ORDER BY RAND() LIMIT 15');
            $drops = $stmt->fetchAll();
            $drops = array_merge($drops, $drops);
            
            foreach ($drops as $drop) {
                $rarityClass = 'border-' . str_replace(' ', '-', $drop['rarity'] ?? '');
                echo '<div class="feed-item ' . e($rarityClass) . '">';
                echo '<img src="' . e($drop['image']) . '" alt="Skin" onerror="this.onerror=null; this.src=\'https://placehold.co/80x60/2a2140/8ea8d8?text=Drop\';">';
                echo '<div class="feed-name">' . e($drop['name']) . '</div>';
                echo '</div>';
            }
        }
        ?>
    </div>
</div>

<div class="container">

<!-- Скрипт для відкриття мобільного меню -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('mobile-menu-toggle');
    const navMenu = document.querySelector('.nav');
    
    if (toggleBtn && navMenu) {
        toggleBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            // Анімація іконки
            toggleBtn.innerHTML = navMenu.classList.contains('active') ? '✕' : '☰';
        });
    }
});
</script>