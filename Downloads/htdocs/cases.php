<?php
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser($pdo);
$message = null;
$error = null;
$droppedItem = null;
$dummyItems = []; 

$stmt = $pdo->query('SELECT * FROM cases ORDER BY price ASC');
$cases = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $caseId = (int)($_POST['case_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM cases WHERE id = ? LIMIT 1');
    $stmt->execute([$caseId]);
    $case = $stmt->fetch();

    if (!$case) {
        $error = 'Кейс не знайдено.';
    } elseif ((float)$user['balance'] < (float)$case['price']) {
        $error = 'Недостатньо коштів для відкриття кейса.';
    } else {
        $pool = $pdo->query('SELECT * FROM items ORDER BY RAND() LIMIT 1')->fetch();

        if ($pool) {
            $pdo->beginTransaction();

            try {
                $stmt = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
                $stmt->execute([(float)$case['price'], (int)$user['id']]);

                $stmt = $pdo->prepare('INSERT INTO user_inventory (user_id, item_id, source_type) VALUES (?, ?, ?)');
                $stmt->execute([(int)$user['id'], (int)$pool['id'], 'case']);

                $pdo->commit();

                $droppedItem = $pool;
                $user = currentUser($pdo); 
                
                $stmt = $pdo->query('SELECT image, rarity FROM items ORDER BY RAND() LIMIT 60');
                $dummyItems = $stmt->fetchAll();
                
                if (count($dummyItems) > 45) {
                    $dummyItems[45] = $droppedItem;
                }
                
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Помилка відкриття кейса: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Кейси';
include __DIR__ . '/includes/header.php';
?>

<style>
/* --- СТИЛІ РУЛЕТКИ --- */
.roulette-wrapper {
    position: relative;
    width: 100%;
    max-width: 900px;
    margin: 30px auto;
    background: #1b1626;
    border-radius: 12px;
    padding: 15px 0;
    border: 1px solid rgba(123, 92, 255, 0.3);
    box-shadow: inset 0 0 30px rgba(0, 0, 0, 0.8), 0 10px 20px rgba(0,0,0,0.3);
    overflow: hidden;
}

.roulette-line {
    position: absolute;
    top: 0;
    left: 50%;
    width: 4px;
    height: 100%;
    background: #ffbb00;
    transform: translateX(-50%);
    z-index: 10;
    box-shadow: 0 0 15px #ffbb00, 0 0 5px #fff;
    border-radius: 2px;
}

.roulette-window {
    position: relative;
    width: 100%;
    height: 140px;
    overflow: hidden;
}

/* ІДЕАЛЬНА ФІЗИКА CS:GO: Час 5.5s і спеціальний cubic-bezier */
/* Довга крутка на 8 секунд з ідеальним гальмуванням */
.roulette-tape {
    display: flex;
    width: max-content;
    height: 100%;
    /* 8s - це час. Крива cubic-bezier налаштована на довге докочування */
    transition: transform 8s cubic-bezier(0.08, 0.9, 0.05, 1); 
    transform: translateX(0);
}

.roulette-item {
    width: 140px;
    height: 140px;
    flex-shrink: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 5px;
    background: rgba(255, 255, 255, 0.02);
    border-radius: 8px;
    border-bottom: 4px solid #5b5b5b; 
}

.roulette-item img {
    max-width: 85%;
    max-height: 85%;
    object-fit: contain;
}

.border-Special { border-color: #eb4b4b; background: radial-gradient(circle, rgba(235,75,75,0.1) 0%, rgba(0,0,0,0) 70%); }
.border-Covert { border-color: #eb4b4b; background: radial-gradient(circle, rgba(235,75,75,0.1) 0%, rgba(0,0,0,0) 70%); }
.border-Classified { border-color: #d32ce6; background: radial-gradient(circle, rgba(211,44,230,0.1) 0%, rgba(0,0,0,0) 70%); }
.border-Restricted { border-color: #8847ff; background: radial-gradient(circle, rgba(136,71,255,0.1) 0%, rgba(0,0,0,0) 70%); }
.border-Mil-Spec { border-color: #4b69ff; background: radial-gradient(circle, rgba(75,105,255,0.1) 0%, rgba(0,0,0,0) 70%); }
.border-Industrial-Grade { border-color: #5e98d9; }
.border-Consumer-Grade { border-color: #b0c3d9; }

.winner-info {
    opacity: 0;
    transform: scale(0.9);
    transition: all 0.5s ease;
    text-align: center;
    margin-top: 20px;
    height: 0;
    overflow: hidden;
}

.winner-info.show {
    opacity: 1;
    transform: scale(1);
    height: auto;
    padding-bottom: 20px;
}
</style>

<div class="card p24">
    <h1>Кейси</h1>
    <p class="muted">Демо-режим: тільки внутрішня валюта і локальний інвентар.</p>
    <div class="balance-inline mb16">Баланс: <?= number_format((float)$user['balance'], 2, '.', ' ') ?> ₴</div>

    <?php if ($error): ?>
        <div class="alert" style="background: #5c1822; color: #ffb9c3; border-left: 4px solid #ff4a4a;"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($droppedItem): ?>
        <div class="card mt24 mb24" id="roulette-container" style="text-align: center; padding-top: 24px; border: 1px solid rgba(123, 92, 255, 0.4); box-shadow: 0 0 20px rgba(123, 92, 255, 0.1);">
            <h2 id="roulette-title">Відкриття кейса...</h2>
            
            <div class="roulette-wrapper" id="roulette-wrapper">
                <div class="roulette-line"></div>
                <div class="roulette-window">
                    <div class="roulette-tape" id="roulette-tape">
                        <?php foreach ($dummyItems as $item): ?>
                            <?php $rarityClass = 'border-' . str_replace(' ', '-', $item['rarity'] ?? ''); ?>
                            <div class="roulette-item <?= e($rarityClass) ?>">
                                <img src="<?= e($item['image']) ?>" alt="Скін" onerror="this.onerror=null; this.src='https://placehold.co/120x100/2a2140/8ea8d8?text=No+Photo';">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="winner-info" id="winner-info">
                <h3 style="color: #4ade80; margin-bottom: 15px;">Кейс відкрито успішно!</h3>
                <div class="item-name big" style="font-size: 28px;"><?= e($droppedItem['name']) ?></div>
                <div class="item-meta <?= e(rarityClass($droppedItem['rarity'])) ?>" style="font-size: 18px; margin: 10px 0;"><?= e($droppedItem['rarity']) ?></div>
                <div class="item-price" style="font-size: 24px; color: #ffbb00;"><?= number_format((float)$droppedItem['price'], 2, '.', ' ') ?> ₴</div>
                
                <a href="profile.php" class="btn-secondary" style="margin-top: 20px; display: inline-block;">Перейти в інвентар</a>
            </div>
        </div>

        <audio id="case-scroll-sound" src="assets/audio/scroll.mp3" preload="auto"></audio>
        <audio id="case-reveal-sound" src="assets/audio/reveal.mp3" preload="auto"></audio>

        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('roulette-container');
            const tape = document.getElementById('roulette-tape');
            const wrapper = document.getElementById('roulette-wrapper');
            const winnerInfo = document.getElementById('winner-info');
            const title = document.getElementById('roulette-title');
            
            const scrollSound = document.getElementById('case-scroll-sound'); 
            const revealSound = document.getElementById('case-reveal-sound'); 
            
            if (container && tape && wrapper) {
                setTimeout(() => {
                    container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);

                const itemWidth = 150; 
                const winnerIndex = 45; 
                const randomOffset = Math.floor(Math.random() * 80) - 40; 
                
                const stopPosition = (wrapper.offsetWidth / 2) - (winnerIndex * itemWidth) - (itemWidth / 2) + randomOffset;
                
                // СТАРТ АНІМАЦІЇ
                setTimeout(() => {
                    tape.style.transform = `translateX(${stopPosition}px)`;
                    
                    if (scrollSound) {
                        scrollSound.currentTime = 0;
                        scrollSound.play().catch(err => console.log(err));
                    }
                }, 150);
                
                setTimeout(() => {
                    if (title) title.style.display = 'none';
                    winnerInfo.classList.add('show');
                    
                    // Вимикаємо звук тікання
                    if (scrollSound) {
                        scrollSound.pause(); 
                    }
                    
                    // 2. ВМИКАЄМО ПЕРЕМОЖНИЙ ЗВУК!
                    if (revealSound) {
                        revealSound.currentTime = 0;
                        revealSound.play().catch(err => console.log("Помилка звуку:", err));
                    }
                    
                }, 8100); 
            }
        });
        </script>
    <?php endif; ?>

    <div class="grid-3">
        <?php foreach ($cases as $case): ?>
            <form method="post" class="card feature-card p24" style="text-align: center; display: flex; flex-direction: column; justify-content: space-between;">
                
                <div style="height: 180px; display: flex; justify-content: center; align-items: center; margin-bottom: 20px;">
                    <?php 
                    $caseImage = 'assets/img/case11.webp'; 
                    if ($case['name'] === 'Premium Case') {
                        $caseImage = 'assets/img/case111.webp'; 
                    }
                    ?>
                    <img src="<?= e($caseImage) ?>" alt="<?= e($case['name']) ?>" 
                         style="max-height: 100%; max-width: 100%; object-fit: contain; filter: drop-shadow(0 10px 15px rgba(0,0,0,0.5)); transition: transform 0.3s ease;" 
                         onmouseover="this.style.transform='scale(1.1)'" 
                         onmouseout="this.style.transform='scale(1)'">
                </div>

                <h3><?= e($case['name']) ?></h3>
                <p>Ціна відкриття: <span style="color: #4ade80; font-weight: bold;"><?= number_format((float)$case['price'], 2, '.', ' ') ?> ₴</span></p>
                
                <input type="hidden" name="case_id" value="<?= (int)$case['id'] ?>">
                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 10px; background: linear-gradient(135deg, #7b5cff, #5b3fe5);">Відкрити</button>
            </form>
        <?php endforeach; ?>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>