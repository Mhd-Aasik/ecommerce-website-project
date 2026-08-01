<?php
$page_title = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
require_login();

// Remove item via GET (mini cart panel)
if (isset($_GET['remove'], $_GET['csrf'])) {
    if (!hash_equals(csrf_token(), $_GET['csrf'])) { redirect('cart.php'); }
    $rid = (int)$_GET['remove'];
    if ($rid > 0) {
        db()->prepare('DELETE FROM cart_items WHERE cart_item_id=? AND user_id=?')
           ->execute([$rid, current_user()['user_id']]);
    }
    redirect('cart.php');
}

// Update / remove via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $cid    = (int)($_POST['cart_item_id'] ?? 0);
    if ($action === 'update') {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        db()->prepare('UPDATE cart_items ci JOIN products p ON p.product_id=ci.product_id
                       SET ci.quantity=LEAST(?,p.stock)
                       WHERE ci.cart_item_id=? AND ci.user_id=?')
           ->execute([$qty, $cid, current_user()['user_id']]);
        flash('success', 'Cart updated.');
    }
    if ($action === 'remove') {
        db()->prepare('DELETE FROM cart_items WHERE cart_item_id=? AND user_id=?')
           ->execute([$cid, current_user()['user_id']]);
        flash('success', 'Item removed.');
    }
    redirect('cart.php');
}

$items = get_cart_items();
$total = cart_total($items);
?>

<div class="container section-pad">

    <!-- Header row -->
    <div class="cart-page-header">
        <div>
            <span class="section-label"><i class="bi bi-bag2-fill"></i> Shopping</span>
            <h1 class="cart-page-title">
                Your Cart
                <?php if ($items): ?>
                <span class="cart-page-count"><?= count($items) ?> item<?= count($items)!=1?'s':'' ?></span>
                <?php endif; ?>
            </h1>
        </div>
        <a href="products.php" class="btn-secondary"><i class="bi bi-arrow-left"></i> Continue Shopping</a>
    </div>

    <?php if (!$items): ?>

    <!-- Empty state -->
    <div class="empty-state fade-up">
        <i class="bi bi-bag-x"></i>
        <h3 class="empty-state-title">Your cart is empty</h3>
        <p>Add some products to get started!</p>
        <a href="products.php" class="btn-primary btn-lg"><i class="bi bi-bag2-fill"></i> Start Shopping</a>
    </div>

    <?php else: ?>

    <div class="cart-layout fade-up">

        <!-- Cart items list -->
        <div class="cart-items-col">
            <?php foreach ($items as $item): ?>
            <div class="cart-item">

                <!-- Product image -->
                <a href="product.php?id=<?= (int)$item['product_id'] ?>">
                    <img class="cart-item-img"
                         src="<?= e(product_image($item['image'])) ?>"
                         alt="<?= e($item['name']) ?>"
                         onerror="this.src='assets/images/product-placeholder.svg'">
                </a>

                <!-- Name + qty controls -->
                <div class="cart-item-details">
                    <a href="product.php?id=<?= (int)$item['product_id'] ?>" class="cart-item-name">
                        <?= e($item['name']) ?>
                    </a>
                    <div class="cart-item-unit-price"><?= money((float)$item['price']) ?> each</div>

                    <form method="post" class="cart-qty-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                        <input type="hidden" name="action" value="update">
                        <div class="qty-control">
                            <button type="button" class="qty-btn" onclick="adjQty(this,-1)"><i class="bi bi-dash"></i></button>
                            <input type="number" name="quantity" class="qty-input"
                                   value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock'] ?>">
                            <button type="button" class="qty-btn" onclick="adjQty(this,1)"><i class="bi bi-plus"></i></button>
                        </div>
                        <button type="submit" class="btn-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> Update</button>
                    </form>
                </div>

                <!-- Line total + remove -->
                <div class="cart-item-right">
                    <div class="cart-item-line-total">
                        <?= money((float)$item['price'] * (int)$item['quantity']) ?>
                    </div>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                        <input type="hidden" name="action" value="remove">
                        <button type="submit" class="cart-remove-btn" title="Remove item">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                </div>

            </div>
            <?php endforeach; ?>
        </div>

        <!-- Order summary -->
        <div class="summary-card">
            <h5 class="panel-title"><i class="bi bi-receipt" style="color:var(--blue2);"></i> Order Summary</h5>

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

            <a href="checkout.php" class="btn-primary w-100 cart-checkout-btn">
                <i class="bi bi-lock-fill"></i> Proceed to Checkout
            </a>

            <div class="cart-secure-note">
                <i class="bi bi-shield-check"></i> Secure &amp; Encrypted Checkout
            </div>

            <div class="cart-trust-icons">
                <div class="cart-trust-item"><i class="bi bi-credit-card-2-front"></i>Card / COD</div>
                <div class="cart-trust-item"><i class="bi bi-truck"></i>Free Delivery</div>
                <div class="cart-trust-item"><i class="bi bi-arrow-counterclockwise"></i>7-Day Return</div>
            </div>
        </div>

    </div>

    <?php endif; ?>
</div>

<style>
/* Cart page layout */
.cart-page-header{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px}
.cart-page-title{font-family:'Outfit',sans-serif;font-size:2rem;font-weight:900;letter-spacing:-.03em;margin:4px 0 0;color:var(--text);display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.cart-page-count{font-size:.8rem;background:var(--blue-glow);color:var(--blue2);border:1px solid rgba(59,130,246,.25);border-radius:20px;padding:3px 12px;font-family:'Outfit',sans-serif;font-weight:700}
.cart-layout{display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start}

/* Cart item card — high contrast so it's always visible */
.cart-item{display:flex;align-items:flex-start;gap:16px;padding:20px;margin-bottom:14px;border-radius:var(--radius);border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);transition:var(--t)}
.cart-item:hover{border-color:rgba(59,130,246,.35);background:rgba(59,130,246,.06)}
[data-theme="light"] .cart-item{background:#fff;border-color:rgba(0,0,0,.1);box-shadow:0 2px 12px rgba(0,0,0,.06)}
[data-theme="light"] .cart-item:hover{border-color:rgba(37,99,235,.3);box-shadow:0 4px 20px rgba(37,99,235,.1)}

.cart-item-img{width:90px;height:90px;object-fit:cover;border-radius:12px;flex-shrink:0;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.04)}
[data-theme="light"] .cart-item-img{border-color:rgba(0,0,0,.1);background:#f8faff}

.cart-item-details{flex:1;min-width:0}
.cart-item-name{font-family:'Outfit',sans-serif;font-weight:700;font-size:.95rem;color:var(--text);text-decoration:none;display:block;margin-bottom:4px;line-height:1.4}
.cart-item-name:hover{color:var(--blue2)}
.cart-item-unit-price{font-size:.8rem;color:var(--text2);margin-bottom:12px}

.cart-item-right{text-align:right;flex-shrink:0;display:flex;flex-direction:column;align-items:flex-end;gap:10px}
.cart-item-line-total{font-family:'Outfit',sans-serif;font-weight:900;font-size:1.15rem;color:var(--blue2)}
[data-theme="light"] .cart-item-line-total{color:var(--blue)}

/* Remove button */
.cart-remove-btn{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.2);color:#f87171;width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:var(--t);font-size:.85rem}
.cart-remove-btn:hover{background:rgba(239,68,68,.25);border-color:rgba(239,68,68,.5);color:#fff}
[data-theme="light"] .cart-remove-btn{color:#dc2626;background:rgba(220,38,38,.07);border-color:rgba(220,38,38,.2)}

/* Checkout button */
.cart-checkout-btn{justify-content:center;font-size:1rem;padding:14px;margin-top:18px}

/* Secure note */
.cart-secure-note{display:flex;align-items:center;gap:6px;justify-content:center;margin-top:12px;color:var(--text3);font-size:.75rem}

/* Trust icons strip */
.cart-trust-icons{display:flex;align-items:center;justify-content:center;gap:18px;margin-top:16px;padding-top:16px;border-top:1px solid var(--border)}
.cart-trust-item{display:flex;flex-direction:column;align-items:center;gap:4px;font-size:.65rem;color:var(--text3);text-align:center}
.cart-trust-item i{font-size:1.2rem;color:var(--text2)}

@media(max-width:900px){.cart-layout{grid-template-columns:1fr}}
@media(max-width:560px){.cart-item-img{width:65px;height:65px}}
</style>

<script>
function adjQty(btn, delta) {
    const input = btn.closest('.qty-control').querySelector('.qty-input');
    const max   = parseInt(input.max) || 999;
    input.value = Math.max(1, Math.min(parseInt(input.value) + delta, max));
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


