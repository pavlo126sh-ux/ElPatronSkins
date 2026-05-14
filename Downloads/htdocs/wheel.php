<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireAuth();
$user = currentUser($pdo);

// Завантажуємо інвентар користувача
$stmt = $pdo->prepare('
    SELECT ui.id AS inv_id, i.id AS item_id, i.name, i.price, i.image, i.rarity 
    FROM user_inventory ui 
    JOIN items i ON i.id = ui.item_id 
    WHERE ui.user_id = ? ORDER BY i.price DESC
');
$stmt->execute([(int)$user['id']]);
$inventory = $stmt->fetchAll();

// Очищуємо шляхи до картинок в інвентарі
foreach ($inventory as &$item) {
    $item['image'] = str_replace('/trade-sim/', '/', $item['image']);
}

// Завантажуємо всі предмети для "Цілі"
$stmt = $pdo->query('SELECT id, name, price, image, rarity FROM items WHERE is_market_item = 1 ORDER BY price ASC');
$marketItems = $stmt->fetchAll();

// Очищуємо шляхи до картинок в маркеті
foreach ($marketItems as &$marketItem) {
    $marketItem['image'] = str_replace('/trade-sim/', '/', $marketItem['image']);
}

// BUG-4 FIX: Змінено заголовок сторінки, щоб він відповідав меню
$pageTitle = 'Колесо бонусів';

include __DIR__ . '/includes/header.php'; 
?>

<link rel="stylesheet" href="/assets/bonus-wheel.css?v=6">

<style>
/* --- АДАПТАЦІЯ ДИЗАЙНУ АПГРЕЙДУ ПІД НОВИЙ СТИЛ ELPATRONSKINS --- */
.upgrade-page {
    padding: 20px 0;
}

.page-title {
    text-align: center;
    font-weight: 900;
    margin-bottom: 40px;
    font-size: 36px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #fff;
}

.item-card, .inventory-panel {
    background: #14101d !important;
    border: 1px solid rgba(123, 92, 255, 0.15) !important;
    border-radius: 16px !important;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5) !important;
    display: flex !important;
    flex-direction: column !important;
}

.item-preview {
    height: 180px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin-bottom: 15px !important;
}

.item-preview img {
    max-width: 90% !important;
    max-height: 90% !important;
    object-fit: contain !important;
}

.card-label {
    color: #a099b0 !important;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.item-price { color: #4ade80 !important; font-weight: bold; }
.item-price.pink { color: #d32ce6 !important; }

.inventory-header {
    background: rgba(0, 0, 0, 0.3) !important;
    border-bottom: 1px solid rgba(123, 92, 255, 0.1) !important;
}

.inventory-item {
    background: #1b1729 !important;
    border: 1px solid #2c2540 !important;
    border-radius: 12px !important;
    transition: all 0.2s ease !important;
}

.inventory-item:hover {
    border-color: #7b5cff !important;
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(123, 92, 255, 0.2);
}

.ring-bg { fill: #1a1525 !important; stroke: #2c2540 !important; }
.ring-inner-bg { fill: #0b0b12 !important; }
.chance-marks { color: #a099b0 !important; font-weight: bold; }

.upgrade-btn {
    background: linear-gradient(135deg, #7b5cff 0%, #5b3fe5 50%, #9076ff 100%) !important;
    background-size: 200% auto !important; 
    color: white !important;
    border: none !important;
    border-radius: 12px !important;
    font-family: 'Montserrat', sans-serif !important;
    font-weight: 900 !important;
    font-size: 16px !important;
    padding: 15px 20px !important; 
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 5px 15px rgba(123, 92, 255, 0.3) !important;
    transition: all 0.3s ease !important;
    margin-top: 25px !important; 
    cursor: pointer !important; 
    width: 80% !important; 
    max-width: 250px !important;
    display: block !important;
    margin-left: auto !important;
    margin-right: auto !important;
}

.upgrade-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(123, 92, 255, 0.6) !important;
    background-position: right center !important; 
}

.upgrade-btn:active {
    transform: translateY(3px) !important; 
    box-shadow: 0 2px 10px rgba(123, 92, 255, 0.4) !important;
    transition: all 0.1s ease !important; 
}

.target-multiplier {
    background: #1b1729 !important;
    border: 1px solid #2c2540 !important;
    color: #c9c1ea !important;
    border-radius: 8px !important;
    transition: all 0.2s;
    padding: 8px 12px !important;
}
.target-multiplier:hover {
    background: #2a2240 !important;
    border-color: #7b5cff !important;
    color: #fff !important;
}

.target-actions {
    margin-top: auto !important; 
}
</style>

<div class="upgrade-page">
    <!-- BUG-4 FIX: Змінено заголовок H1 -->
    <h1 class="page-title">Колесо бонусів</h1>

    <div class="upgrade-layout">
        <div class="item-card">
            <div class="card-label">Ви віддаєте</div>
            <div class="item-preview">
                <img id="current-item-image" src="" alt="">
            </div>
            <div class="item-info center">
                <div class="item-name" id="current-item-name">Виберіть предмет</div>
                <div class="item-price" id="current-item-price">0.00 ₴</div>
            </div>
            <div class="target-actions" style="visibility: hidden; pointer-events: none;">
                <button class="target-multiplier">&nbsp;</button>
            </div>
        </div>

        <div class="center-panel">
            <div class="chance-widget">
                <svg class="chance-ring" viewBox="0 0 220 220">
                    <circle class="ring-bg" cx="110" cy="110" r="102"></circle>
                    <circle class="ring-inner-bg" cx="110" cy="110" r="85"></circle>
                    <circle class="ring-ticks" cx="110" cy="110" r="102"></circle>
                    <circle id="chance-progress" class="ring-progress" cx="110" cy="110" r="102" stroke="#9bff2f" stroke-dasharray="640.88" stroke-dashoffset="640.88"></circle>
                </svg>
                
                <div class="pointer-container" id="pointer-container">
                    <div class="pointer"></div>
                </div>

                <div class="chance-marks top">50%</div>
                <div class="chance-marks right">25%</div>
                <div class="chance-marks left">75%</div>
                <div class="chance-content">
                    <div class="chance-value" id="chance-value" style="font-family: 'Montserrat', sans-serif; font-weight: 900;">0.00%</div>
                    <div class="chance-label" id="chance-label">виберіть предмети</div>
                </div>
            </div>

            <button id="upgrade-btn" class="upgrade-btn">ПРОКАЧАТИ</button>
            <div id="result-box" class="result-box" style="margin-top: 15px; color: #a099b0;">Обери предмет знизу, щоб почати.</div>
        </div>

        <div class="item-card">
            <div class="card-label" style="text-align: right;">Ви отримуєте</div>
            <div class="item-preview">
                <img id="target-item-image" src="" alt="">
            </div>
            <div class="item-info center">
                <div class="item-name" id="target-item-name">Виберіть ціль</div>
                <div class="item-price pink" id="target-item-price">0.00 ₴</div>
            </div>
            <div class="target-actions">
                <button class="target-multiplier" data-multiplier="1.5">x1.5</button>
                <button class="target-multiplier" data-multiplier="2">x2</button>
                <button class="target-multiplier" data-multiplier="5">x5</button>
                <button class="target-multiplier" data-percent="50">50%</button>
                <button class="target-multiplier" data-percent="10">10%</button>
            </div>
        </div>
    </div>

    <div class="inventory-panel">
        <div class="inventory-header">
            <div class="inventory-title" style="font-weight: bold; color: #fff;">Ваш інвентар</div>
        </div>
        <div class="inventory-grid" id="inventory-grid">
            <?php foreach ($inventory as $item): ?>
                <div class="inventory-item" data-id="<?= $item['inv_id'] ?>">
                    <div class="inventory-price-top" style="color: #4ade80; font-weight: bold;"><?= number_format((float)$item['price'], 2, '.', '') ?> ₴</div>
                    <div class="inventory-thumb">
                        <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>" onerror="this.onerror=null; this.src='/assets/img/no-photo.png';">
                    </div>
                    <div class="inventory-name" style="color: #c9c1ea; font-size: 12px;"><?= e($item['name']) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($inventory)): ?>
                <p style="padding: 20px; color:#a099b0; text-align: center;">Інвентар порожній. Відкрийте кейси!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
window.upgradeData = {
    balance: <?= (float)$user['balance'] ?>,
    inventory: <?= json_encode(array_map(function($i) {
        return ['id' => $i['inv_id'], 'item_id' => $i['item_id'], 'name' => $i['name'], 'price' => $i['price'], 'image' => $i['image']];
    }, $inventory)) ?>,
    market: <?= json_encode($marketItems) ?>
};
</script>

<script src="/assets/bonus-wheel.js?v=10"></script>

<?php 
if (file_exists(__DIR__ . '/includes/footer.php')) {
    include __DIR__ . '/includes/footer.php'; 
} else {
    echo '</div></body></html>';
}
?>