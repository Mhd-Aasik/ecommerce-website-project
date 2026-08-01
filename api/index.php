<?php
$page_title = 'Home';
require_once __DIR__ . '/includes/header.php';
ensure_product_engagement_schema();
ensure_product_pricing_schema();
ensure_hero_banner_schema();

$totalProducts   = (int) db()->query('SELECT COUNT(*) FROM products WHERE status="active"')->fetchColumn();
$totalOrders     = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalCategories = (int) db()->query('SELECT COUNT(*) FROM categories')->fetchColumn();

$categories = db()->query(
    'SELECT c.*, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id AND p.status = "active"
     GROUP BY c.category_id
     ORDER BY product_count DESC, c.name ASC'
)->fetchAll();

$productSelect = 'SELECT p.*, c.name AS cat_name,
        COALESCE(
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC, pi.image_id ASC LIMIT 1),
            p.image
        ) AS display_img,
        ' . rating_summary_sql('p') . '
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.status = "active"';

$featured = db()->query($productSelect . ' ORDER BY p.product_id DESC LIMIT 8')->fetchAll();

$trending = db()->query(
    'SELECT p.*, c.name AS cat_name,
            COALESCE(
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC, pi.image_id ASC LIMIT 1),
                p.image
            ) AS display_img,
            COALESCE(SUM(oi.quantity), 0) AS sold,
            ' . rating_summary_sql('p') . '
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     LEFT JOIN order_items oi ON oi.product_id = p.product_id
     WHERE p.status = "active"
     GROUP BY p.product_id
     ORDER BY sold DESC, p.product_id DESC
     LIMIT 10'
)->fetchAll();

$flashDeals = db()->query(
    $productSelect . ' AND p.old_price > p.price AND p.stock > 0
     ORDER BY ((p.old_price - p.price) / p.old_price) DESC, p.product_id DESC
     LIMIT 6'
)->fetchAll();

$heroProducts = [];
foreach (array_merge($flashDeals, $featured, $trending) as $hp) {
    $pid = (int) ($hp['product_id'] ?? 0);
    if ($pid > 0 && !isset($heroProducts[$pid])) {
        $heroProducts[$pid] = $hp;
    }
    if (count($heroProducts) >= 6) {
        break;
    }
}
$heroProducts = array_values($heroProducts);
$spotlight = $heroProducts[0] ?? ($featured[0] ?? null);
$heroBanners = active_hero_banners();
$heroAutoSlider = hero_slider_setting('auto_slider') !== '0';
$heroSliderSpeed = max(2500, min(15000, (int) hero_slider_setting('slider_speed')));

/* Flash deal countdown target: admin-configurable, falls back to end of today */
$flashDealEndRaw = hero_slider_setting('flash_deal_end');
$flashDealEndTs = $flashDealEndRaw ? strtotime($flashDealEndRaw) : false;
if ($flashDealEndTs === false || $flashDealEndTs <= time()) {
    $flashDealEndTs = strtotime('today 23:59:59');
}

/* Build the actual slides the hero slider will render. Prefer admin-managed
   hero banners; if none are configured, fall back to featured products so
   the slider is always populated and functional. */
$heroSlides = [];
if ($heroBanners) {
    foreach ($heroBanners as $b) {
        $bid = (int) ($b['id'] ?? 0);
        $desktopImg = product_image($b['image'] ?? '');
        $placeholder = 'assets/images/product-placeholder.svg';
        if ($desktopImg === $placeholder && !empty($b['product_image'])) {
            $desktopImg = product_image($b['product_image']);
        }
        $mobileImg = !empty($b['mobile_image']) ? product_image($b['mobile_image']) : $desktopImg;
        $link = trim((string) ($b['button_link'] ?? ''));
        if ($link === '') {
            $link = !empty($b['product_id']) ? 'product.php?id=' . (int) $b['product_id'] : 'products.php';
        }
        $heroSlides[] = [
            'id'           => $bid,
            'title'        => (string) ($b['title'] ?? 'Featured Product'),
            'tagline'      => (string) ($b['subtitle'] ?? ''),
            'image'        => $desktopImg,
            'mobile_image' => $mobileImg,
            'price'        => (float) ($b['price'] ?? 0),
            'discount'     => max(0, (int) ($b['discount'] ?? 0)),
            'cta_text'     => (string) ($b['button_text'] ?? 'Shop Now'),
            'link'         => $bid > 0 ? ('hero_track.php?action=click&id=' . $bid . '&to=' . urlencode($link)) : $link,
        ];
    }
} else {
    foreach (array_slice($heroProducts, 0, 5) as $hp) {
        $img = home_product_image($hp);
        $heroSlides[] = [
            'id'           => 0,
            'title'        => (string) ($hp['name'] ?? 'Featured Product'),
            'tagline'      => 'Discover the latest electronics with sharp deals, secure checkout, and fast delivery.',
            'image'        => $img,
            'mobile_image' => $img,
            'price'        => (float) ($hp['price'] ?? 0),
            'discount'     => home_discount($hp),
            'cta_text'     => 'Shop Now',
            'link'         => 'product.php?id=' . (int) ($hp['product_id'] ?? 0),
        ];
    }
    if (!$heroSlides) {
        $heroSlides[] = [
            'id' => 0,
            'title' => 'Technology That Connects You to the Future',
            'tagline' => 'Discover the latest electronics with sharp deals, secure checkout, and fast delivery.',
            'image' => 'assets/images/product-placeholder.svg',
            'mobile_image' => 'assets/images/product-placeholder.svg',
            'price' => 0,
            'discount' => 0,
            'cta_text' => 'Shop Now',
            'link' => 'products.php',
        ];
    }
}

function home_product_image(array $p): string {
    $img = $p['display_img'] ?? ($p['image'] ?? '');
    return product_image($img);
}

function home_spec(?string $text): string {
    $clean = trim(strip_tags((string) $text));
    if ($clean === '') {
        return 'Premium electronics with official warranty';
    }
    return strlen($clean) > 74 ? substr($clean, 0, 74) . '...' : $clean;
}

function home_discount(array $p): int {
    $price = (float) ($p['price'] ?? 0);
    $old = (float) ($p['old_price'] ?? 0);
    return ($old > $price && $old > 0) ? (int) round((($old - $price) / $old) * 100) : 0;
}

function render_home_product_card(array $p, string $label = ''): string {
    $id = (int) $p['product_id'];
    $name = e($p['name']);
    $cat = e($p['cat_name'] ?? 'Electronics');
    $img = e(home_product_image($p));
    $stock = (int) ($p['stock'] ?? 0);
    $stockClass = $stock <= 0 ? 'out' : ($stock <= 5 ? 'low' : '');
    $stockText = $stock <= 0 ? 'Out of stock' : ($stock <= 5 ? 'Only ' . $stock . ' left' : 'In stock');
    $stockIcon = $stock <= 0 ? 'bi-x-circle-fill' : ($stock <= 5 ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill');
    $price = (float) ($p['price'] ?? 0);
    $old = (float) ($p['old_price'] ?? 0);
    $discount = home_discount($p);
    $spec = e(home_spec($p['description'] ?? ''));
    $csrf = e(csrf_token());
    ob_start();
    ?>
    <article class="commerce-card fade-up" data-href="product.php?id=<?= $id ?>">
        <div class="commerce-media">
            <a href="product.php?id=<?= $id ?>" aria-label="View <?= $name ?>">
                <img src="<?= $img ?>" alt="<?= $name ?>" loading="lazy" onerror="this.src='assets/images/product-placeholder.svg'">
            </a>
            <?php if ($discount >= 5): ?><span class="deal-badge">-<?= $discount ?>%</span><?php endif; ?>
            <?php if ($label !== ''): ?><span class="card-label"><?= e($label) ?></span><?php endif; ?>
            <form method="post" action="product.php?id=<?= $id ?>" class="wish-form">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="wishlist">
                <button type="submit" class="icon-action" title="Save to wishlist" aria-label="Save <?= $name ?> to wishlist"><i class="bi bi-heart"></i></button>
            </form>
        </div>
        <div class="commerce-info">
            <div class="commerce-topline">
                <span><?= $cat ?></span>
                <span class="stock-badge <?= $stockClass ?>"><i class="bi <?= $stockIcon ?>"></i> <?= $stockText ?></span>
            </div>
            <a href="product.php?id=<?= $id ?>" class="commerce-name"><?= $name ?></a>
            <?= render_rating_summary((float) ($p['avg_rating'] ?? 0), (int) ($p['review_count'] ?? 0), '.74rem', $id) ?>
            <div class="commerce-price-row">
                <div class="home-price-drop">
                    <?php if ($discount >= 5): ?>
                        <span class="home-price-tag">Price Drop</span>
                    <?php endif; ?>
                    <strong class="home-current-price"><?= money($price) ?></strong>
                    <?php if ($discount >= 5): ?>
                        <div class="home-old-line">
                            <span class="home-old-price"><?= money($old) ?></span>
                            <em>Save <?= $discount ?>%</em>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($stock > 0): ?>
                    <form method="post" action="product.php?id=<?= $id ?>">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="action" value="cart">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="add-mini"><i class="bi bi-bag-plus-fill"></i> Add</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="add-mini" disabled><i class="bi bi-x-circle"></i> Sold</button>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

$categoryColors = [
    ['#e0f2fe', '#0284c7', 'rgba(14,165,233,.18)'],
    ['#dcfce7', '#16a34a', 'rgba(34,197,94,.16)'],
    ['#fef3c7', '#d97706', 'rgba(245,158,11,.17)'],
    ['#fae8ff', '#c026d3', 'rgba(217,70,239,.16)'],
    ['#fee2e2', '#dc2626', 'rgba(239,68,68,.16)'],
    ['#e0e7ff', '#4f46e5', 'rgba(99,102,241,.16)'],
    ['#ccfbf1', '#0f766e', 'rgba(20,184,166,.16)'],
];
?>

<section class="st-first-view">
    <div class="container">
        <div class="st-showcase fade-up">
            <div class="st-hero-panel" data-auto="<?= $heroAutoSlider ? '1' : '0' ?>" data-speed="<?= (int) $heroSliderSpeed ?>">
                <?php if (count($heroSlides) > 1): ?>
                <button class="st-hero-arrow st-hero-arrow-left" type="button" aria-label="Previous featured product"><i class="bi bi-chevron-left"></i></button>
                <?php endif; ?>

                <?php foreach ($heroSlides as $si => $slide):
                    $words = preg_split('/\s+/', trim($slide['title']));
                    $lastWord = count($words) > 1 ? array_pop($words) : '';
                    $titleLead = e(implode(' ', $words));
                ?>
                <div class="st-hero-slide<?= $si === 0 ? ' is-active' : '' ?>" data-slide-index="<?= $si ?>" data-banner-id="<?= (int) $slide['id'] ?>" data-link="<?= e($slide['link']) ?>">
                    <div class="st-hero-copy">
                        <span class="st-eyebrow">SmartTech Store</span>
                        <h1><?= $titleLead ?><?php if ($lastWord !== ''): ?> <span><?= e($lastWord) ?></span><?php endif; ?></h1>
                        <?php if ($slide['tagline'] !== ''): ?><p><?= e($slide['tagline']) ?></p><?php endif; ?>
                        <?php if ($slide['price'] > 0): ?>
                        <div class="st-hero-price">
                            <strong><?= money($slide['price']) ?></strong>
                            <?php if ($slide['discount'] > 0): ?><em>Save <?= (int) $slide['discount'] ?>%</em><?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="st-hero-actions">
                            <a href="<?= e($slide['link']) ?>" class="btn-primary"><?= e($slide['cta_text']) ?></a>
                            <a href="products.php?sort=discount" class="btn-glass">Explore Deals</a>
                        </div>
                    </div>
                    <div class="st-hero-art" aria-hidden="true">
                        <picture>
                            <?php if ($slide['mobile_image'] !== $slide['image']): ?>
                            <source media="(max-width:760px)" srcset="<?= e($slide['mobile_image']) ?>">
                            <?php endif; ?>
                            <img class="st-main-device" src="<?= e($slide['image']) ?>" alt="<?= e($slide['title']) ?>" onerror="this.src='assets/images/product-placeholder.svg'">
                        </picture>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (count($heroSlides) > 1): ?>
                <button class="st-hero-arrow st-hero-arrow-right" type="button" aria-label="Next featured product"><i class="bi bi-chevron-right"></i></button>
                <div class="st-hero-dots" aria-hidden="true">
                    <?php foreach ($heroSlides as $si => $slide): ?>
                    <button type="button" class="<?= $si === 0 ? 'is-active' : '' ?>" data-slide="<?= $si ?>" aria-label="Go to slide <?= $si + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="st-benefit-strip">
                <?php
                $firstViewBenefits = [
                    ['bi-truck', 'Free Shipping', 'On orders over Rs.50k'],
                    ['bi-shield-check', 'Secure Payment', '100% protected'],
                    ['bi-arrow-counterclockwise', 'Easy Returns', '30-day returns'],
                    ['bi-headset', '24/7 Support', 'Dedicated support'],
                ];
                foreach ($firstViewBenefits as [$icon, $title, $desc]): ?>
                <div class="st-benefit">
                    <i class="bi <?= $icon ?>"></i>
                    <div><strong><?= $title ?></strong><small><?= $desc ?></small></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="st-section-line">
                <h2>Shop by Category</h2>
                <a href="products.php">View All Categories</a>
            </div>
            <div class="st-category-row">
                <?php foreach (array_slice($categories, 0, 5) as $i => $cat): ?>
                <?php $catProduct = $featured[$i] ?? ($trending[$i] ?? null); ?>
                <a href="products.php?category=<?= (int) $cat['category_id'] ?>" class="st-category-card">
                    <div>
                        <strong><?= e($cat['name']) ?></strong>
                        <small>Up to <?= 20 + ($i * 5) ?>% Off</small>
                    </div>
                    <?php if ($catProduct): ?>
                    <img src="<?= e(home_product_image($catProduct)) ?>" alt="<?= e($cat['name']) ?>" onerror="this.src='assets/images/product-placeholder.svg'">
                    <?php else: ?>
                    <span><i class="bi <?= e(category_icon($cat['name'])) ?>"></i></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="st-section-line">
                <h2>Best Selling Products</h2>
                <a href="products.php?sort=rating">View All</a>
            </div>
            <div class="st-product-row">
                <?php foreach (array_slice($trending ?: $featured, 0, 6) as $i => $p): echo render_home_product_card($p, $i === 0 ? 'New' : ''); endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php if ($flashDeals): ?>
<section class="deal-zone">
    <div class="container">
        <div class="deal-panel fade-up">
            <div class="deal-copy">
                <span class="section-label"><i class="bi bi-lightning-charge-fill"></i> Flash deals</span>
                <h2>Limited-time electronics offers</h2>
                <div class="deal-timer" aria-label="Flash sale countdown" data-end="<?= $flashDealEndTs * 1000 ?>">
                    <span><b id="th">00</b><small>Hrs</small></span>
                    <span><b id="tm">00</b><small>Min</small></span>
                    <span><b id="ts">00</b><small>Sec</small></span>
                </div>
                <a href="products.php?sort=discount" class="btn-primary"><i class="bi bi-tag-fill"></i> View Deals</a>
            </div>
            <div class="deal-products">
                <?php foreach ($flashDeals as $deal): ?>
                    <a href="product.php?id=<?= (int) $deal['product_id'] ?>" class="deal-strip-card">
                        <img src="<?= e(home_product_image($deal)) ?>" alt="<?= e($deal['name']) ?>" onerror="this.src='assets/images/product-placeholder.svg'">
                        <div>
                            <span>-<?= home_discount($deal) ?>%</span>
                            <strong><?= e($deal['name']) ?></strong>
                            <em><?= money((float) $deal['price']) ?></em>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section-pad" id="featuredProducts">
    <div class="container">
        <div class="section-head commerce-head fade-up">
            <div>
                <span class="section-label">Featured products</span>
                <h2 class="section-title">Ready to ship now</h2>
            </div>
            <a href="products.php" class="btn-secondary btn-sm">View All <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="commerce-grid">
            <?php foreach ($featured as $i => $p): echo render_home_product_card($p, $i < 2 ? 'New' : ''); endforeach; ?>
        </div>
    </div>
</section>

<?php if ($trending): ?>
<section class="trending-zone">
    <div class="container">
        <div class="section-head commerce-head fade-up">
            <div>
                <span class="section-label">Trending now</span>
                <h2 class="section-title">Best sellers and recommended picks</h2>
            </div>
            <a href="products.php?sort=rating" class="btn-secondary btn-sm">Explore <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="trend-rail fade-up stagger-1">
            <?php foreach ($trending as $p): echo render_home_product_card($p, 'Hot'); endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="category-showcase section-pad">
    <div class="container">
        <div class="section-head commerce-head fade-up">
            <div>
                <span class="section-label">Shop by category</span>
                <h2 class="section-title">Find your next upgrade fast</h2>
            </div>
        </div>
        <div class="category-board fade-up stagger-1">
            <?php foreach (array_slice($categories, 0, 7) as $i => $cat): [$soft, $color, $glow] = $categoryColors[$i % count($categoryColors)]; ?>
                <a href="products.php?category=<?= (int) $cat['category_id'] ?>" class="category-tile" style="--cat-bg:<?= $soft ?>;--cat-color:<?= $color ?>;--cat-glow:<?= $glow ?>;">
                    <span><i class="bi <?= e(category_icon($cat['name'])) ?>"></i></span>
                    <div>
                        <strong><?= e($cat['name']) ?></strong>
                        <small><?= (int) $cat['product_count'] ?> products</small>
                    </div>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="trust-commerce">
    <div class="container trust-commerce-grid fade-up">
        <?php
        $trustItems = [
            ['bi-truck-front-fill', 'Fast delivery', 'Island-wide shipping'],
            ['bi-shield-lock-fill', 'Secure payment', 'Protected checkout'],
            ['bi-patch-check-fill', 'Genuine products', 'Verified electronics'],
            ['bi-award-fill', 'Warranty support', 'Official coverage'],
            ['bi-headset', 'Customer service', 'Human help desk'],
        ];
        foreach ($trustItems as [$icon, $title, $desc]): ?>
            <div class="trust-commerce-item">
                <span><i class="bi <?= $icon ?>"></i></span>
                <strong><?= $title ?></strong>
                <small><?= $desc ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="final-cta">
    <div class="container fade-up">
        <div class="upgrade-banner">
            <div>
                <span class="section-label">Upgrade your tech</span>
                <h2>Fresh phones, laptops, audio, gaming gear and accessories.</h2>
            </div>
            <a href="products.php" class="btn-primary btn-lg"><i class="bi bi-grid-fill"></i> Start Shopping</a>
        </div>
    </div>
</section>

<style>
.deal-board-hero{padding:34px 0 22px;background:radial-gradient(circle at 20% 0,rgba(59,130,246,.16),transparent 32%),linear-gradient(180deg,#050b16 0%,var(--bg) 100%);border-bottom:1px solid var(--border)}.deal-board{display:grid;grid-template-columns:270px minmax(250px,1.05fr) minmax(480px,1.7fr);gap:14px;align-items:stretch}.deal-board-copy,.deal-main-card,.deal-mini-card{border:1px solid rgba(255,255,255,.1);background:linear-gradient(160deg,rgba(255,255,255,.075),rgba(255,255,255,.03));border-radius:18px;box-shadow:0 18px 46px rgba(0,0,0,.22)}.deal-board-copy{padding:24px;display:flex;flex-direction:column;justify-content:center;min-height:310px}.deal-board-copy h1{font-size:clamp(1.8rem,3vw,3.1rem);line-height:.98;margin:12px 0 18px;letter-spacing:0}.deal-board-copy .hero-actions{margin-top:0;gap:10px}.deal-board-copy .btn-primary,.deal-board-copy .btn-glass{min-height:42px;padding:10px 14px;border-radius:12px;font-size:.84rem}.deal-main-card{position:relative;overflow:hidden;color:var(--text);display:flex;flex-direction:column;justify-content:space-between;padding:18px;min-height:310px}.deal-main-card:hover,.deal-mini-card:hover{transform:translateY(-4px);border-color:rgba(96,165,250,.38);color:var(--text)}.deal-main-card img{height:180px;width:100%;object-fit:contain;filter:drop-shadow(0 18px 26px rgba(0,0,0,.3));margin:8px 0 12px}.deal-main-info span{display:block;color:var(--blue2);font-size:.68rem;font-weight:900;text-transform:uppercase;letter-spacing:.08em}.deal-main-info strong{display:block;color:var(--text);font-family:'Outfit',sans-serif;font-size:1.1rem;line-height:1.2;margin-top:5px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.deal-main-info em,.deal-mini-card em{display:block;color:#93c5fd;font-style:normal;font-family:'Outfit',sans-serif;font-weight:900;margin-top:8px}.deal-mini-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}.deal-mini-card{position:relative;color:var(--text);padding:14px;min-width:0;display:flex;flex-direction:column;justify-content:space-between;min-height:310px}.deal-mini-card span{position:absolute;top:10px;left:10px;border-radius:999px;background:linear-gradient(135deg,#ef4444,#f97316);color:#fff;padding:3px 8px;font-size:.66rem;font-weight:900}.deal-mini-card img{height:130px;width:100%;object-fit:contain;margin:14px 0 10px;filter:drop-shadow(0 14px 18px rgba(0,0,0,.26))}.deal-mini-card strong{color:var(--text);font-family:'Outfit',sans-serif;font-size:.86rem;line-height:1.25;min-height:2.5em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.deal-mini-card em{font-size:.9rem;color:#93c5fd}.quick-cats{padding-top:22px!important}.commerce-grid{grid-template-columns:repeat(5,1fr)!important;gap:14px!important}.commerce-media{height:176px!important}.commerce-info{padding:13px!important}.commerce-name{font-size:.9rem!important;min-height:2.3em!important;-webkit-line-clamp:2}.commerce-topline{margin-bottom:7px!important}.commerce-price-row{margin-top:10px!important}.home-current-price{font-size:1.08rem!important}.home-price-tag{font-size:.58rem!important}.home-old-line .home-old-price{font-size:.74rem!important}.home-old-line em{font-size:.6rem!important}.add-mini{height:34px!important;padding:0 10px!important;font-size:.78rem}.deal-panel{grid-template-columns:250px 1fr!important;padding:20px!important}.deal-products{grid-template-columns:repeat(5,1fr)!important}.deal-strip-card img{height:92px!important}.deal-strip-card strong{font-size:.76rem!important;min-height:2.4em!important}[data-theme="light"] .deal-board-hero{background:linear-gradient(180deg,#f6f9ff 0%,#eef4ff 100%);border-bottom-color:rgba(15,23,42,.08)}[data-theme="light"] .deal-board-copy,[data-theme="light"] .deal-main-card,[data-theme="light"] .deal-mini-card{background:#fff;border-color:rgba(15,23,42,.08);box-shadow:0 14px 34px rgba(15,23,42,.08)}[data-theme="light"] .deal-main-info strong,[data-theme="light"] .deal-mini-card strong{color:#0f172a}[data-theme="light"] .deal-main-info em,[data-theme="light"] .deal-mini-card em{color:#1d4ed8}
@media(max-width:1180px){.deal-board{grid-template-columns:1fr}.deal-board-copy{min-height:auto}.deal-mini-grid{grid-template-columns:repeat(5,1fr)}.commerce-grid{grid-template-columns:repeat(3,1fr)!important}.deal-products{grid-template-columns:repeat(3,1fr)!important}}
@media(max-width:820px){.deal-mini-grid{grid-template-columns:repeat(2,1fr)}.deal-mini-card,.deal-main-card{min-height:240px}.deal-main-card img,.deal-mini-card img{height:120px}.commerce-grid{grid-template-columns:repeat(2,1fr)!important}.commerce-media{height:170px!important}.deal-products{grid-template-columns:repeat(2,1fr)!important}.deal-panel{grid-template-columns:1fr!important}.deal-copy{display:flex;flex-direction:column;text-align:center;align-items:center}.deal-copy h2{font-size:1.5rem!important}.deal-timer{justify-content:center}.deal-timer span{width:58px;height:52px}}
@media(max-width:520px){.deal-board-hero{padding:20px 0 14px}.deal-board{gap:10px}.deal-board-copy{padding:18px}.deal-main-card{min-height:230px}.deal-mini-grid{grid-template-columns:repeat(2,1fr);gap:10px}.deal-mini-card{min-height:210px;padding:12px}.deal-mini-card img{height:96px}.deal-mini-card strong{font-size:.78rem}.commerce-grid{grid-template-columns:repeat(2,1fr)!important;gap:10px!important}.commerce-media{height:122px!important}.commerce-info{padding:10px!important}.commerce-name{font-size:.76rem!important;min-height:2.3em!important}.commerce-price-row{margin-top:8px!important}.home-current-price{font-size:.9rem!important}.add-mini{height:32px!important;padding:0 8px!important;font-size:.7rem!important}}
.store-hero{max-width:1380px;margin:0 auto;padding:42px 24px 30px;display:grid;grid-template-columns:minmax(0,.88fr) minmax(520px,1.12fr);gap:28px;align-items:stretch;min-height:620px;background:radial-gradient(circle at 74% 10%,rgba(34,211,238,.14),transparent 34%),radial-gradient(circle at 18% 70%,rgba(59,130,246,.16),transparent 34%)}
.hero-copy{border:1px solid var(--border);background:linear-gradient(145deg,rgba(255,255,255,.075),rgba(255,255,255,.025));border-radius:22px;padding:52px;display:flex;flex-direction:column;justify-content:center;position:relative;overflow:hidden}
.hero-copy:before{content:"";position:absolute;inset:0;background:linear-gradient(135deg,rgba(96,165,250,.08),transparent 42%,rgba(16,185,129,.07));pointer-events:none}
.hero-copy>*{position:relative;z-index:1}.hero-kicker{display:inline-flex;align-items:center;gap:8px;width:max-content;color:#7dd3fc;background:rgba(14,165,233,.12);border:1px solid rgba(125,211,252,.24);border-radius:999px;padding:7px 14px;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;margin-bottom:22px}
.hero-copy h1{font-size:clamp(2.7rem,5vw,5.6rem);line-height:.94;letter-spacing:0;font-weight:900;max-width:650px;margin:0 0 22px}.hero-copy p{color:var(--text2);font-size:1.03rem;max-width:560px;margin:0 0 30px;line-height:1.75}.hero-actions{display:flex;gap:12px;flex-wrap:wrap;align-items:center}.btn-glass{display:inline-flex;align-items:center;gap:8px;padding:13px 18px;border:1px solid var(--border2);border-radius:13px;background:rgba(255,255,255,.06);color:var(--text);font-family:'Outfit',sans-serif;font-weight:800}.btn-glass:hover{background:rgba(255,255,255,.1);color:var(--text);transform:translateY(-1px)}
.hero-metrics{display:flex;gap:22px;flex-wrap:wrap;margin-top:34px}.hero-metrics span{color:var(--text3);font-size:.76rem;text-transform:uppercase;letter-spacing:.07em}.hero-metrics strong{display:block;color:var(--text);font-family:'Outfit',sans-serif;font-size:1.55rem;letter-spacing:0;text-transform:none}
.hero-stage{display:grid;grid-template-columns:1fr 190px;gap:14px}.hero-product-main{min-height:100%;border-radius:24px;border:1px solid rgba(255,255,255,.12);background:linear-gradient(160deg,#111827,#07111f 54%,#0b1930);position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;padding:34px;color:#fff;box-shadow:0 24px 90px rgba(0,0,0,.34)}.hero-product-main:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 55% 32%,rgba(96,165,250,.28),transparent 36%),linear-gradient(180deg,transparent 52%,rgba(0,0,0,.72));pointer-events:none}.hero-product-main img{max-height:390px;width:min(86%,560px);object-fit:contain;filter:drop-shadow(0 28px 34px rgba(0,0,0,.55));transition:transform .35s ease}.hero-product-main:hover img{transform:scale(1.04) translateY(-4px)}.hero-product-main div{position:absolute;left:26px;right:26px;bottom:24px}.hero-product-main span,.hero-mini-card span{display:block;color:rgba(255,255,255,.62);font-size:.76rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em}.hero-product-main strong{display:block;color:#fff;font-family:'Outfit',sans-serif;font-size:1.45rem;line-height:1.16;margin-top:6px}.hero-product-main em{display:block;color:#93c5fd;font-style:normal;font-family:'Outfit',sans-serif;font-size:1.2rem;font-weight:900;margin-top:8px}.hero-sale{position:absolute!important;top:22px;left:22px;z-index:2;color:#fff!important;background:linear-gradient(135deg,#ef4444,#f97316);padding:7px 12px;border-radius:999px;box-shadow:0 12px 32px rgba(239,68,68,.35)}
.hero-mini-grid{display:grid;gap:14px}.hero-mini-card{border:1px solid var(--border);background:rgba(255,255,255,.055);border-radius:18px;padding:14px;display:flex;flex-direction:column;justify-content:space-between;min-height:0;color:var(--text);overflow:hidden}.hero-mini-card:hover{border-color:rgba(96,165,250,.35);transform:translateY(-3px);background:rgba(96,165,250,.08)}.hero-mini-card img{height:96px;width:100%;object-fit:contain;margin-bottom:10px;filter:drop-shadow(0 12px 18px rgba(0,0,0,.34))}.hero-mini-card span{color:var(--text2);text-transform:none;letter-spacing:0;line-height:1.35}.hero-mini-card strong{color:var(--text);font-family:'Outfit',sans-serif;margin-top:5px}
.quick-cats{padding:8px 0 36px}.quick-cat-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:12px}.quick-cat{min-height:122px;border:1px solid var(--border);border-radius:16px;background:linear-gradient(145deg,var(--card),rgba(255,255,255,.035));padding:16px 12px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:var(--text);box-shadow:0 12px 36px rgba(0,0,0,.16)}.quick-cat:hover{transform:translateY(-4px);border-color:var(--cat-color);box-shadow:0 18px 44px var(--cat-glow)}.quick-cat span,.category-tile span{width:46px;height:46px;border-radius:13px;background:var(--cat-bg);color:var(--cat-color);display:flex;align-items:center;justify-content:center;font-size:1.25rem;margin-bottom:10px}.quick-cat strong{font-family:'Outfit',sans-serif;color:var(--text);font-size:.84rem;line-height:1.18}.quick-cat small{color:var(--text3);font-size:.7rem;margin-top:4px}
.commerce-head{display:flex;align-items:end;justify-content:space-between;gap:18px;flex-wrap:wrap}.commerce-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}.commerce-card{background:linear-gradient(180deg,rgba(255,255,255,.062),rgba(255,255,255,.027));border:1px solid var(--border);border-radius:18px;overflow:hidden;position:relative;transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease;cursor:pointer}.commerce-card:hover{transform:translateY(-6px);border-color:rgba(96,165,250,.34);box-shadow:0 24px 60px rgba(0,0,0,.25)}.commerce-media{height:236px;background:radial-gradient(circle at 50% 35%,rgba(96,165,250,.16),transparent 46%),linear-gradient(180deg,var(--bg3),var(--card));position:relative;display:flex;align-items:center;justify-content:center;overflow:hidden}.commerce-media img{width:88%;height:84%;object-fit:contain;transition:transform .28s ease;filter:drop-shadow(0 16px 18px rgba(0,0,0,.28))}.commerce-card:hover .commerce-media img{transform:scale(1.06)}.deal-badge,.card-label{position:absolute;top:12px;left:12px;border-radius:999px;padding:5px 9px;font-size:.68rem;font-family:'Outfit',sans-serif;font-weight:900;color:#fff;background:linear-gradient(135deg,#ef4444,#f97316)}.card-label{left:auto;right:52px;background:rgba(59,130,246,.9)}.wish-form{position:absolute;top:10px;right:10px}.icon-action{width:34px;height:34px;border-radius:50%;border:1px solid rgba(255,255,255,.16);background:rgba(4,6,14,.7);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;backdrop-filter:blur(10px)}.icon-action:hover{background:#ef4444;border-color:#ef4444}.commerce-info{padding:16px}.commerce-topline{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}.commerce-topline>span:first-child{color:var(--blue2);font-size:.68rem;text-transform:uppercase;letter-spacing:.08em;font-weight:900}.commerce-name{display:block;color:var(--text);font-family:'Outfit',sans-serif;font-size:1rem;font-weight:800;line-height:1.25;min-height:2.5em}.commerce-spec{color:var(--text2);font-size:.78rem;line-height:1.5;margin:8px 0 0;min-height:2.35em}.commerce-price-row{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:14px}.commerce-price-row strong{display:block;color:var(--text);font-family:'Outfit',sans-serif;font-size:1.12rem}.commerce-price-row span{color:var(--text3);font-size:.78rem;text-decoration:line-through}.add-mini{height:38px;border:0;border-radius:11px;background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff;font-family:'Outfit',sans-serif;font-weight:900;padding:0 13px;display:inline-flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap}.add-mini:hover{filter:brightness(1.08);transform:translateY(-1px)}.add-mini:disabled{opacity:.55;cursor:not-allowed;transform:none}.stock-badge{display:inline-flex!important;align-items:center;gap:4px;border-radius:999px;padding:4px 8px;background:var(--green-soft);color:var(--green);font-size:.65rem!important;font-weight:800;white-space:nowrap}.stock-badge.low{background:var(--orange-soft);color:var(--orange)}.stock-badge.out{background:rgba(239,68,68,.12);color:var(--red)}
.deal-zone{padding:18px 0 34px}.deal-panel{border:1px solid rgba(255,255,255,.1);border-radius:22px;background:linear-gradient(135deg,#101827,#111b33 50%,#07111f);display:grid;grid-template-columns:330px 1fr;gap:20px;padding:24px;overflow:hidden}.deal-copy h2{font-size:2rem;line-height:1.05;margin:8px 0 18px}.deal-timer{display:flex;gap:8px;margin-bottom:20px}.deal-timer span{width:64px;height:58px;border:1px solid rgba(255,255,255,.1);border-radius:12px;background:rgba(255,255,255,.06);display:flex;flex-direction:column;align-items:center;justify-content:center}.deal-timer b{font-family:'Outfit',sans-serif;font-size:1.2rem}.deal-timer small{color:var(--text3);font-size:.65rem;text-transform:uppercase}.deal-products{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.deal-strip-card{background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.1);border-radius:16px;padding:12px;color:#fff}.deal-strip-card:hover{transform:translateY(-3px);border-color:rgba(96,165,250,.42);color:#fff}.deal-strip-card img{height:110px;width:100%;object-fit:contain;margin-bottom:10px}.deal-strip-card span{color:#fca5a5;font-size:.72rem;font-weight:900}.deal-strip-card strong{display:block;color:#fff;font-size:.82rem;line-height:1.35;min-height:2.7em}.deal-strip-card em{display:block;color:#93c5fd;font-style:normal;font-family:'Outfit',sans-serif;font-weight:900;margin-top:6px}
.trending-zone{padding:0 0 72px}.trend-rail{display:grid;grid-auto-flow:column;grid-auto-columns:270px;gap:16px;overflow-x:auto;overscroll-behavior-inline:contain;scroll-snap-type:inline mandatory;padding:4px 4px 18px}.trend-rail .commerce-card{scroll-snap-align:start}.trend-rail .commerce-media{height:210px}
.category-showcase{padding-top:0}.category-board{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.category-tile{min-height:130px;border:1px solid var(--border);border-radius:18px;background:var(--card);padding:18px;display:flex;align-items:center;gap:14px;color:var(--text);position:relative;overflow:hidden}.category-tile:before{content:"";position:absolute;inset:auto -20% -70% 25%;height:120px;background:var(--cat-glow);filter:blur(32px)}.category-tile:hover{transform:translateY(-4px);border-color:var(--cat-color);color:var(--text)}.category-tile span{margin:0;flex:0 0 46px}.category-tile strong{display:block;font-family:'Outfit',sans-serif;font-size:1rem}.category-tile small{color:var(--text2)}.category-tile>i{margin-left:auto;color:var(--text3)}
.trust-commerce{padding:28px 0;background:var(--bg2);border-top:1px solid var(--border);border-bottom:1px solid var(--border)}.trust-commerce-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}.trust-commerce-item{display:flex;align-items:center;gap:12px;border:1px solid var(--border);border-radius:15px;background:rgba(255,255,255,.035);padding:16px}.trust-commerce-item span{width:42px;height:42px;border-radius:12px;background:var(--blue-glow);color:var(--blue2);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}.trust-commerce-item strong{display:block;font-family:'Outfit',sans-serif;font-size:.86rem}.trust-commerce-item small{display:block;color:var(--text2);font-size:.72rem}.final-cta{padding:56px 0 76px}.upgrade-banner{border:1px solid var(--border);border-radius:22px;background:radial-gradient(circle at 82% 30%,rgba(16,185,129,.14),transparent 32%),linear-gradient(135deg,var(--card),var(--bg3));padding:34px;display:flex;align-items:center;justify-content:space-between;gap:20px}.upgrade-banner h2{font-size:clamp(1.45rem,3vw,2.35rem);max-width:760px;margin:0}
[data-theme="light"] .hero-product-main{background:linear-gradient(160deg,#eff6ff,#dbeafe 54%,#f8fafc);color:#0f172a}.hero-product-main strong,[data-theme="light"] .hero-product-main em{color:inherit}[data-theme="light"] .hero-product-main span{color:#475569}[data-theme="light"] .hero-product-main:before{background:radial-gradient(circle at 55% 32%,rgba(37,99,235,.22),transparent 36%),linear-gradient(180deg,transparent 54%,rgba(255,255,255,.82))}[data-theme="light"] .deal-panel{background:linear-gradient(135deg,#f8fafc,#eff6ff 50%,#ecfeff);border-color:var(--border)}[data-theme="light"] .deal-copy h2,[data-theme="light"] .deal-timer b,[data-theme="light"] .deal-strip-card strong{color:#0f172a}[data-theme="light"] .deal-strip-card{background:rgba(255,255,255,.75);border-color:var(--border)}
.home-price-drop{display:flex;flex-direction:column;align-items:flex-start;gap:4px;min-width:0}.home-price-tag{display:inline-flex!important;align-items:center;width:max-content;color:#22c55e!important;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.22);border-radius:999px;padding:2px 8px;font-family:'Outfit',sans-serif;font-size:.64rem!important;font-weight:900!important;text-transform:uppercase;letter-spacing:.04em;text-decoration:none!important}.home-current-price{display:block;color:var(--text)!important;font-family:'Outfit',sans-serif;font-size:1.24rem!important;font-weight:900!important;line-height:1.05;letter-spacing:0;text-decoration:none!important}.home-old-line{display:flex;align-items:center;gap:8px;flex-wrap:wrap;line-height:1.2}.home-old-line .home-old-price{display:inline-flex;color:var(--text2)!important;font-size:.82rem!important;font-weight:600;text-decoration:line-through!important;text-decoration-thickness:1px;text-decoration-color:rgba(148,163,184,.78)}.home-old-line em{font-style:normal;color:#fff;background:linear-gradient(135deg,#16a34a,#059669);border-radius:999px;padding:2px 8px;font-family:'Outfit',sans-serif;font-size:.68rem;font-weight:900;white-space:nowrap}.commerce-price-row{align-items:flex-end}.commerce-media img{object-fit:contain!important}[data-theme="light"] .home-current-price{color:#0f172a!important}[data-theme="light"] .home-price-tag{color:#047857!important;background:rgba(5,150,105,.09);border-color:rgba(5,150,105,.2)}
@media(max-width:1180px){.store-hero{grid-template-columns:1fr;min-height:auto}.hero-stage{min-height:520px}.quick-cat-grid{grid-template-columns:repeat(4,1fr)}.commerce-grid{grid-template-columns:repeat(3,1fr)}.deal-panel{grid-template-columns:1fr}.trust-commerce-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:820px){.store-hero{padding:24px 16px}.hero-copy{padding:34px 24px}.hero-stage{grid-template-columns:1fr;min-height:auto}.hero-product-main{min-height:390px}.hero-mini-grid{grid-template-columns:repeat(3,1fr)}.quick-cat-grid{grid-template-columns:repeat(3,1fr)}.commerce-grid{grid-template-columns:repeat(2,1fr)}.deal-products{grid-template-columns:repeat(2,1fr)}.category-board{grid-template-columns:repeat(2,1fr)}.trust-commerce-grid{grid-template-columns:repeat(2,1fr)}.upgrade-banner{align-items:flex-start;flex-direction:column}.commerce-media{height:210px}}
@media(max-width:560px){.hero-copy h1{font-size:2.55rem}.hero-actions a{width:100%;justify-content:center}.hero-metrics{gap:16px}.hero-mini-grid{grid-template-columns:1fr}.quick-cat-grid{grid-template-columns:repeat(2,1fr)}.commerce-grid{grid-template-columns:1fr}.deal-products{grid-template-columns:1fr}.deal-panel{padding:18px}.category-board{grid-template-columns:1fr}.trust-commerce-grid{grid-template-columns:1fr}.trend-rail{grid-auto-columns:84vw}.quick-cat{min-height:108px}.hero-product-main{min-height:340px;padding:22px}.hero-product-main img{max-height:250px}}

/* SmartTech first-view redesign */
.st-first-view{padding:28px 0 34px;background:linear-gradient(180deg,#050814 0%,#07101f 56%,var(--bg) 100%)}
.st-first-view .container{max-width:1440px}.st-showcase{overflow:hidden;border:1px solid rgba(255,255,255,.1);border-radius:8px;background:#07101d;box-shadow:0 26px 90px rgba(0,0,0,.36)}
.st-hero-panel{position:relative;min-height:440px;overflow:visible;background:radial-gradient(circle at 72% 42%,rgba(74,36,150,.72),transparent 31%),radial-gradient(circle at 58% 54%,rgba(37,99,235,.58),transparent 28%),linear-gradient(95deg,#071321 0%,#080d19 45%,#171022 100%)}.st-hero-slide{position:absolute;inset:0;display:grid;grid-template-columns:minmax(280px,.85fr) minmax(360px,1.15fr);align-items:center;gap:20px;padding:46px 92px 48px;opacity:0;visibility:hidden;transition:opacity .5s ease,visibility .5s ease;z-index:0;cursor:pointer}.st-hero-slide.is-active{opacity:1;visibility:visible;z-index:1}
.st-hero-panel:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(4,8,18,.8),transparent 46%,rgba(255,255,255,.02));pointer-events:none}.st-hero-copy,.st-hero-art,.st-hero-arrow,.st-hero-dots{position:relative;z-index:1}.st-eyebrow{display:block;margin-bottom:10px;color:#8ab8ff;font-family:'Outfit',sans-serif;font-weight:900;font-size:.76rem;letter-spacing:.08em;text-transform:uppercase}.st-hero-copy h1{max-width:430px;margin:0;color:#fff;font-size:clamp(2.05rem,3.35vw,3.7rem);line-height:1.02;font-weight:900;letter-spacing:0}.st-hero-copy h1 span{color:#3b82f6}.st-hero-copy p{max-width:360px;margin:16px 0 20px;color:rgba(226,232,240,.82);font-size:.95rem;line-height:1.65}.st-hero-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.st-hero-actions .btn-primary,.st-hero-actions .btn-glass{min-height:44px;padding:11px 22px;border-radius:7px;font-size:.86rem}.st-hero-actions .btn-glass{background:rgba(255,255,255,.16);border:1.5px solid rgba(255,255,255,.55);color:#fff;backdrop-filter:blur(6px);box-shadow:0 2px 14px rgba(0,0,0,.25)}.st-hero-actions .btn-glass:hover{background:rgba(255,255,255,.28);border-color:rgba(255,255,255,.75)}.st-hero-art{min-height:270px;display:flex;align-items:center;justify-content:center}.st-main-device{width:min(78%,560px);max-height:280px;object-fit:contain;filter:drop-shadow(0 28px 38px rgba(0,0,0,.58))}.st-hero-art picture{display:contents}.st-hero-price{display:flex;align-items:baseline;gap:10px;margin:14px 0 0}.st-hero-price strong{color:#fff;font-family:'Outfit',sans-serif;font-size:1.35rem;font-weight:900}.st-hero-price em{color:#4ade80;font-style:normal;font-weight:800;font-size:.82rem}.st-hero-arrow{position:absolute;top:50%;width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,.16);background:rgba(255,255,255,.08);color:#fff;display:flex;align-items:center;justify-content:center;transform:translateY(-50%);backdrop-filter:blur(12px);cursor:pointer;z-index:3}.st-hero-arrow-left{left:36px}.st-hero-arrow-right{right:36px}.st-hero-dots{position:absolute;left:50%;bottom:22px;display:flex;gap:10px;transform:translateX(-50%)}.st-hero-dots{z-index:3}.st-hero-dots button{width:22px;height:6px;padding:0;border:0;border-radius:999px;background:#fff;opacity:.55;cursor:pointer;transition:width .22s ease,background .22s ease,opacity .22s ease}.st-hero-dots button.is-active{width:28px;background:#2f87ff;opacity:1}.st-benefit-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin:16px 68px 20px;border:1px solid rgba(255,255,255,.07);border-radius:8px;background:rgba(255,255,255,.045)}.st-benefit{min-width:0;display:flex;align-items:center;gap:14px;padding:16px 22px;border-right:1px solid rgba(255,255,255,.08)}.st-benefit:last-child{border-right:0}.st-benefit i{font-size:1.45rem;color:#8bbcff}.st-benefit strong{display:block;color:#fff;font-family:'Outfit',sans-serif;font-size:.88rem;line-height:1.2}.st-benefit small{display:block;color:rgba(226,232,240,.62);font-size:.72rem;margin-top:2px;white-space:nowrap}.st-section-line{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 68px 12px}.st-section-line h2{font-size:1rem;color:#fff;margin:0;letter-spacing:0}.st-section-line a{color:#9cc5ff;font-size:.76rem;font-weight:800}.st-category-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin:0 68px 24px}.st-category-card{min-height:84px;display:flex;align-items:center;justify-content:space-between;gap:10px;overflow:hidden;border:1px solid rgba(255,255,255,.07);border-radius:8px;background:linear-gradient(145deg,rgba(255,255,255,.07),rgba(255,255,255,.035));padding:14px;color:#fff}.st-category-card:hover{border-color:rgba(96,165,250,.38);color:#fff;transform:translateY(-2px)}.st-category-card strong{display:block;color:#fff;font-family:'Outfit',sans-serif;font-size:.82rem;line-height:1.2}.st-category-card small{display:block;color:rgba(226,232,240,.66);font-size:.68rem;margin-top:3px}.st-category-card img{width:42%;height:70px;object-fit:contain;filter:drop-shadow(0 12px 16px rgba(0,0,0,.34))}.st-category-card span{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:rgba(59,130,246,.15);color:#8bbcff}.st-product-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin:0 68px 28px}.st-product-row .commerce-card{border-radius:8px;background:linear-gradient(180deg,rgba(255,255,255,.075),rgba(255,255,255,.035));box-shadow:none}.st-product-row .commerce-media{height:148px!important;background:linear-gradient(180deg,#121b2c,#0d1524)!important}.st-product-row .commerce-info{padding:12px!important}.st-product-row .commerce-topline{display:none}.st-product-row .commerce-name{font-size:.82rem!important;min-height:2.25em!important;line-height:1.25}.st-product-row .rating-summary{font-size:.68rem!important}.st-product-row .commerce-price-row{margin-top:8px!important;align-items:flex-end}.st-product-row .home-current-price{font-size:1rem!important;color:#ff7a8b!important}.st-product-row .home-price-tag,.st-product-row .home-old-line{display:none!important}.st-product-row .add-mini{display:none}.st-product-row .deal-badge{top:9px;left:9px}.st-product-row .card-label{top:9px;right:auto;left:9px;background:#16a34a}.st-product-row .wish-form{display:none}
[data-theme="light"] .st-first-view{background:#f3f7ff}
@media(max-width:1180px){.st-hero-panel{min-height:680px}.st-hero-slide{grid-template-columns:1fr;padding:40px 58px 56px;text-align:center}.st-hero-copy{margin:0 auto}.st-hero-copy h1,.st-hero-copy p{margin-left:auto;margin-right:auto}.st-hero-actions{justify-content:center}.st-benefit-strip,.st-section-line,.st-category-row,.st-product-row{margin-left:28px;margin-right:28px}.st-benefit-strip{grid-template-columns:repeat(2,1fr)}.st-benefit:nth-child(2){border-right:0}.st-benefit:nth-child(-n+2){border-bottom:1px solid rgba(255,255,255,.08)}.st-category-row{grid-template-columns:repeat(3,1fr)}.st-product-row{grid-template-columns:repeat(3,1fr)}.st-product-row .commerce-media{height:170px!important}}
@media(max-width:760px){.st-first-view{padding:16px 0 26px}.st-first-view .container{padding:0 12px}.st-showcase{border-radius:22px}.st-hero-panel{min-height:auto;overflow:visible}.st-hero-slide{position:relative;inset:auto;display:none;grid-template-columns:1fr;gap:10px;padding:26px 18px 64px;text-align:center;opacity:1;visibility:visible;transition:none}.st-hero-slide.is-active{display:flex;flex-direction:column}.st-hero-copy{order:2}.st-hero-art{order:1;min-height:auto}.st-hero-copy h1{font-size:2rem;max-width:320px;margin:0 auto}.st-hero-copy p{max-width:300px;margin:10px auto 4px;font-size:.82rem}.st-hero-price{justify-content:center}.st-hero-actions{justify-content:center}.st-hero-actions .btn-primary,.st-hero-actions .btn-glass{min-height:40px;padding:10px 16px;font-size:.78rem}.st-main-device{width:auto;max-width:68%;max-height:190px;margin:0 auto}.st-hero-arrow{display:flex;top:auto;bottom:10px;width:34px;height:34px;transform:none}.st-hero-arrow-left{left:14px}.st-hero-arrow-right{right:14px}.st-hero-dots{position:absolute;left:50%;bottom:48px;transform:translateX(-50%)}.st-hero-dots button{width:8px;height:5px}.st-hero-dots button.is-active{width:18px}.st-benefit-strip{grid-template-columns:repeat(3,1fr);margin:14px 12px 18px;border-radius:7px}.st-benefit{display:block;text-align:center;padding:10px 6px;border-right:1px solid rgba(255,255,255,.07);border-bottom:0!important}.st-benefit:nth-child(3){border-right:0}.st-benefit:nth-child(4){display:none}.st-benefit i{font-size:1rem}.st-benefit strong{font-size:.62rem;margin-top:4px}.st-benefit small{font-size:.52rem;white-space:normal;line-height:1.2}.st-section-line{margin:0 12px 10px}.st-section-line h2{font-size:.9rem}.st-section-line a{font-size:.66rem}.st-category-row{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:0 12px 18px}.st-category-card{min-height:96px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:4px;padding:10px 6px}.st-category-card strong{font-size:.66rem;line-height:1.15}.st-category-card small{display:none}.st-category-card img{width:56%;height:38px;margin-top:2px}.st-category-card span{width:36px;height:36px}.st-product-row{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:0 12px 18px}.st-product-row .commerce-media{height:118px!important}.st-product-row .commerce-info{padding:9px!important}.st-product-row .commerce-name{font-size:.72rem!important;min-height:2.5em!important}.st-product-row .home-current-price{font-size:.85rem!important}.st-product-row .rating-summary{font-size:.6rem!important}}
@media(max-width:420px){.st-hero-slide{padding-top:22px}.st-hero-copy h1{font-size:1.72rem;max-width:245px}.st-hero-copy p{font-size:.76rem;max-width:220px}.st-main-device{max-width:74%;max-height:160px}.st-category-row{gap:6px}.st-product-row{gap:6px}}

/* Homepage final polish: keep dark mode dark and readable */
.st-first-view{padding:26px 0 30px;background:linear-gradient(180deg,#050814 0%,#07101f 54%,#04060e 100%)!important}
.st-showcase{background:#07101d!important;color:#eef2ff!important;border-color:rgba(255,255,255,.1)!important}
.st-showcase h1,.st-showcase h2,.st-showcase h3,.st-showcase strong,.st-showcase a.commerce-name{color:#f8fafc!important}
.st-showcase p,.st-showcase small,.st-showcase .rating-summary,.st-showcase .rating-summary span{color:#aebbd0!important}
.st-showcase .bi-star-fill,.st-showcase .bi-star-half,.st-showcase .bi-star{color:#fbbf24!important}
.st-product-row .commerce-card{min-width:0;background:linear-gradient(180deg,#131c2c 0%,#101827 100%)!important;border:1px solid rgba(255,255,255,.075)!important}
.st-product-row .commerce-card:hover{border-color:rgba(96,165,250,.35)!important;box-shadow:0 18px 45px rgba(0,0,0,.32)!important}
.st-product-row .commerce-media{height:148px!important;background:#f8fafc!important;padding:0!important}
.st-product-row .commerce-media a{width:100%;height:100%;display:flex;align-items:center;justify-content:center}
.st-product-row .commerce-media img{width:100%!important;height:100%!important;object-fit:cover!important;filter:none!important}
.st-product-row .commerce-info{min-height:168px!important;display:flex;flex-direction:column}
.st-product-row .commerce-name{color:#f8fafc!important;opacity:1!important}
.st-product-row .home-current-price{color:#ff7590!important}
.st-product-row .commerce-price-row{margin-top:auto!important}
.st-product-row .card-label,.st-product-row .deal-badge{color:#fff!important}
.st-product-row .rating-summary a,.st-product-row .rating-summary button{color:#aebbd0!important}
.st-category-card{background:linear-gradient(145deg,#141e2f,#101827)!important}
.st-benefit-strip{background:rgba(255,255,255,.05)!important}
.deal-zone{margin-top:0!important;padding:54px 0 42px!important;background:linear-gradient(180deg,#04060e 0%,#080d1a 100%)!important}
.deal-panel{border-radius:20px!important;background:linear-gradient(135deg,#101827,#111b33 50%,#07111f)!important;border:1px solid rgba(255,255,255,.1)!important;box-shadow:0 22px 60px rgba(0,0,0,.28)!important}
.deal-copy h2{color:#f8fafc!important}
.deal-copy .section-label{color:#2563eb!important;background:rgba(37,99,235,.09)!important;border-color:rgba(37,99,235,.2)!important}
.deal-timer span{background:rgba(255,255,255,.1)!important;border-color:rgba(255,255,255,.22)!important;box-shadow:0 2px 10px rgba(0,0,0,.25)}
.deal-timer b{color:#f8fafc!important}.deal-timer small{color:#94a3b8!important}
.deal-strip-card{background:rgba(255,255,255,.065)!important;border-color:rgba(255,255,255,.1)!important;color:#f8fafc!important;box-shadow:none!important}
.deal-strip-card strong{color:#f8fafc!important}.deal-strip-card em{color:#93c5fd!important}
#featuredProducts{background:#04060e!important;padding-top:50px!important}
#featuredProducts .section-title,.trending-zone .section-title,.category-showcase .section-title{color:#f8fafc!important}
#featuredProducts .commerce-card,.trending-zone .commerce-card{background:linear-gradient(180deg,rgba(255,255,255,.062),rgba(255,255,255,.027))!important;border-color:rgba(255,255,255,.08)!important;box-shadow:none!important}
#featuredProducts .commerce-name,.trending-zone .commerce-name{color:#f8fafc!important}
#featuredProducts .commerce-media,.trending-zone .commerce-media{background:linear-gradient(180deg,#121b2c,#0d1524)!important}
.category-showcase{background:#04060e!important}
.trust-commerce{background:#080d1a!important}.final-cta{background:#04060e!important}
[data-theme="light"] .st-first-view{background:linear-gradient(180deg,#e9eef8 0%,#d7deea 48%,#edf4fb 100%)!important}
[data-theme="light"] .st-showcase{background:#fff!important;border-color:rgba(15,23,42,.08)!important;box-shadow:0 20px 60px rgba(15,23,42,.08)!important}
[data-theme="light"] .st-benefit-strip{background:#f4f7fc!important;border-color:rgba(15,23,42,.07)!important}
[data-theme="light"] .st-benefit{border-right-color:rgba(15,23,42,.07)!important}
[data-theme="light"] .st-benefit i{color:#2563eb!important}
[data-theme="light"] .st-benefit strong{color:#0f172a!important}
[data-theme="light"] .st-benefit small{color:#64748b!important}
[data-theme="light"] .st-section-line h2{color:#0f172a!important}
[data-theme="light"] .st-section-line a{color:#2563eb!important}
[data-theme="light"] .st-category-card{background:#f4f7fc!important;border-color:rgba(15,23,42,.07)!important}
[data-theme="light"] .st-category-card strong{color:#0f172a!important}
[data-theme="light"] .st-category-card small{color:#64748b!important}
[data-theme="light"] .st-category-card span{background:rgba(37,99,235,.1)!important;color:#2563eb!important}
[data-theme="light"] .st-product-row .commerce-card{background:#fff!important;border-color:rgba(15,23,42,.08)!important}
[data-theme="light"] .st-product-row .commerce-card:hover{border-color:rgba(37,99,235,.35)!important;box-shadow:0 14px 34px rgba(15,23,42,.08)!important}
[data-theme="light"] .st-product-row .commerce-media{background:#f1f5f9!important}
[data-theme="light"] .st-product-row .commerce-name{color:#0f172a!important}
[data-theme="light"] .st-product-row .home-current-price{color:#dc2626!important}
[data-theme="light"] .st-product-row .rating-summary,[data-theme="light"] .st-product-row .rating-summary span{color:#64748b!important}
[data-theme="light"] .deal-zone{background:linear-gradient(180deg,#edf4fb 0%,#f6faff 100%)!important}
[data-theme="light"] .deal-panel{background:#f8fbff!important;border-color:rgba(15,23,42,.08)!important;box-shadow:0 22px 60px rgba(37,99,235,.08)!important}
[data-theme="light"] .deal-copy h2{color:#0f172a!important}
[data-theme="light"] .deal-timer span{background:#fff!important;border-color:rgba(15,23,42,.08)!important}
[data-theme="light"] .deal-timer b{color:#0f172a!important}[data-theme="light"] .deal-timer small{color:#64748b!important}
[data-theme="light"] .deal-strip-card{background:#fff!important;border-color:rgba(15,23,42,.08)!important;color:#0f172a!important;box-shadow:0 12px 32px rgba(15,23,42,.06)!important}
[data-theme="light"] .deal-strip-card strong{color:#0f172a!important}[data-theme="light"] .deal-strip-card em{color:#2563eb!important}
[data-theme="light"] #featuredProducts{background:#f8fbff!important}
[data-theme="light"] #featuredProducts .section-title,[data-theme="light"] .trending-zone .section-title,[data-theme="light"] .category-showcase .section-title{color:#0f172a!important}
[data-theme="light"] #featuredProducts .commerce-card,[data-theme="light"] .trending-zone .commerce-card{background:#fff!important;border-color:rgba(15,23,42,.08)!important;box-shadow:0 12px 36px rgba(15,23,42,.06)!important}
[data-theme="light"] #featuredProducts .commerce-name,[data-theme="light"] .trending-zone .commerce-name{color:#0f172a!important}
[data-theme="light"] #featuredProducts .commerce-media,[data-theme="light"] .trending-zone .commerce-media{background:#f8fafc!important}
[data-theme="light"] .category-showcase{background:#f8fbff!important}
[data-theme="light"] .trust-commerce{background:#fff!important}[data-theme="light"] .final-cta{background:#f8fbff!important}
@media(max-width:1180px){.st-product-row .commerce-info{min-height:150px!important}.st-product-row .commerce-media{height:160px!important}}
@media(max-width:760px){.st-first-view{padding:14px 0 20px!important}.st-showcase{border-radius:20px!important}.st-product-row .commerce-media{height:116px!important}.st-product-row .commerce-info{min-height:132px!important}.deal-zone{padding:32px 0!important}.deal-panel{padding:16px!important}.deal-products{grid-template-columns:repeat(2,1fr)!important}}
@media(max-width:420px){.st-product-row .commerce-media{height:104px!important}.st-product-row .commerce-info{min-height:126px!important}.deal-products{grid-template-columns:1fr!important}}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var hero = document.querySelector('.st-hero-panel');
    if (hero) {
        var slides = Array.from(hero.querySelectorAll('.st-hero-slide'));
        var dots = Array.from(hero.querySelectorAll('.st-hero-dots button'));
        var prev = hero.querySelector('.st-hero-arrow-left');
        var next = hero.querySelector('.st-hero-arrow-right');
        var index = Math.max(0, slides.findIndex(function (s) { return s.classList.contains('is-active'); }));
        var timer = null;
        var auto = hero.dataset.auto === '1';
        var speed = parseInt(hero.dataset.speed || '5200', 10);
        var viewed = {};

        function trackView(slide) {
            var id = parseInt(slide && slide.dataset.bannerId || '0', 10);
            if (!slide || !id || viewed[id]) return;
            viewed[id] = true;
            if (window.fetch) {
                fetch('hero_track.php?action=view&id=' + encodeURIComponent(id), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                }).catch(function(){});
            }
        }

        function show(nextIndex) {
            if (!slides.length) return;
            index = (nextIndex + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                slide.classList.toggle('is-active', i === index);
            });
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === index);
            });
            trackView(slides[index]);
        }

        function restart() {
            if (timer) clearInterval(timer);
            if (auto && slides.length > 1) {
                timer = setInterval(function () { show(index + 1); }, speed);
            }
        }

        if (prev) prev.addEventListener('click', function () { show(index - 1); restart(); });
        if (next) next.addEventListener('click', function () { show(index + 1); restart(); });
        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                show(parseInt(dot.dataset.slide || '0', 10));
                restart();
            });
        });
        hero.addEventListener('mouseenter', function () { if (timer) clearInterval(timer); });
        hero.addEventListener('mouseleave', restart);

        /* Touch swipe support so the slider also works by finger-swipe on phones */
        var touchStartX = null;
        hero.addEventListener('touchstart', function (e) {
            touchStartX = e.touches[0].clientX;
        }, { passive: true });
        hero.addEventListener('touchend', function (e) {
            if (touchStartX === null) return;
            var dx = e.changedTouches[0].clientX - touchStartX;
            touchStartX = null;
            if (Math.abs(dx) < 40) return;
            show(dx < 0 ? index + 1 : index - 1);
            restart();
        });

        trackView(slides[index]);
        restart();
    }

    var dealTimerEl = document.querySelector('.deal-timer');
    var end = new Date();
    if (dealTimerEl && dealTimerEl.dataset.end) {
        end = new Date(parseInt(dealTimerEl.dataset.end, 10));
    } else {
        end.setHours(23, 59, 59, 999);
    }
    function tick() {
        var diff = Math.max(0, end - new Date());
        var h = Math.floor(diff / 36e5);
        var m = Math.floor(diff % 36e5 / 6e4);
        var s = Math.floor(diff % 6e4 / 1000);
        [['th', h], ['tm', m], ['ts', s]].forEach(function (pair) {
            var el = document.getElementById(pair[0]);
            if (el) el.textContent = String(pair[1]).padStart(2, '0');
        });
    }
    tick();
    setInterval(tick, 1000);

    /* Make whole hero slides clickable (not just the CTA button) */
    if (hero) {
        hero.addEventListener('click', function (e) {
            if (e.target.closest('a, button')) return;
            var slideEl = e.target.closest('.st-hero-slide');
            if (slideEl && slideEl.dataset.link) {
                window.location.href = slideEl.dataset.link;
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


