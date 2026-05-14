CREATE DATABASE IF NOT EXISTS trade_sim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE user_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    source_type VARCHAR(50) DEFAULT 'seed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE trades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_given DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_received DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE trade_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trade_id INT NOT NULL,
    item_id INT NOT NULL,
    direction ENUM('given','received') NOT NULL,
    FOREIGN KEY (trade_id) REFERENCES trades(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE cases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (username, email, password, balance)
VALUES (
    'demo',
    'demo@example.com',
    '$2y$10$4Z.4Z2oH1jI7x3VNCq5y3.u3o1hE0fB8P7kZQq3vKBgEmf1o1h4M6',
    1500.00
);

INSERT INTO items (name, category, rarity, image, price, is_market_item) VALUES
('AK-47 | Redline', 'Rifle', 'Classified', 'https://via.placeholder.com/260x140?text=AK-47+Redline', 520.00, 1),
('AWP | Asiimov', 'Sniper', 'Covert', 'https://via.placeholder.com/260x140?text=AWP+Asiimov', 780.00, 1),
('M4A1-S | Hyper Beast', 'Rifle', 'Covert', 'https://via.placeholder.com/260x140?text=M4A1-S+Hyper+Beast', 690.00, 1),
('USP-S | Cortex', 'Pistol', 'Classified', 'https://via.placeholder.com/260x140?text=USP-S+Cortex', 260.00, 1),
('Glock-18 | Vogue', 'Pistol', 'Classified', 'https://via.placeholder.com/260x140?text=Glock-18+Vogue', 230.00, 1),
('Karambit | Doppler', 'Knife', 'Special', 'https://via.placeholder.com/260x140?text=Karambit+Doppler', 2400.00, 1),
('Desert Eagle | Blaze', 'Pistol', 'Covert', 'https://via.placeholder.com/260x140?text=Deagle+Blaze', 910.00, 1),
('MP9 | Food Chain', 'SMG', 'Classified', 'https://via.placeholder.com/260x140?text=MP9+Food+Chain', 180.00, 1),
('FAMAS | Mecha Industries', 'Rifle', 'Restricted', 'https://via.placeholder.com/260x140?text=FAMAS+Mecha', 140.00, 1),
('P250 | See Ya Later', 'Pistol', 'Restricted', 'https://via.placeholder.com/260x140?text=P250+See+Ya+Later', 120.00, 1);

INSERT INTO cases (name, price) VALUES
('Starter Case', 120.00),
('Premium Case', 250.00),
('Legend Case', 500.00);

INSERT INTO user_inventory (user_id, item_id, source_type) VALUES
(1, 4, 'seed'),
(1, 5, 'seed'),
(1, 8, 'seed'),
(1, 9, 'seed');