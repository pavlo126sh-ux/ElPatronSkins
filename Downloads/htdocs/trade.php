<?php
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser($pdo);
$userId = (int)$user['id'];
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $giveIds = array_map('intval', $_POST['give_ids'] ?? []);
    $receiveIds = array_map('intval', $_POST['receive_ids'] ?? []);

    if (!$giveIds || !$receiveIds) {
        $error = 'Потрібно вибрати хоча б один предмет з обох сторін.';
    } else {
        $pdo->beginTransaction(); // Починаємо транзакцію на самому початку

        try {
            // BUG-8 FIX: Блокуємо рядок користувача для запобігання Race Condition
            $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
            $stmt->execute([$userId]);
            $freshUser = $stmt->fetch();
            $currentBalance = (float)$freshUser['balance'];

            $placeholdersGive = implode(',', array_fill(0, count($giveIds), '?'));
            $placeholdersReceive = implode(',', array_fill(0, count($receiveIds), '?'));

            // Перевіряємо інвентар
            $stmt = $pdo->prepare("
                SELECT ui.id, i.id AS item_id, i.price
                FROM user_inventory ui
                JOIN items i ON i.id = ui.item_id
                WHERE ui.user_id = ? AND ui.id IN ($placeholdersGive)
            ");
            $stmt->execute(array_merge([$userId], $giveIds));
            $givenInventory = $stmt->fetchAll();

            // Перевіряємо ринок
            $stmt = $pdo->prepare("
                SELECT * FROM items
                WHERE id IN ($placeholdersReceive) AND is_market_item = 1
            ");
            $stmt->execute($receiveIds);
            $receiveItems = $stmt->fetchAll();

            $totalGiven = array_sum(array_column($givenInventory, 'price'));
            $totalReceived = array_sum(array_column($receiveItems, 'price'));
            $balanceDiff = $totalReceived - $totalGiven;

            if (count($givenInventory) !== count($giveIds)) {
                throw new Exception('Деякі предмети для віддачі не знайдені.');
            } elseif (count($receiveItems) !== count($receiveIds)) {
                throw new Exception('Деякі предмети для отримання не знайдені.');
            } elseif ($balanceDiff > $currentBalance) {
                throw new Exception('Недостатньо балансу для доплати.');
            }

            // Виконуємо обмін
            $tradeStmt = $pdo->prepare('INSERT INTO trades (user_id, total_given, total_received) VALUES (?, ?, ?)');
            $tradeStmt->execute([$userId, $totalGiven, $totalReceived]);
            $tradeId = (int)$pdo->lastInsertId();

            $deleteUserItem = $pdo->prepare('DELETE FROM user_inventory WHERE id = ? AND user_id = ?');
            $addUserItem = $pdo->prepare('INSERT INTO user_inventory (user_id, item_id, source_type) VALUES (?, ?, ?)');

            foreach ($givenInventory as $item) {
                $deleteUserItem->execute([(int)$item['id'], $userId]);
            }
            foreach ($receiveItems as $item) {
                $addUserItem->execute([$userId, (int)$item['id'], 'trade']);
            }

            // Оновлюємо баланс
            if ($balanceDiff != 0) {
                $stmt = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
                $stmt->execute([$balanceDiff, $userId]);
            }

            $pdo->commit();
            header('Location: trade.php?success=1');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['success'])) { $message = 'Обмін виконано успішно.'; }

// Пошук та фільтрація
$search = trim($_GET['search'] ?? '');
$rarity = trim($_GET['rarity'] ?? '');
$category = trim($_GET['category'] ?? '');

$stmt = $pdo->prepare('SELECT ui.id AS inv_id, i.* FROM user_inventory ui JOIN items i ON i.id = ui.item_id WHERE ui.user_id = ? ORDER BY ui.id DESC');
$stmt->execute([$userId]);
$userItems = $stmt->fetchAll();

$sql = 'SELECT * FROM items WHERE is_market_item = 1';
$params = [];
if ($search !== '') { $sql .= ' AND name LIKE ?'; $params[] = '%' . $search . '%'; }
if ($rarity !== '') { $sql .= ' AND rarity = ?'; $params[] = $rarity; }
if ($category !== '') { $sql .= ' AND category = ?'; $params[] = $category; }
$sql .= ' ORDER BY price DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$marketItems = $stmt->fetchAll();

$pageTitle = 'Обмін';
include __DIR__ . '/includes/header.php';
?>

<div class="trade-layout">
    <form method="get" class="card filters">
        <h3>Фільтри</h3>
        <input type="text" name="search" placeholder="Пошук..." value="<?= e($search) ?>">
        <select name="rarity">
            <option value="">Уся рідкість</option>
            <?php foreach (['Restricted', 'Classified', 'Covert', 'Special', 'Mil-Spec'] as $r): ?>
                <option value="<?= e($r) ?>" <?= $rarity === $r ? 'selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category">
            <option value="">Усі категорії</option>
            <?php foreach (['Rifle', 'Sniper', 'Pistol', 'Knife', 'SMG'] as $c): ?>
                <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-secondary" type="submit">Застосувати</button>
    </form>

    <form method="post" class="trade-main">
        <?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

        <div class="trade-columns">
            <div class="trade-panel card">
                <div class="panel-title">Ви пропонуєте</div>
                <div class="items-grid">
                    <?php foreach ($userItems as $item): ?>
                        <label class="item-card">
                            <input type="checkbox" name="give_ids[]" value="<?= (int)$item['inv_id'] ?>">
                            <img src="<?= e(str_replace('/trade-sim/', '/', $item['image'])) ?>" alt="<?= e($item['name']) ?>" onerror="this.onerror=null; this.src='/assets/img/no-photo.png';">
                            <div class="item-name"><?= e($item['name']) ?></div>
                            <div class="item-meta <?= e(rarityClass($item['rarity'])) ?>"><?= e($item['rarity']) ?></div>
                            <div class="item-price"><?= number_format((float)$item['price'], 2, '.', ' ') ?> ₴</div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="trade-center">
                <button class="btn-primary big-btn" type="submit">Обміняти</button>
                <div class="balance-inline">Баланс: <?= number_format((float)$user['balance'], 2, '.', ' ') ?> ₴</div>
            </div>

            <div class="trade-panel card">
                <div class="panel-title">Ви отримуєте</div>
                <div class="items-grid">
                    <?php foreach ($marketItems as $item): ?>
                        <label class="item-card">
                            <input type="checkbox" name="receive_ids[]" value="<?= (int)$item['id'] ?>">
                            <img src="<?= e(str_replace('/trade-sim/', '/', $item['image'])) ?>" alt="<?= e($item['name']) ?>" onerror="this.onerror=null; this.src='/assets/img/no-photo.png';">
                            <div class="item-name"><?= e($item['name']) ?></div>
                            <div class="item-meta <?= e(rarityClass($item['rarity'])) ?>"><?= e($item['rarity']) ?></div>
                            <div class="item-price"><?= number_format((float)$item['price'], 2, '.', ' ') ?> ₴</div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>