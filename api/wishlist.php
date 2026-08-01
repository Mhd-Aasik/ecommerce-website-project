<?php
$page_title = 'My Wishlist';
require_once __DIR__ . '/includes/header.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('DELETE FROM wishlist_items WHERE wishlist_id=? AND user_id=?')
        ->execute([(int)($_POST['wishlist_id']??0), current_user()['user_id']]);
    flash('success', 'Removed from wishlist.');
    redirect('wishlist.php');
}

$stmt = db()->prepare(
    'SELECT w.wishlist_id, p.*, c.name AS cat_name,
            COALESCE((SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.product_id ORDER BY pi.sort_order ASC LIMIT 1), p.image) AS display_img
     FROM wishlist_items w
     JOIN products p ON p.product_id=w.product_id
     JOIN categories c ON c.category_id=p.category_id
     WHERE w.user_id=? ORDER BY w.wishlist_id DESC'
);
$stmt->execute([current_user()['user_id']]);
$items = $stmt->fetchAll();
?>

<div class="container section-pad">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px;" class="fade-up">
        <div>
            <span class="section-label"><i class="bi bi-heart-fill"></i> Saved</span>
            <h1 style="font-family:'Outfit',sans-serif;font-size:2rem;font-weight:900;letter-spacing:-.03em;margin:4px 0 0;">
                My Wishlist
                <?php if ($items): ?>
                <span class="wishlist-count-badge"><?= count($items) ?></span>
                <?php endif; ?>
            </h1>
        </div>
        <a href="products.php" class="btn-secondary"><i class="bi bi-bag2"></i> Continue Shopping</a>
    </div>

    <?php if (!$items): ?>
    <div class="empty-state fade-up">
        <i class="bi bi-heart"></i>
        <h3 style="font-family:'Outfit',sans-serif;font-weight:800;margin-bottom:8px;">Your wishlist is empty</h3>
        <p>Save products you love and find them here anytime.</p>
        <a href="products.php" class="btn-primary btn-lg"><i class="bi bi-bag2-fill"></i> Discover Products</a>
    </div>
    <?php else: ?>
    <div class="grid-4 fade-up">
        <?php foreach ($items as $item):
            $img = !empty($item['display_img']) && file_exists(__DIR__.'/'.$item['display_img'])
                ? e($item['display_img']) : e(product_image($item['image'] ?? ''));
            $disc = ($item['old_price'] > $item['price'])
                ? (int)round(($item['old_price']-$item['price'])/$item['old_price']*100) : 0;
        ?>
        <div class="product-card home-card" style="position:relative;">
            <!-- Card is clickable to product page -->
            <a href="product.php?id=<?= (int)$item['product_id'] ?>" class="product-card-link">
                <div class="product-img-wrap">
                    <img src="<?= $img ?>" alt="<?= e($item['name']) ?>" loading="lazy"
                         onerror="this.src='assets/images/product-placeholder.svg'">
                    <span class="product-badge" style="background:var(--bg2);color:var(--text2);border:1px solid var(--border);">
                        <?= e($item['cat_name']) ?>
                    </span>
                    <?php if ($disc >= 5): ?>
                    <span class="home-discount-badge">-<?= $disc ?>%<small>OFF</small></span>
                    <?php endif; ?>
                </div>
                <div class="product-body">
                    <div class="product-name"><?= e($item['name']) ?></div>
                    <div class="card-price-block">
                        <?= render_price_stack($item) ?>
                    </div>
                    <?php $ws = (int)$item['stock']; $wsc = $ws<=0?'out':($ws<=5?'low':''); ?>
                    <div class="card-stock-row">
                        <span class="stock-badge <?= $wsc ?>">
                            <?= $ws<=0?'Out of stock':($ws<=5?'Only '.$ws.' left':'In stock') ?>
                        </span>
                    </div>
                </div>
            </a>
            <?php $ws2 = (int)$item['stock']; ?>
            <?php if ($ws2 > 0): ?>
            <form method="post" action="product.php?id=<?= (int)$item['product_id'] ?>" class="card-add-form" style="padding:0 16px 16px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="cart">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="card-add-btn"><i class="bi bi-cart-plus"></i> Add to Cart</button>
            </form>
            <?php else: ?>
            <div style="padding:0 16px 16px;">
                <button type="button" class="card-add-btn" disabled><i class="bi bi-x-circle"></i> Out of Stock</button>
            </div>
            <?php endif; ?>
            <!-- Remove from wishlist button — on top of card -->
            <form method="post" style="position:absolute;top:52px;right:8px;z-index:3;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="wishlist_id" value="<?= (int)$item['wishlist_id'] ?>">
                <button class="cart-remove-btn" title="Remove from wishlist" style="background:rgba(239,68,68,.85);border-color:transparent;color:#fff;">
                    <i class="bi bi-heart-fill"></i>
                </button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>


