<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
ensure_order_features_schema();

$user = current_user();
$stmt = db()->prepare(
    'SELECT o.order_id, o.created_at, o.order_status, o.payment_method,
            py.status AS payment_status, py.transaction_ref,
            o.coupon_code, o.discount_amount, o.total_price,
            o.delivery_address
     FROM orders o
     LEFT JOIN payments py ON py.order_id = o.order_id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([$user['user_id']]);
$orders = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="smarttech-order-history.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Order ID', 'Date', 'Status', 'Payment Method', 'Payment Status', 'Transaction Ref', 'Coupon', 'Discount', 'Total', 'Delivery Address']);

foreach ($orders as $order) {
    fputcsv($out, [
        $order['order_id'],
        $order['created_at'],
        $order['order_status'],
        $order['payment_method'],
        $order['payment_status'] ?? 'pending',
        $order['transaction_ref'] ?? '',
        $order['coupon_code'] ?? '',
        $order['discount_amount'] ?? 0,
        $order['total_price'],
        preg_replace('/\s+/', ' ', $order['delivery_address'] ?? ''),
    ]);
}

fclose($out);
exit;
