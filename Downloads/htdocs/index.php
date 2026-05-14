<?php

require_once __DIR__ . '/includes/auth.php';

requireAuth();

$user = currentUser($pdo);

$pageTitle = 'Головна';

include __DIR__ . '/includes/header.php';

?>

<div class="hero-banner">
    <div class="hero-content">
        <h1 class="hero-title"><span class="highlight" style="color: #7b5cff;">El</span>Patron<span class="highlight" style="color: #7b5cff;">Skins</span></h1>
        <p class="hero-subtitle">Твій особистий картель найкращих скінів. Відкривай кейси, роби безжальні трейди та забирай найрідкісніший лут!</p>
        
        <div class="hero-actions">
            <a href="trade.php" class="btn-primary btn-lg">Перейти до обміну</a>
            <a href="cases.php" class="btn-secondary btn-lg">Відкрити кейси</a>
        </div>
    </div>
    
    <div class="hero-balance-card">
        <span class="balance-label">Ваш баланс:</span>
        <span class="balance-amount"><?= number_format((float)$user['balance'], 2, '.', ' ') ?> ₴</span>
    </div>
</div>


<div class="features-grid mt24">

    <a href="trade.php" class="feature-card">

        <div class="card-image-wrapper">

            <img src="assets/img/trade1.png" alt="Trade">

        </div>

        <div class="card-content">

            <h3>Обмін</h3>

            <p>Вибирай предмети зі свого інвентарю і ринку.</p>

        </div>

    </a>



    <a href="cases.php" class="feature-card">

        <div class="card-image-wrapper">

            <img src="assets/img/case2.jpg" alt="Cases">

        </div>

        <div class="card-content">

            <h3>Кейси</h3>

            <p>Відкривай кейси за внутрішні монети.</p>

        </div>

    </a>



    <a href="wheel.php" class="feature-card">

        <div class="card-image-wrapper">

            <img src="assets/img/skin4.webp" alt="Wheel">

        </div>

        <div class="card-content">

            <h3>Колесо бонусів</h3>

            <p>Крути колесо для бонусних монет.</p>

        </div>

    </a>

</div>



<?php include __DIR__ . '/includes/footer.php'; ?>