<?php
$page_title = 'Invoice';
require_once __DIR__ . '/includes/functions.php';
require_login();
ensure_order_features_schema();

$orderId = (int) ($_GET['id'] ?? 0);
$user = current_user();

$stmt = db()->prepare(
    'SELECT o.*, u.name, u.email, u.phone, py.status AS payment_status, py.transaction_ref
     FROM orders o
     JOIN users u ON u.user_id = o.user_id
     LEFT JOIN payments py ON py.order_id = o.order_id
     WHERE o.order_id = ? AND o.user_id = ?'
);
$stmt->execute([$orderId, $user['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Invoice not found.');
    redirect('orders.php');
}

$itemsStmt = db()->prepare(
    'SELECT oi.*, p.name
     FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id
     WHERE oi.order_id = ?'
);
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice #<?= (int) $order['order_id'] ?> | <?= e(APP_NAME) ?></title>
    <style>
        body { font-family: Arial, sans-serif; color:#111827; margin:40px; }
        .top { display:flex; justify-content:space-between; gap:24px; border-bottom:2px solid #111827; padding-bottom:20px; }
        .brand { font-size:26px; font-weight:800; }
        .muted { color:#6b7280; font-size:13px; line-height:1.6; }
        h1 { margin:26px 0 12px; font-size:24px; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:12px; border-bottom:1px solid #e5e7eb; text-align:left; font-size:14px; }
        th { background:#f3f4f6; }
        .right { text-align:right; }
        .summary { width:340px; margin-left:auto; margin-top:20px; }
        .summary-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #e5e7eb; }
        .total { font-size:18px; font-weight:800; }
        .actions { margin:24px 0; }
        button { padding:10px 16px; border:0; background:#2563eb; color:white; border-radius:6px; cursor:pointer; }
        @media print { .actions { display:none; } body { margin:20px; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">Print / Save as PDF</button>
    </div>

    <div class="top">
        <div>
            <div class="brand">SmartTech Store</div>
            <div class="muted">Premium electronics store<br>Colombo, Sri Lanka<br>info@smarttech.lk</div>
        </div>
        <div class="right">
            <h1>Invoice #<?= (int) $order['order_id'] ?></h1>
            <div class="muted">
                Date: <?= date('d M Y', strtotime($order['created_at'])) ?><br>
                Payment: <?= e($order['payment_method']) ?> / <?= e($order['payment_status'] ?? 'pending') ?><br>
                Transaction: <?= e($order['transaction_ref'] ?: 'N/A') ?>
            </div>
        </div>
    </div>

    <div style="display:flex;justify-content:space-between;gap:30px;margin-top:24px;">
        <div>
            <strong>Bill To</strong>
            <div class="muted">
                <?= e($order['name']) ?><br>
                <?= e($order['email']) ?><br>
                <?= e($order['phone'] ?? '') ?>
            </div>
        </div>
        <div class="right">
            <strong>Delivery Address</strong>
            <div class="muted"><?= nl2br(e($order['delivery_address'] ?? 'Not provided')) ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th class="right">Qty</th>
                <th class="right">Unit Price</th>
                <th class="right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['name']) ?></td>
                    <td class="right"><?= (int) $item['quantity'] ?></td>
                    <td class="right"><?= money((float) $item['price']) ?></td>
                    <td class="right"><?= money((float) $item['price'] * (int) $item['quantity']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="summary">
        <div class="summary-row"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
        <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
            <div class="summary-row"><span>Discount <?= e($order['coupon_code'] ?? '') ?></span><strong>-<?= money((float) $order['discount_amount']) ?></strong></div>
        <?php endif; ?>
        <div class="summary-row"><span>Shipping</span><strong>Free</strong></div>
        <div class="summary-row total"><span>Total</span><span><?= money((float) $order['total_price']) ?></span></div>
    </div>
</body>
</html>
