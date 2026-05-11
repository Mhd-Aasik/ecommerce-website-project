<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/header.php';

$totalUsers    = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalProducts = (int) db()->query('SELECT COUNT(*) FROM products WHERE status="active"')->fetchColumn();
$totalOrders   = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue  = (float) db()->query('SELECT COALESCE(SUM(total_price),0) FROM orders WHERE order_status IN ("processing","completed")')->fetchColumn();

$recentOrders = db()->query(
    'SELECT o.*, u.name AS customer_name, u.email, p.status AS payment_status
     FROM orders o
     JOIN users u ON u.user_id = o.user_id
     LEFT JOIN payments p ON p.order_id = o.order_id
     ORDER BY o.created_at DESC LIMIT 8'
)->fetchAll();

$pendingOrders    = (int) db()->query('SELECT COUNT(*) FROM orders WHERE order_status = "pending"')->fetchColumn();
$lowStockProducts = db()->query('SELECT name, stock FROM products WHERE stock <= 5 AND status="active" ORDER BY stock ASC LIMIT 6')->fetchAll();
$topProducts      = db()->query(
    'SELECT p.name, SUM(oi.quantity) AS sold
     FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id
     GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5'
)->fetchAll();
?>

<!-- METRIC CARDS -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
    <div class="metric-card blue fade-up">
        <div class="metric-icon blue"><i class="bi bi-people-fill"></i></div>
        <div class="metric-value"><?= $totalUsers ?></div>
        <div class="metric-label">Total Users</div>
    </div>
    <div class="metric-card cyan fade-up stagger-1">
        <div class="metric-icon cyan"><i class="bi bi-box-seam-fill"></i></div>
        <div class="metric-value"><?= $totalProducts ?></div>
        <div class="metric-label">Active Products</div>
    </div>
    <div class="metric-card orange fade-up stagger-2">
        <div class="metric-icon orange"><i class="bi bi-receipt-cutoff"></i></div>
        <div class="metric-value"><?= $totalOrders ?></div>
        <div class="metric-label">Total Orders</div>
    </div>
    <div class="metric-card green fade-up stagger-3">
        <div class="metric-icon green"><i class="bi bi-cash-stack"></i></div>
        <div class="metric-value" style="font-size:1.4rem;"><?= money($totalRevenue) ?></div>
        <div class="metric-label">Revenue (Paid)</div>
    </div>
</div>

<!-- ALERT: Pending Orders -->
<?php if ($pendingOrders > 0): ?>
<div class="alert alert-info fade-up" style="margin-bottom:20px;">
    <i class="bi bi-clock-fill"></i>
    <strong><?= $pendingOrders ?> pending order<?= $pendingOrders != 1 ? 's' : '' ?></strong> awaiting review.
    <a href="orders.php" style="color:var(--blue-light);margin-left:8px;">View Orders →</a>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

    <!-- RECENT ORDERS -->
    <div class="panel fade-up" style="padding:0;overflow:hidden;">
        <div style="padding:18px 20px;border-bottom:1px solid var(--navy-border);display:flex;justify-content:space-between;align-items:center;">
            <span style="font-family:'Syne',sans-serif;font-weight:700;font-size:.95rem;">
                <i class="bi bi-receipt-cutoff" style="color:var(--blue-light);"></i> Recent Orders
            </span>
            <a href="orders.php" style="font-size:.8rem;color:var(--blue-light);">View all →</a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentOrders as $order): ?>
                <tr>
                    <td><strong style="color:var(--blue-light);font-family:'Syne',sans-serif;">#<?= (int) $order['order_id'] ?></strong></td>
                    <td>
                        <div style="font-weight:600;color:var(--text-primary);font-size:.875rem;"><?= e($order['customer_name']) ?></div>
                        <div style="font-size:.75rem;color:var(--text-muted);"><?= e($order['email']) ?></div>
                    </td>
                    <td><strong style="color:var(--text-primary);"><?= money((float) $order['total_price']) ?></strong></td>
                    <td><?= e($order['payment_method']) ?></td>
                    <td><?= status_badge($order['order_status']) ?></td>
                    <td style="color:var(--text-muted);font-size:.78rem;"><?= date('d M, H:i', strtotime($order['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- SIDEBAR WIDGETS -->
    <div style="display:grid;gap:16px;">

        <!-- LOW STOCK ALERT -->
        <?php if ($lowStockProducts): ?>
        <div class="panel" style="padding:0;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid var(--navy-border);">
                <span style="font-family:'Syne',sans-serif;font-weight:700;font-size:.85rem;color:var(--orange);">
                    <i class="bi bi-exclamation-triangle-fill"></i> Low Stock Alert
                </span>
            </div>
            <?php foreach ($lowStockProducts as $p): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 16px;border-bottom:1px solid rgba(30,40,69,.4);">
                    <span style="font-size:.82rem;color:var(--text-secondary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:180px;"><?= e($p['name']) ?></span>
                    <span style="background:var(--orange-soft);color:var(--orange);border:1px solid rgba(249,115,22,.3);border-radius:20px;padding:2px 8px;font-size:.7rem;font-weight:700;flex-shrink:0;"><?= (int) $p['stock'] ?> left</span>
                </div>
            <?php endforeach; ?>
            <div style="padding:10px 16px;">
                <a href="products.php" style="font-size:.8rem;color:var(--blue-light);">Manage Products →</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- TOP PRODUCTS -->
        <?php if ($topProducts): ?>
        <div class="panel" style="padding:0;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid var(--navy-border);">
                <span style="font-family:'Syne',sans-serif;font-weight:700;font-size:.85rem;">
                    <i class="bi bi-trophy-fill" style="color:var(--cyan);"></i> Top Selling
                </span>
            </div>
            <?php foreach ($topProducts as $i => $p): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:10px 16px;border-bottom:1px solid rgba(30,40,69,.4);">
                    <span style="font-size:.75rem;font-weight:800;color:var(--text-muted);width:16px;flex-shrink:0;"><?= $i + 1 ?>.</span>
                    <span style="font-size:.82rem;color:var(--text-secondary);flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($p['name']) ?></span>
                    <span style="background:var(--blue-glow);color:var(--blue-light);border-radius:20px;padding:2px 8px;font-size:.7rem;font-weight:700;flex-shrink:0;"><?= (int) $p['sold'] ?> sold</span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- QUICK ACTIONS -->
        <div class="panel">
            <p style="font-family:'Syne',sans-serif;font-weight:700;font-size:.85rem;margin-bottom:12px;">Quick Actions</p>
            <div style="display:grid;gap:8px;">
                <a href="products.php" class="btn-primary btn-sm" style="justify-content:center;">
                    <i class="bi bi-plus-lg"></i> Add Product
                </a>
                <a href="orders.php" class="btn-secondary btn-sm" style="justify-content:center;">
                    <i class="bi bi-receipt"></i> Manage Orders
                </a>
                <a href="coupons.php" class="btn-secondary btn-sm" style="justify-content:center;">
                    <i class="bi bi-ticket-perforated-fill"></i> Manage Coupons
                </a>
                <a href="users.php" class="btn-secondary btn-sm" style="justify-content:center;">
                    <i class="bi bi-people"></i> View Users
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(4,1fr)"] { grid-template-columns: repeat(2,1fr) !important; }
    div[style*="grid-template-columns:1fr 320px"]     { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
