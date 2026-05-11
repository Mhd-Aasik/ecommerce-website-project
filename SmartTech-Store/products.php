<?php
$page_title = 'Products';
require_once __DIR__ . '/includes/header.php';
ensure_product_engagement_schema();

$q        = trim($_GET['q'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$min      = isset($_GET['min']) && $_GET['min'] !== '' ? (float) $_GET['min'] : null;
$max      = isset($_GET['max']) && $_GET['max'] !== '' ? (float) $_GET['max'] : null;
$rating   = isset($_GET['rating']) && $_GET['rating'] !== '' ? (float) $_GET['rating'] : null;
$sort     = in_array($_GET['sort'] ?? '', ['price_asc', 'price_desc', 'newest', 'rating'], true) ? $_GET['sort'] : 'newest';

$where  = ['p.status = "active"'];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($category > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $category;
}
if ($min !== null) {
    $where[] = 'p.price >= ?';
    $params[] = $min;
}
if ($max !== null && $max > 0) {
    $where[] = 'p.price <= ?';
    $params[] = $max;
}
if ($rating !== null && $rating > 0) {
    $where[] = 'COALESCE((SELECT AVG(pr.rating) FROM product_reviews pr WHERE pr.product_id = p.product_id), 0) >= ?';
    $params[] = $rating;
}

$orderBy = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'     => 'avg_rating DESC, review_count DESC, p.product_id DESC',
    default      => 'p.product_id DESC',
};

$sql = 'SELECT p.*, c.name AS category_name,
               ' . rating_summary_sql('p') . '
        FROM products p
        JOIN categories c ON c.category_id = p.category_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products   = $stmt->fetchAll();
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
?>

<div class="container section-pad">
    <div style="display:grid;grid-template-columns:280px 1fr;gap:28px;align-items:start;">

        <!-- FILTER SIDEBAR -->
        <aside>
            <form class="filter-panel" method="get">
                <h5><i class="bi bi-funnel-fill" style="color:var(--blue-light);"></i> Filter Products</h5>

                <div class="form-group">
                    <label class="form-label">Search</label>
                    <div style="position:relative;">
                        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Laptop, phone, headset…" style="padding-left:36px;">
                        <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category">
                        <option value="0">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['category_id'] ?>"
                                <?= $category === (int) $cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Sort By</label>
                    <select class="form-select" name="sort">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top Rated</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Minimum Rating</label>
                    <select class="form-select" name="rating">
                        <option value="">Any rating</option>
                        <?php foreach ([4, 3, 2, 1] as $r): ?>
                            <option value="<?= $r ?>" <?= (float) ($_GET['rating'] ?? 0) === (float) $r ? 'selected' : '' ?>><?= $r ?> stars & up</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Price Range (Rs.)</label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <input class="form-control" type="number" name="min" placeholder="Min" value="<?= e((string) ($_GET['min'] ?? '')) ?>">
                        <input class="form-control" type="number" name="max" placeholder="Max" value="<?= e((string) ($_GET['max'] ?? '')) ?>">
                    </div>
                </div>

                <button class="btn-primary w-100" type="submit" style="margin-top:4px;"><i class="bi bi-funnel"></i> Apply Filters</button>
                <a href="products.php" class="btn-secondary w-100" style="margin-top:10px;justify-content:center;"><i class="bi bi-x-circle"></i> Clear All</a>
            </form>

            <!-- CATEGORY QUICK LINKS -->
            <div class="panel mt-3" style="padding:18px;">
                <p style="font-family:'Syne',sans-serif;font-size:.8rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:12px;">Quick Categories</p>
                <?php foreach ($categories as $cat): ?>
                    <a href="products.php?category=<?= (int) $cat['category_id'] ?>"
                       style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;color:var(--text-secondary);font-size:.875rem;transition:var(--transition);<?= $category === (int) $cat['category_id'] ? 'background:var(--blue-glow);color:var(--text-primary);' : '' ?>">
                        <i class="bi <?= e(category_icon($cat['name'])) ?>" style="color:var(--blue-light);width:18px;text-align:center;"></i>
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <!-- PRODUCTS GRID -->
        <div>
            <div class="d-flex justify-between align-center mb-3" style="flex-wrap:wrap;gap:12px;">
                <div>
                    <span class="section-label">SmartTech Catalog</span>
                    <h1 style="font-size:1.6rem;font-weight:800;margin:0;">
                        <?= $q ? 'Results for "' . e($q) . '"' : 'All Products' ?>
                    </h1>
                </div>
                <span style="color:var(--text-muted);font-size:.85rem;background:var(--navy-card);border:1px solid var(--navy-border);padding:6px 14px;border-radius:20px;">
                    <i class="bi bi-box-seam"></i> <?= count($products) ?> item<?= count($products) != 1 ? 's' : '' ?>
                </span>
            </div>

            <?php if (!$products): ?>
                <div class="empty-state">
                    <i class="bi bi-search"></i>
                    <p>No products matched your filters.</p>
                    <a href="products.php" class="btn-primary">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card fade-up">
                            <div class="product-img-wrap">
                                <a href="product.php?id=<?= (int) $product['product_id'] ?>">
                                    <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                                </a>
                                <span class="product-badge"><?= e($product['category_name']) ?></span>
                            </div>
                            <div class="product-body">
                                <div class="product-name">
                                    <a href="product.php?id=<?= (int) $product['product_id'] ?>"><?= e($product['name']) ?></a>
                                </div>
                                <?= render_rating_summary((float) $product['avg_rating'], (int) $product['review_count']) ?>
                                <p class="product-desc"><?= e($product['description'] ?? '') ?></p>
                                <div class="product-footer">
                                    <span class="product-price"><?= money((float) $product['price']) ?></span>
                                    <?php
                                    $s = (int) $product['stock'];
                                    $sc = $s <= 0 ? 'out' : ($s <= 5 ? 'low' : '');
                                    $st = $s <= 0 ? 'Out of stock' : ($s <= 5 ? "Only $s left" : "$s in stock");
                                    ?>
                                    <span class="stock-badge <?= $sc ?>"><?= $st ?></span>
                                </div>
                                <a href="product.php?id=<?= (int) $product['product_id'] ?>"
                                   class="btn-secondary w-100 mt-2" style="justify-content:center;">
                                    View Details <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media (max-width: 900px) {
    .container > div[style*="grid-template-columns:280px"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
