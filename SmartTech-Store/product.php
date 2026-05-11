<?php
$page_title = 'Product Details';
require_once __DIR__ . '/includes/header.php';
ensure_product_engagement_schema();

$id   = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, c.name AS category_name,
            ' . rating_summary_sql('p') . '
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.product_id = ? AND p.status = "active"'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    redirect('products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'cart') {
        $qty = max(1, min((int) ($_POST['quantity'] ?? 1), (int) $product['stock']));
        $stmt = db()->prepare(
            'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ?)'
        );
        $stmt->execute([current_user()['user_id'], $id, $qty, (int) $product['stock']]);
        flash('success', 'Added to cart!');
        redirect('cart.php');
    }

    if ($action === 'wishlist') {
        $stmt = db()->prepare('INSERT IGNORE INTO wishlist_items (user_id, product_id) VALUES (?, ?)');
        $stmt->execute([current_user()['user_id'], $id]);
        flash('success', 'Saved to wishlist!');
        redirect('wishlist.php');
    }
}

// ── LOAD GALLERY IMAGES from product_images table ─────────────────────────
$imgStmt = db()->prepare(
    'SELECT image_id, image_path FROM product_images
     WHERE product_id = ? ORDER BY sort_order ASC, image_id ASC'
);
$imgStmt->execute([$id]);
$galleryImages = $imgStmt->fetchAll();

// Build final image list — gallery rows first, then fallback to products.image
$allImages = [];
foreach ($galleryImages as $gi) {
    if ($gi['image_path'] && file_exists(__DIR__ . '/' . $gi['image_path'])) {
        $allImages[] = ['src' => $gi['image_path'], 'id' => $gi['image_id']];
    }
}
// If no gallery images, fall back to the main product image
if (empty($allImages)) {
    $fallback = product_image($product['image']);
    $allImages[] = ['src' => $fallback, 'id' => 0];
}
$mainImage = $allImages[0]['src'];

// ── RELATED PRODUCTS ─────────────────────────────────────────────────────
$relStmt = db()->prepare(
    'SELECT p.*,
            COALESCE(
                (SELECT pi2.image_path FROM product_images pi2 WHERE pi2.product_id = p.product_id ORDER BY pi2.sort_order ASC LIMIT 1),
                p.image
            ) AS display_img,
            ' . rating_summary_sql('p') . '
     FROM products p
     WHERE p.category_id = ? AND p.product_id != ? AND p.status = "active"
     ORDER BY RAND() LIMIT 4'
);
$relStmt->execute([$product['category_id'], $id]);
$related = $relStmt->fetchAll();

$stock = (int) $product['stock'];

// Check if product is in user's wishlist
$inWishlist = false;
if (is_logged_in()) {
    $wStmt = db()->prepare('SELECT 1 FROM wishlist_items WHERE user_id = ? AND product_id = ?');
    $wStmt->execute([current_user()['user_id'], $id]);
    $inWishlist = (bool) $wStmt->fetchColumn();
}
?>

<div class="container section-pad">

    <!-- BREADCRUMB -->
    <nav style="font-size:.82rem;color:var(--text-muted);margin-bottom:28px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <a href="index.php" style="color:var(--text-muted);text-decoration:none;" onmouseover="this.style.color='var(--blue-light)'" onmouseout="this.style.color='var(--text-muted)'">Home</a>
        <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
        <a href="products.php" style="color:var(--text-muted);text-decoration:none;" onmouseover="this.style.color='var(--blue-light)'" onmouseout="this.style.color='var(--text-muted)'">Products</a>
        <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
        <a href="products.php?category=<?= (int) $product['category_id'] ?>" style="color:var(--text-muted);text-decoration:none;" onmouseover="this.style.color='var(--blue-light)'" onmouseout="this.style.color='var(--text-muted)'">
            <?= e($product['category_name']) ?>
        </a>
        <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
        <span style="color:var(--text-secondary);max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($product['name']) ?></span>
    </nav>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:start;">

        <!-- ── LEFT: IMAGE GALLERY ── -->
        <div class="fade-up">

            <!-- MAIN IMAGE -->
            <div style="position:relative;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:var(--radius);overflow:hidden;aspect-ratio:4/3;">
                <img id="galleryMain"
                     src="<?= e($mainImage) ?>"
                     alt="<?= e($product['name']) ?>"
                     style="width:100%;height:100%;object-fit:contain;padding:16px;transition:opacity .2s ease;"
                     onerror="this.src='assets/images/product-placeholder.svg'">

                <!-- Image counter badge -->
                <?php if (count($allImages) > 1): ?>
                <div style="position:absolute;top:12px;right:12px;background:rgba(0,0,0,.6);backdrop-filter:blur(6px);border-radius:20px;padding:4px 10px;font-size:.72rem;color:rgba(255,255,255,.8);">
                    <span id="imgCounter">1</span> / <?= count($allImages) ?>
                </div>
                <?php endif; ?>

                <!-- Zoom hint -->
                <div style="position:absolute;bottom:12px;left:12px;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);border-radius:8px;padding:4px 10px;font-size:.68rem;color:rgba(255,255,255,.6);display:flex;align-items:center;gap:4px;">
                    <i class="bi bi-zoom-in"></i> Click thumbnail to switch
                </div>
            </div>

            <!-- THUMBNAIL STRIP -->
            <?php if (count($allImages) > 1): ?>
            <div class="gallery-thumbs" style="margin-top:12px;" id="thumbStrip">
                <?php foreach ($allImages as $i => $img): ?>
                    <img class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
                         src="<?= e($img['src']) ?>"
                         alt="View <?= $i + 1 ?>"
                         data-index="<?= $i ?>"
                         data-src="<?= e($img['src']) ?>"
                         onclick="switchImage(this)"
                         onerror="this.src='assets/images/product-placeholder.svg'">
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Single image: show placeholder thumbnails for UX -->
            <div class="gallery-thumbs" style="margin-top:12px;">
                <img class="gallery-thumb active"
                     src="<?= e($mainImage) ?>"
                     alt="Main view"
                     style="opacity:1;border-color:var(--blue);"
                     onerror="this.src='assets/images/product-placeholder.svg'">
                <div style="display:flex;align-items:center;padding:0 6px;">
                    <span style="font-size:.72rem;color:var(--text-muted);font-style:italic;">No additional photos. Admin can upload more in the product panel.</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- TRUST BADGES row -->
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:18px;">
                <?php
                $badges = [
                    ['bi-shield-fill-check', 'Authentic', 'var(--green)'],
                    ['bi-truck',             'Free Ship', 'var(--blue-light)'],
                    ['bi-arrow-repeat',      '7-Day Return','var(--cyan)'],
                    ['bi-award-fill',        '1-Yr Warranty','var(--orange)'],
                ];
                foreach ($badges as [$icon, $label, $color]):
                ?>
                <div style="display:flex;flex-direction:column;align-items:center;gap:5px;padding:10px 6px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:9px;text-align:center;">
                    <i class="bi <?= $icon ?>" style="font-size:1.1rem;color:<?= $color ?>;"></i>
                    <span style="font-size:.68rem;color:var(--text-muted);line-height:1.3;"><?= $label ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── RIGHT: PRODUCT DETAILS ── -->
        <div class="fade-up stagger-1">

            <!-- Category + SKU row -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
                <span class="badge badge-default" style="font-size:.75rem;">
                    <i class="bi <?= e(category_icon($product['category_name'])) ?>"></i>
                    <?= e($product['category_name']) ?>
                </span>
                <span style="font-size:.72rem;color:var(--text-muted);background:var(--navy-2);border:1px solid var(--navy-border);border-radius:20px;padding:3px 10px;">
                    SKU: ST-<?= str_pad($product['product_id'], 4, '0', STR_PAD_LEFT) ?>
                </span>
            </div>

            <!-- Product name -->
            <h1 style="font-size:2rem;font-weight:800;line-height:1.15;margin-bottom:14px;letter-spacing:-.02em;">
                <?= e($product['name']) ?>
            </h1>
            <?= render_rating_summary((float) $product['avg_rating'], (int) $product['review_count'], '.88rem') ?>

            <!-- Description -->
            <p style="color:var(--text-secondary);line-height:1.75;margin:14px 0 22px;font-size:.95rem;">
                <?= e($product['description'] ?? '') ?>
            </p>

            <!-- PRICE block -->
            <div style="display:flex;align-items:flex-end;gap:14px;margin-bottom:16px;">
                <div class="detail-price"><?= money((float) $product['price']) ?></div>
                <span style="color:var(--text-muted);font-size:.82rem;padding-bottom:6px;">incl. all taxes</span>
            </div>

            <!-- Stock badge -->
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:26px;flex-wrap:wrap;">
                <?php if ($stock <= 0): ?>
                    <span class="badge badge-cancelled"><i class="bi bi-x-circle"></i> Out of Stock</span>
                <?php elseif ($stock <= 5): ?>
                    <span class="badge badge-pending"><i class="bi bi-exclamation-triangle-fill"></i> Only <?= $stock ?> left — order soon!</span>
                <?php else: ?>
                    <span class="badge badge-completed"><i class="bi bi-check-circle-fill"></i> <?= $stock ?> units in stock</span>
                <?php endif; ?>
                <?php if (count($allImages) > 1): ?>
                    <span style="font-size:.72rem;color:var(--text-muted);display:flex;align-items:center;gap:4px;">
                        <i class="bi bi-images" style="color:var(--blue-light);"></i> <?= count($allImages) ?> photos available
                    </span>
                <?php endif; ?>
            </div>

            <!-- ADD TO CART form -->
            <?php if ($stock > 0): ?>
            <div style="background:var(--navy-card);border:1px solid var(--navy-border);border-radius:var(--radius);padding:20px;margin-bottom:14px;">
                <form method="post" style="display:flex;flex-direction:column;gap:14px;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="cart">

                    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px;">Quantity</div>
                            <div style="display:flex;align-items:center;background:var(--navy-2);border:1px solid var(--navy-border);border-radius:10px;overflow:hidden;">
                                <button type="button" onclick="changeQty(-1)"
                                        style="background:none;border:none;color:var(--text-secondary);padding:11px 16px;cursor:pointer;font-size:1rem;transition:color var(--transition);"
                                        onmouseover="this.style.color='var(--blue-light)'" onmouseout="this.style.color='var(--text-secondary)'">
                                    <i class="bi bi-dash"></i>
                                </button>
                                <input type="number" name="quantity" id="qtyInput"
                                       min="1" max="<?= $stock ?>" value="1"
                                       style="width:56px;background:none;border:none;color:var(--text-primary);font-family:'Syne',sans-serif;font-weight:700;font-size:1rem;text-align:center;outline:none;padding:4px 0;">
                                <button type="button" onclick="changeQty(1)"
                                        style="background:none;border:none;color:var(--text-secondary);padding:11px 16px;cursor:pointer;font-size:1rem;transition:color var(--transition);"
                                        onmouseover="this.style.color='var(--blue-light)'" onmouseout="this.style.color='var(--text-secondary)'">
                                    <i class="bi bi-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div style="flex:1;min-width:160px;">
                            <div style="font-size:.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px;">Subtotal</div>
                            <div id="subtotalDisplay" style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.2rem;color:var(--blue-light);">
                                <?= money((float) $product['price']) ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary btn-lg" style="width:100%;justify-content:center;font-size:1rem;padding:15px;">
                        <i class="bi bi-cart-plus-fill"></i> Add to Cart
                    </button>
                </form>
            </div>
            <?php else: ?>
                <div class="alert alert-danger" style="margin-bottom:14px;">
                    <i class="bi bi-x-circle-fill"></i>
                    This product is currently <strong>out of stock</strong>. Check back soon or save it to your wishlist.
                </div>
            <?php endif; ?>

            <!-- WISHLIST button -->
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="wishlist">
                <button class="btn-secondary" style="width:100%;justify-content:center;<?= $inWishlist ? 'border-color:var(--red);color:var(--red);' : '' ?>">
                    <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>" style="<?= $inWishlist ? 'color:var(--red);' : '' ?>"></i>
                    <?= $inWishlist ? 'Saved to Wishlist' : 'Save to Wishlist' ?>
                </button>
            </form>

            <!-- Delivery info -->
            <div style="margin-top:18px;padding:14px 16px;background:var(--blue-glow);border:1px solid rgba(59,130,246,.2);border-radius:10px;display:flex;align-items:flex-start;gap:12px;">
                <i class="bi bi-truck-front-fill" style="color:var(--blue-light);font-size:1.2rem;flex-shrink:0;margin-top:1px;"></i>
                <div style="font-size:.82rem;color:var(--text-secondary);line-height:1.6;">
                    <strong style="color:var(--text-primary);display:block;margin-bottom:2px;">Free island-wide delivery</strong>
                    Estimated delivery 2–5 working days. COD available. Returns accepted within 7 days.
                </div>
            </div>
        </div>
    </div>

    <!-- ── RELATED PRODUCTS ── -->
    <?php if ($related): ?>
    <div class="mt-5 fade-up">
        <div class="section-head d-flex justify-between align-center" style="flex-wrap:wrap;gap:12px;margin-bottom:24px;">
            <div>
                <span class="section-label">Explore More</span>
                <h2 class="section-title">Related Products</h2>
            </div>
            <a href="products.php?category=<?= (int) $product['category_id'] ?>" class="btn-secondary btn-sm">
                View All <?= e($product['category_name']) ?> <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="grid-4">
            <?php foreach ($related as $rp):
                $rImg = $rp['display_img'] ?? null;
                $rSrc = ($rImg && file_exists(__DIR__ . '/' . $rImg)) ? $rImg : product_image($rp['image']);
                $rs   = (int) $rp['stock'];
                $rsc  = $rs <= 0 ? 'out' : ($rs <= 5 ? 'low' : '');
                $rst  = $rs <= 0 ? 'Out of stock' : ($rs <= 5 ? "Only $rs left" : "$rs in stock");
            ?>
                <div class="product-card">
                    <div class="product-img-wrap">
                        <a href="product.php?id=<?= (int) $rp['product_id'] ?>">
                            <img src="<?= e($rSrc) ?>"
                                 alt="<?= e($rp['name']) ?>"
                                 loading="lazy"
                                 onerror="this.src='assets/images/product-placeholder.svg'">
                        </a>
                    </div>
                    <div class="product-body">
                        <div class="product-name">
                            <a href="product.php?id=<?= (int) $rp['product_id'] ?>"><?= e($rp['name']) ?></a>
                        </div>
                        <?= render_rating_summary((float) ($rp['avg_rating'] ?? 0), (int) ($rp['review_count'] ?? 0)) ?>
                        <div class="product-footer">
                            <span class="product-price"><?= money((float) $rp['price']) ?></span>
                            <span class="stock-badge <?= $rsc ?>"><?= $rst ?></span>
                        </div>
                        <a href="product.php?id=<?= (int) $rp['product_id'] ?>" class="btn-secondary w-100 mt-2" style="justify-content:center;font-size:.82rem;padding:8px;">
                            View Details <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
    .container > div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
        gap: 32px !important;
    }
}
</style>

<script>
const unitPrice = <?= (float) $product['price'] ?>;

function changeQty(delta) {
    const input = document.getElementById('qtyInput');
    const max   = parseInt(input.max) || 1;
    let val = parseInt(input.value) + delta;
    val = Math.max(1, Math.min(val, max));
    input.value = val;
    updateSubtotal(val);
}

document.getElementById('qtyInput')?.addEventListener('input', function () {
    updateSubtotal(parseInt(this.value) || 1);
});

function updateSubtotal(qty) {
    const el = document.getElementById('subtotalDisplay');
    if (!el) return;
    const total = (unitPrice * qty).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    el.textContent = 'Rs. ' + total;
}

function switchImage(thumb) {
    const main    = document.getElementById('galleryMain');
    const counter = document.getElementById('imgCounter');
    const thumbs  = document.querySelectorAll('.gallery-thumb');

    // Fade out
    main.style.opacity = '0';
    setTimeout(() => {
        main.src = thumb.getAttribute('data-src');
        main.style.opacity = '1';
    }, 150);

    // Update active thumb
    thumbs.forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');

    // Update counter
    if (counter) {
        counter.textContent = parseInt(thumb.getAttribute('data-index')) + 1;
    }

    // Scroll thumb into view
    thumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
}

// Keyboard arrow navigation
document.addEventListener('keydown', function (e) {
    const thumbs = Array.from(document.querySelectorAll('.gallery-thumb[data-index]'));
    if (!thumbs.length) return;
    const active = document.querySelector('.gallery-thumb.active');
    const idx    = active ? parseInt(active.getAttribute('data-index')) : 0;
    if (e.key === 'ArrowRight' && idx < thumbs.length - 1) switchImage(thumbs[idx + 1]);
    if (e.key === 'ArrowLeft'  && idx > 0)                 switchImage(thumbs[idx - 1]);
});
</script>

<?php
// ── REVIEWS SECTION ─────────────────────────────────────────────────────
$reviewStmt = db()->prepare(
    'SELECT r.*, u.name AS username,
            COALESCE(SUM(CASE WHEN rv.vote = 1 THEN 1 ELSE 0 END), 0) AS likes,
            COALESCE(SUM(CASE WHEN rv.vote = -1 THEN 1 ELSE 0 END), 0) AS dislikes
     FROM product_reviews r
     JOIN users u ON u.user_id = r.user_id
     LEFT JOIN product_review_votes rv ON rv.review_id = r.review_id
     WHERE r.product_id = ?
     GROUP BY r.review_id
     ORDER BY r.created_at DESC'
);
$reviewStmt->execute([$id]);
$reviews = $reviewStmt->fetchAll();

$avgRating = 0;
$ratingCount = count($reviews);
if ($ratingCount > 0) {
    $avgRating = array_sum(array_column($reviews, 'rating')) / $ratingCount;
}

// Check if current user already reviewed
$alreadyReviewed = false;
$canReviewProduct = false;
if (is_logged_in()) {
    $chk = db()->prepare('SELECT 1 FROM product_reviews WHERE product_id = ? AND user_id = ?');
    $chk->execute([$id, current_user()['user_id']]);
    $alreadyReviewed = (bool) $chk->fetchColumn();
    $canReviewProduct = user_has_purchased_product((int) current_user()['user_id'], $id);
}

// Handle review submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    require_login();
    verify_csrf();
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $title  = trim(htmlspecialchars($_POST['review_title'] ?? '', ENT_QUOTES));
    $body   = trim(htmlspecialchars($_POST['review_body'] ?? '', ENT_QUOTES));
    if (!$alreadyReviewed) {
        try {
            db()->prepare(
                'INSERT INTO product_reviews (product_id, user_id, rating, title, body) VALUES (?, ?, ?, ?, ?)'
            )->execute([$id, current_user()['user_id'], $rating, $title, $body]);
            flash('success', 'Your review has been submitted. Thank you!');
        } catch (PDOException $e) {
            flash('error', 'Could not save review. Please try again.');
        }
    }
    redirect('product.php?id=' . $id . '#reviews');
}

function starHtml(float $rating, string $size = '1rem'): string {
    $html = '<span style="display:inline-flex;gap:2px;align-items:center;">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $html .= '<i class="bi bi-star-fill" style="color:#fbbf24;font-size:' . $size . ';"></i>';
        } elseif ($i - 0.5 <= $rating) {
            $html .= '<i class="bi bi-star-half" style="color:#fbbf24;font-size:' . $size . ';"></i>';
        } else {
            $html .= '<i class="bi bi-star" style="color:var(--navy-border);font-size:' . $size . ';"></i>';
        }
    }
    $html .= '</span>';
    return $html;
}
?>

<!-- REVIEWS SECTION -->
<div class="container" style="padding-bottom:70px;" id="reviews">
    <div style="border-top:1px solid var(--navy-border);padding-top:48px;">

        <!-- HEADER -->
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:14px;margin-bottom:28px;" class="fade-up">
            <div>
                <span class="section-label">Customer Reviews</span>
                <h2 class="section-title" style="font-size:1.5rem;">
                    Reviews
                    <span style="font-size:.9rem;color:var(--text-muted);font-weight:400;font-family:'DM Sans',sans-serif;">
                        (<?= $ratingCount ?> review<?= $ratingCount != 1 ? 's' : '' ?>)
                    </span>
                </h2>
            </div>
            <?php if ($ratingCount > 0): ?>
            <div style="display:flex;align-items:center;gap:14px;">
                <div style="text-align:center;padding:14px 20px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:12px;">
                    <div style="font-family:'Syne',sans-serif;font-size:2.5rem;font-weight:800;color:var(--text-primary);line-height:1;"><?= number_format($avgRating, 1) ?></div>
                    <?= starHtml($avgRating, '.9rem') ?>
                    <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px;"><?= $ratingCount ?> rating<?= $ratingCount != 1 ? 's' : '' ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div style="display:grid;grid-template-columns:1fr <?= !$alreadyReviewed && is_logged_in() ? '380px' : '' ?>;gap:28px;align-items:start;">

            <!-- REVIEWS LIST -->
            <div>
                <?php if (!$reviews): ?>
                    <div class="empty-state" style="padding:36px 20px;">
                        <i class="bi bi-chat-square-text"></i>
                        <p>No reviews yet. Be the first to review this product!</p>
                    </div>
                <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:14px;">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="fade-up" style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:12px;padding:18px 20px;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="width:36px;height:36px;background:var(--gradient-blue);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:.85rem;flex-shrink:0;">
                                        <?= strtoupper(substr($rv['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.875rem;color:var(--text-primary);"><?= e($rv['username']) ?></div>
                                        <div style="font-size:.72rem;color:var(--text-muted);"><?= date('d M Y', strtotime($rv['created_at'])) ?></div>
                                        <?php if (!empty($rv['verified_purchase'])): ?>
                                            <span class="badge badge-completed" style="font-size:.66rem;margin-top:5px;">
                                                <i class="bi bi-patch-check-fill"></i> Verified Purchase
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div><?= starHtml((float) $rv['rating'], '.85rem') ?></div>
                            </div>
                            <?php if ($rv['title']): ?>
                                <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;color:var(--text-primary);margin-bottom:6px;"><?= e($rv['title']) ?></div>
                            <?php endif; ?>
                            <?php if ($rv['body']): ?>
                                <div style="font-size:.85rem;color:var(--text-secondary);line-height:1.65;"><?= e($rv['body']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($rv['review_image'])): ?>
                                <img src="<?= e($rv['review_image']) ?>" alt="Review image" style="margin-top:12px;width:120px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--navy-border);background:var(--navy-2);">
                            <?php endif; ?>
                            <div style="display:flex;align-items:center;gap:8px;margin-top:12px;">
                                <form action="product_interaction.php" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="review_vote">
                                    <input type="hidden" name="product_id" value="<?= (int) $id ?>">
                                    <input type="hidden" name="review_id" value="<?= (int) $rv['review_id'] ?>">
                                    <input type="hidden" name="vote" value="1">
                                    <button class="btn-secondary btn-sm" style="padding:5px 10px;font-size:.75rem;">
                                        <i class="bi bi-hand-thumbs-up"></i> <?= (int) $rv['likes'] ?>
                                    </button>
                                </form>
                                <form action="product_interaction.php" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="review_vote">
                                    <input type="hidden" name="product_id" value="<?= (int) $id ?>">
                                    <input type="hidden" name="review_id" value="<?= (int) $rv['review_id'] ?>">
                                    <input type="hidden" name="vote" value="-1">
                                    <button class="btn-secondary btn-sm" style="padding:5px 10px;font-size:.75rem;">
                                        <i class="bi bi-hand-thumbs-down"></i> <?= (int) $rv['dislikes'] ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- WRITE REVIEW FORM -->
            <?php if (!is_logged_in()): ?>
                <div style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:12px;padding:22px;text-align:center;">
                    <i class="bi bi-lock-fill" style="font-size:1.6rem;color:var(--text-muted);display:block;margin-bottom:10px;"></i>
                    <p style="font-size:.875rem;color:var(--text-secondary);margin-bottom:16px;">Login to write a review</p>
                    <a href="login.php" class="btn-primary btn-sm" style="justify-content:center;width:100%;">Login to Review</a>
                </div>
            <?php elseif (!$canReviewProduct): ?>
                <div style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:12px;padding:22px;text-align:center;">
                    <i class="bi bi-bag-check-fill" style="font-size:1.6rem;color:var(--text-muted);display:block;margin-bottom:10px;"></i>
                    <p style="font-size:.875rem;color:var(--text-secondary);margin-bottom:16px;">Only customers who purchased this product can write a review.</p>
                    <a href="orders.php" class="btn-secondary btn-sm" style="justify-content:center;width:100%;">View My Orders</a>
                </div>
            <?php elseif (!$alreadyReviewed): ?>
                <div class="panel fade-up stagger-1" style="position:sticky;top:84px;">
                    <div class="panel-title" style="font-size:.9rem;">
                        <i class="bi bi-pencil-fill" style="color:var(--blue-light);"></i> Write a Review
                    </div>
                    <form action="product_interaction.php" method="post" enctype="multipart/form-data" style="display:grid;gap:14px;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="review">
                        <input type="hidden" name="product_id" value="<?= (int) $id ?>">

                        <!-- Star rating picker -->
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Your Rating *</label>
                            <div style="display:flex;gap:6px;" id="starPicker">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <label style="cursor:pointer;font-size:1.6rem;color:var(--navy-border);transition:color .15s;" class="star-label">
                                        <input type="radio" name="rating" value="<?= $s ?>" style="display:none;" <?= $s === 5 ? 'checked' : '' ?>>
                                        <i class="bi bi-star-fill" style="color:<?= $s <= 5 ? '#fbbf24' : 'var(--navy-border)' ?>;"></i>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Review Title</label>
                            <input class="form-control" name="review_title" placeholder="e.g. Amazing product!" maxlength="160">
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Your Review</label>
                            <textarea class="form-control" name="review_body" rows="4"
                                      placeholder="Share your experience with this product…" maxlength="1000"></textarea>
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Review Image</label>
                            <input class="form-control" type="file" name="review_image" accept="image/jpeg,image/png,image/webp">
                            <div style="font-size:.72rem;color:var(--text-muted);margin-top:5px;">Optional. JPG, PNG, or WEBP up to 2MB.</div>
                        </div>

                        <button class="btn-primary" style="justify-content:center;padding:11px;">
                            <i class="bi bi-send-fill"></i> Submit Review
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div style="background:var(--green-soft);border:1px solid rgba(16,185,129,.25);border-radius:12px;padding:20px;text-align:center;">
                    <i class="bi bi-check-circle-fill" style="font-size:1.5rem;color:var(--green);display:block;margin-bottom:8px;"></i>
                    <p style="font-size:.875rem;color:var(--green);font-weight:600;">You've already reviewed this product.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$questionsStmt = db()->prepare(
    'SELECT q.*, u.name AS username, u.role
     FROM product_qna q
     JOIN users u ON u.user_id = q.user_id
     WHERE q.product_id = ? AND q.parent_id IS NULL
     ORDER BY q.created_at DESC'
);
$questionsStmt->execute([$id]);
$questions = $questionsStmt->fetchAll();
?>

<!-- Q&A SECTION -->
<div class="container" style="padding-bottom:70px;" id="qa">
    <div style="border-top:1px solid var(--navy-border);padding-top:48px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:14px;margin-bottom:28px;" class="fade-up">
            <div>
                <span class="section-label">Product Q&A</span>
                <h2 class="section-title" style="font-size:1.5rem;">
                    Questions & Answers
                    <span style="font-size:.9rem;color:var(--text-muted);font-weight:400;font-family:'DM Sans',sans-serif;">
                        (<?= count($questions) ?> question<?= count($questions) !== 1 ? 's' : '' ?>)
                    </span>
                </h2>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr <?= is_logged_in() ? '380px' : '' ?>;gap:28px;align-items:start;">
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php if (!$questions): ?>
                    <div class="empty-state" style="padding:36px 20px;">
                        <i class="bi bi-question-circle"></i>
                        <p>No questions yet. Ask about compatibility, warranty, delivery, or performance.</p>
                    </div>
                <?php endif; ?>

                <?php foreach ($questions as $question): ?>
                    <?php
                    $answersStmt = db()->prepare(
                        'SELECT a.*, u.name AS username, u.role
                         FROM product_qna a
                         JOIN users u ON u.user_id = a.user_id
                         WHERE a.parent_id = ?
                         ORDER BY a.created_at ASC'
                    );
                    $answersStmt->execute([$question['qna_id']]);
                    $answers = $answersStmt->fetchAll();
                    ?>
                    <div class="fade-up" style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:12px;padding:18px 20px;">
                        <div style="display:flex;gap:10px;align-items:flex-start;">
                            <span class="badge badge-processing" style="flex-shrink:0;">Q</span>
                            <div style="flex:1;">
                                <div style="font-size:.9rem;color:var(--text-primary);line-height:1.6;"><?= e($question['body']) ?></div>
                                <div style="font-size:.72rem;color:var(--text-muted);margin-top:5px;">
                                    Asked by <?= e($question['username']) ?> on <?= date('d M Y', strtotime($question['created_at'])) ?>
                                </div>
                            </div>
                        </div>

                        <?php foreach ($answers as $answer): ?>
                            <div style="display:flex;gap:10px;align-items:flex-start;margin-top:14px;margin-left:24px;padding:12px;background:var(--navy-2);border:1px solid var(--navy-border);border-radius:10px;">
                                <span class="badge <?= $answer['role'] === 'admin' ? 'badge-completed' : 'badge-default' ?>" style="flex-shrink:0;">A</span>
                                <div style="flex:1;">
                                    <div style="font-size:.86rem;color:var(--text-secondary);line-height:1.6;"><?= e($answer['body']) ?></div>
                                    <div style="font-size:.72rem;color:var(--text-muted);margin-top:5px;">
                                        Answered by <?= e($answer['username']) ?>
                                        <?php if ($answer['role'] === 'admin'): ?>
                                            <span class="badge badge-completed" style="font-size:.65rem;margin-left:5px;">Admin</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (is_logged_in()): ?>
                            <form action="product_interaction.php" method="post" style="display:grid;gap:8px;margin-top:14px;margin-left:24px;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="answer">
                                <input type="hidden" name="product_id" value="<?= (int) $id ?>">
                                <input type="hidden" name="question_id" value="<?= (int) $question['qna_id'] ?>">
                                <textarea class="form-control" name="answer_body" rows="2" placeholder="Write an answer..." maxlength="1000"></textarea>
                                <button class="btn-secondary btn-sm" style="width:fit-content;"><i class="bi bi-reply-fill"></i> Answer</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (is_logged_in()): ?>
                <div class="panel fade-up stagger-1" style="position:sticky;top:84px;">
                    <div class="panel-title" style="font-size:.9rem;">
                        <i class="bi bi-question-circle-fill" style="color:var(--blue-light);"></i> Ask a Question
                    </div>
                    <form action="product_interaction.php" method="post" style="display:grid;gap:14px;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="question">
                        <input type="hidden" name="product_id" value="<?= (int) $id ?>">
                        <textarea class="form-control" name="question_body" rows="4" placeholder="Does this laptop support RTX gaming?" maxlength="1000" required></textarea>
                        <button class="btn-primary" style="justify-content:center;padding:11px;">
                            <i class="bi bi-send-fill"></i> Post Question
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:12px;padding:22px;text-align:center;">
                    <i class="bi bi-lock-fill" style="font-size:1.6rem;color:var(--text-muted);display:block;margin-bottom:10px;"></i>
                    <p style="font-size:.875rem;color:var(--text-secondary);margin-bottom:16px;">Login to ask or answer questions</p>
                    <a href="login.php" class="btn-primary btn-sm" style="justify-content:center;width:100%;">Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Interactive star picker
document.querySelectorAll('#starPicker .star-label').forEach(function(label, idx, all) {
    label.addEventListener('mouseover', function() {
        all.forEach(function(l, i) {
            l.querySelector('i').style.color = i <= idx ? '#fbbf24' : 'var(--navy-border)';
        });
    });
    label.addEventListener('mouseout', function() {
        var checked = document.querySelector('#starPicker input:checked');
        var checkedIdx = checked ? parseInt(checked.value) - 1 : 4;
        all.forEach(function(l, i) {
            l.querySelector('i').style.color = i <= checkedIdx ? '#fbbf24' : 'var(--navy-border)';
        });
    });
    label.addEventListener('click', function() {
        all.forEach(function(l, i) {
            l.querySelector('i').style.color = i <= idx ? '#fbbf24' : 'var(--navy-border)';
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
