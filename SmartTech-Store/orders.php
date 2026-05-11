<?php
$page_title = 'My Orders';
require_once __DIR__ . '/includes/functions.php';
require_login();
ensure_coupon_schema();
ensure_order_features_schema();

$user = current_user();
$userId = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);

    if ($action === 'cancel' && $orderId > 0) {
        $stmt = db()->prepare('SELECT order_id, order_status FROM orders WHERE order_id = ? AND user_id = ?');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();

        if (!$order) {
            flash('error', 'Order not found.');
        } elseif (!in_array($order['order_status'], ['pending', 'processing'], true)) {
            flash('error', 'Only pending or processing orders can be cancelled.');
        } else {
            $itemsStmt = db()->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $itemsStmt->execute([$orderId]);
            $lineItems = $itemsStmt->fetchAll();

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE orders SET order_status = "cancelled" WHERE order_id = ? AND user_id = ?')
                    ->execute([$orderId, $userId]);
                $stockUp = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
                foreach ($lineItems as $item) {
                    $stockUp->execute([$item['quantity'], $item['product_id']]);
                }
                $pdo->commit();
                flash('success', 'Order cancelled and stock restored.');
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash('error', 'Could not cancel order.');
            }
        }
        redirect('orders.php');
    }

    if ($action === 'buy_again' && $orderId > 0) {
        $itemsStmt = db()->prepare(
            'SELECT oi.product_id, oi.quantity, p.stock, p.status
             FROM order_items oi
             JOIN products p ON p.product_id = oi.product_id
             JOIN orders o ON o.order_id = oi.order_id
             WHERE oi.order_id = ? AND o.user_id = ?'
        );
        $itemsStmt->execute([$orderId, $userId]);
        $items = $itemsStmt->fetchAll();

        if (!$items) {
            flash('error', 'Order items not found.');
        } else {
            $add = db()->prepare(
                'INSERT INTO cart_items (user_id, product_id, quantity)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ?)'
            );
            foreach ($items as $item) {
                if ($item['status'] === 'active' && (int) $item['stock'] > 0) {
                    $qty = min((int) $item['quantity'], (int) $item['stock']);
                    $add->execute([$userId, $item['product_id'], $qty, (int) $item['stock']]);
                }
            }
            flash('success', 'Available items were added to your cart.');
            redirect('cart.php');
        }
        redirect('orders.php');
    }

    if ($action === 'return_request' && $orderId > 0) {
        $reason = trim($_POST['reason'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $stmt = db()->prepare('SELECT order_id, order_status FROM orders WHERE order_id = ? AND user_id = ?');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();

        if (!$order || $order['order_status'] !== 'completed') {
            flash('error', 'Returns can only be requested for delivered orders.');
            redirect('orders.php');
        }

        $existing = db()->prepare('SELECT 1 FROM return_requests WHERE order_id = ? AND user_id = ?');
        $existing->execute([$orderId, $userId]);
        if ($existing->fetchColumn()) {
            flash('error', 'A return request already exists for this order.');
            redirect('orders.php');
        }

        if ($reason === '') {
            flash('error', 'Please select a return reason.');
            redirect('orders.php');
        }

        try {
            $proof = isset($_FILES['proof_image']) ? save_return_proof_upload($_FILES['proof_image']) : null;
            db()->prepare(
                'INSERT INTO return_requests (order_id, user_id, reason, message, proof_image)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$orderId, $userId, $reason, $message, $proof]);
            flash('success', 'Return request submitted.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('orders.php');
    }
}

$statusFilter = $_GET['status'] ?? '';
$paymentFilter = $_GET['payment'] ?? '';
$q = trim($_GET['q'] ?? '');

$where = ['o.user_id = ?'];
$params = [$userId];

if (in_array($statusFilter, ['pending', 'processing', 'completed', 'cancelled'], true)) {
    $where[] = 'o.order_status = ?';
    $params[] = $statusFilter;
}
if (in_array($paymentFilter, ['COD', 'Card'], true)) {
    $where[] = 'o.payment_method = ?';
    $params[] = $paymentFilter;
}
if ($q !== '') {
    $where[] = '(o.order_id = ? OR EXISTS (
        SELECT 1 FROM order_items oi2
        JOIN products p2 ON p2.product_id = oi2.product_id
        WHERE oi2.order_id = o.order_id AND p2.name LIKE ?
    ))';
    $params[] = ctype_digit($q) ? (int) $q : 0;
    $params[] = '%' . $q . '%';
}

$sql = 'SELECT o.*,
               py.status AS payment_status,
               py.transaction_ref,
               rr.status AS return_status,
               rr.reason AS return_reason,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id) AS item_count
        FROM orders o
        LEFT JOIN payments py ON py.order_id = o.order_id
        LEFT JOIN return_requests rr ON rr.order_id = o.order_id AND rr.user_id = o.user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY o.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

function order_progress_percent(string $status): int
{
    return match ($status) {
        'pending' => 15,
        'processing' => 45,
        'completed' => 100,
        'cancelled' => 100,
        default => 0,
    };
}

function estimated_delivery_text(array $order): string
{
    if (!empty($order['estimated_delivery_from']) && !empty($order['estimated_delivery_to'])) {
        return date('M d', strtotime($order['estimated_delivery_from'])) . ' - ' . date('M d, Y', strtotime($order['estimated_delivery_to']));
    }

    $from = strtotime($order['created_at'] . ' +2 weekdays');
    $to = strtotime($order['created_at'] . ' +5 weekdays');
    return date('M d', $from) . ' - ' . date('M d, Y', $to);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section-pad">
    <div class="d-flex justify-between align-center mb-4 fade-up" style="flex-wrap:wrap;gap:12px;">
        <div>
            <span class="section-label">Account</span>
            <h1 style="font-size:1.8rem;font-weight:800;margin:0;">
                My Orders
                <span style="font-size:.9rem;background:var(--blue-glow);color:var(--blue-light);border:1px solid rgba(59,130,246,.3);border-radius:20px;padding:3px 12px;margin-left:8px;font-family:'DM Sans',sans-serif;font-weight:600;">
                    <?= count($orders) ?> shown
                </span>
            </h1>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="order_export.php" class="btn-secondary"><i class="bi bi-download"></i> Export CSV</a>
            <a href="products.php" class="btn-primary"><i class="bi bi-bag2"></i> Continue Shopping</a>
        </div>
    </div>

    <form method="get" class="panel fade-up" style="display:grid;grid-template-columns:1fr 180px 180px auto;gap:12px;align-items:end;margin-bottom:22px;">
        <div>
            <label class="form-label">Search Orders</label>
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Order ID or product name">
        </div>
        <div>
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['pending', 'processing', 'completed', 'cancelled'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Payment</label>
            <select class="form-select" name="payment">
                <option value="">All Payments</option>
                <option value="Card" <?= $paymentFilter === 'Card' ? 'selected' : '' ?>>Card</option>
                <option value="COD" <?= $paymentFilter === 'COD' ? 'selected' : '' ?>>COD</option>
            </select>
        </div>
        <button class="btn-secondary" style="height:44px;"><i class="bi bi-search"></i> Filter</button>
    </form>

    <?php if (!$orders): ?>
        <div class="empty-state fade-up">
            <i class="bi bi-receipt-cutoff"></i>
            <p>No orders match your filters.</p>
            <a href="orders.php" class="btn-primary">Clear Filters</a>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:20px;">
        <?php foreach ($orders as $order): ?>
            <?php
            $canCancel = in_array($order['order_status'], ['pending', 'processing'], true);
            $canReturn = $order['order_status'] === 'completed' && empty($order['return_status']);
            $progress = order_progress_percent($order['order_status']);
            $isCancelled = $order['order_status'] === 'cancelled';
            $itemsStmt = db()->prepare(
                'SELECT oi.quantity, oi.price, p.name, p.image, p.product_id,
                        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC LIMIT 1) AS gallery_img
                 FROM order_items oi
                 JOIN products p ON p.product_id = oi.product_id
                 WHERE oi.order_id = ?'
            );
            $itemsStmt->execute([$order['order_id']]);
            $items = $itemsStmt->fetchAll();
            $itemNames = implode(' ', array_column($items, 'name'));
            ?>

            <div class="fade-up order-card" data-order-search="<?= e(strtolower('#' . $order['order_id'] . ' ' . $itemNames)) ?>" style="background:var(--gradient-card);border:1px solid var(--navy-border);border-radius:var(--radius);overflow:hidden;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;padding:18px 24px;border-bottom:1px solid var(--navy-border);background:rgba(255,255,255,.015);">
                    <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:3px;">Order</div>
                            <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.05rem;color:var(--blue-light);">#<?= (int) $order['order_id'] ?></div>
                        </div>
                        <div>
                            <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:3px;">Placed</div>
                            <div style="font-size:.85rem;font-weight:600;"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                            <div style="font-size:.72rem;color:var(--text-muted);"><?= date('h:i A', strtotime($order['created_at'])) ?></div>
                        </div>
                        <div>
                            <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:5px;">Status</div>
                            <?= status_badge($order['order_status']) ?>
                        </div>
                        <div>
                            <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:5px;">Payment</div>
                            <span style="display:inline-flex;align-items:center;gap:6px;font-size:.82rem;">
                                <i class="bi <?= $order['payment_method'] === 'Card' ? 'bi-credit-card-2-front-fill' : 'bi-cash-coin' ?>"></i>
                                <?= e($order['payment_method']) ?>
                                <?= status_badge($order['payment_status'] ?? 'pending') ?>
                            </span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:3px;">Total</div>
                        <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.15rem;color:var(--text-primary);"><?= money((float) $order['total_price']) ?></div>
                        <?php if (!empty($order['coupon_code']) && (float) $order['discount_amount'] > 0): ?>
                            <div style="font-size:.72rem;color:var(--green);">Saved <?= money((float) $order['discount_amount']) ?> with <?= e($order['coupon_code']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="padding:18px 24px;border-bottom:1px solid var(--navy-border);">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px;">
                        <div style="font-size:.8rem;color:var(--text-muted);">Tracking: Pending -> Confirmed -> Processing -> Shipped -> Delivered</div>
                        <div style="font-size:.78rem;color:var(--text-muted);">ETA <?= e(estimated_delivery_text($order)) ?></div>
                    </div>
                    <div style="height:8px;background:var(--navy-2);border-radius:999px;overflow:hidden;border:1px solid var(--navy-border);">
                        <div style="width:<?= $progress ?>%;height:100%;background:<?= $isCancelled ? 'var(--red)' : 'var(--gradient-blue)' ?>;"></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.68rem;color:var(--text-muted);margin-top:7px;">
                        <span>Pending</span><span>Confirmed</span><span>Processing</span><span>Shipped</span><span>Delivered</span>
                    </div>
                </div>

                <details>
                    <summary style="cursor:pointer;padding:14px 24px;list-style:none;display:flex;justify-content:space-between;align-items:center;color:var(--blue-light);font-weight:700;">
                        <span><i class="bi bi-box-seam"></i> View Order Details</span>
                        <span style="font-size:.78rem;color:var(--text-muted);"><?= (int) $order['item_count'] ?> item<?= (int) $order['item_count'] !== 1 ? 's' : '' ?></span>
                    </summary>

                    <div style="padding:0 24px 20px;">
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ($items as $item): ?>
                                <?php
                                $imgSrc = $item['gallery_img'] ?? $item['image'] ?? null;
                                $imgSrc = ($imgSrc && file_exists(__DIR__ . '/' . $imgSrc)) ? $imgSrc : 'assets/images/product-placeholder.svg';
                                ?>
                                <div style="display:flex;align-items:center;gap:14px;padding:13px 16px;background:var(--navy-2);border:1px solid var(--navy-border);border-radius:10px;">
                                    <a href="product.php?id=<?= (int) $item['product_id'] ?>">
                                        <img src="<?= e($imgSrc) ?>" alt="<?= e($item['name']) ?>" style="width:70px;height:58px;object-fit:cover;border-radius:9px;border:1px solid var(--navy-border);background:var(--navy-card);">
                                    </a>
                                    <div style="flex:1;min-width:0;">
                                        <a href="product.php?id=<?= (int) $item['product_id'] ?>" style="font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;color:var(--text-primary);display:block;text-decoration:none;"><?= e($item['name']) ?></a>
                                        <div style="font-size:.78rem;color:var(--text-muted);">Qty <?= (int) $item['quantity'] ?> x <?= money((float) $item['price']) ?></div>
                                    </div>
                                    <div style="text-align:right;">
                                        <strong style="color:var(--blue-light);"><?= money((float) $item['price'] * (int) $item['quantity']) ?></strong>
                                        <?php if ($order['order_status'] === 'completed'): ?>
                                            <a href="product.php?id=<?= (int) $item['product_id'] ?>#reviews" class="btn-secondary btn-sm" style="margin-top:6px;padding:5px 9px;font-size:.72rem;">
                                                <i class="bi bi-star"></i> Review
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px;">
                            <div style="padding:14px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:10px;">
                                <strong style="display:block;margin-bottom:8px;color:var(--text-primary);"><i class="bi bi-geo-alt-fill"></i> Delivery Address</strong>
                                <div style="font-size:.84rem;color:var(--text-secondary);line-height:1.6;"><?= nl2br(e($order['delivery_address'] ?? 'Not provided')) ?></div>
                            </div>
                            <div style="padding:14px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:10px;">
                                <strong style="display:block;margin-bottom:8px;color:var(--text-primary);"><i class="bi bi-truck"></i> Shipping</strong>
                                <div style="font-size:.84rem;color:var(--text-secondary);line-height:1.7;">
                                    Courier: <?= e($order['courier_name'] ?: 'SmartTech Delivery') ?><br>
                                    Tracking: <?= e($order['tracking_number'] ?: 'ST-' . str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT)) ?><br>
                                    Transaction: <?= e($order['transaction_ref'] ?: 'COD / pending') ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($order['return_status']): ?>
                            <div class="alert alert-info" style="margin-top:14px;">
                                <i class="bi bi-arrow-return-left"></i>
                                Return status: <strong><?= e($order['return_status']) ?></strong>
                                <?php if ($order['return_reason']): ?> for <?= e($order['return_reason']) ?><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:16px 24px;border-top:1px solid var(--navy-border);">
                    <div style="font-size:.78rem;color:var(--text-muted);">
                        Timeline: <?= date('h:i A', strtotime($order['created_at'])) ?> order placed.
                        <?= ($order['payment_status'] ?? '') === 'paid' ? 'Payment confirmed.' : 'Payment pending.' ?>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="invoice.php?id=<?= (int) $order['order_id'] ?>" class="btn-secondary btn-sm" target="_blank"><i class="bi bi-file-earmark-text"></i> Invoice</a>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="buy_again">
                            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                            <button class="btn-secondary btn-sm"><i class="bi bi-arrow-repeat"></i> Buy Again</button>
                        </form>
                        <?php if ($canCancel): ?>
                            <form method="post" onsubmit="return confirm('Cancel this order?')">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                                <button class="btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Cancel</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($canReturn): ?>
                            <details style="position:relative;">
                                <summary class="btn-secondary btn-sm" style="cursor:pointer;list-style:none;"><i class="bi bi-arrow-return-left"></i> Return</summary>
                                <form method="post" enctype="multipart/form-data" style="position:absolute;right:0;top:42px;z-index:20;width:320px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:10px;padding:14px;display:grid;gap:10px;box-shadow:0 20px 60px rgba(0,0,0,.45);">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="return_request">
                                    <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                                    <select class="form-select" name="reason" required>
                                        <option value="">Select reason</option>
                                        <option>Damaged item</option>
                                        <option>Wrong product</option>
                                        <option>Not as described</option>
                                        <option>Changed my mind</option>
                                    </select>
                                    <textarea class="form-control" name="message" rows="3" placeholder="Return details"></textarea>
                                    <input class="form-control" type="file" name="proof_image" accept="image/jpeg,image/png,image/webp">
                                    <button class="btn-primary btn-sm" style="justify-content:center;">Submit Return</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
    form[style*="grid-template-columns:1fr 180px 180px auto"],
    div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
