<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');

$user = currentUser($pdo);
if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Не авторизовано']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Невірний метод']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$inventoryId = (int)($input['inventory_id'] ?? 0);
$targetItemId = (int)($input['target_item_id'] ?? 0);
$extraBalance = (float)($input['extra_balance'] ?? 0);

if ($inventoryId <= 0 || $targetItemId <= 0 || $extraBalance < 0) {
    echo json_encode(['success' => false, 'error' => 'Некоректні дані']);
    exit;
}

if ((float)$user['balance'] < $extraBalance) {
    echo json_encode(['success' => false, 'error' => 'Недостатньо коштів на балансі']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Отримуємо предмет користувача з інвентарю
    $stmt = $pdo->prepare('
        SELECT ui.id AS inv_id, i.id AS item_id, i.price, i.name 
        FROM user_inventory ui 
        JOIN items i ON ui.item_id = i.id 
        WHERE ui.id = ? AND ui.user_id = ? FOR UPDATE
    ');
    $stmt->execute([$inventoryId, (int)$user['id']]);
    $userItem = $stmt->fetch();

    if (!$userItem) {
        throw new Exception('Предмет не знайдено у вашому інвентарі');
    }

    // 2. Отримуємо цільовий предмет
    $stmt = $pdo->prepare('SELECT id, price, name, image FROM items WHERE id = ? AND is_market_item = 1');
    $stmt->execute([$targetItemId]);
    $targetItem = $stmt->fetch();

    if (!$targetItem || (float)$targetItem['price'] <= 0) {
        throw new Exception('Цільовий предмет не знайдено');
    }

    // 3. Розрахунок шансу
    $invest = (float)$userItem['price'] + $extraBalance;
    $targetPrice = (float)$targetItem['price'];
    
    $chance = ($invest / $targetPrice) * 100;
    if ($chance > 95) $chance = 95;
    if ($chance < 1) $chance = 1;

    // 4. Робимо кидок
    $rand = mt_rand(1, 10000) / 100;
    $isWin = $rand <= $chance;

    // 5. Забираємо предмет, який ставили, та доплату
    $stmt = $pdo->prepare('DELETE FROM user_inventory WHERE id = ?');
    $stmt->execute([$inventoryId]);

    if ($extraBalance > 0) {
        $stmt = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
        $stmt->execute([$extraBalance, (int)$user['id']]);
    }

    $newItemData = null;

    // 6. Якщо виграв - видаємо новий предмет
    if ($isWin) {
        $stmt = $pdo->prepare('INSERT INTO user_inventory (user_id, item_id, source_type) VALUES (?, ?, ?)');
        $stmt->execute([(int)$user['id'], $targetItem['id'], 'upgrade']);
        $newInvId = $pdo->lastInsertId();
        
        $newItemData = [
            'id' => $newInvId,
            'item_id' => $targetItem['id'],
            'name' => $targetItem['name'],
            'price' => $targetItem['price'],
            'image' => $targetItem['image']
        ];
    }

    // Отримуємо актуальний баланс
    $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->execute([(int)$user['id']]);
    $newBalance = $stmt->fetchColumn();

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'win' => $isWin,
        'chance' => round($chance, 2),
        'roll' => $rand,
        'newBalance' => (float)$newBalance,
        'newItem' => $newItemData
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}