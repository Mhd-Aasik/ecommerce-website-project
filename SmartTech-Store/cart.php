<?php
$page_title = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action     = $_POST['action'] ?? '';
    $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);

    if ($action === 'update') {
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));
        $stmt = db()->prepare(
            'UPDATE cart_items ci
             JOIN products p ON p.product_id = ci.product_id
             SET ci.quantity = LEAST(?, p.stock)
             WHERE ci.cart_item_id = ? AND ci.user_id = ?'
        );
        $stmt->execute([$qty, $cartItemId, current_user()['user_id']]);
        flash('success', 'Cart updated.');
    }

    if ($action === 'remove') {
        $stmt = db()->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?');
        $stmt->execute([$cartItemId, current_user()['user_id']]);
        flash('success', 'Item removed from cart.');
    }

    redirect('cart.php');
}

$items = get_cart_items();
$total = cart_total($items);
?>

<div class="container section-pad">
    <div class="d-flex justify-between align-center mb-4" style="flex-wrap:wrap;gap:12px;">
        <div>
            <span class="section-label">Your Shopping</span>
            <h1 style="font-size:1.8rem;font-weight:800;margin:0;">Cart
                <?php if ($items): ?>
                    <span style="font-size:1rem;background:var(--blue-glow);color:var(--blue-light);border:1px solid rgba(59,130,246,.3);border-radius:20px;padding:3px 12px;margin-left:8px;font-family:'DM Sans',sans-serif;font-weight:600;">
                        <?= count($items) ?> item<?= count($items) != 1 ? 's' : '' ?>
                    </span>
                <?php endif; ?>
            </h1>
        </div>
        <a href="products.php" class="btn-secondary"><i class="bi bi-arrow-left"></i> Continue Shopping</a>
    </div>

    <?php if (!$items): ?>
        <div class="empty-state">
            <i class="bi bi-bag-x"></i>
            <p>Your cart is empty.</p>
            <a href="products.php" class="btn-primary"><i class="bi bi-bag2-fill"></i> Start Shopping</a>
        </div>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">
            <!-- CART ITEMS -->
            <div>
                <?php foreach ($items as $item): ?>
                    <div class="cart-item">
                        <img class="cart-item-img" src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                        <div class="cart-item-info flex-grow" style="flex:1;">
                            <div class="cart-item-name"><?= e($item['name']) ?></div>
                            <div class="cart-item-price"><?= money((float) $item['price']) ?> each</div>
                            <form method="post" class="cart-qty-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                <input type="hidden" name="action" value="update">
                                <div style="display:flex;align-items:center;gap:4px;background:var(--navy-2);border:1px solid var(--navy-border);border-radius:8px;overflow:hidden;">
                                    <button type="button" onclick="adjQty(this,-1)" style="background:none;border:none;color:var(--text-secondary);padding:6px 10px;cursor:pointer;font-size:.9rem;">
                                        <i class="bi bi-dash"></i>
                                    </button>
                                    <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>"
                                           min="1" max="<?= (int) $item['stock'] ?>"
                                           style="width:50px;background:none;border:none;color:var(--text-primary);font-family:'DM Sans',sans-serif;text-align:center;padding:4px 0;outline:none;">
                                    <button type="button" onclick="adjQty(this,1)" style="background:none;border:none;color:var(--text-secondary);padding:6px 10px;cursor:pointer;font-size:.9rem;">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                </div>
                                <button class="btn-secondary btn-sm">Update</button>
                            </form>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.05rem;color:var(--blue-light);margin-bottom:8px;">
                                <?= money((float) $item['price'] * (int) $item['quantity']) ?>
                            </div>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <button class="btn-outline-danger btn-sm"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- SUMMARY -->
            <div class="summary-card">
                <h5 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:18px;font-size:1.05rem;display:flex;align-items:center;gap:8px;">
                    <i class="bi bi-receipt" style="color:var(--blue-light);"></i> Order Summary
                </h5>

                <div class="summary-row">
                    <span>Subtotal (<?= count($items) ?> items)</span>
                    <strong><?= money($total) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <strong style="color:var(--green);">Free</strong>
                </div>
                <div class="summary-row">
                    <span>Tax (0%)</span>
                    <strong>Rs. 0.00</strong>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span><?= money($total) ?></span>
                </div>

                <a href="checkout.php" class="btn-primary w-100 mt-3" style="justify-content:center;font-size:1rem;padding:14px;">
                    <i class="bi bi-lock-fill"></i> Proceed to Checkout
                </a>

                <div style="display:flex;align-items:center;gap:6px;justify-content:center;margin-top:14px;color:var(--text-muted);font-size:.78rem;">
                    <i class="bi bi-shield-check"></i> Secure & Encrypted Checkout
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
    .container > div[style*="grid-template-columns:1fr 360px"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
function adjQty(btn, delta) {
    const form  = btn.closest('form');
    const input = form.querySelector('input[name="quantity"]');
    const max   = parseInt(input.max) || 999;
    let val = parseInt(input.value) + delta;
    val = Math.max(1, Math.min(val, max));
    input.value = val;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
