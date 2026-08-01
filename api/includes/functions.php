<?php
/**
 * SmartTech Store — Core Functions
 * session_start() is the FIRST thing called, before any output.
 * No closing ?> tag to prevent accidental whitespace output.
 */

// Must be before ANY output — including includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Output buffering as a safety net catches any accidental whitespace
if (!ob_get_level()) {
    ob_start();
}

require_once __DIR__ . '/db.php';

// ESCAPING
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// MONEY FORMAT
function money(float $amount): string
{
    return 'Rs. ' . number_format($amount, 2);
}

// REDIRECT

function ensure_product_pricing_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    try {
        $pdo = db();
        $cols = $pdo->query("SHOW COLUMNS FROM products LIKE " . $pdo->quote('old_price'))->fetchAll();
        if (!$cols) {
            $pdo->exec("ALTER TABLE products ADD old_price DECIMAL(10,2) DEFAULT NULL AFTER price");
        }
    } catch (Throwable $e) {
        // Keep old database imports usable even if this optional column cannot be added.
    }

    $ready = true;
}

function ensure_hero_banner_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS hero_banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            subtitle VARCHAR(220) DEFAULT NULL,
            description TEXT DEFAULT NULL,
            product_id INT DEFAULT NULL,
            image VARCHAR(255) DEFAULT NULL,
            mobile_image VARCHAR(255) DEFAULT NULL,
            button_text VARCHAR(80) NOT NULL DEFAULT 'Shop Now',
            button_link VARCHAR(255) DEFAULT NULL,
            price DECIMAL(10,2) DEFAULT NULL,
            discount INT NOT NULL DEFAULT 0,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            sort_order INT NOT NULL DEFAULT 0,
            start_date DATETIME DEFAULT NULL,
            end_date DATETIME DEFAULT NULL,
            views INT NOT NULL DEFAULT 0,
            clicks INT NOT NULL DEFAULT 0,
            conversions INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_hero_status_dates (status, start_date, end_date),
            INDEX idx_hero_sort (sort_order),
            FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $columns = [
        'subtitle' => "ALTER TABLE hero_banners ADD subtitle VARCHAR(220) DEFAULT NULL AFTER title",
        'description' => "ALTER TABLE hero_banners ADD description TEXT DEFAULT NULL AFTER subtitle",
        'product_id' => "ALTER TABLE hero_banners ADD product_id INT DEFAULT NULL AFTER description",
        'image' => "ALTER TABLE hero_banners ADD image VARCHAR(255) DEFAULT NULL AFTER product_id",
        'mobile_image' => "ALTER TABLE hero_banners ADD mobile_image VARCHAR(255) DEFAULT NULL AFTER image",
        'button_text' => "ALTER TABLE hero_banners ADD button_text VARCHAR(80) NOT NULL DEFAULT 'Shop Now' AFTER mobile_image",
        'button_link' => "ALTER TABLE hero_banners ADD button_link VARCHAR(255) DEFAULT NULL AFTER button_text",
        'price' => "ALTER TABLE hero_banners ADD price DECIMAL(10,2) DEFAULT NULL AFTER button_link",
        'discount' => "ALTER TABLE hero_banners ADD discount INT NOT NULL DEFAULT 0 AFTER price",
        'status' => "ALTER TABLE hero_banners ADD status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER discount",
        'sort_order' => "ALTER TABLE hero_banners ADD sort_order INT NOT NULL DEFAULT 0 AFTER status",
        'start_date' => "ALTER TABLE hero_banners ADD start_date DATETIME DEFAULT NULL AFTER sort_order",
        'end_date' => "ALTER TABLE hero_banners ADD end_date DATETIME DEFAULT NULL AFTER start_date",
        'views' => "ALTER TABLE hero_banners ADD views INT NOT NULL DEFAULT 0 AFTER end_date",
        'clicks' => "ALTER TABLE hero_banners ADD clicks INT NOT NULL DEFAULT 0 AFTER views",
        'conversions' => "ALTER TABLE hero_banners ADD conversions INT NOT NULL DEFAULT 0 AFTER clicks",
        'updated_at' => "ALTER TABLE hero_banners ADD updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    ];

    foreach ($columns as $column => $sql) {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM hero_banners LIKE " . $pdo->quote($column))->fetchAll();
            if (!$cols) {
                $pdo->exec($sql);
            }
        } catch (Throwable $e) {
            // Keep storefront alive if an older local DB has a partial banner table.
        }
    }

    try {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM hero_banners')->fetchColumn();
        if ($count === 0) {
            $products = $pdo->query(
                'SELECT product_id, name, description, price, old_price,
                        COALESCE((SELECT image_path FROM product_images pi WHERE pi.product_id = products.product_id ORDER BY sort_order ASC, image_id ASC LIMIT 1), image) AS display_img
                 FROM products
                 WHERE status = "active"
                 ORDER BY product_id DESC
                 LIMIT 5'
            )->fetchAll();

            $fallbacks = [
                ['iPhone 15 Pro Max', 'Titanium power. Pro camera. All-day performance.'],
                ['Samsung Galaxy S25 Ultra', 'Galaxy AI, epic zoom, and a brilliant display.'],
                ['ASUS ROG Gaming Laptop', 'Desktop-class gaming performance for serious players.'],
                ['Sony WH-1000XM5', 'Premium noise cancelling for work, travel, and focus.'],
                ['Apple Watch Ultra', 'Rugged design, bright display, advanced health tracking.'],
            ];

            $stmt = $pdo->prepare(
                'INSERT INTO hero_banners (title, subtitle, description, product_id, image, button_text, button_link, price, discount, status, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?)'
            );

            foreach ($fallbacks as $i => [$title, $subtitle]) {
                $product = $products[$i] ?? null;
                $productId = $product ? (int) $product['product_id'] : null;
                $name = $product['name'] ?? $title;
                $price = $product ? (float) $product['price'] : null;
                $oldPrice = $product ? (float) ($product['old_price'] ?? 0) : 0;
                $discount = ($oldPrice > $price && $oldPrice > 0) ? (int) round((($oldPrice - $price) / $oldPrice) * 100) : ([12, 18, 15, 10, 8][$i] ?? 10);
                $link = $productId ? 'product.php?id=' . $productId : 'products.php';
                $stmt->execute([$name, $subtitle, 'Premium showcase banner', $productId, $product['display_img'] ?? null, 'Shop Now', $link, $price, $discount, $i + 1]);
            }
        }
    } catch (Throwable $e) {
        // Demo seed data is optional.
    }

    $ready = true;
}

function hero_slider_setting(string $key, ?string $value = null): ?string
{
    ensure_hero_banner_schema();
    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS hero_banner_settings (
            setting_key VARCHAR(80) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    if ($value !== null) {
        $stmt = $pdo->prepare('REPLACE INTO hero_banner_settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute([$key, $value]);
        return $value;
    }

    $stmt = $pdo->prepare('SELECT setting_value FROM hero_banner_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $found = $stmt->fetchColumn();
    if ($found !== false) {
        return (string) $found;
    }

    return $key === 'auto_slider' ? '1' : ($key === 'slider_speed' ? '5200' : null);
}

function active_hero_banners(): array
{
    ensure_hero_banner_schema();
    $stmt = db()->query(
        'SELECT hb.*, p.name AS product_name, p.image AS product_image
         FROM hero_banners hb
         LEFT JOIN products p ON p.product_id = hb.product_id
         WHERE hb.status = "active"
           AND (hb.start_date IS NULL OR hb.start_date <= NOW())
           AND (hb.end_date IS NULL OR hb.end_date >= NOW())
         ORDER BY hb.sort_order ASC, hb.id DESC'
    );
    return $stmt->fetchAll();
}

function product_discount_percent(array $product): int
{
    $price = (float) ($product['price'] ?? 0);
    $oldPrice = (float) ($product['old_price'] ?? 0);
    if ($oldPrice <= 0 || $price <= 0 || $oldPrice <= $price) {
        return 0;
    }
    return (int) round((($oldPrice - $price) / $oldPrice) * 100);
}

function render_price_stack(array $product, string $priceClass = 'product-price'): string
{
    $price = (float) ($product['price'] ?? 0);
    $oldPrice = (float) ($product['old_price'] ?? 0);
    $discount = product_discount_percent($product);

    $html = '<div class="price-stack">';
    $html .= '<span class="' . e($priceClass) . '">' . money($price) . '</span>';
    if ($discount > 0) {
        $html .= '<div class="old-price-row"><span>' . money($oldPrice) . '</span><strong>-' . $discount . '%</strong></div>';
    }
    $html .= '</div>';
    return $html;
}
function redirect(string $path): never
{
    $safePath = str_replace(["\r", "\n"], '', $path);

    // Drop any buffered HTML before redirecting.
    while (ob_get_level()) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        header('Location: ' . $safePath);
        exit;
    }

    $jsPath = json_encode($safePath, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $escapedPath = htmlspecialchars($safePath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<script>window.location.replace(' . $jsPath . ');</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $escapedPath . '"></noscript>';
    exit;
}

// FLASH MESSAGES
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }
    $value = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $value;
}

// CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(419);
        exit('Invalid security token. Please go back and try again.');
    }
}

// AUTHENTICATION
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare(
            'SELECT user_id, name, email, phone, role, created_at
             FROM users WHERE user_id = ?'
        );
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Please login to continue.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Admin access required.');
        redirect('../login.php');
    }
}

// CART
function cart_count(): int
{
    if (!is_logged_in()) {
        return 0;
    }
    $stmt = db()->prepare(
        'SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?'
    );
    $stmt->execute([current_user()['user_id']]);
    return (int) $stmt->fetchColumn();
}

function get_cart_items(): array
{
    if (!is_logged_in()) {
        return [];
    }
    $stmt = db()->prepare(
        'SELECT ci.cart_item_id, ci.quantity,
                p.product_id, p.name, p.price, p.stock, p.image, p.status
         FROM cart_items ci
         JOIN products p ON p.product_id = ci.product_id
         WHERE ci.user_id = ?
         ORDER BY ci.cart_item_id DESC'
    );
    $stmt->execute([current_user()['user_id']]);
    return $stmt->fetchAll();
}

function cart_total(array $items): float
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += (float) $item['price'] * (int) $item['quantity'];
    }
    return $total;
}

function ensure_coupon_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS coupons (
            coupon_id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(40) NOT NULL UNIQUE,
            description VARCHAR(255),
            discount_type ENUM('percentage','fixed') NOT NULL,
            discount_value DECIMAL(10,2) NOT NULL,
            min_order DECIMAL(10,2) NOT NULL DEFAULT 0,
            max_discount DECIMAL(10,2) DEFAULT NULL,
            usage_limit INT DEFAULT NULL,
            used_count INT NOT NULL DEFAULT 0,
            starts_at DATETIME DEFAULT NULL,
            expires_at DATETIME DEFAULT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $couponColumns = [
        'description' => "ALTER TABLE coupons ADD description VARCHAR(255) NULL AFTER code",
        'discount_type' => "ALTER TABLE coupons ADD discount_type ENUM('percentage','fixed') NOT NULL DEFAULT 'fixed' AFTER description",
        'discount_value' => "ALTER TABLE coupons ADD discount_value DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER discount_type",
        'min_order' => "ALTER TABLE coupons ADD min_order DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER discount_value",
        'max_discount' => "ALTER TABLE coupons ADD max_discount DECIMAL(10,2) DEFAULT NULL AFTER min_order",
        'usage_limit' => "ALTER TABLE coupons ADD usage_limit INT DEFAULT NULL AFTER max_discount",
        'used_count' => "ALTER TABLE coupons ADD used_count INT NOT NULL DEFAULT 0 AFTER usage_limit",
        'starts_at' => "ALTER TABLE coupons ADD starts_at DATETIME DEFAULT NULL AFTER used_count",
        'expires_at' => "ALTER TABLE coupons ADD expires_at DATETIME DEFAULT NULL AFTER starts_at",
        'status' => "ALTER TABLE coupons ADD status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER expires_at",
        'created_at' => "ALTER TABLE coupons ADD created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER status",
    ];

    foreach ($couponColumns as $column => $sql) {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM coupons LIKE " . $pdo->quote($column))->fetchAll();
            if (!$cols) {
                $pdo->exec($sql);
            }
        } catch (Throwable $e) {
            // Existing installations can continue; the visible page will show a friendly error if needed.
        }
    }

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM orders LIKE 'coupon_code'")->fetchAll();
        if (!$cols) {
            $pdo->exec("ALTER TABLE orders ADD coupon_code VARCHAR(40) NULL AFTER delivery_address");
        }
    } catch (Throwable $e) {
        // Older imports can still run without these optional report columns.
    }

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM orders LIKE 'discount_amount'")->fetchAll();
        if (!$cols) {
            $pdo->exec("ALTER TABLE orders ADD discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER coupon_code");
        }
    } catch (Throwable $e) {
        // Older imports can still run without these optional report columns.
    }

    try {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM coupons')->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO coupons (code, description, discount_type, discount_value, min_order, max_discount, usage_limit, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(['WELCOME10', '10% welcome discount for demo checkout', 'percentage', 10, 0, 10000, 100, 'active']);
            $stmt->execute(['TECH5000', 'Rs. 5,000 off high-value electronics orders', 'fixed', 5000, 100000, null, 50, 'active']);
        }
    } catch (Throwable $e) {
        // Coupon creation should never block the storefront.
    }

    $ready = true;
}

// CONTACT MESSAGES (self-migrating, same pattern as ensure_coupon_schema)
function ensure_contact_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS contact_messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(150) NOT NULL,
            phone VARCHAR(30) DEFAULT NULL,
            subject VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ready = true;
}

function normalize_coupon_code(string $code): string
{
    return strtoupper(trim($code));
}

function validate_coupon_code(string $code, float $subtotal): array
{
    ensure_coupon_schema();
    $code = normalize_coupon_code($code);
    if ($code === '') {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Enter a promo code.'];
    }

    $stmt = db()->prepare('SELECT * FROM coupons WHERE code = ? LIMIT 1');
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon || $coupon['status'] !== 'active') {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Promo code is invalid or inactive.'];
    }
    if ($coupon['starts_at'] && strtotime($coupon['starts_at']) > time()) {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Promo code is not active yet.'];
    }
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Promo code has expired.'];
    }
    if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Promo code usage limit has been reached.'];
    }
    if ($subtotal < (float) $coupon['min_order']) {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Minimum order for this code is ' . money((float) $coupon['min_order']) . '.'];
    }

    if ($coupon['discount_type'] === 'percentage') {
        $discount = $subtotal * ((float) $coupon['discount_value'] / 100);
        if ($coupon['max_discount'] !== null) {
            $discount = min($discount, (float) $coupon['max_discount']);
        }
    } else {
        $discount = (float) $coupon['discount_value'];
    }

    $discount = max(0.0, min($subtotal, $discount));
    return ['coupon' => $coupon, 'discount' => $discount, 'error' => null];
}

function ensure_product_engagement_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_reviews (
            review_id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            title VARCHAR(160),
            body TEXT,
            review_image VARCHAR(255) DEFAULT NULL,
            verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_review (product_id, user_id),
            FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    foreach ([
        'review_image' => "ALTER TABLE product_reviews ADD review_image VARCHAR(255) DEFAULT NULL AFTER body",
        'verified_purchase' => "ALTER TABLE product_reviews ADD verified_purchase TINYINT(1) NOT NULL DEFAULT 0 AFTER review_image",
    ] as $column => $sql) {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM product_reviews LIKE " . $pdo->quote($column))->fetchAll();
            if (!$cols) {
                $pdo->exec($sql);
            }
        } catch (Throwable $e) {
            // Keep storefront usable even if an old database has partial schema.
        }
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_review_votes (
            vote_id INT AUTO_INCREMENT PRIMARY KEY,
            review_id INT NOT NULL,
            user_id INT NOT NULL,
            vote TINYINT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_review_vote (review_id, user_id),
            FOREIGN KEY (review_id) REFERENCES product_reviews(review_id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_qna (
            qna_id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            parent_id INT DEFAULT NULL,
            body TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            FOREIGN KEY (parent_id) REFERENCES product_qna(qna_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ready = true;
}

function user_has_purchased_product(int $userId, int $productId): bool
{
    $stmt = db()->prepare(
        'SELECT 1
         FROM orders o
         JOIN order_items oi ON oi.order_id = o.order_id
         WHERE o.user_id = ? AND oi.product_id = ? AND o.order_status != "cancelled"
         LIMIT 1'
    );
    $stmt->execute([$userId, $productId]);
    return (bool) $stmt->fetchColumn();
}

function save_review_image_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Review image must be 2MB or smaller.');
    }

    $tmp = $file['tmp_name'] ?? '';
    $info = @getimagesize($tmp);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($allowed[$info['mime']])) {
        throw new RuntimeException('Only JPG, PNG, or WEBP review images are allowed.');
    }

    $dir = __DIR__ . '/../uploads/reviews';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = 'review-' . time() . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$info['mime']];
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        throw new RuntimeException('Could not save review image.');
    }

    return 'uploads/reviews/' . $name;
}

function ensure_order_features_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo = db();
    $orderColumns = [
        'courier_name' => "ALTER TABLE orders ADD courier_name VARCHAR(120) DEFAULT NULL AFTER discount_amount",
        'tracking_number' => "ALTER TABLE orders ADD tracking_number VARCHAR(120) DEFAULT NULL AFTER courier_name",
        'estimated_delivery_from' => "ALTER TABLE orders ADD estimated_delivery_from DATE DEFAULT NULL AFTER tracking_number",
        'estimated_delivery_to' => "ALTER TABLE orders ADD estimated_delivery_to DATE DEFAULT NULL AFTER estimated_delivery_from",
    ];

    foreach ($orderColumns as $column => $sql) {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM orders LIKE " . $pdo->quote($column))->fetchAll();
            if (!$cols) {
                $pdo->exec($sql);
            }
        } catch (Throwable $e) {
            // Existing imports still work; these fields are optional UI enhancements.
        }
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS return_requests (
            return_id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            user_id INT NOT NULL,
            reason VARCHAR(120) NOT NULL,
            message TEXT,
            proof_image VARCHAR(255) DEFAULT NULL,
            status ENUM('requested','approved','rejected','refunded') NOT NULL DEFAULT 'requested',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ready = true;
}

function save_return_proof_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Proof image upload failed.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Proof image must be 2MB or smaller.');
    }

    $tmp = $file['tmp_name'] ?? '';
    $info = @getimagesize($tmp);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($allowed[$info['mime']])) {
        throw new RuntimeException('Only JPG, PNG, or WEBP proof images are allowed.');
    }

    $dir = __DIR__ . '/../uploads/returns';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = 'return-' . time() . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$info['mime']];
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        throw new RuntimeException('Could not save proof image.');
    }

    return 'uploads/returns/' . $name;
}

function rating_summary_sql(string $alias = 'p'): string
{
    return "COALESCE((SELECT AVG(pr.rating) FROM product_reviews pr WHERE pr.product_id = {$alias}.product_id), 0) AS avg_rating,
            COALESCE((SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = {$alias}.product_id), 0) AS review_count";
}

function render_rating_summary(float $rating, int $count, string $size = '.78rem', int $productId = 0): string
{
    $rounded = round($rating, 1);
    ob_start();
    ?>
    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;color:var(--text3);font-size:<?= e($size) ?>;margin-top:8px;">
        <span style="display:inline-flex;align-items:center;gap:2px;color:#fbbf24;">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <?php if ($rating >= $i): ?>
                    <i class="bi bi-star-fill"></i>
                <?php elseif ($rating >= $i - 0.5): ?>
                    <i class="bi bi-star-half"></i>
                <?php else: ?>
                    <i class="bi bi-star"></i>
                <?php endif; ?>
            <?php endfor; ?>
        </span>
        <strong style="color:var(--text2);font-weight:700;"><?= $count > 0 ? number_format($rounded, 1) : 'No ratings' ?></strong>
        <?php if ($count > 0): ?>
            <span>(<?= $count ?> review<?= $count !== 1 ? 's' : '' ?>)</span>
        <?php endif; ?>
        <?php if ($productId > 0): ?>
            <span class="rate-quick"
                  onclick="event.preventDefault();event.stopPropagation();window.location.href='product.php?id=<?= $productId ?>#reviews';"
                  title="Write a review for this product">
                <i class="bi bi-pencil-fill" style="font-size:.62rem;"></i> Rate it
            </span>
        <?php endif; ?>
    </div>
    <?php
    return trim(ob_get_clean());
}

// PRODUCT IMAGE
function product_image(?string $image): string
{
    if ($image && file_exists(__DIR__ . '/../' . $image)) {
        return $image;
    }
    return 'assets/images/product-placeholder.svg';
}

// STATUS BADGE
function status_badge(string $status): string
{
    $map = [
        'pending'    => 'badge-pending',
        'processing' => 'badge-processing',
        'completed'  => 'badge-completed',
        'cancelled'  => 'badge-cancelled',
        'paid'       => 'badge-paid',
        'failed'     => 'badge-cancelled',
        'active'     => 'badge-completed',
        'inactive'   => 'badge-cancelled',
        'admin'      => 'badge-processing',
        'customer'   => 'badge-default',
    ];
    $class = $map[strtolower($status)] ?? 'badge-default';
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

// CATEGORY ICON
function category_icon(string $name): string
{
    $name = strtolower($name);
    if (str_contains($name, 'phone') || str_contains($name, 'mobile') || str_contains($name, 'smart')) {
        return 'bi-phone-fill';
    }
    if (str_contains($name, 'laptop') || str_contains($name, 'computer') || str_contains($name, 'notebook')) {
        return 'bi-laptop';
    }
    if (str_contains($name, 'gaming') || str_contains($name, 'game') || str_contains($name, 'controller')) {
        return 'bi-controller';
    }
    if (str_contains($name, 'home') || str_contains($name, 'smart device') || str_contains($name, 'iot')) {
        return 'bi-house-gear-fill';
    }
    if (str_contains($name, 'audio') || str_contains($name, 'sound') || str_contains($name, 'headphone')) {
        return 'bi-headphones';
    }
    if (str_contains($name, 'camera') || str_contains($name, 'photo')) {
        return 'bi-camera-fill';
    }
    if (str_contains($name, 'watch') || str_contains($name, 'wear')) {
        return 'bi-smartwatch';
    }
    if (str_contains($name, 'gadget') || str_contains($name, 'accessory') || str_contains($name, 'electronic')) {
        return 'bi-lightning-charge-fill';
    }
    return 'bi-cpu-fill';
}
