-- ============================================================
--  SmartTech Store — Complete Database Schema & Seed Data
--  ICT2152 E-Commerce Implementation, University of Ruhuna
--  Import: phpMyAdmin → Import → select this file
--  Or run: mysql -u root -p < database.sql
--  Default password for ALL demo users: "password"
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
DROP TABLE IF EXISTS hero_banner_settings;
DROP TABLE IF EXISTS hero_banners;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ── USERS ───────────────────────────────────────────────────────────────────
CREATE TABLE users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120)  NOT NULL,
    email      VARCHAR(160)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    phone      VARCHAR(30),
    role       ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── CATEGORIES ──────────────────────────────────────────────────────────────
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PRODUCTS ────────────────────────────────────────────────────────────────
CREATE TABLE products (
    product_id  INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name        VARCHAR(180) NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    old_price   DECIMAL(10,2) DEFAULT NULL,
    stock       INT NOT NULL DEFAULT 0,
    image       VARCHAR(255),
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PRODUCT IMAGES ──────────────────────────────────────────────────────────
CREATE TABLE product_images (
    image_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── HOMEPAGE HERO BANNERS ──────────────────────────────────────────────────
CREATE TABLE hero_banners (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(160) NOT NULL,
    subtitle    VARCHAR(220) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    product_id  INT DEFAULT NULL,
    image       VARCHAR(255) DEFAULT NULL,
    mobile_image VARCHAR(255) DEFAULT NULL,
    button_text VARCHAR(80) NOT NULL DEFAULT 'Shop Now',
    button_link VARCHAR(255) DEFAULT NULL,
    price       DECIMAL(10,2) DEFAULT NULL,
    discount    INT NOT NULL DEFAULT 0,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order  INT NOT NULL DEFAULT 0,
    start_date  DATETIME DEFAULT NULL,
    end_date    DATETIME DEFAULT NULL,
    views       INT NOT NULL DEFAULT 0,
    clicks      INT NOT NULL DEFAULT 0,
    conversions INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_hero_status_dates (status, start_date, end_date),
    INDEX idx_hero_sort (sort_order),
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE hero_banner_settings (
    setting_key   VARCHAR(80) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── CART ────────────────────────────────────────────────────────────────────
CREATE TABLE cart_items (
    cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    product_id   INT NOT NULL,
    quantity     INT NOT NULL DEFAULT 1,
    UNIQUE KEY unique_cart_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ORDERS ──────────────────────────────────────────────────────────────────
CREATE TABLE orders (
    order_id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT NOT NULL,
    total_price             DECIMAL(10,2) NOT NULL,
    order_status            ENUM('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
    payment_method          ENUM('COD','Card') NOT NULL,
    delivery_address        TEXT,
    coupon_code             VARCHAR(40),
    discount_amount         DECIMAL(10,2) NOT NULL DEFAULT 0,
    courier_name            VARCHAR(120),
    tracking_number         VARCHAR(120),
    estimated_delivery_from DATE,
    estimated_delivery_to   DATE,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ORDER ITEMS ─────────────────────────────────────────────────────────────
-- NOTE: column is "price" (not "unit_price")
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    product_id    INT NOT NULL,
    quantity      INT NOT NULL,
    price         DECIMAL(10,2) NOT NULL,
    old_price     DECIMAL(10,2) DEFAULT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(order_id)     ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PAYMENTS ────────────────────────────────────────────────────────────────
-- NOTE: column is "method" (not "payment_method")
CREATE TABLE payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    method          ENUM('COD','Card') NOT NULL,
    status          ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
    transaction_ref VARCHAR(80),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── COUPONS ─────────────────────────────────────────────────────────────────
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

-- ── PASSWORD RESETS ─────────────────────────────────────────────────────────
CREATE TABLE password_resets (
    reset_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    token      VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── RETURN REQUESTS ─────────────────────────────────────────────────────────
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
    FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── WISHLIST ────────────────────────────────────────────────────────────────
CREATE TABLE wishlist_items (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── REVIEWS ─────────────────────────────────────────────────────────────────
CREATE TABLE product_reviews (
    review_id         INT AUTO_INCREMENT PRIMARY KEY,
    product_id        INT NOT NULL,
    user_id           INT NOT NULL,
    rating            TINYINT NOT NULL DEFAULT 5 CHECK (rating BETWEEN 1 AND 5),
    title             VARCHAR(160),
    body              TEXT,
    review_image      VARCHAR(255),
    verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (product_id, user_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE product_review_votes (
    vote_id    INT AUTO_INCREMENT PRIMARY KEY,
    review_id  INT NOT NULL,
    user_id    INT NOT NULL,
    vote       TINYINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review_vote (review_id, user_id),
    FOREIGN KEY (review_id) REFERENCES product_reviews(review_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(user_id)             ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Q&A ─────────────────────────────────────────────────────────────────────
CREATE TABLE product_qna (
    qna_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id    INT NOT NULL,
    parent_id  INT DEFAULT NULL,
    body       TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE,
    FOREIGN KEY (parent_id)  REFERENCES product_qna(qna_id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  SEED DATA
--  All passwords = "password"
-- ============================================================

INSERT INTO users (name, email, password, phone, role) VALUES
('SmartTech Admin',  'admin@smarttech.lk',    '$2y$10$F5lEvmn/rF96kG2/enjjYupnZ.AqAqaNRoW/JuwoV4IZeHlrc1XKW', '0771002000', 'admin'),
('Demo Customer',    'customer@smarttech.lk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0773004000', 'customer'),
('Kasun Perera',     'kasun@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0779001122', 'customer'),
('Nimal Fernando',   'nimal@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0712003344', 'customer'),
('Amaya Silva',      'amaya@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0754005566', 'customer'),
('Dilshan Mendis',   'dilshan@example.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0761007788', 'customer'),
('Ruwanthi Jayawardena','ruwanthi@example.lk','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.OsOoTpKaKDFG6ta', '0752009900', 'customer');

INSERT INTO categories (name, description) VALUES
('Smartphones',         'Latest Android and iOS smartphones.'),
('Laptops',             'Student, office, creator, and gaming laptops.'),
('Gaming Accessories',  'Keyboards, mice, headsets, and controllers.'),
('Smart Devices',       'Smart home, wearables, and IoT gadgets.'),
('Electronics Gadgets', 'Chargers, earbuds, hubs, and accessories.');

INSERT INTO coupons (code, description, discount_type, discount_value, min_order, max_discount, usage_limit, status) VALUES
('WELCOME10', '10% welcome discount',                'percentage', 10.00,     0.00, 10000.00, 100, 'active'),
('TECH5000',  'Rs.5,000 off on orders over Rs.100k', 'fixed',      5000.00, 100000.00, NULL,     50, 'active'),
('VIP15',     'VIP 15% campaign coupon',             'percentage', 15.00, 200000.00, 25000.00,  25, 'active'),
('SAVE20',    '20% off electronics gadgets',         'percentage', 20.00,  15000.00,  8000.00,  30, 'active');

-- Products with old_price set for discount display
INSERT INTO products (category_id, name, description, price, old_price, stock, image, status) VALUES
(1, 'Galaxy Nova X5 Smartphone',      '6.7" AMOLED 120Hz, Snapdragon 8 Gen 2, 256GB, 108MP triple camera, 5G.',     189000.00, 204900.00, 18, 'assets/images/product-placeholder.svg', 'active'),
(1, 'PixelEdge Pro 12',               'AI flagship 50MP sensor, 6.4" OLED, 8GB RAM, 256GB, 5 years OS updates.',   214500.00, 235000.00, 12, 'assets/images/product-placeholder.svg', 'active'),
(1, 'NovaBudget M4 Pro',              '6.5" IPS, 64MP camera, 6GB RAM, 128GB expandable, 5000mAh — for students.',   58900.00,  69900.00, 25, 'assets/images/product-placeholder.svg', 'active'),
(1, 'OnePlus Warp 11T',               '150W fast charge, 6.7" AMOLED 144Hz, Dimensity 9200+, Hasselblad camera.',  265000.00, 289000.00,  8, 'assets/images/product-placeholder.svg', 'active'),
(2, 'AeroBook 14 Student Laptop',     'Intel i5, 16GB LPDDR5, 512GB NVMe, 14" IPS FHD, 1.38kg, 12hr battery.',    245000.00, 269000.00, 10, 'assets/images/product-placeholder.svg', 'active'),
(2, 'Titan Gaming Laptop RTX 4070',   'Intel i9, RTX 4070 8GB, 32GB DDR5, 1TB NVMe, 15.6" 165Hz QHD.',            495000.00, 549000.00,  6, 'assets/images/product-placeholder.svg', 'active'),
(2, 'CreatorPad 16 M3',               'Apple M3, 18GB unified memory, 512GB SSD, ProMotion XDR P3 display.',       589000.00, 629000.00,  5, 'assets/images/product-placeholder.svg', 'active'),
(2, 'OfficeSlim 15 i7',               'Intel i7, 16GB RAM, 512GB SSD, 15.6" FHD, fingerprint, Wi-Fi 6E.',          189500.00, 209000.00, 14, 'assets/images/product-placeholder.svg', 'active'),
(3, 'StrikePro Mechanical Keyboard',  'TKL RGB mechanical blue-switch keyboard, aluminium frame, media keys.',        18500.00,  21900.00, 30, 'assets/images/product-placeholder.svg', 'active'),
(3, 'Pulse Pro Wireless Gaming Mouse','2.4GHz wireless, 26000 DPI, 5 buttons, 70hr battery, ambidextrous.',          12900.00,  15900.00, 35, 'assets/images/product-placeholder.svg', 'active'),
(3, 'Arena 7.1 Surround Headset',     '7.1 surround, 50mm drivers, retractable noise-cancelling mic, memory foam.',  22900.00,  27500.00, 20, 'assets/images/product-placeholder.svg', 'active'),
(3, 'ProController X Elite',          'Wireless multiplatform controller, hair-trigger locks, remappable paddles.',   16800.00,  19900.00, 22, 'assets/images/product-placeholder.svg', 'active'),
(4, 'HomeHub Smart Speaker',          '360° audio, 7-mic far-field array, smart home control, multi-room streaming.', 29900.00,  34900.00, 16, 'assets/images/product-placeholder.svg', 'active'),
(4, 'FitTrack Ultra Smart Watch',     'AMOLED always-on, SpO2, sleep, stress, 100+ workouts, 14-day battery.',       34900.00,  42000.00, 24, 'assets/images/product-placeholder.svg', 'active'),
(4, 'SmartCam 360 Security Camera',   '2K 360° pan-tilt, night vision, two-way audio, AI motion detection.',         24500.00,  29900.00, 18, 'assets/images/product-placeholder.svg', 'active'),
(5, 'VoltMax 20000mAh Power Bank',    '65W GaN, USB-C PD3.0, dual USB-A, LED indicator, airline-approved.',          15900.00,  19500.00, 40, 'assets/images/product-placeholder.svg', 'active'),
(5, 'ClearSound ANC Earbuds Pro',     'ANC true-wireless, 30hr total playback, 11mm drivers, IPX5.',                 27900.00,  34900.00, 28, 'assets/images/product-placeholder.svg', 'active'),
(5, 'USB-C Pro 10-in-1 Dock',         '4K HDMI, DisplayPort, 1Gbps Ethernet, SD/microSD, 3xUSB-A, 100W PD.',        32500.00,  39900.00, 14, 'assets/images/product-placeholder.svg', 'active'),
(5, 'GaN 65W Fast Charger Cube',      '2x USB-C + USB-A, PD3.0, QC4.0, charges laptop+phone+tablet at once.',        9900.00,  12900.00, 60, 'assets/images/product-placeholder.svg', 'active'),
(5, 'MiniLED Ring Light 26cm',        '3-colour temp 3200K-6500K, 10 brightness levels, phone holder, USB-powered.',  7500.00,   9900.00, 45, 'assets/images/product-placeholder.svg', 'active');

INSERT INTO hero_banner_settings (setting_key, setting_value) VALUES
('auto_slider', '1'),
('slider_speed', '5200');

INSERT INTO hero_banners (title, subtitle, description, product_id, image, button_text, button_link, price, discount, status, sort_order) VALUES
('iPhone 15 Pro Max', 'Titanium power. Pro camera. All-day performance.', 'Premium flagship campaign', NULL, 'assets/images/product-placeholder.svg', 'Shop Now', 'products.php', 589000.00, 12, 'active', 1),
('Samsung Galaxy S25 Ultra', 'Galaxy AI, epic zoom, and a brilliant display.', 'Premium flagship campaign', 1, 'assets/images/product-placeholder.svg', 'Shop Now', 'product.php?id=1', 189000.00, 18, 'active', 2),
('ASUS ROG Gaming Laptop', 'Desktop-class gaming performance for serious players.', 'Premium gaming campaign', 6, 'assets/images/product-placeholder.svg', 'Shop Now', 'product.php?id=6', 495000.00, 15, 'active', 3),
('Sony WH-1000XM5', 'Premium noise cancelling for work, travel, and focus.', 'Audio showcase campaign', 17, 'assets/images/product-placeholder.svg', 'Shop Now', 'product.php?id=17', 27900.00, 20, 'active', 4),
('Apple Watch Ultra', 'Rugged design, bright display, advanced health tracking.', 'Wearables showcase campaign', 14, 'assets/images/product-placeholder.svg', 'Shop Now', 'product.php?id=14', 34900.00, 17, 'active', 5);

-- Sample orders (spread across recent dates for chart data)
INSERT INTO orders (user_id, total_price, order_status, payment_method, delivery_address, courier_name, tracking_number, estimated_delivery_from, estimated_delivery_to, created_at) VALUES
(2, 201900.00, 'completed',  'Card', '42 Galle Road, Colombo 03',    'DHL Express',         'DHL2025111501', '2025-11-17', '2025-11-19', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3, 245000.00, 'completed',  'Card', '15 Temple Road, Kandy',         'Aramex',              'ARX2025112002', '2025-11-22', '2025-11-25', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 495000.00, 'completed',  'Card', '7 Station Road, Galle',         'DHL Express',         'DHL2025112503', '2025-11-27', '2025-11-30', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5,  58900.00, 'completed',  'COD',  '88 Main Street, Jaffna',        'Prompt Xpress',       'PX2025120104',  '2025-12-03', '2025-12-06', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6,  18500.00, 'processing', 'Card', '22 Lake Drive, Negombo',        'SmartTech Delivery',  'ST2025120505',  '2025-12-07', '2025-12-09', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7,  34900.00, 'processing', 'Card', '5 Hill Street, Nuwara Eliya',   'Aramex',              'ARX2025120606', '2025-12-08', '2025-12-11', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2,  27900.00, 'pending',    'COD',  '42 Galle Road, Colombo 03',     NULL,                  NULL,            NULL,         NULL,         NOW()),
(3,  32500.00, 'pending',    'Card', '15 Temple Road, Kandy',         NULL,                  NULL,            NULL,         NULL,         NOW()),
(4,  22900.00, 'cancelled',  'Card', '7 Station Road, Galle',         NULL,                  NULL,            NULL,         NULL,         DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO order_items (order_id, product_id, quantity, price, old_price) VALUES
(1, 1, 1, 189000.00, 204900.00),
(1, 10, 1, 12900.00, 15900.00),
(2, 5, 1, 245000.00, 269000.00),
(3, 6, 1, 495000.00, 549000.00),
(4, 3, 1, 58900.00, 69900.00),
(5, 9, 1, 18500.00, 21900.00),
(6, 14, 1, 34900.00, 42000.00),
(7, 17, 1, 27900.00, 34900.00),
(8, 18, 1, 32500.00, 39900.00),
(9, 11, 1, 22900.00, 27500.00);

INSERT INTO payments (order_id, method, status, transaction_ref) VALUES
(1, 'Card', 'paid',    'CARD-3FA8B22C1D'),
(2, 'Card', 'paid',    'CARD-9EB74A5F30'),
(3, 'Card', 'paid',    'CARD-C12D87E044'),
(4, 'COD',  'paid',    NULL),
(5, 'Card', 'paid',    'CARD-A56F018C9E'),
(6, 'Card', 'paid',    'CARD-B78D9A3F11'),
(7, 'COD',  'pending', NULL),
(8, 'Card', 'pending', NULL),
(9, 'Card', 'failed',  'CARD-FAIL00001');

INSERT INTO wishlist_items (user_id, product_id) VALUES
(2, 6),(2, 7),(3, 1),(3, 14),(4, 5),(5, 17),(6, 2),(7, 8);

INSERT INTO product_reviews (product_id, user_id, rating, title, body, verified_purchase) VALUES
(1, 3, 5, 'Incredible phone!',       'Super fast, camera is stunning. Best purchase this year.',         0),
(1, 4, 4, 'Very good value',         'Great phone overall, battery lasts all day. Minor heating.',       0),
(5, 2, 5, 'Perfect student laptop',  'Lightweight and fast, handles everything I throw at it!',          1),
(6, 4, 5, 'Gaming beast!',           'RTX 4070 is insane for the price. Ultra settings, no lag.',        1),
(9, 3, 5, 'Best keyboard I own',     'Tactile feedback is perfect. RGB is gorgeous. Top-tier build.',    0),
(14,5, 4, 'Solid smart watch',       'Accurate health tracking, battery impressive at 14 days.',         1);

INSERT INTO product_review_votes (review_id, user_id, vote) VALUES
(1, 2, 1),(1, 5, 1),(2, 2, 1),(4, 2, 1),(4, 3, 1),(5, 4, 1);

-- Q&A: 2 answered, 2 unanswered (unanswered will show in admin dashboard)
INSERT INTO product_qna (product_id, user_id, parent_id, body) VALUES
(6, 3, NULL, 'Does this laptop support RTX gaming and high FPS esports titles?'),
(6, 1,    1, 'Yes. The RTX 4070 model handles AAA games and competitive esports at high settings.'),
(1, 2, NULL, 'Does this phone support 5G in Sri Lanka?'),
(1, 1,    3, 'Yes, it supports common 5G bands. Coverage depends on your mobile network provider.'),
(5, 4, NULL, 'Is the AeroBook compatible with an external 4K monitor?'),
(7, 5, NULL, 'Can the CreatorPad M3 run Windows via Boot Camp?');
-- Note: questions 5 and 6 have NO answer — they show in admin Q&A panel

-- ============================================================
-- CONTACT MESSAGES (also auto-created at runtime by
-- ensure_contact_schema() in includes/functions.php, so this
-- block is only needed if you import database.sql fresh)
-- ============================================================
CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
