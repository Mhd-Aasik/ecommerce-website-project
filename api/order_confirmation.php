<?php
$page_title = 'Order Confirmed';
require_once __DIR__ . '/includes/functions.php';
require_login();
ensure_coupon_schema();
ensure_hero_banner_schema();

$id   = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT o.*, p.status AS payment_status, p.transaction_ref
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.order_id
     WHERE o.order_id = ? AND o.user_id = ?'
);
$stmt->execute([$id, current_user()['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

if (!empty($_SESSION['hero_banner_click_id']) && empty($_SESSION['hero_banner_converted_order_' . $id])) {
    db()->prepare('UPDATE hero_banners SET conversions = conversions + 1 WHERE id = ?')
       ->execute([(int) $_SESSION['hero_banner_click_id']]);
    $_SESSION['hero_banner_converted_order_' . $id] = true;
}

$items = db()->prepare(
    'SELECT oi.*, p.name, p.image
     FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id
     WHERE oi.order_id = ?'
);
$items->execute([$id]);
$orderItems = $items->fetchAll();
$itemsSubtotal = 0.0;
foreach ($orderItems as $item) {
    $itemsSubtotal += (float) $item['price'] * (int) $item['quantity'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section-pad">
    <div class="confirmation-wrap fade-up">
        <div class="confirm-icon">
            <i class="bi bi-check-lg"></i>
        </div>
        <h1 style="font-size:2rem;font-weight:800;margin-bottom:10px;">Order Confirmed!</h1>
        <p style="color:var(--text2);font-size:1rem;">
            Thank you, <strong style="color:var(--text);"><?= e(current_user()['name']) ?></strong>!
            Your order <strong style="color:var(--blue2);">#<?= (int) $order['order_id'] ?></strong> has been placed successfully.
        </p>

        <div class="confirm-details">
            <div class="confirm-detail">
                <label>Order Total</label>
                <strong style="color:var(--blue2);"><?= money((float) $order['total_price']) ?></strong>
            </div>
            <div class="confirm-detail">
                <label>Payment</label>
                <strong><?= e($order['payment_method']) ?></strong>
                <?= status_badge($order['payment_status'] ?? 'pending') ?>
            </div>
            <div class="confirm-detail">
                <label>Order Status</label>
                <?= status_badge($order['order_status']) ?>
            </div>
        </div>

        <?php if ($order['transaction_ref']): ?>
            <div class="alert alert-info" style="margin:0 0 20px;">
                <i class="bi bi-receipt-cutoff"></i>
                Transaction Reference: <strong><?= e($order['transaction_ref']) ?></strong>
            </div>
        <?php endif; ?>

        <!-- ORDER ITEMS -->
        <div style="background:var(--card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:24px;text-align:left;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-family:'Outfit',sans-serif;font-weight:700;font-size:.9rem;">
                <i class="bi bi-bag-check" style="color:var(--blue2);"></i> Items Ordered (<?= count($orderItems) ?>)
            </div>
            <?php foreach ($orderItems as $item): ?>
                <div style="display:flex;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid rgba(30,40,69,.5);">
                    <img src="<?= e(product_image($item['image'])) ?>"
                         alt="" style="width:48px;height:38px;object-fit:cover;border-radius:6px;background:var(--bg2);flex-shrink:0;">
                    <div style="flex:1;">
                        <div style="font-size:.875rem;font-weight:600;color:var(--text);"><?= e($item['name']) ?></div>
                        <div style="font-size:.78rem;color:var(--text3);">Qty: <?= (int) $item['quantity'] ?> × <?= money((float) $item['price']) ?></div>
                    </div>
                    <strong style="color:var(--blue2);font-size:.9rem;"><?= money((float) $item['price'] * (int) $item['quantity']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div style="display:flex;justify-content:space-between;padding:12px 20px;color:var(--text3);font-size:.86rem;">
                <span>Subtotal</span>
                <span><?= money($itemsSubtotal) ?></span>
            </div>
            <?php if (!empty($order['coupon_code']) && (float) $order['discount_amount'] > 0): ?>
                <div style="display:flex;justify-content:space-between;padding:0 20px 12px;color:var(--green);font-size:.86rem;">
                    <span>Promo <?= e($order['coupon_code']) ?></span>
                    <span>-<?= money((float) $order['discount_amount']) ?></span>
                </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;padding:14px 20px;border-top:1px solid var(--border);font-family:'Outfit',sans-serif;font-weight:800;font-size:1rem;">
                <span>Total</span>
                <span style="color:var(--blue2);"><?= money((float) $order['total_price']) ?></span>
            </div>
        </div>

        <?php if ($order['payment_method'] === 'COD'): ?>
            <div class="alert alert-info" style="margin-bottom:20px;text-align:left;">
                <i class="bi bi-cash-coin"></i>
                <strong>Cash on Delivery:</strong> Our delivery agent will contact you within 24 hours to arrange delivery. Please have the exact amount ready.
            </div>
        <?php endif; ?>

        <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;">
            <a href="orders.php" class="btn-primary"><i class="bi bi-receipt"></i> View All Orders</a>
            <a href="products.php" class="btn-secondary"><i class="bi bi-bag2"></i> Continue Shopping</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
