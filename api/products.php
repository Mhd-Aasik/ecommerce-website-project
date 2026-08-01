<?php
$page_title = 'Products';
require_once __DIR__ . '/includes/header.php';
ensure_product_engagement_schema();
ensure_product_pricing_schema();

$q        = trim($_GET['q'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$min      = isset($_GET['min']) && $_GET['min'] !== '' ? (float) $_GET['min'] : null;
$max      = isset($_GET['max']) && $_GET['max'] !== '' ? (float) $_GET['max'] : null;
$rating   = isset($_GET['rating']) && $_GET['rating'] !== '' ? (float) $_GET['rating'] : null;
$sort     = in_array($_GET['sort'] ?? '', ['price_asc', 'price_desc', 'newest', 'rating', 'discount'], true) ? $_GET['sort'] : 'newest';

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
    'discount'   => 'CASE WHEN p.old_price > 0 AND p.old_price > p.price THEN (p.old_price - p.price) / p.old_price ELSE 0 END DESC, p.product_id DESC',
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
    <div class="products-layout">

        <!-- MOBILE FILTER TOGGLE -->
        <button type="button" class="mobile-filter-toggle" id="mobileFilterToggle">
            <span><i class="bi bi-sliders"></i> Filters &amp; Sort</span>
            <i class="bi bi-chevron-down" id="mobileFilterChevron"></i>
        </button>

        <!-- FILTER SIDEBAR -->
        <aside class="products-sidebar" id="productsSidebar">
            <form class="filter-panel" method="get">
                <h5><i class="bi bi-funnel-fill" style="color:var(--blue2);"></i> Filter Products</h5>

                <div class="form-group">
                    <label class="form-label">Search</label>
                    <div style="position:relative;">
                        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Laptop, phone, headset…" style="padding-left:36px;">
                        <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text3);"></i>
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
                        <option value="discount" <?= $sort === 'discount' ? 'selected' : '' ?>>Biggest Discount</option>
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
                <p style="font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;color:var(--text3);text-transform:uppercase;letter-spacing:.1em;margin-bottom:12px;">Quick Categories</p>
                <?php foreach ($categories as $cat): ?>
                    <a href="products.php?category=<?= (int) $cat['category_id'] ?>"
                       style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;color:var(--text2);font-size:.875rem;transition:var(--t);<?= $category === (int) $cat['category_id'] ? 'background:var(--blue-glow);color:var(--text);' : '' ?>">
                        <i class="bi <?= e(category_icon($cat['name'])) ?>" style="color:var(--blue2);width:18px;text-align:center;"></i>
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
                <span style="color:var(--text3);font-size:.85rem;background:var(--card);border:1px solid var(--border);padding:6px 14px;border-radius:20px;">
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
                    <?php $pcsrf = e(csrf_token()); ?>
                    <?php foreach ($products as $product):
                        $pid  = (int) $product['product_id'];
                        $ps   = (int) $product['stock'];
                        $psc  = $ps <= 0 ? 'out' : ($ps <= 5 ? 'low' : '');
                        $pst  = $ps <= 0 ? 'Out of stock' : ($ps <= 5 ? "Only $ps left" : "$ps in stock");
                        $psIcon = $ps <= 0 ? 'bi-x-circle-fill' : ($ps <= 5 ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill');
                        $pprice = (float)($product['price'] ?? 0);
                        $pold   = (float)($product['old_price'] ?? 0);
                        $pdisc  = ($pold > 0 && $pold > $pprice) ? (int)round(($pold-$pprice)/$pold*100) : 0;
                    ?>
                        <div class="product-card fade-up" data-href="product.php?id=<?= $pid ?>">
                            <div class="product-img-wrap">
                                <a href="product.php?id=<?= $pid ?>" class="product-image-link" aria-label="View <?= e($product['name']) ?>">
                                    <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                                </a>
                                <span class="product-badge"><?= e($product['category_name']) ?></span>
                                <?php if ($pdisc >= 5): ?>
                                    <span class="home-discount-badge">-<?= $pdisc ?>%<small>OFF</small></span>
                                <?php endif; ?>
                                <form method="post" action="product.php?id=<?= $pid ?>" class="card-wishlist-form">
                                    <input type="hidden" name="csrf_token" value="<?= $pcsrf ?>">
                                    <input type="hidden" name="action" value="wishlist">
                                    <button type="submit" class="card-wishlist-btn" title="Save to wishlist"><i class="bi bi-heart"></i></button>
                                </form>
                            </div>
                            <div class="product-body">
                                <a href="product.php?id=<?= $pid ?>" class="product-name-link">
                                    <div class="product-name"><?= e($product['name']) ?></div>
                                </a>
                                <?= render_rating_summary((float) $product['avg_rating'], (int) $product['review_count'], '.78rem', $pid) ?>
                                <div class="card-price-block">
                                    <?= render_price_stack($product) ?>
                                </div>
                                <div class="card-stock-row">
                                    <span class="stock-badge <?= $psc ?>"><i class="bi <?= $psIcon ?>"></i> <?= $pst ?></span>
                                </div>
                                <?php if ($ps > 0): ?>
                                <form method="post" action="product.php?id=<?= $pid ?>" class="card-add-form">
                                    <input type="hidden" name="csrf_token" value="<?= $pcsrf ?>">
                                    <input type="hidden" name="action" value="cart">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="card-add-btn"><i class="bi bi-cart-plus"></i> Add to Cart</button>
                                </form>
                                <?php else: ?>
                                    <button type="button" class="card-add-btn" disabled><i class="bi bi-x-circle"></i> Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.products-layout {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 28px;
    align-items: start;
}

.products-sidebar {
    position: sticky;
    top: 84px;
}

.mobile-filter-toggle {
    display: none;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 16px;
    margin-bottom: 14px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    color: var(--text);
    font-family: 'Outfit', sans-serif;
    font-weight: 700;
    font-size: .88rem;
    cursor: pointer;
}

.mobile-filter-toggle i { color: var(--blue2); }
.mobile-filter-toggle #mobileFilterChevron { color: var(--text3); transition: transform .2s ease; }
.mobile-filter-toggle.open #mobileFilterChevron { transform: rotate(180deg); }

/* Quick "rate it" affordance on product cards — jumps straight to the
   review form on the product page instead of making shoppers hunt for it. */
.rate-quick {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-left: 4px;
    padding: 2px 8px;
    border-radius: 20px;
    background: var(--blue-glow, rgba(59,130,246,.12));
    color: var(--blue2, #3b82f6);
    font-size: .68rem;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    transition: var(--t, all .2s ease);
}
.rate-quick:hover { background: var(--blue2, #3b82f6); color: #fff; }

@media (max-width: 1100px) {
    .products-layout { grid-template-columns: 1fr; }
    .products-sidebar { position: static; }
}

@media (max-width: 900px) {
    .mobile-filter-toggle { display: flex; }
    .products-sidebar {
        display: none;
    }
    .products-sidebar.open { display: block; }
}
</style>

<script>
(function () {
    var toggle = document.getElementById('mobileFilterToggle');
    var sidebar = document.getElementById('productsSidebar');
    if (!toggle || !sidebar) return;
    toggle.addEventListener('click', function () {
        sidebar.classList.toggle('open');
        toggle.classList.toggle('open');
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


