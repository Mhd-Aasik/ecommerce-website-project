-- ============================================================
--  SmartTech Store — Database Schema & Seed Data
--  ICT2152 E-Commerce Implementation, University of Ruhuna
--  Import: phpMyAdmin → Import → select database.sql
--  Or run: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS electronics_shop
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE electronics_shop;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS product_review_votes;
DROP TABLE IF EXISTS product_qna;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS return_requests;
DROP TABLE IF EXISTS wishlist_items;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ── USERS ──────────────────────────────────────────────────────────────────
CREATE TABLE users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120)  NOT NULL,
    email      VARCHAR(160)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    phone      VARCHAR(30),
    role       ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── CATEGORIES ─────────────────────────────────────────────────────────────
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PRODUCTS ───────────────────────────────────────────────────────────────
CREATE TABLE products (
    product_id  INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name        VARCHAR(180) NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    stock       INT NOT NULL DEFAULT 0,
    image       VARCHAR(255),
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PRODUCT IMAGES (multiple images per product) ───────────────────────────
CREATE TABLE product_images (
    image_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── CART ITEMS ─────────────────────────────────────────────────────────────
CREATE TABLE cart_items (
    cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    product_id   INT NOT NULL,
    quantity     INT NOT NULL DEFAULT 1,
    UNIQUE KEY unique_cart_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ORDERS ─────────────────────────────────────────────────────────────────
CREATE TABLE orders (
    order_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    total_price      DECIMAL(10,2) NOT NULL,
    order_status     ENUM('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
    payment_method   ENUM('COD','Card') NOT NULL,
    delivery_address TEXT,
    coupon_code      VARCHAR(40),
    discount_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    courier_name     VARCHAR(120),
    tracking_number  VARCHAR(120),
    estimated_delivery_from DATE,
    estimated_delivery_to   DATE,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ORDER ITEMS ────────────────────────────────────────────────────────────
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    product_id    INT NOT NULL,
    quantity      INT NOT NULL,
    price         DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(order_id)     ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PAYMENTS ───────────────────────────────────────────────────────────────
CREATE TABLE payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    method          ENUM('COD','Card') NOT NULL,
    status          ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
    transaction_ref VARCHAR(80),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- COUPONS / PROMO CODES
CREATE TABLE coupons (
    coupon_id      INT AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(40) NOT NULL UNIQUE,
    description    VARCHAR(255),
    discount_type  ENUM('percentage','fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_order      DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_discount   DECIMAL(10,2) DEFAULT NULL,
    usage_limit    INT DEFAULT NULL,
    used_count     INT NOT NULL DEFAULT 0,
    starts_at      DATETIME DEFAULT NULL,
    expires_at     DATETIME DEFAULT NULL,
    status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PASSWORD RESETS ────────────────────────────────────────────────────────
CREATE TABLE password_resets (
    reset_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    token      VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- RETURN REQUESTS
CREATE TABLE return_requests (
    return_id   INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT NOT NULL,
    user_id     INT NOT NULL,
    reason      VARCHAR(120) NOT NULL,
    message     TEXT,
    proof_image VARCHAR(255),
    status      ENUM('requested','approved','rejected','refunded') NOT NULL DEFAULT 'requested',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── WISHLIST ───────────────────────────────────────────────────────────────
CREATE TABLE wishlist_items (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================================
--  SEED DATA
--  All user passwords = "password"
-- ============================================================

INSERT INTO users (name, email, password, phone, role) VALUES
('SmartTech Admin',  'admin@smarttech.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0771002000', 'admin'),
('Demo Customer',    'customer@smarttech.lk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0773004000', 'customer'),
('Kasun Perera',     'kasun@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0779001122', 'customer'),
('Nimal Fernando',   'nimal@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0712003344', 'customer'),
('Amaya Silva',      'amaya@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0754005566', 'customer');

INSERT INTO categories (name, description) VALUES
('Smartphones',         'Latest Android and iOS smartphones.'),
('Laptops',             'Student, office, creator, and gaming laptops.'),
('Gaming Accessories',  'Keyboards, mice, headsets, and controllers.'),
('Smart Devices',       'Smart home, wearables, and IoT gadgets.'),
('Electronics Gadgets', 'Chargers, earbuds, hubs, and accessories.');

INSERT INTO coupons (code, description, discount_type, discount_value, min_order, max_discount, usage_limit, status) VALUES
('WELCOME10', '10% welcome discount for demo checkout', 'percentage', 10.00, 0.00, 10000.00, 100, 'active'),
('TECH5000', 'Rs. 5,000 off high-value electronics orders', 'fixed', 5000.00, 100000.00, NULL, 50, 'active'),
('VIP15', 'Premium 15% campaign coupon', 'percentage', 15.00, 200000.00, 25000.00, 25, 'active');

INSERT INTO products (category_id, name, description, price, stock, image, status) VALUES
(1, 'Galaxy Nova X5 Smartphone',       '6.7" AMOLED 120Hz, Snapdragon 8 Gen 2, 256GB, 108MP triple camera, 5G, 5000mAh fast charge.',  189000.00, 18, 'assets/images/product-placeholder.svg', 'active'),
(1, 'PixelEdge Pro 12',               'AI flagship 50MP sensor, 6.4" OLED, 8GB RAM, 256GB, 5 years OS updates guaranteed.',            214500.00, 12, 'assets/images/product-placeholder.svg', 'active'),
(1, 'NovaBudget M4 Pro',              '6.5" IPS, 64MP camera, 6GB RAM, 128GB expandable, 5000mAh — perfect for students.',              58900.00, 25, 'assets/images/product-placeholder.svg', 'active'),
(1, 'OnePlus Warp 11T',               '150W fast charge, 6.7" AMOLED 144Hz, Dimensity 9200+, Hasselblad triple camera.',              265000.00,  8, 'assets/images/product-placeholder.svg', 'active'),
(2, 'AeroBook 14 Student Laptop',     'Intel i5, 16GB LPDDR5, 512GB NVMe, 14" IPS FHD, 1.38kg, 12-hour battery.',                    245000.00, 10, 'assets/images/product-placeholder.svg', 'active'),
(2, 'Titan Gaming Laptop RTX 4070',   'Intel i9, RTX 4070 8GB, 32GB DDR5, 1TB NVMe, 15.6" 165Hz QHD, RGB keyboard.',                 495000.00,  6, 'assets/images/product-placeholder.svg', 'active'),
(2, 'CreatorPad 16 M3',               'Apple M3, 18GB unified memory, 512GB SSD, ProMotion XDR P3 display.',                           589000.00,  5, 'assets/images/product-placeholder.svg', 'active'),
(2, 'OfficeSlim 15 i7',               'Intel i7, 16GB RAM, 512GB SSD, 15.6" FHD, fingerprint, Wi-Fi 6E, backlit keys.',               189500.00, 14, 'assets/images/product-placeholder.svg', 'active'),
(3, 'StrikePro Mechanical Keyboard',  'TKL RGB mechanical blue-switch keyboard, aluminium frame, programmable media keys.',              18500.00, 30, 'assets/images/product-placeholder.svg', 'active'),
(3, 'Pulse Pro Wireless Gaming Mouse','2.4GHz wireless, 26000 DPI, 5 buttons, 70hr battery, ambidextrous.',                            12900.00, 35, 'assets/images/product-placeholder.svg', 'active'),
(3, 'Arena 7.1 Surround Headset',     '7.1 surround, 50mm drivers, retractable noise-cancelling mic, memory foam cups.',               22900.00, 20, 'assets/images/product-placeholder.svg', 'active'),
(3, 'ProController X Elite',          'Wireless multiplatform controller, hair-trigger locks, remappable paddles, 12hr battery.',       16800.00, 22, 'assets/images/product-placeholder.svg', 'active'),
(4, 'HomeHub Smart Speaker',          '360° audio, 7-mic far-field array, smart home control, multi-room streaming.',                   29900.00, 16, 'assets/images/product-placeholder.svg', 'active'),
(4, 'FitTrack Ultra Smart Watch',     'AMOLED always-on, SpO2, sleep, stress, 100+ workouts, 14-day battery.',                         34900.00, 24, 'assets/images/product-placeholder.svg', 'active'),
(4, 'SmartCam 360 Security Camera',   '2K 360° pan-tilt, night vision, two-way audio, AI motion detection, local + cloud storage.',    24500.00, 18, 'assets/images/product-placeholder.svg', 'active'),
(5, 'VoltMax 20000mAh Power Bank',    '65W GaN, USB-C PD3.0, dual USB-A, LED indicator, airline-approved.',                            15900.00, 40, 'assets/images/product-placeholder.svg', 'active'),
(5, 'ClearSound ANC Earbuds Pro',     'ANC true-wireless, 30hr total playback, 11mm drivers, IPX5, dual transparency modes.',           27900.00, 28, 'assets/images/product-placeholder.svg', 'active'),
(5, 'USB-C Pro 10-in-1 Dock',         '4K HDMI, DisplayPort, 1Gbps Ethernet, SD/microSD, 3× USB-A, 100W PD passthrough.',              32500.00, 14, 'assets/images/product-placeholder.svg', 'active'),
(5, 'GaN 65W Fast Charger Cube',      '2× USB-C + USB-A, PD3.0, QC4.0, charges laptop + phone + tablet at once.',                      9900.00, 60, 'assets/images/product-placeholder.svg', 'active'),
(5, 'MiniLED Ring Light 26cm',        '3-colour temperature 3200K–6500K, 10 brightness levels, phone holder, USB-powered.',              7500.00, 45, 'assets/images/product-placeholder.svg', 'active');

-- Sample orders
INSERT INTO orders (user_id, total_price, order_status, payment_method, delivery_address, courier_name, tracking_number, estimated_delivery_from, estimated_delivery_to, created_at) VALUES
(2, 201900.00, 'completed',  'Card', '42 Galle Road, Colombo 03', 'DHL Express', 'DHL2025111501', '2025-11-17', '2025-11-19', '2025-11-15 10:22:00'),
(2,  18500.00, 'completed',  'COD',  '42 Galle Road, Colombo 03', 'SmartTech Delivery', 'ST2025120102', '2025-12-03', '2025-12-05', '2025-12-01 14:05:00'),
(3, 245000.00, 'processing', 'Card', '15 Temple Road, Kandy', 'Aramex', 'ARX2026010803', '2026-01-10', '2026-01-13', '2026-01-08 09:45:00'),
(4, 495000.00, 'completed',  'Card', '7 Station Road, Galle', 'DHL Express', 'DHL2026030504', '2026-03-07', '2026-03-10', '2026-03-05 16:15:00'),
(5,  58900.00, 'processing', 'Card', '88 Main Street, Jaffna', 'Prompt Xpress', 'PX2026040205', '2026-04-04', '2026-04-07', '2026-04-02 13:20:00'),
(5,  34900.00, 'pending',    'COD',  '88 Main Street, Jaffna', NULL, NULL, '2026-04-30', '2026-05-03', '2026-04-28 10:10:00');

INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(1, 1, 1, 189000.00),(1, 10, 1, 12900.00),
(2, 9, 1, 18500.00),
(3, 5, 1, 245000.00),
(4, 6, 1, 495000.00),
(5, 3, 1, 58900.00),
(6, 14, 1, 34900.00);

INSERT INTO payments (order_id, method, status, transaction_ref, created_at) VALUES
(1, 'Card', 'paid',    'CARD-3FA8B22C1D', '2025-11-15 10:22:05'),
(2, 'COD',  'paid',    NULL,              '2025-12-01 14:05:10'),
(3, 'Card', 'paid',    'CARD-9EB74A5F30', '2026-01-08 09:45:08'),
(4, 'Card', 'paid',    'CARD-C12D87E044', '2026-03-05 16:15:03'),
(5, 'Card', 'paid',    'CARD-A56F018C9E', '2026-04-02 13:20:11'),
(6, 'COD',  'pending', NULL,              '2026-04-28 10:10:30');

INSERT INTO wishlist_items (user_id, product_id) VALUES
(2, 6),(2, 7),(3, 1),(3, 14),(4, 5),(5, 17);

-- ── PRODUCT REVIEWS ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS product_reviews (
    review_id  INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id    INT NOT NULL,
    rating     TINYINT NOT NULL DEFAULT 5 CHECK (rating BETWEEN 1 AND 5),
    title      VARCHAR(160),
    body       TEXT,
    review_image VARCHAR(255),
    verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (product_id, user_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_review_votes (
    vote_id   INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    user_id   INT NOT NULL,
    vote      TINYINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review_vote (review_id, user_id),
    FOREIGN KEY (review_id) REFERENCES product_reviews(review_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_qna (
    qna_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id    INT NOT NULL,
    parent_id  INT DEFAULT NULL,
    body       TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id)  REFERENCES product_qna(qna_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed reviews
INSERT IGNORE INTO product_reviews (product_id, user_id, rating, title, body, verified_purchase) VALUES
(1, 3, 5, 'Incredible phone!',        'Super fast, camera is stunning. Best purchase this year for sure.', 0),
(1, 4, 4, 'Very good value',          'Great phone overall, battery lasts all day. Minor heating under load.', 0),
(5, 2, 5, 'Perfect student laptop',   'Lightweight and fast, handles everything I throw at it. Love it!', 1),
(6, 4, 5, 'Gaming beast!',            'RTX 4070 is insane for the price. Runs everything at ultra settings.', 1),
(9, 3, 5, 'Best keyboard I own',      'The tactile feedback is perfect. RGB is gorgeous. Build quality is top-tier.', 0),
(14,5, 4, 'Solid smart watch',        'Accurate health tracking, battery is impressive at 14 days. Highly recommend.', 1);

INSERT INTO product_review_votes (review_id, user_id, vote) VALUES
(1, 2, 1),(1, 5, 1),(2, 2, 1),(4, 2, 1),(4, 3, 1),(5, 4, 1);

INSERT INTO product_qna (product_id, user_id, parent_id, body) VALUES
(6, 3, NULL, 'Does this laptop support RTX gaming and high FPS esports titles?'),
(6, 1, 1, 'Yes. The RTX 4070 model is suitable for modern AAA games and competitive esports at high settings.'),
(1, 2, NULL, 'Does this phone support 5G in Sri Lanka?'),
(1, 1, 3, 'Yes, it supports common 5G bands. Coverage depends on your mobile network provider.');
