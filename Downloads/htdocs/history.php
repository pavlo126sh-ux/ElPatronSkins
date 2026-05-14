<?php
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$user = currentUser($pdo);
$historyList = [];

// 1. Отримуємо ОБМІНИ
try {
    $stmt = $pdo->prepare('SELECT id, total_given, total_received, created_at FROM trades WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([(int)$user['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $historyList[] = [
            'type' => 'trade',
            'type_name' => 'Обмін',
            'id' => $row['id'],
            'spent' => (float)$row['total_given'],
            'received' => (float)$row['total_received'],
            'date' => $row['created_at']
        ];
    }
} catch (Exception $e) {}

try {
    $stmt = $pdo->prepare('SELECT id, case_price, item_price, created_at FROM case_history WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([(int)$user['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $historyList[] = [
            'type' => 'case',
            'type_name' => 'Кейс',
            'id' => $row['id'],
            'spent' => (float)$row['case_price'],
            'received' => (float)$row['item_price'],
            'date' => $row['created_at']
        ];
    }
} catch (Exception $e) {}

// 3. Отримуємо АПГРЕЙДИ / КОЛЕСО
try {
    $stmt = $pdo->prepare('SELECT id, bet_amount, win_amount, created_at FROM wheel_history WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([(int)$user['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $historyList[] = [
            'type' => 'wheel',
            'type_name' => 'Колесо',
            'id' => $row['id'],
            'spent' => (float)$row['bet_amount'],
            'received' => (float)$row['win_amount'],
            'date' => $row['created_at']
        ];
    }
} catch (Exception $e) {}

// Сортуємо всю історію за датою (від найновіших до найстаріших)
usort($historyList, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

$pageTitle = 'Історія операцій';
include __DIR__ . '/includes/header.php';
?>

<style>
.history-page {
    padding: 20px 0;
}

.page-title {
    text-align: center;
    font-weight: 900;
    margin-bottom: 30px;
    font-size: 32px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #fff;
}

.history-card {
    background: #14101d;
    border-radius: 16px;
    border: 1px solid rgba(123, 92, 255, 0.15);
    padding: 24px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    overflow-x: auto;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

.history-table th {
    text-transform: uppercase;
    color: #a099b0;
    font-size: 13px;
    letter-spacing: 1px;
    padding: 16px;
    border-bottom: 2px solid rgba(123, 92, 255, 0.2);
    text-align: left;
}

.history-table td {
    padding: 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    color: #fff;
    font-size: 15px;
    vertical-align: middle;
    transition: background 0.2s;
}

.history-table tr:hover td {
    background: rgba(123, 92, 255, 0.05);
}

.type-badge {
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: inline-block;
}

.type-trade { background: rgba(123, 92, 255, 0.1); color: #7b5cff; border: 1px solid rgba(123, 92, 255, 0.3); }
.type-case  { background: rgba(255, 170, 0, 0.1); color: #ffaa00; border: 1px solid rgba(255, 170, 0, 0.3); }
.type-wheel { background: rgba(74, 222, 128, 0.1); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.3); }

.price-spent { color: #ff4b4b; font-weight: bold; }
.price-received { color: #4ade80; font-weight: bold; }
.date-text { color: #a099b0; font-size: 13px; }
.empty-state { text-align: center; color: #a099b0; padding: 40px; font-size: 16px; }
</style>

<div class="history-page">
    <h1 class="page-title">Історія операцій</h1>
    
    <div class="history-card">
        <?php if (empty($historyList)): ?>
            <div class="empty-state">
                <div style="font-size: 40px; margin-bottom: 10px;">📭</div>
                Тут поки що порожньо. Зроби свій перший обмін або відкрий кейс!
            </div>
        <?php else: ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Тип</th>
                        <th>ID</th>
                        <th>Витрачено</th>
                        <th>Отримано</th>
                        <th>Дата</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historyList as $item): ?>
                        <tr>
                            <td>
                                <span class="type-badge type-<?= e($item['type']) ?>">
                                    <?= e($item['type_name']) ?>
                                </span>
                            </td>
                            <td style="color: #a099b0;">#<?= (int)$item['id'] ?></td>
                            <td class="price-spent">-<?= number_format($item['spent'], 2, '.', ' ') ?> ₴</td>
                            <td class="price-received">+<?= number_format($item['received'], 2, '.', ' ') ?> ₴</td>
                            <td class="date-text"><?= date('d.m.Y в H:i', strtotime($item['date'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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