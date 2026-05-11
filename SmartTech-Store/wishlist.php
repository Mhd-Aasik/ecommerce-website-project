<?php
$page_title = 'Wishlist';
require_once __DIR__ . '/includes/header.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $wishlistId = (int) ($_POST['wishlist_id'] ?? 0);
    $stmt = db()->prepare('DELETE FROM wishlist_items WHERE wishlist_id = ? AND user_id = ?');
    $stmt->execute([$wishlistId, current_user()['user_id']]);
    flash('success', 'Item removed from wishlist.');
    redirect('wishlist.php');
}

$stmt = db()->prepare(
    'SELECT w.wishlist_id, p.*, c.name AS category_name
     FROM wishlist_items w
     JOIN products p ON p.product_id = w.product_id
     JOIN categories c ON c.category_id = p.category_id
     WHERE w.user_id = ?
     ORDER BY w.wishlist_id DESC'
);
$stmt->execute([current_user()['user_id']]);
$items = $stmt->fetchAll();
?>

<div class="container section-pad">
    <div class="section-head d-flex justify-between align-center fade-up" style="flex-wrap:wrap;gap:12px;">
        <div>
            <span class="section-label">Saved Items</span>
            <h1 style="font-size:1.8rem;font-weight:800;margin:0;">
                My Wishlist
                <?php if ($items): ?>
                    <span style="font-size:.9rem;background:var(--orange-soft);color:var(--orange);border:1px solid rgba(249,115,22,.3);border-radius:20px;padding:3px 12px;margin-left:8px;font-family:'DM Sans',sans-serif;font-weight:600;">
                        <?= count($items) ?>
                    </span>
                <?php endif; ?>
            </h1>
        </div>
        <a href="products.php" class="btn-secondary"><i class="bi bi-bag2"></i> Continue Shopping</a>
    </div>

    <?php if (!$items): ?>
        <div class="empty-state fade-up">
            <i class="bi bi-heart"></i>
            <p>Your wishlist is empty.</p>
            <a href="products.php" class="btn-primary"><i class="bi bi-bag2-fill"></i> Discover Products</a>
        </div>
    <?php else: ?>
        <div class="grid-4 fade-up">
            <?php foreach ($items as $item): ?>
                <div class="product-card">
                    <div class="product-img-wrap">
                        <a href="product.php?id=<?= (int) $item['product_id'] ?>">
                            <img src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                        </a>
                        <span class="product-badge"><?= e($item['category_name']) ?></span>
                    </div>
                    <div class="product-body">
                        <div class="product-name">
                            <a href="product.php?id=<?= (int) $item['product_id'] ?>"><?= e($item['name']) ?></a>
                        </div>
                        <div class="product-footer">
                            <span class="product-price"><?= money((float) $item['price']) ?></span>
                            <span class="stock-badge <?= (int)$item['stock'] <= 0 ? 'out' : '' ?>">
                                <?= (int) $item['stock'] > 0 ? (int)$item['stock'].' left' : 'Out of stock' ?>
                            </span>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr auto;gap:8px;margin-top:10px;">
                            <a href="product.php?id=<?= (int) $item['product_id'] ?>" class="btn-primary btn-sm" style="justify-content:center;text-align:center;">
                                <i class="bi bi-bag-plus"></i> Add to Cart
                            </a>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="wishlist_id" value="<?= (int) $item['wishlist_id'] ?>">
                                <button class="btn-outline-danger btn-sm" title="Remove from wishlist"><i class="bi bi-heart-fill"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
