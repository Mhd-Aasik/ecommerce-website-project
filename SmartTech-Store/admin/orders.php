<?php
$page_title = 'Order Management';
require_once __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId   = (int) ($_POST['order_id'] ?? 0);
    $newStatus = in_array($_POST['order_status'] ?? '', ['pending','processing','completed','cancelled'], true)
        ? $_POST['order_status'] : null;

    if ($newStatus && $orderId > 0) {
        // Restore stock if admin manually cancels
        $curr = db()->prepare('SELECT order_status FROM orders WHERE order_id = ?');
        $curr->execute([$orderId]);
        $currentStatus = $curr->fetchColumn();

        db()->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?')
           ->execute([$newStatus, $orderId]);

        if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
            $iStmt = db()->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $iStmt->execute([$orderId]);
            $stockStmt = db()->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
            foreach ($iStmt->fetchAll() as $li) {
                $stockStmt->execute([$li['quantity'], $li['product_id']]);
            }
        }

        flash('success', 'Order #' . $orderId . ' updated to "' . $newStatus . '".');
    }
    redirect('orders.php' . ($_GET['status'] ? '?status=' . urlencode($_GET['status']) : ''));
}

$filterStatus = $_GET['status'] ?? '';
$whereClause  = '';
$params       = [];
if ($filterStatus && in_array($filterStatus, ['pending','processing','completed','cancelled'])) {
    $whereClause = ' WHERE o.order_status = ?';
    $params[]    = $filterStatus;
}

$orders = db()->prepare(
    'SELECT o.*, u.name AS customer_name, u.email, u.phone,
            py.status AS payment_status, py.transaction_ref
     FROM orders o
     JOIN users u ON u.user_id = o.user_id
     LEFT JOIN payments py ON py.order_id = o.order_id'
    . $whereClause .
    ' ORDER BY o.created_at DESC'
);
$orders->execute($params);
$orders = $orders->fetchAll();

// Count stats
$counts = db()->query(
    'SELECT order_status, COUNT(*) AS cnt FROM orders GROUP BY order_status'
)->fetchAll(PDO::FETCH_KEY_PAIR);
$totalOrders = array_sum($counts);
?>

<!-- STATS STRIP -->
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:22px;">
    <?php
    $statCards = [
        ['label'=>'All Orders',  'key'=>'',           'icon'=>'bi-receipt-cutoff', 'color'=>'var(--blue-light)', 'bg'=>'var(--blue-glow)'],
        ['label'=>'Pending',     'key'=>'pending',     'icon'=>'bi-clock-history',  'color'=>'var(--orange)',     'bg'=>'var(--orange-soft)'],
        ['label'=>'Processing',  'key'=>'processing',  'icon'=>'bi-arrow-repeat',   'color'=>'var(--blue-light)', 'bg'=>'var(--blue-glow)'],
        ['label'=>'Completed',   'key'=>'completed',   'icon'=>'bi-check-circle-fill','color'=>'var(--green)',   'bg'=>'var(--green-soft)'],
        ['label'=>'Cancelled',   'key'=>'cancelled',   'icon'=>'bi-x-circle-fill',  'color'=>'var(--red)',       'bg'=>'rgba(239,68,68,.1)'],
    ];
    foreach ($statCards as $sc):
        $count  = $sc['key'] === '' ? $totalOrders : ($counts[$sc['key']] ?? 0);
        $active = $filterStatus === $sc['key'];
    ?>
        <a href="orders.php<?= $sc['key'] ? '?status=' . $sc['key'] : '' ?>"
           style="display:flex;align-items:center;gap:10px;padding:14px 16px;border-radius:var(--radius);text-decoration:none;
                  background:<?= $active ? $sc['bg'] : 'var(--gradient-card)' ?>;
                  border:1.5px solid <?= $active ? $sc['color'] : 'var(--navy-border)' ?>;
                  transition:var(--transition);"
           onmouseover="this.style.borderColor='<?= $sc['color'] ?>'"
           onmouseout="this.style.borderColor='<?= $active ? $sc['color'] : 'var(--navy-border)' ?>'">
            <div style="width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:<?= $sc['bg'] ?>;flex-shrink:0;">
                <i class="bi <?= $sc['icon'] ?>" style="color:<?= $sc['color'] ?>;font-size:.95rem;"></i>
            </div>
            <div>
                <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.1rem;color:var(--text-primary);"><?= (int) $count ?></div>
                <div style="font-size:.7rem;color:var(--text-muted);"><?= $sc['label'] ?></div>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<!-- PAGE TITLE + SEARCH -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
    <div>
        <span class="section-label">Fulfillment</span>
        <h2 style="font-size:1.15rem;font-weight:800;margin:0;">
            <?= $filterStatus ? ucfirst($filterStatus) . ' Orders' : 'All Orders' ?>
            <span style="font-size:.82rem;color:var(--text-muted);font-weight:400;">(<?= count($orders) ?>)</span>
        </h2>
    </div>
    <input type="search" placeholder="Search by customer…" class="form-control"
           style="width:220px;font-size:.85rem;padding:8px 14px;"
           oninput="filterOrders(this.value)">
</div>

<?php if (!$orders): ?>
    <div class="empty-state">
        <i class="bi bi-receipt-cutoff"></i>
        <p>No orders<?= $filterStatus ? ' with status "' . e($filterStatus) . '"' : '' ?>.</p>
        <?php if ($filterStatus): ?>
            <a href="orders.php" class="btn-secondary btn-sm">View All Orders</a>
        <?php endif; ?>
    </div>
<?php else: ?>

<div style="display:flex;flex-direction:column;gap:12px;" id="orderList">
<?php foreach ($orders as $order):
    // Load order items with photos
    $iStmt = db()->prepare(
        'SELECT oi.quantity, oi.price, p.name AS product_name, p.image AS fallback_img,
                (SELECT pi2.image_path FROM product_images pi2
                 WHERE pi2.product_id = p.product_id
                 ORDER BY pi2.sort_order ASC LIMIT 1) AS gallery_img
         FROM order_items oi
         JOIN products p ON p.product_id = oi.product_id
         WHERE oi.order_id = ?
         LIMIT 4'
    );
    $iStmt->execute([$order['order_id']]);
    $items = $iStmt->fetchAll();

    $borderColor = match($order['order_status']) {
        'cancelled'  => 'rgba(239,68,68,.2)',
        'completed'  => 'rgba(16,185,129,.2)',
        'processing' => 'rgba(59,130,246,.2)',
        default      => 'var(--navy-border)',
    };
?>
    <div class="order-admin-row"
         data-customer="<?= e(strtolower($order['customer_name'] . ' ' . $order['email'])) ?>"
         style="background:var(--gradient-card);border:1px solid <?= $borderColor ?>;border-radius:var(--radius);overflow:hidden;">

        <!-- ORDER MAIN ROW -->
        <div style="display:flex;align-items:center;gap:16px;padding:14px 18px;flex-wrap:wrap;">

            <!-- Order ID + Date -->
            <div style="min-width:80px;">
                <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1rem;color:var(--blue-light);">#<?= (int) $order['order_id'] ?></div>
                <div style="font-size:.7rem;color:var(--text-muted);margin-top:2px;"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                <div style="font-size:.68rem;color:var(--text-muted);"><?= date('H:i', strtotime($order['created_at'])) ?></div>
            </div>

            <!-- PRODUCT PHOTO STACK (first 3 items) -->
            <div style="display:flex;align-items:center;position:relative;height:48px;min-width:<?= min(count($items), 3) * 34 + 14 ?>px;">
                <?php foreach (array_slice($items, 0, 3) as $k => $item):
                    $imgPath = $item['gallery_img'] ?? $item['fallback_img'] ?? null;
                    $imgSrc  = ($imgPath && file_exists(__DIR__ . '/../' . $imgPath))
                               ? '../' . $imgPath
                               : '../assets/images/product-placeholder.svg';
                ?>
                    <img src="<?= e($imgSrc) ?>"
                         alt="<?= e($item['product_name']) ?>"
                         title="<?= e($item['product_name']) ?>"
                         style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:2px solid var(--navy);
                                position:absolute;left:<?= $k * 28 ?>px;z-index:<?= 3 - $k ?>;
                                box-shadow:2px 0 8px rgba(0,0,0,.4);"
                         onerror="this.src='../assets/images/product-placeholder.svg'">
                <?php endforeach; ?>
                <?php if (count($items) > 3): ?>
                    <div style="position:absolute;left:<?= 3 * 28 ?>px;z-index:0;width:44px;height:44px;border-radius:8px;
                                background:var(--navy-card);border:2px solid var(--navy);display:flex;align-items:center;justify-content:center;
                                font-size:.65rem;font-weight:700;color:var(--text-muted);">
                        +<?= count($items) - 3 ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Item names (truncated) -->
            <div style="flex:1;min-width:120px;">
                <?php foreach (array_slice($items, 0, 2) as $item): ?>
                    <div style="font-size:.78rem;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:200px;margin-bottom:2px;">
                        <span style="color:var(--text-muted);">×<?= (int) $item['quantity'] ?></span> <?= e($item['product_name']) ?>
                    </div>
                <?php endforeach; ?>
                <?php if (count($items) > 2): ?>
                    <div style="font-size:.7rem;color:var(--text-muted);font-style:italic;">+<?= count($items) - 2 ?> more item<?= (count($items) - 2) != 1 ? 's' : '' ?></div>
                <?php endif; ?>
            </div>

            <!-- Customer -->
            <div style="min-width:140px;">
                <div style="font-weight:600;font-size:.85rem;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px;"><?= e($order['customer_name']) ?></div>
                <div style="font-size:.72rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px;"><?= e($order['email']) ?></div>
            </div>

            <!-- Payment method + status -->
            <div style="min-width:90px;">
                <div style="font-size:.78rem;color:var(--text-secondary);display:flex;align-items:center;gap:4px;margin-bottom:4px;">
                    <i class="bi <?= $order['payment_method'] === 'Card' ? 'bi-credit-card-fill' : 'bi-cash-coin' ?>"
                       style="color:<?= $order['payment_method'] === 'Card' ? 'var(--cyan)' : 'var(--orange)' ?>;"></i>
                    <?= e($order['payment_method']) ?>
                </div>
                <?= status_badge($order['payment_status'] ?? 'pending') ?>
            </div>

            <!-- Order Status -->
            <div><?= status_badge($order['order_status']) ?></div>

            <!-- Total -->
            <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:.95rem;color:var(--text-primary);min-width:100px;text-align:right;">
                <?= money((float) $order['total_price']) ?>
            </div>

            <!-- UPDATE STATUS inline -->
            <form method="post" style="display:flex;gap:6px;align-items:center;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                <select class="form-select" name="order_status" style="font-size:.78rem;padding:6px 28px 6px 10px;width:auto;">
                    <?php foreach (['pending','processing','completed','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn-primary btn-sm" title="Update"><i class="bi bi-check-lg"></i></button>
            </form>

            <!-- View Details -->
            <a href="order_details.php?id=<?= (int) $order['order_id'] ?>"
               style="display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;border:1px solid var(--navy-border);background:var(--navy-2);color:var(--text-secondary);font-size:.8rem;text-decoration:none;transition:var(--transition);flex-shrink:0;"
               onmouseover="this.style.borderColor='var(--blue)';this.style.color='var(--blue-light)'"
               onmouseout="this.style.borderColor='var(--navy-border)';this.style.color='var(--text-secondary)'">
                <i class="bi bi-eye-fill"></i> View
            </a>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php endif; ?>

<style>
@media (max-width: 1100px) {
    div[style*="grid-template-columns:repeat(5,1fr)"] { grid-template-columns: repeat(3,1fr) !important; }
}
@media (max-width: 768px) {
    div[style*="grid-template-columns:repeat(5,1fr)"] { grid-template-columns: repeat(2,1fr) !important; }
}
</style>

<script>
function filterOrders(query) {
    var q = query.toLowerCase().trim();
    document.querySelectorAll('.order-admin-row').forEach(function(row) {
        var cust = row.getAttribute('data-customer') || '';
        row.style.display = (!q || cust.includes(q)) ? 'block' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
