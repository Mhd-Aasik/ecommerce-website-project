<?php
$page_title = 'Checkout';
require_once __DIR__ . '/includes/functions.php';
require_login();
ensure_coupon_schema();

$items = get_cart_items();
if (!$items) {
    flash('error', 'Your cart is empty. Add products before checking out.');
    redirect('cart.php');
}
$subtotal = cart_total($items);
$couponCode = $_SESSION['checkout_coupon_code'] ?? '';
$couponResult = $couponCode !== '' ? validate_coupon_code($couponCode, $subtotal) : ['coupon' => null, 'discount' => 0.0, 'error' => null];
if ($couponCode !== '' && $couponResult['error']) {
    unset($_SESSION['checkout_coupon_code']);
    $couponCode = '';
    $couponResult = ['coupon' => null, 'discount' => 0.0, 'error' => null];
}
$discount = (float) $couponResult['discount'];
$total = max(0.0, $subtotal - $discount);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'place_order';

    if ($action === 'apply_coupon') {
        $enteredCode = normalize_coupon_code($_POST['coupon_code'] ?? '');
        $result = validate_coupon_code($enteredCode, $subtotal);
        if ($result['error']) {
            unset($_SESSION['checkout_coupon_code']);
            flash('error', $result['error']);
        } else {
            $_SESSION['checkout_coupon_code'] = $enteredCode;
            flash('success', 'Promo code applied: ' . $enteredCode);
        }
        redirect('checkout.php');
    }

    if ($action === 'remove_coupon') {
        unset($_SESSION['checkout_coupon_code']);
        flash('success', 'Promo code removed.');
        redirect('checkout.php');
    }

    $address       = trim($_POST['address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';
    $cardNumber    = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $expiry        = trim($_POST['expiry'] ?? '');
    $cvv           = preg_replace('/\D/', '', $_POST['cvv'] ?? '');

    if ($address === '' || !in_array($paymentMethod, ['COD', 'Card'], true)) {
        flash('error', 'Please complete all required fields.');
        redirect('checkout.php');
    }

    if ($paymentMethod === 'Card') {
        if (strlen($cardNumber) < 12 || $expiry === '' || strlen($cvv) < 3) {
            flash('error', 'Please enter valid card details.');
            redirect('checkout.php');
        }
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($items as $item) {
            if ((int) $item['quantity'] > (int) $item['stock'] || $item['status'] !== 'active') {
                throw new RuntimeException('Some cart items are unavailable or out of stock.');
            }
        }

        $orderStatus   = $paymentMethod === 'Card' ? 'processing' : 'pending';
        $paymentStatus = $paymentMethod === 'Card' ? 'paid' : 'pending';
        $couponForOrder = null;
        $discountForOrder = 0.0;

        if (!empty($_SESSION['checkout_coupon_code'])) {
            $latestCoupon = validate_coupon_code($_SESSION['checkout_coupon_code'], $subtotal);
            if ($latestCoupon['error']) {
                throw new RuntimeException($latestCoupon['error']);
            }
            $couponForOrder = normalize_coupon_code($_SESSION['checkout_coupon_code']);
            $discountForOrder = (float) $latestCoupon['discount'];
            $total = max(0.0, $subtotal - $discountForOrder);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO orders (user_id, total_price, order_status, payment_method, delivery_address, coupon_code, discount_amount)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([current_user()['user_id'], $total, $orderStatus, $paymentMethod, $address, $couponForOrder, $discountForOrder]);
        $orderId = (int) $pdo->lastInsertId();

        $itemStmt  = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)'
        );
        $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ?');

        foreach ($items as $item) {
            $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            $stockStmt->execute([$item['quantity'], $item['product_id']]);
        }

        $ref      = $paymentMethod === 'Card' ? 'CARD-' . strtoupper(bin2hex(random_bytes(5))) : null;
        $payStmt  = $pdo->prepare(
            'INSERT INTO payments (order_id, method, status, transaction_ref) VALUES (?, ?, ?, ?)'
        );
        $payStmt->execute([$orderId, $paymentMethod, $paymentStatus, $ref]);

        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')
            ->execute([current_user()['user_id']]);

        if ($couponForOrder) {
            $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE code = ?')
                ->execute([$couponForOrder]);
            unset($_SESSION['checkout_coupon_code']);
        }

        $pdo->commit();
        redirect('order_confirmation.php?id=' . $orderId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('error', 'Checkout failed: ' . $e->getMessage());
        redirect('checkout.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section-pad">
    <div class="section-head fade-up">
        <span class="section-label">Final Step</span>
        <h1 class="section-title">Checkout</h1>
    </div>

    <div class="checkout-layout" style="display:grid;grid-template-columns:1fr 360px;gap:28px;align-items:start;">

        <!-- CHECKOUT FORM -->
        <form method="post" class="fade-up">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="place_order">

            <!-- DELIVERY ADDRESS -->
            <div class="panel mb-3">
                <div class="panel-title">
                    <i class="bi bi-geo-alt-fill" style="color:var(--blue2);"></i> Delivery Information
                </div>
                <div class="form-group">
                    <label class="form-label">Full Delivery Address *</label>
                    <textarea class="form-control" name="address" rows="4"
                              placeholder="Enter your complete delivery address including city, district, and postal code…"
                              required><?= e($_POST['address'] ?? '') ?></textarea>
                </div>
                <div class="checkout-field-pair" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Contact Name</label>
                        <input class="form-control" type="text" placeholder="<?= e(current_user()['name']) ?>" value="<?= e(current_user()['name']) ?>" disabled>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Phone</label>
                        <input class="form-control" type="text" placeholder="<?= e(current_user()['phone'] ?? '') ?>" value="<?= e(current_user()['phone'] ?? '') ?>" disabled>
                    </div>
                </div>
            </div>

            <!-- PAYMENT METHOD -->
            <div class="panel mb-3">
                <div class="panel-title">
                    <i class="bi bi-credit-card-fill" style="color:var(--cyan);"></i> Payment Method
                </div>
                <div class="payment-options">
                    <label class="payment-opt selected" id="optCard">
                        <input type="radio" name="payment_method" value="Card" checked>
                        <i class="bi bi-credit-card-2-front-fill" style="color:var(--cyan);font-size:1.6rem;"></i>
                        <div>
                            <strong style="display:block;font-family:'Outfit',sans-serif;font-size:.9rem;">Card Payment</strong>
                            <small style="color:var(--text3);font-size:.78rem;">Simulated — no real charge</small>
                        </div>
                    </label>
                    <label class="payment-opt" id="optCOD">
                        <input type="radio" name="payment_method" value="COD">
                        <i class="bi bi-cash-coin" style="color:var(--orange);font-size:1.6rem;"></i>
                        <div>
                            <strong style="display:block;font-family:'Outfit',sans-serif;font-size:.9rem;">Cash on Delivery</strong>
                            <small style="color:var(--text3);font-size:.78rem;">Pay when item arrives</small>
                        </div>
                    </label>
                </div>

                <!-- CARD FIELDS -->
                <div id="cardFields" class="checkout-section" style="display:grid;gap:14px;margin-top:16px;display:none;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-credit-card"></i> Card Number</label>
                        <input class="form-control" id="cardNumber" name="card_number"
                               inputmode="numeric" maxlength="19"
                               placeholder="1234 5678 9012 3456">
                    </div>
                    <div class="checkout-field-pair" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label"><i class="bi bi-calendar3"></i> Expiry</label>
                            <input class="form-control" id="expiryInput" name="expiry" placeholder="MM/YY" maxlength="5">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label"><i class="bi bi-lock"></i> CVV</label>
                            <input class="form-control" name="cvv" type="password" inputmode="numeric" maxlength="4" placeholder="•••">
                        </div>
                    </div>
                    <div style="font-size:.77rem;color:var(--text3);display:flex;align-items:center;gap:6px;">
                        <i class="bi bi-shield-fill-check" style="color:var(--green);"></i>
                        Demo only. Card details are validated for form testing and are <strong>never stored</strong>.
                    </div>
                </div>

                <div id="codMessage" style="display:none;padding:16px;background:var(--orange-soft);border:1px solid rgba(249,115,22,.3);border-radius:10px;margin-top:16px;">
                    <div style="display:flex;align-items:center;gap:10px;color:var(--orange);">
                        <i class="bi bi-info-circle-fill" style="font-size:1.1rem;"></i>
                        <div>
                            <strong style="display:block;font-size:.9rem;">Cash on Delivery Selected</strong>
                            <span style="font-size:.82rem;opacity:.85;">Have exact cash ready. Our delivery agent will collect payment at your doorstep.</span>
                        </div>
                    </div>
                </div>
            </div>

            <button class="btn-primary btn-xl w-100" style="justify-content:center;">
                <i class="bi bi-lock-fill"></i> Place Order — <?= money($total) ?>
            </button>
            <p style="text-align:center;color:var(--text3);font-size:.78rem;margin-top:10px;">
                <i class="bi bi-shield-check"></i> CSRF protected · Secured with PHP prepared statements
            </p>
        </form>

        <!-- ORDER SUMMARY -->
        <div class="fade-up stagger-1">
            <div class="summary-card">
                <h5 style="font-family:'Outfit',sans-serif;font-weight:700;margin-bottom:18px;font-size:1.05rem;display:flex;align-items:center;gap:8px;">
                    <i class="bi bi-bag-check" style="color:var(--blue2);"></i> Order Summary
                </h5>

                <?php foreach ($items as $item): ?>
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border);">
                        <img src="<?= e(product_image($item['image'])) ?>"
                             alt="" style="width:44px;height:36px;object-fit:cover;border-radius:6px;background:var(--bg2);flex-shrink:0;">
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:.82rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($item['name']) ?></div>
                            <div style="font-size:.75rem;color:var(--text3);">Qty: <?= (int) $item['quantity'] ?></div>
                        </div>
                        <strong style="font-size:.88rem;color:var(--blue2);flex-shrink:0;"><?= money((float) $item['price'] * (int) $item['quantity']) ?></strong>
                    </div>
                <?php endforeach; ?>

                <div class="summary-row mt-2">
                    <span>Subtotal</span><strong><?= money($subtotal) ?></strong>
                </div>
                <div style="padding:12px 0;border-bottom:1px solid var(--border);">
                    <form method="post" style="display:grid;grid-template-columns:1fr auto;gap:8px;align-items:end;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="apply_coupon">
                        <div>
                            <label class="form-label" style="font-size:.72rem;margin-bottom:5px;">Promo Code</label>
                            <input class="form-control" name="coupon_code" value="<?= e($couponCode) ?>" placeholder="WELCOME10" style="padding:9px 11px;font-size:.82rem;">
                        </div>
                        <button class="btn-secondary btn-sm" style="height:39px;">Apply</button>
                    </form>
                    <?php if ($couponResult['coupon']): ?>
                        <form method="post" style="margin-top:8px;">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="remove_coupon">
                            <button class="btn-outline-danger btn-sm" style="width:100%;justify-content:center;">
                                Remove <?= e($couponCode) ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if ($discount > 0): ?>
                    <div class="summary-row">
                        <span>Discount <?= e($couponCode) ?></span><strong style="color:var(--green);">-<?= money($discount) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="summary-row">
                    <span>Shipping</span><strong style="color:var(--green);">Free</strong>
                </div>
                <div class="summary-row total">
                    <span>Total</span><span><?= money($total) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media (max-width: 900px) {
    .checkout-layout { grid-template-columns: 1fr !important; }
}
@media (max-width: 480px) {
    .checkout-field-pair { grid-template-columns: 1fr !important; }
}
</style>

<script>
// Payment toggle
document.querySelectorAll('.payment-opt').forEach(function(opt) {
    opt.addEventListener('click', function() {
        document.querySelectorAll('.payment-opt').forEach(function(o) { o.classList.remove('selected'); });
        opt.classList.add('selected');
        const radio = opt.querySelector('input[type="radio"]');
        radio.checked = true;
        document.getElementById('cardFields').style.display  = radio.value === 'Card' ? 'grid' : 'none';
        document.getElementById('codMessage').style.display  = radio.value === 'COD'  ? 'block' : 'none';
    });
});

// Card number format
document.getElementById('cardNumber').addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '').slice(0, 16);
    this.value = v.replace(/(\d{4})(?=\d)/g, '$1 ');
});

// Expiry format
document.getElementById('expiryInput').addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '').slice(0, 4);
    if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
    this.value = v;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


