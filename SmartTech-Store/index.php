<?php
$page_title = 'Home';
require_once __DIR__ . '/includes/header.php';
ensure_product_engagement_schema();

$totalProducts   = (int) db()->query('SELECT COUNT(*) FROM products WHERE status="active"')->fetchColumn();
$totalOrders     = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalCategories = (int) db()->query('SELECT COUNT(*) FROM categories')->fetchColumn();

$categories = db()->query(
    'SELECT c.*, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id AND p.status = "active"
     GROUP BY c.category_id ORDER BY product_count DESC'
)->fetchAll();

$featured = db()->query(
    'SELECT p.*, c.name AS cat_name,
            COALESCE(
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC LIMIT 1),
                p.image
            ) AS display_img,
            ' . rating_summary_sql('p') . '
     FROM products p JOIN categories c ON c.category_id = p.category_id
     WHERE p.status = "active" ORDER BY p.product_id DESC LIMIT 8'
)->fetchAll();

$bestsellers = db()->query(
    'SELECT p.*, c.name AS cat_name, SUM(oi.quantity) AS sold,
            COALESCE(
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC LIMIT 1),
                p.image
            ) AS display_img,
            ' . rating_summary_sql('p') . '
     FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.status = "active"
     GROUP BY oi.product_id ORDER BY sold DESC LIMIT 4'
)->fetchAll();

$budgetPicks = db()->query(
    'SELECT p.*, c.name AS cat_name,
            COALESCE(
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC LIMIT 1),
                p.image
            ) AS display_img,
            ' . rating_summary_sql('p') . '
     FROM products p JOIN categories c ON c.category_id = p.category_id
     WHERE p.status = "active" AND p.stock > 0 ORDER BY p.price ASC LIMIT 4'
)->fetchAll();

$maxPrice = (float) db()->query('SELECT COALESCE(MAX(price),0) FROM products WHERE status="active"')->fetchColumn();

function renderCard(array $p, string $badge = '', string $badgeStyle = ''): string {
    $s   = (int) $p['stock'];
    $sc  = $s <= 0 ? 'out' : ($s <= 5 ? 'low' : '');
    $st  = $s <= 0 ? 'Out of stock' : ($s <= 5 ? "Only $s left" : 'In stock');
    $img = !empty($p['display_img']) && file_exists(__DIR__ . '/' . $p['display_img'])
           ? htmlspecialchars($p['display_img'], ENT_QUOTES)
           : htmlspecialchars(product_image($p['image'] ?? ''), ENT_QUOTES);
    $name = htmlspecialchars($p['name'], ENT_QUOTES);
    $id   = (int) $p['product_id'];
    $cat  = htmlspecialchars($p['cat_name'], ENT_QUOTES);
    $price = money((float) $p['price']);
    $bs   = $badgeStyle ?: 'background:var(--navy-card);color:var(--text-secondary);border:1px solid var(--navy-border);';
    $bl   = $badge ?: $cat;
    ob_start(); ?>
<div class="product-card">
    <div class="product-img-wrap">
        <a href="product.php?id=<?= $id ?>">
            <img src="<?= $img ?>" alt="<?= $name ?>" loading="lazy"
                 onerror="this.src='assets/images/product-placeholder.svg'">
        </a>
        <span class="product-badge" style="<?= $bs ?>"><?= $bl ?></span>
    </div>
    <div class="product-body">
        <div class="product-name"><a href="product.php?id=<?= $id ?>"><?= $name ?></a></div>
        <?= render_rating_summary((float) ($p['avg_rating'] ?? 0), (int) ($p['review_count'] ?? 0)) ?>
        <div class="product-footer">
            <span class="product-price"><?= $price ?></span>
            <span class="stock-badge <?= $sc ?>"><?= $st ?></span>
        </div>
        <a href="product.php?id=<?= $id ?>" class="btn-secondary w-100 mt-2"
           style="justify-content:center;font-size:.82rem;padding:8px;">
            View Details <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</div>
<?php return ob_get_clean();
}
?>

<!-- ════════════════════════════════════════════════════════════════
     SPLIT HERO — Left panel + Right browseable showcase
     ════════════════════════════════════════════════════════════════ -->
<section class="split-hero">
    <div class="split-hero-left">

        <!-- Floating trust pill -->
        <div class="trust-pill fade-up">
            <span class="trust-dot"></span>
            5,000+ Sri Lankan customers trust SmartTech
        </div>

        <!-- Tag line + headline -->
        <p class="sh-tag fade-up stagger-1">
            <i class="bi bi-lightning-charge-fill"></i> Sri Lanka's #1 Electronics Destination
        </p>
        <h1 class="sh-headline fade-up stagger-2">
            The Tech You<br>
            <span class="sh-highlight">Deserve,</span><br>
            Delivered Fast
        </h1>
        <p class="sh-sub fade-up stagger-3">
            From flagship smartphones to pro-grade gaming rigs — shop <?= $totalProducts ?>+ authentic products with guaranteed quality, island-wide free delivery, and CSRF-secured checkout.
        </p>

        <!-- CTA Row -->
        <div class="sh-cta fade-up stagger-4">
            <a href="products.php" class="btn-primary btn-lg">
                <i class="bi bi-bag2-fill"></i> Shop Now
            </a>
            <a href="products.php?sort=price_asc" class="sh-link">
                <i class="bi bi-tag-fill"></i> Best Deals
            </a>
        </div>

        <!-- Mini stats row -->
        <div class="sh-stats fade-up stagger-4">
            <div class="sh-stat">
                <strong><?= $totalProducts ?>+</strong>
                <span>Products</span>
            </div>
            <div class="sh-stat-div"></div>
            <div class="sh-stat">
                <strong><?= $totalCategories ?></strong>
                <span>Categories</span>
            </div>
            <div class="sh-stat-div"></div>
            <div class="sh-stat">
                <strong>Free</strong>
                <span>Delivery</span>
            </div>
            <div class="sh-stat-div"></div>
            <div class="sh-stat">
                <strong>7-Day</strong>
                <span>Returns</span>
            </div>
        </div>
    </div>

    <!-- RIGHT: Category showcase grid -->
    <div class="split-hero-right fade-up stagger-2">
        <div class="showcase-grid">
            <?php
            $showcaseColors = [
                ['var(--blue-glow)', 'var(--blue-light)'],
                ['var(--cyan-soft)', 'var(--cyan)'],
                ['var(--orange-soft)', 'var(--orange)'],
                ['var(--green-soft)', 'var(--green)'],
                ['rgba(168,85,247,.1)', '#a855f7'],
                ['rgba(244,63,94,.08)', '#f43f5e'],
            ];
            foreach (array_slice($categories, 0, 6) as $i => $cat):
                [$bg, $cl] = $showcaseColors[$i % count($showcaseColors)];
                $cnt  = (int) $cat['product_count'];
                $icon = category_icon($cat['name']);
            ?>
                <a href="products.php?category=<?= (int) $cat['category_id'] ?>" class="showcase-cell">
                    <div class="showcase-icon" style="background:<?= $bg ?>;color:<?= $cl ?>;">
                        <i class="bi <?= e($icon) ?>"></i>
                    </div>
                    <strong><?= e($cat['name']) ?></strong>
                    <small><?= $cnt ?> item<?= $cnt != 1 ? 's' : '' ?></small>
                    <div class="showcase-arrow"><i class="bi bi-arrow-up-right"></i></div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Floating promo card -->
        <div class="promo-float">
            <div class="promo-float-icon"><i class="bi bi-truck-front-fill"></i></div>
            <div>
                <strong>Free Island-Wide Delivery</strong>
                <small>On all orders · No minimum</small>
            </div>
        </div>
    </div>
</section>

<!-- ════════ TRUST STRIP ════════════════════════════════════════════ -->
<div class="trust-strip">
    <div class="container">
        <?php
        $feats = [
            ['bi-shield-fill-check', 'Authentic Products', '100% genuine, verified brands', 'var(--green)'],
            ['bi-truck-front-fill',  'Free Delivery',      'Island-wide, every order',       'var(--blue-light)'],
            ['bi-arrow-repeat',      '7-Day Returns',      'Hassle-free, no questions',      'var(--cyan)'],
            ['bi-credit-card-fill',  'Secure Checkout',    'CSRF + PDO protection',          'var(--orange)'],
            ['bi-headset',           '24/7 Support',       'Always here for you',            '#a855f7'],
            ['bi-award-fill',        '1-Year Warranty',    'On all major products',          '#f43f5e'],
        ];
        foreach ($feats as [$icon, $title, $desc, $color]):
        ?>
            <div class="trust-feature">
                <div class="trust-icon" style="color:<?= $color ?>;background:<?= $color ?>18;">
                    <i class="bi <?= $icon ?>"></i>
                </div>
                <div>
                    <strong><?= $title ?></strong>
                    <small><?= $desc ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ════════ CATEGORIES ══════════════════════════════════════════════ -->
<section class="section-pad">
    <div class="container">
        <div class="section-head text-center fade-up" style="margin-bottom:32px;">
            <span class="section-label">Browse by Category</span>
            <h2 class="section-title">What Are You Looking For?</h2>
        </div>
        <div class="cat-pill-row fade-up stagger-1">
            <?php foreach ($categories as $i => $cat):
                [$bg, $cl] = $showcaseColors[$i % count($showcaseColors)];
            ?>
                <a href="products.php?category=<?= (int) $cat['category_id'] ?>" class="cat-pill">
                    <div class="cat-pill-icon" style="background:<?= $bg ?>;color:<?= $cl ?>;">
                        <i class="bi <?= e(category_icon($cat['name'])) ?>"></i>
                    </div>
                    <div>
                        <strong><?= e($cat['name']) ?></strong>
                        <small><?= (int) $cat['product_count'] ?> product<?= $cat['product_count'] != 1 ? 's' : '' ?></small>
                    </div>
                    <i class="bi bi-chevron-right cat-pill-arrow"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ════════ FEATURED / NEW ARRIVALS ═════════════════════════════════ -->
<section style="padding-top:0;" class="section-pad">
    <div class="container">
        <div class="section-head d-flex justify-between align-center fade-up" style="flex-wrap:wrap;gap:12px;margin-bottom:24px;">
            <div>
                <span class="section-label">Just In</span>
                <h2 class="section-title">New Arrivals</h2>
            </div>
            <a href="products.php" class="btn-secondary btn-sm">
                All Products <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="grid-4 fade-up stagger-1">
            <?php foreach ($featured as $p): echo renderCard($p); endforeach; ?>
        </div>
    </div>
</section>

<!-- ════════ PROMO BANNER ═══════════════════════════════════════════ -->
<section style="padding:0 0 60px;">
    <div class="container fade-up">
        <div class="promo-banner">
            <div class="promo-banner-bg"></div>
            <div class="promo-banner-content">
                <div>
                    <span class="section-label" style="margin-bottom:10px;display:inline-block;">Limited Offer</span>
                    <h2 style="font-size:clamp(1.6rem,3vw,2.4rem);font-weight:800;margin-bottom:10px;line-height:1.2;">
                        Level Up Your Gaming Setup
                    </h2>
                    <p style="color:var(--text-secondary);max-width:440px;line-height:1.65;margin-bottom:24px;">
                        Pro keyboards, mice, headsets &amp; controllers — hand-picked gear for competitive and casual gamers alike. Free delivery on all orders.
                    </p>
                    <a href="products.php?category=3" class="btn-primary btn-lg">
                        <i class="bi bi-controller-fill"></i> Shop Gaming Gear
                    </a>
                </div>
                <div class="promo-icons">
                    <?php
                    $gIcons = ['bi-keyboard','bi-mouse2-fill','bi-headphones','bi-joystick'];
                    foreach ($gIcons as $gi): ?>
                        <div class="promo-icon-bubble"><i class="bi <?= $gi ?>"></i></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ════════ BESTSELLERS ═════════════════════════════════════════════ -->
<?php if ($bestsellers): ?>
<section style="padding:0 0 60px;">
    <div class="container">
        <div class="section-head d-flex justify-between align-center fade-up" style="flex-wrap:wrap;gap:12px;margin-bottom:24px;">
            <div>
                <span class="section-label">Top Picks</span>
                <h2 class="section-title">Best Sellers</h2>
            </div>
            <a href="products.php?sort=newest" class="btn-secondary btn-sm">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="grid-4 fade-up stagger-1">
            <?php foreach ($bestsellers as $p): echo renderCard($p, '🔥 Best Seller', 'background:linear-gradient(135deg,#f97316,#ef4444);color:white;border:none;'); endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ════════ BUDGET PICKS ════════════════════════════════════════════ -->
<?php if ($budgetPicks): ?>
<section style="padding:0 0 60px;">
    <div class="container">
        <div class="section-head d-flex justify-between align-center fade-up" style="flex-wrap:wrap;gap:12px;margin-bottom:24px;">
            <div>
                <span class="section-label">Smart Spending</span>
                <h2 class="section-title">Budget Picks</h2>
            </div>
            <a href="products.php?sort=price_asc" class="btn-secondary btn-sm">
                All Budget Deals <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="grid-4 fade-up stagger-1">
            <?php foreach ($budgetPicks as $p): echo renderCard($p, '💸 Best Value', 'background:linear-gradient(135deg,#10b981,#059669);color:white;border:none;'); endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ════════ WHY SMARTTECH ════════════════════════════════════════════ -->
<section class="section-pad" style="background:var(--navy-2);border-top:1px solid var(--navy-border);border-bottom:1px solid var(--navy-border);">
    <div class="container">
        <div class="section-head text-center fade-up" style="margin-bottom:36px;">
            <span class="section-label">Why Us</span>
            <h2 class="section-title">Why Choose SmartTech?</h2>
            <p style="color:var(--text-secondary);max-width:520px;margin:12px auto 0;font-size:.95rem;">
                We're not just a store — we're your tech partner. Every product, policy, and pixel is designed to earn your trust.
            </p>
        </div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;" class="fade-up stagger-1">
            <?php
            $whys = [
                ['bi-patch-check-fill','#3b82f6','Guaranteed Authentic','Every product we sell is sourced directly from authorised distributors. No fakes, no grey market — ever.'],
                ['bi-shield-lock-fill','#10b981','Bank-Grade Security','Your data is protected by bcrypt hashing, CSRF tokens, and PDO prepared statements on every request.'],
                ['bi-lightning-fill','#f97316','Lightning-Fast Checkout','From cart to confirmation in under 60 seconds. COD or card — choose what suits you best.'],
                ['bi-arrow-repeat','#22d3ee','7-Day Easy Returns','Changed your mind? Return any product within 7 days, no questions asked. We sort it out for you.'],
                ['bi-headset','#a855f7','Real Human Support','Our team in Colombo is available 24/7 via phone, email, or live chat — no bots, no scripts.'],
                ['bi-truck-front-fill','#f43f5e','Island-Wide Free Delivery','We deliver to all 25 districts across Sri Lanka. No minimum order. No delivery fees. Ever.'],
            ];
            foreach ($whys as [$icon, $color, $title, $desc]): ?>
                <div style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:var(--radius);padding:24px;transition:var(--transition);"
                     onmouseover="this.style.borderColor='<?= $color ?>44';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.borderColor='var(--navy-border)';this.style.transform='none'">
                    <div style="width:44px;height:44px;border-radius:11px;background:<?= $color ?>18;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                        <i class="bi <?= $icon ?>" style="font-size:1.2rem;color:<?= $color ?>;"></i>
                    </div>
                    <h4 style="font-family:'Syne',sans-serif;font-size:.95rem;font-weight:700;margin-bottom:8px;"><?= $title ?></h4>
                    <p style="color:var(--text-muted);font-size:.82rem;line-height:1.65;margin:0;"><?= $desc ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ════════ NEWSLETTER / CTA ═══════════════════════════════════════ -->
<section class="section-pad">
    <div class="container fade-up">
        <div style="background:linear-gradient(135deg,#0d1628 0%,#111c38 50%,#0d1628 100%);border:1px solid var(--navy-border);border-radius:20px;padding:56px 48px;display:grid;grid-template-columns:1fr auto;gap:40px;align-items:center;position:relative;overflow:hidden;">
            <div style="position:absolute;inset:0;background:radial-gradient(ellipse 60% 80% at 30% 50%,rgba(59,130,246,.07),transparent 70%),radial-gradient(ellipse 40% 60% at 80% 30%,rgba(34,211,238,.05),transparent 70%);pointer-events:none;"></div>
            <div style="position:relative;">
                <span class="section-label" style="margin-bottom:12px;display:inline-block;">Stay Updated</span>
                <h2 style="font-size:1.9rem;font-weight:800;margin-bottom:10px;line-height:1.2;">Get the Best Deals First</h2>
                <p style="color:var(--text-secondary);max-width:420px;line-height:1.65;margin:0;">
                    Be the first to know about flash sales, new arrivals, and exclusive SmartTech offers. No spam — ever.
                </p>
            </div>
            <div style="position:relative;text-align:center;">
                <a href="register.php" class="btn-primary btn-lg" style="white-space:nowrap;">
                    <i class="bi bi-person-plus-fill"></i> Create Free Account
                </a>
                <p style="color:var(--text-muted);font-size:.75rem;margin-top:10px;">
                    <i class="bi bi-shield-check"></i> No credit card required
                </p>
            </div>
        </div>
    </div>
</section>

<style>
/* ── SPLIT HERO ──────────────────────────────────────────────── */
.split-hero {
    display: grid;
    grid-template-columns: 1fr 1fr;
    min-height: 86vh;
    position: relative;
    overflow: hidden;
    background: var(--gradient-hero);
}

.split-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
        radial-gradient(ellipse 70% 80% at -10% 50%, rgba(59,130,246,.1) 0%, transparent 60%),
        radial-gradient(ellipse 50% 50% at 110% 20%, rgba(34,211,238,.06) 0%, transparent 60%);
    pointer-events: none;
}

.split-hero-left {
    padding: 80px 60px 80px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    z-index: 1;
}

.trust-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(16,185,129,.1);
    border: 1px solid rgba(16,185,129,.3);
    color: #34d399;
    padding: 7px 14px;
    border-radius: 20px;
    font-size: .78rem;
    font-weight: 600;
    margin-bottom: 20px;
    width: fit-content;
}

.trust-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #10b981;
    animation: blink 1.4s ease infinite;
    flex-shrink: 0;
}

@keyframes blink {
    0%, 100% { opacity: 1; }
    50%       { opacity: .3; }
}

.sh-tag {
    font-size: .82rem;
    font-weight: 600;
    color: var(--blue-light);
    letter-spacing: .04em;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.sh-headline {
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: clamp(2.4rem, 4vw, 3.6rem);
    line-height: 1.08;
    letter-spacing: -.025em;
    color: var(--text-primary);
    margin-bottom: 18px;
}

.sh-highlight {
    background: var(--gradient-accent);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.sh-sub {
    color: var(--text-secondary);
    font-size: .95rem;
    max-width: 480px;
    line-height: 1.75;
    margin-bottom: 30px;
}

.sh-cta {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 36px;
    flex-wrap: wrap;
}

.sh-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--text-secondary);
    font-size: .9rem;
    font-weight: 600;
    text-decoration: none;
    transition: var(--transition);
    border-bottom: 1px solid transparent;
}

.sh-link:hover {
    color: var(--blue-light);
    border-bottom-color: var(--blue-light);
}

.sh-stats {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.sh-stat strong {
    display: block;
    font-family: 'Syne', sans-serif;
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--text-primary);
}

.sh-stat span {
    font-size: .72rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .06em;
}

.sh-stat-div {
    width: 1px;
    height: 28px;
    background: var(--navy-border);
}

/* RIGHT PANEL */
.split-hero-right {
    background: var(--navy-2);
    border-left: 1px solid var(--navy-border);
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 60px 48px;
    position: relative;
    overflow: hidden;
}

.split-hero-right::before {
    content: '';
    position: absolute;
    top: -20%;
    right: -10%;
    width: 60%;
    height: 60%;
    background: radial-gradient(circle, rgba(59,130,246,.07), transparent 70%);
    pointer-events: none;
}

.showcase-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    position: relative;
    z-index: 1;
}

.showcase-cell {
    background: var(--navy-card);
    border: 1px solid var(--navy-border);
    border-radius: 14px;
    padding: 18px 14px 14px;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    text-decoration: none;
    color: var(--text-primary);
    transition: var(--transition);
    position: relative;
    overflow: hidden;
    min-height: 130px;
}

.showcase-cell:hover {
    border-color: rgba(59,130,246,.4);
    background: var(--navy-3);
    transform: translateY(-3px);
    box-shadow: 0 12px 32px rgba(0,0,0,.4);
}

.showcase-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    margin-bottom: 2px;
    transition: var(--transition);
}

.showcase-cell:hover .showcase-icon { transform: scale(1.1); }

.showcase-cell strong {
    font-family: 'Syne', sans-serif;
    font-size: .82rem;
    font-weight: 700;
    line-height: 1.2;
}

.showcase-cell small {
    color: var(--text-muted);
    font-size: .72rem;
}

.showcase-arrow {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 22px;
    height: 22px;
    background: var(--navy-border);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .6rem;
    color: var(--text-muted);
    opacity: 0;
    transition: var(--transition);
}

.showcase-cell:hover .showcase-arrow { opacity: 1; color: var(--blue-light); background: var(--blue-glow); }

.promo-float {
    position: relative;
    z-index: 1;
    margin-top: 14px;
    background: linear-gradient(135deg, #1e2d4a, #162238);
    border: 1px solid rgba(59,130,246,.25);
    border-radius: 12px;
    padding: 14px 18px;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 8px 32px rgba(0,0,0,.3);
}

.promo-float-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--gradient-blue);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    color: white;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(59,130,246,.4);
    animation: floatBadge 3s ease-in-out infinite;
}

.promo-float strong {
    display: block;
    font-family: 'Syne', sans-serif;
    font-size: .85rem;
    font-weight: 700;
    color: var(--text-primary);
}

.promo-float small {
    font-size: .72rem;
    color: var(--text-muted);
}

/* ── TRUST STRIP ─────────────────────────────────────────────── */
.trust-strip {
    background: var(--navy-2);
    border-top: 1px solid var(--navy-border);
    border-bottom: 1px solid var(--navy-border);
    padding: 22px 0;
}

.trust-strip .container {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    align-items: center;
}

.trust-feature {
    display: flex;
    align-items: center;
    gap: 12px;
}

.trust-icon {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .95rem;
    flex-shrink: 0;
}

.trust-feature strong {
    display: block;
    font-size: .82rem;
    font-weight: 700;
    color: var(--text-primary);
}

.trust-feature small {
    font-size: .72rem;
    color: var(--text-muted);
}

/* ── CATEGORY PILL ROW ───────────────────────────────────────── */
.cat-pill-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.cat-pill {
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--gradient-card);
    border: 1px solid var(--navy-border);
    border-radius: 12px;
    padding: 16px 18px;
    text-decoration: none;
    color: var(--text-primary);
    transition: var(--transition);
    position: relative;
}

.cat-pill:hover {
    border-color: rgba(59,130,246,.4);
    background: var(--navy-card);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0,0,0,.3);
    color: var(--text-primary);
}

.cat-pill-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
    transition: var(--transition);
}

.cat-pill:hover .cat-pill-icon { transform: scale(1.1); }

.cat-pill strong {
    display: block;
    font-family: 'Syne', sans-serif;
    font-size: .88rem;
    font-weight: 700;
}

.cat-pill small {
    color: var(--text-muted);
    font-size: .72rem;
}

.cat-pill-arrow {
    position: absolute;
    right: 16px;
    color: var(--text-muted);
    font-size: .8rem;
    transition: var(--transition);
}

.cat-pill:hover .cat-pill-arrow { color: var(--blue-light); transform: translateX(3px); }

/* ── PROMO BANNER ────────────────────────────────────────────── */
.promo-banner { position: relative; overflow: hidden; }

.promo-banner-bg {
    position: absolute;
    inset: 0;
    background:
        radial-gradient(ellipse 60% 80% at 70% 50%, rgba(59,130,246,.07), transparent 65%),
        radial-gradient(ellipse 40% 60% at 10% 80%, rgba(34,211,238,.05), transparent 60%);
    pointer-events: none;
}

.promo-banner-content {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 40px;
    flex-wrap: wrap;
}

.promo-icons {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.promo-icon-bubble {
    width: 70px;
    height: 70px;
    background: var(--navy-card);
    border: 1px solid var(--navy-border);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    color: var(--blue-light);
    transition: var(--transition);
    animation: floatBadge 3s ease-in-out infinite;
}

.promo-icon-bubble:nth-child(2) { animation-delay: .75s; color: var(--cyan); }
.promo-icon-bubble:nth-child(3) { animation-delay: 1.5s; color: var(--orange); }
.promo-icon-bubble:nth-child(4) { animation-delay: 2.25s; color: var(--green); }

/* ── RESPONSIVE ──────────────────────────────────────────────── */
@media (max-width: 1200px) {
    .split-hero { grid-template-columns: 1fr; min-height: auto; }
    .split-hero-right { border-left: none; border-top: 1px solid var(--navy-border); padding: 40px 24px; }
    .split-hero-left { padding: 60px 24px 40px; }
    .showcase-grid { grid-template-columns: repeat(3, 1fr); }
    .cat-pill-row { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .sh-headline { font-size: 2.2rem; }
    .showcase-grid { grid-template-columns: repeat(2, 1fr); }
    .cat-pill-row { grid-template-columns: 1fr; }
    .trust-strip .container { justify-content: flex-start; gap: 20px; }
    .promo-icon-bubble { width: 54px; height: 54px; font-size: 1.2rem; }
    div[style*="grid-template-columns:repeat(3,1fr)"] { grid-template-columns: 1fr !important; }
    div[style*="grid-template-columns:1fr auto"] { grid-template-columns: 1fr !important; }
}

@media (max-width: 480px) {
    .showcase-grid { grid-template-columns: repeat(2, 1fr); }
    .sh-stats { gap: 14px; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
