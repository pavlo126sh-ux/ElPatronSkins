<?php
ini_set('memory_limit', '256M');
set_time_limit(120);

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

$pageTitle = 'Імпорт зі Steam Market';
include __DIR__ . '/../includes/header.php';

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Беремо випадкову сторінку з найпопулярніших скінів Steam (зміщення від 0 до 500)
    $start = mt_rand(0, 500);
    $url = "https://steamcommunity.com/market/search/render/?query=&start={$start}&count=100&search_descriptions=0&sort_column=popular&sort_dir=desc&appid=730&norender=1";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    // Прикидаємося звичайним браузером
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        $error = "Помилка з'єднання: " . $curl_err;
    } elseif ($http_code === 429) {
        $error = "Steam тимчасово обмежив запити (Забагато кліків). Почекай 1-2 хвилини і спробуй знову.";
    } else {
        $data = json_decode($response, true);

        if ($data && isset($data['results'])) {
            $addedCount = 0;
            $checkStmt = $pdo->prepare('SELECT id FROM items WHERE name = ? LIMIT 1');
            $insertStmt = $pdo->prepare('INSERT INTO items (name, category, rarity, image, price, is_market_item) VALUES (?, ?, ?, ?, ?, 1)');

            foreach ($data['results'] as $result) {
                $marketName = $result['name'] ?? '';
                
                // Фільтруємо непотріб з ринку (кейси, графіті, наклейки, ключі)
                if (
                    strpos($marketName, 'Case') !== false || strpos($marketName, 'Capsule') !== false ||
                    strpos($marketName, 'Sticker') !== false || strpos($marketName, 'Graffiti') !== false ||
                    strpos($marketName, 'Patch') !== false || strpos($marketName, 'Music Kit') !== false ||
                    strpos($marketName, 'Pin') !== false || strpos($marketName, 'Agent') !== false ||
                    strpos($marketName, 'Key') !== false || strpos($marketName, 'Pass') !== false ||
                    strpos($marketName, 'Package') !== false
                ) {
                    continue;
                }

                // Відрізаємо якість (наприклад " (Field-Tested)") для чистої назви
                $name = trim(preg_replace('/ \([^)]+\)$/', '', $marketName));

                // Steam повертає ціну в центах (2050 = 20.50$). Переводимо в долари, а потім у гривні
                $sellPriceCents = $result['sell_price'] ?? 0;
                if ($sellPriceCents <= 0) continue;
                $priceUsd = $sellPriceCents / 100;
                $priceUah = round($priceUsd * 40, 2); // Приблизний курс

                // Отримуємо офіційну картинку Steam CDN
                $iconUrl = $result['asset_description']['icon_url'] ?? '';
                if (empty($iconUrl)) continue;
                $image = "https://community.cloudflare.steamstatic.com/economy/image/" . $iconUrl;

                // Парсимо тип і рідкість
                $typeStr = $result['asset_description']['type'] ?? '';

                $rarity = 'Mil-Spec';
                if (strpos($typeStr, 'Covert') !== false) $rarity = 'Covert';
                elseif (strpos($typeStr, 'Classified') !== false) $rarity = 'Classified';
                elseif (strpos($typeStr, 'Restricted') !== false) $rarity = 'Restricted';
                elseif (strpos($typeStr, 'Mil-Spec') !== false) $rarity = 'Mil-Spec';
                elseif (strpos($typeStr, 'Industrial') !== false) $rarity = 'Industrial Grade';
                elseif (strpos($typeStr, 'Consumer') !== false) $rarity = 'Consumer Grade';
                elseif (strpos($typeStr, '★') !== false) $rarity = 'Special';

                $category = 'Rifle';
                if (strpos($typeStr, 'Pistol') !== false) $category = 'Pistol';
                elseif (strpos($typeStr, 'Sniper') !== false) $category = 'Sniper';
                elseif (strpos($typeStr, 'SMG') !== false) $category = 'SMG';
                elseif (strpos($typeStr, 'Shotgun') !== false || strpos($typeStr, 'Machinegun') !== false) $category = 'Heavy';
                elseif (strpos($typeStr, 'Knife') !== false || strpos($typeStr, 'Dagger') !== false || strpos($typeStr, 'Karambit') !== false || strpos($typeStr, 'Bayonet') !== false) $category = 'Knife';
                elseif (strpos($typeStr, 'Gloves') !== false || strpos($typeStr, 'Hand Wraps') !== false || strpos($typeStr, 'Bloodhound') !== false) $category = 'Gloves';

                // Додаємо в базу, якщо такого скіна ще немає
                $checkStmt->execute([$name]);
                if (!$checkStmt->fetch()) {
                    $insertStmt->execute([$name, $category, $rarity, $image, $priceUah]);
                    $addedCount++;
                }
            }
            $message = "Імпорт зі Steam завершено! Додано нових реальних предметів: $addedCount.";
        } else {
            $error = "Не вдалося розпізнати дані. Можливо Steam тимчасово недоступний.";
        }
    }
}
?>

<div class="card p24">
    <h1>🔥 Імпорт (Steam Market)</h1>
    <p class="muted">Завантажує найпопулярніші скіни напряму з ринку Steam. 100% реальні ціни та оригінальні фотографії, які завантажуються миттєво.</p>
    
    <?php if ($message): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert" style="background: #5c1822; color: #ffb9c3; border-left: 4px solid #ff4a4a;">
            <strong>Помилка:</strong><br> <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="mt24">
        <form method="post" onsubmit="document.getElementById('import-btn').innerText = 'Зв\'язуємось зі Steam...'; document.getElementById('import-btn').disabled = true;">
            <button type="submit" id="import-btn" class="btn-primary" style="font-size: 18px; padding: 16px 32px; background: linear-gradient(135deg, #1b2838, #2a475e); border: 1px solid #4a90e2; box-shadow: 0 4px 15px rgba(42, 71, 94, 0.4);">
                Завантажити скіни з Торгового Майданчика
            </button>
        </form>
    </div>
    
    <div class="mt24">
        <a href="index.php" class="btn-secondary">Повернутися в адмінку</a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>