document.addEventListener('DOMContentLoaded', () => {
    const data = window.upgradeData || { balance: 0, inventory: [], market: [] };

    let userBalance = Number(data.balance || 0);
    let inventory = Array.isArray(data.inventory) ? data.inventory : [];
    let marketItems = Array.isArray(data.market) ? data.market : [];

    let currentItem = inventory.length ? { ...inventory[0] } : null;
    let targetItem = marketItems.length ? { ...marketItems[Math.floor(marketItems.length/2)] } : null;
    let extraBalance = 0;
    let isRolling = false;
    let currentRotation = 0; 

    const chanceProgress = document.getElementById('chance-progress');
    const chanceValue = document.getElementById('chance-value');
    const chanceLabel = document.getElementById('chance-label');
    const resultBox = document.getElementById('result-box');
    const upgradeBtn = document.getElementById('upgrade-btn');
    const pointerContainer = document.getElementById('pointer-container');

    const currentItemImage = document.getElementById('current-item-image');
    const currentItemName = document.getElementById('current-item-name');
    const currentItemPrice = document.getElementById('current-item-price');

    const targetItemImage = document.getElementById('target-item-image');
    const targetItemName = document.getElementById('target-item-name');
    const targetItemPrice = document.getElementById('target-item-price');

    const balanceSlider = document.getElementById('extra-balance');
    const extraBalanceValue = document.getElementById('extra-balance-value');
    const headerBalanceEl = document.getElementById('header-balance-value');
    const inventoryGrid = document.getElementById('inventory-grid');
    const multiplierButtons = document.querySelectorAll('.target-multiplier');

    const CIRCUMFERENCE = 640.88;

    // --- СТВОРЮЄМО ЗВУКИ ПРЯМО В JS ---
    const spinSound = new Audio('assets/audio/upgrade-spin.mp3');
    const winSound = new Audio('assets/audio/upgrade-win.mp3');
    const loseSound = new Audio('assets/audio/upgrade-lose.mp3');

    // Налаштовуємо гучність (за бажанням можна змінити від 0.0 до 1.0)
    spinSound.volume = 0.8;
    winSound.volume = 1.0;
    loseSound.volume = 1.0;

    function formatPrice(value) {
        return Number(value).toLocaleString('uk-UA', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₴';
    }

    function setBalanceText() {
        if (headerBalanceEl) headerBalanceEl.textContent = formatPrice(userBalance);
    }

    function renderCurrentItem() {
        if (!currentItem) {
            currentItemImage.src = '';
            currentItemName.textContent = 'Виберіть предмет';
            currentItemPrice.textContent = '0.00 ₴';
            return;
        }
        currentItemImage.src = currentItem.image;
        currentItemName.textContent = currentItem.name;
        currentItemPrice.textContent = formatPrice(currentItem.price);
    }

    function renderTargetItem() {
        if (!targetItem) return;
        targetItemImage.src = targetItem.image;
        targetItemName.textContent = targetItem.name;
        targetItemPrice.textContent = formatPrice(targetItem.price);
    }

    function getUpgradeChance() {
        if (!currentItem || !targetItem) return 0;
        const invest = Number(currentItem.price) + Number(extraBalance);
        const target = Number(targetItem.price);
        if (target <= 0) return 0;
        let chance = (invest / target) * 100;
        if (chance > 95) chance = 95;
        if (chance < 1) chance = 1;
        return Number(chance.toFixed(2));
    }

    function updateChanceDisplay() {
        const chance = getUpgradeChance();
        const dashOffset = CIRCUMFERENCE - (CIRCUMFERENCE * chance / 100);
        chanceValue.textContent = `${chance.toFixed(2)}%`;
        
        let label = 'низький шанс';
        if (chance >= 75) label = 'дуже високий шанс';
        else if (chance >= 50) label = 'середній шанс';
        else if (chance >= 30) label = 'непоганий шанс';
        chanceLabel.textContent = label;

        chanceProgress.style.transition = 'stroke-dashoffset 0.4s ease';
        chanceProgress.style.strokeDashoffset = dashOffset;
    }

    function updateSliderMax() {
        if (!balanceSlider) return;
        const maxAvailable = Math.max(0, Math.floor(userBalance));
        balanceSlider.max = maxAvailable;
        if (extraBalance > maxAvailable) {
            extraBalance = maxAvailable;
            balanceSlider.value = maxAvailable;
        }
        if (extraBalanceValue) extraBalanceValue.textContent = formatPrice(extraBalance);
    }

    function selectCurrentItemById(invId) {
        const item = inventory.find(x => Number(x.id) === Number(invId));
        if (!item) return;
        currentItem = { ...item };
        renderCurrentItem();
        
        document.querySelectorAll('.inventory-item').forEach(el => {
            el.classList.toggle('selected', Number(el.dataset.id) === Number(invId));
        });
        
        updateChanceDisplay();
        resultBox.innerHTML = '<span style="color:#a099b0">Предмет вибрано. Вибери ціль.</span>';
    }

    function setTargetByMultiplier(multiplier) {
        if (!currentItem) return;
        const desiredPrice = Number(currentItem.price) * multiplier;
        let best = marketItems.reduce((prev, curr) => {
            return (Math.abs(curr.price - desiredPrice) < Math.abs(prev.price - desiredPrice) ? curr : prev);
        });
        if (best) {
            targetItem = { ...best };
            renderTargetItem();
            updateChanceDisplay();
        }
    }

    function setTargetByPercent(percent) {
        if (!currentItem) return;
        const invest = Number(currentItem.price) + Number(extraBalance);
        const desiredTargetPrice = invest / (percent / 100);
        let best = marketItems.reduce((prev, curr) => {
            return (Math.abs(curr.price - desiredTargetPrice) < Math.abs(prev.price - desiredTargetPrice) ? curr : prev);
        });
        if (best) {
            targetItem = { ...best };
            renderTargetItem();
            updateChanceDisplay();
        }
    }

    function updateInventoryDOM() {
        inventoryGrid.innerHTML = '';
        if (inventory.length === 0) {
            inventoryGrid.innerHTML = '<p style="padding: 10px; color:#a099b0; text-align: center;">Інвентар порожній. Відкрийте кейси!</p>';
            return;
        }
        inventory.forEach(item => {
            const div = document.createElement('div');
            div.className = 'inventory-item';
            div.dataset.id = item.id;
            div.innerHTML = `
                <div class="inventory-price-top" style="color: #4ade80; font-weight: bold; font-size: 12px;">${formatPrice(item.price)}</div>
                <div class="inventory-thumb" style="height: 60px;">
                    <img src="${item.image}" alt="${item.name}" style="max-height: 100%;" onerror="this.onerror=null; this.src='https://placehold.co/80x60/2a2140/8ea8d8?text=Item';">
                </div>
                <div class="inventory-name" style="color: #c9c1ea; font-size: 11px;">${item.name}</div>
            `;
            inventoryGrid.appendChild(div);
        });
    }

    async function performUpgrade() {
        if (isRolling || !currentItem || !targetItem) return;

        isRolling = true;
        upgradeBtn.disabled = true;
        upgradeBtn.textContent = 'ПРОКАЧКА...';
        resultBox.innerHTML = '<span style="color:#ffb22c">Крутимо рулетку...</span>';

        // --- ВМИКАЄМО ЗВУК РУЛЕТКИ ПРИ КЛІКУ ---
        console.log("Плеєр: Запуск звуку рулетки...");
        spinSound.currentTime = 0;
        spinSound.play().catch(e => console.error("Помилка звуку рулетки:", e));

        try {
            const response = await fetch('api_wheel.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    inventory_id: currentItem.id,
                    target_item_id: targetItem.id || targetItem.item_id,
                    extra_balance: extraBalance
                })
            });

            const res = await response.json();

            if (!res.success) {
                spinSound.pause(); // зупиняємо звук при помилці
                resultBox.innerHTML = `<span style="color:red">Помилка: ${res.error}</span>`;
                isRolling = false;
                upgradeBtn.disabled = false;
                upgradeBtn.textContent = 'ПРОКАЧАТИ';
                return;
            }

            const finalChance = getUpgradeChance();
            const winAngleSize = (finalChance / 100) * 360; 
            
            let targetAngle = 0;
            if (res.win) {
                const min = 3; 
                const max = Math.max(3, winAngleSize - 3);
                targetAngle = min + Math.random() * (max - min);
            } else {
                const min = winAngleSize + 3;
                const max = 357;
                targetAngle = min + Math.random() * (max - min);
            }

            const baseSpins = 5 * 360;
            const currentRem = currentRotation % 360;
            const extraRotation = baseSpins + targetAngle - currentRem;
            currentRotation += extraRotation;

            pointerContainer.style.transform = `rotate(${currentRotation}deg)`;

            userBalance = res.newBalance !== undefined ? res.newBalance : userBalance;
            inventory = inventory.filter(i => Number(i.id) !== Number(currentItem.id));

            // ФІНІШ РУЛЕТКИ ЧЕРЕЗ 3.6 СЕКУНД
            setTimeout(() => {
                setBalanceText();
                
                // --- ЗУПИНЯЄМО РУЛЕТКУ І ВМИКАЄМО РЕЗУЛЬТАТ ---
                spinSound.pause();

                if (res.win) {
                    console.log("Плеєр: Звук ПЕРЕМОГИ!");
                    winSound.currentTime = 0;
                    winSound.play().catch(e => console.error("Помилка звуку перемоги:", e));
                    
                    resultBox.innerHTML = `✅ Успіх! Ти отримав <strong>${targetItem.name}</strong>.`;
                    
                    let newItem = res.newItem || { ...targetItem, id: Date.now() };
                    if (!newItem.id && newItem.inv_id) newItem.id = newItem.inv_id; 

                    inventory.unshift(newItem);
                    currentItem = { ...newItem }; 
                } else {
                    console.log("Плеєр: Звук ПРОГРАШУ!");
                    loseSound.currentTime = 0;
                    loseSound.play().catch(e => console.error("Помилка звуку програшу:", e));
                    
                    resultBox.innerHTML = `❌ Не вийшло. Предмет <strong>${currentItem.name}</strong> згорів.`;
                    currentItem = inventory.length ? { ...inventory[0] } : null;
                }

                extraBalance = 0;
                if (balanceSlider) balanceSlider.value = 0;
                
                updateInventoryDOM();
                renderCurrentItem();
                updateSliderMax();
                updateChanceDisplay();

                if (currentItem) {
                    selectCurrentItemById(currentItem.id);
                } else {
                    document.querySelectorAll('.inventory-item').forEach(el => el.classList.remove('selected'));
                }

                upgradeBtn.disabled = false;
                upgradeBtn.textContent = 'ПРОКАЧАТИ';
                isRolling = false;
            }, 3600); 

        } catch (err) {
            spinSound.pause();
            resultBox.textContent = 'Помилка з\'єднання з сервером.';
            isRolling = false;
            upgradeBtn.disabled = false;
            upgradeBtn.textContent = 'ПРОКАЧАТИ';
        }
    }

    if (inventoryGrid) {
        inventoryGrid.addEventListener('click', (e) => {
            const itemCard = e.target.closest('.inventory-item');
            if (!itemCard || isRolling) return;
            selectCurrentItemById(itemCard.dataset.id);
        });
    }

    if (balanceSlider) {
        balanceSlider.addEventListener('input', function () {
            if (isRolling) return; 
            extraBalance = Number(this.value);
            if (extraBalanceValue) extraBalanceValue.textContent = formatPrice(extraBalance);
            updateChanceDisplay();
        });
    }

    multiplierButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            if (isRolling) return;
            multiplierButtons.forEach(x => x.classList.remove('active'));
            btn.classList.add('active');
            if (btn.dataset.multiplier) setTargetByMultiplier(Number(btn.dataset.multiplier));
            else if (btn.dataset.percent) setTargetByPercent(Number(btn.dataset.percent));
        });
    });

    if (upgradeBtn) {
        upgradeBtn.addEventListener('click', performUpgrade);
    }

    setBalanceText();
    updateSliderMax();
    if(currentItem) selectCurrentItemById(currentItem.id);
    renderTargetItem();
    updateChanceDisplay();
});