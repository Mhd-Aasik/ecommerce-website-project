<?php
$page_title = 'Order Details';
require_once __DIR__ . '/header.php';

$id   = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT o.*, u.name AS customer_name, u.email, u.phone,
            py.status AS payment_status, py.method AS pay_method, py.transaction_ref
     FROM orders o
     JOIN users u ON u.user_id = o.user_id
     LEFT JOIN payments py ON py.order_id = o.order_id
     WHERE o.order_id = ?'
);
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newStatus = in_array($_POST['order_status'] ?? '', ['pending','processing','completed','cancelled'], true)
        ? $_POST['order_status'] : null;
    if ($newStatus) {
        db()->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?')
           ->execute([$newStatus, $id]);
        if ($newStatus === 'cancelled' && $order['order_status'] !== 'cancelled') {
            $iStmt = db()->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $iStmt->execute([$id]);
            $stockStmt = db()->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
            foreach ($iStmt->fetchAll() as $li) {
                $stockStmt->execute([$li['quantity'], $li['product_id']]);
            }
        }
        flash('success', 'Order #' . $id . ' status updated to "' . $newStatus . '".');
        redirect('order_details.php?id=' . $id);
    }
}

// Load items with photos
$itemsStmt = db()->prepare(
    'SELECT oi.order_item_id, oi.quantity, oi.price,
            p.product_id, p.name AS product_name, p.image AS fallback_img,
            (SELECT pi2.image_path FROM product_images pi2
             WHERE pi2.product_id = p.product_id
             ORDER BY pi2.sort_order ASC LIMIT 1) AS gallery_img
     FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id
     WHERE oi.order_id = ?'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$currentStatus = $order['order_status'];
$isCancelled   = $currentStatus === 'cancelled';

// Status order mapping
$statusOrderMap = ['pending' => 0, 'processing' => 1, 'completed' => 2, 'cancelled' => 99];
$currentIdx     = $statusOrderMap[$currentStatus] ?? 0;
?>

<!-- BACK + TITLE -->
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:24px;">
    <div>
        <a href="orders.php"
           style="display:inline-flex;align-items:center;gap:6px;font-size:.8rem;color:var(--text-muted);text-decoration:none;margin-bottom:8px;padding:5px 10px;background:var(--navy-2);border:1px solid var(--navy-border);border-radius:8px;transition:var(--transition);"
           onmouseover="this.style.color='var(--blue-light)';this.style.borderColor='var(--blue)'"
           onmouseout="this.style.color='var(--text-muted)';this.style.borderColor='var(--navy-border)'">
            <i class="bi bi-arrow-left"></i> All Orders
        </a>
        <h2 style="font-size:1.3rem;font-weight:800;margin:0;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            Order <span style="color:var(--blue-light);">#<?= (int) $order['order_id'] ?></span>
            <?= status_badge($currentStatus) ?>
        </h2>
        <div style="font-size:.78rem;color:var(--text-muted);margin-top:5px;">
            <i class="bi bi-calendar3"></i>
            Placed <?= date('d M Y \a\t h:i A', strtotime($order['created_at'])) ?>
        </div>
    </div>

    <!-- STATUS UPDATE -->
    <form method="post" style="display:flex;align-items:center;gap:10px;background:var(--navy-card);border:1px solid var(--navy-border);padding:12px 16px;border-radius:12px;flex-shrink:0;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <i class="bi bi-sliders" style="color:var(--text-muted);font-size:.95rem;"></i>
        <label style="font-size:.72rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.08em;white-space:nowrap;">Update Status</label>
        <select class="form-select" name="order_status" style="font-size:.85rem;padding:8px 32px 8px 12px;width:auto;">
            <?php foreach (['pending','processing','completed','cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $currentStatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-primary btn-sm"><i class="bi bi-check-lg"></i> Save</button>
    </form>
</div>

<!-- ══════════════════════════════════════════════════════════════
     ORDER TIMELINE — Fixed: uses CSS grid so it never overflows
     ══════════════════════════════════════════════════════════════ -->
<div style="margin-bottom:24px;padding:24px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:var(--radius);">
    <p style="font-size:.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.1em;font-weight:700;margin-bottom:18px;">
        <i class="bi bi-map"></i> Order Progress
    </p>

    <!-- Always 4 fixed columns — no dynamic sizing, no overflow -->
    <div class="order-timeline">

        <!-- Step 1: Pending / Order Placed -->
        <?php
        $s1reached = true; // always reached
        $s1active  = $currentStatus === 'pending';
        ?>
        <div class="tl-step <?= $s1reached ? 'reached' : '' ?> <?= $s1active ? 'active' : '' ?>">
            <div class="tl-connector-left tl-none"></div>
            <div class="tl-circle" style="--step-color:var(--orange);">
                <i class="bi bi-bag-check-fill"></i>
            </div>
            <div class="tl-connector-right" style="--step-color:var(--orange);background:<?= in_array($currentStatus, ['processing','completed']) ? 'var(--orange)' : 'var(--navy-border)' ?>;"></div>
            <div class="tl-label">
                <strong>Order Placed</strong>
                <small><?= date('d M Y', strtotime($order['created_at'])) ?></small>
            </div>
        </div>

        <!-- Step 2: Processing -->
        <?php
        $s2reached = in_array($currentStatus, ['processing','completed']);
        $s2active  = $currentStatus === 'processing';
        ?>
        <div class="tl-step <?= $s2reached ? 'reached' : '' ?> <?= $s2active ? 'active' : '' ?>">
            <div class="tl-connector-left" style="background:<?= $s2reached ? 'var(--blue-light)' : 'var(--navy-border)' ?>;"></div>
            <div class="tl-circle" style="--step-color:var(--blue-light);">
                <i class="bi bi-arrow-repeat"></i>
            </div>
            <div class="tl-connector-right" style="background:<?= $currentStatus === 'completed' ? 'var(--blue-light)' : 'var(--navy-border)' ?>;"></div>
            <div class="tl-label">
                <strong>Processing</strong>
                <small><?= $s2reached ? 'In progress' : 'Awaiting' ?></small>
            </div>
        </div>

        <!-- Step 3: Completed or Cancelled -->
        <?php
        $s3reached  = $currentStatus === 'completed' || $isCancelled;
        $s3active   = $s3reached;
        $s3color    = $isCancelled ? 'var(--red)' : 'var(--green)';
        $s3icon     = $isCancelled ? 'bi-x-circle-fill' : 'bi-check-circle-fill';
        $s3label    = $isCancelled ? 'Cancelled' : 'Completed';
        $s3sub      = $isCancelled ? 'Order cancelled' : ($currentStatus === 'completed' ? 'Delivered' : 'Awaiting');
        ?>
        <div class="tl-step <?= $s3reached ? 'reached' : '' ?> <?= $s3active ? 'active' : '' ?>">
            <div class="tl-connector-left" style="background:<?= $s3reached ? ($isCancelled ? 'var(--red)' : 'var(--green)') : 'var(--navy-border)' ?>;"></div>
            <div class="tl-circle" style="--step-color:<?= $s3color ?>;">
                <i class="bi <?= $s3icon ?>"></i>
            </div>
            <div class="tl-connector-right" style="background:<?= $s3reached && !$isCancelled ? 'var(--green)' : 'var(--navy-border)' ?>;"></div>
            <div class="tl-label">
                <strong><?= $s3label ?></strong>
                <small><?= $s3sub ?></small>
            </div>
        </div>

        <!-- Step 4: Delivered (only for non-cancelled) -->
        <?php $s4reached = $currentStatus === 'completed'; ?>
        <div class="tl-step <?= $s4reached ? 'reached' : '' ?> <?= $s4reached ? 'active' : '' ?>">
            <div class="tl-connector-left" style="background:<?= $s4reached ? 'var(--green)' : 'var(--navy-border)' ?>;"></div>
            <div class="tl-circle" style="--step-color:var(--cyan);">
                <i class="bi bi-house-check-fill"></i>
            </div>
            <div class="tl-connector-right tl-none"></div>
            <div class="tl-label">
                <strong>Delivered</strong>
                <small><?= $s4reached ? 'Order complete' : ($isCancelled ? 'N/A' : 'Pending') ?></small>
            </div>
        </div>

    </div><!-- end .order-timeline -->
</div>

<!-- ══════════════════════════════════════════════════════════════
     INFO CARDS: Customer · Payment · Summary
     ══════════════════════════════════════════════════════════════ -->
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:20px;">

    <!-- CUSTOMER -->
    <div class="panel" style="padding:20px;">
        <div class="panel-title" style="font-size:.82rem;margin-bottom:16px;">
            <i class="bi bi-person-fill" style="color:var(--blue-light);"></i> Customer
        </div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--navy-border);">
            <div style="width:40px;height:40px;background:var(--gradient-blue);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:.95rem;flex-shrink:0;">
                <?= strtoupper(substr($order['customer_name'], 0, 1)) ?>
            </div>
            <div style="min-width:0;">
                <div style="font-weight:700;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($order['customer_name']) ?></div>
                <div style="font-size:.73rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($order['email']) ?></div>
            </div>
        </div>
        <?php if ($order['phone']): ?>
        <div style="display:flex;align-items:center;gap:7px;font-size:.8rem;color:var(--text-secondary);margin-bottom:10px;">
            <i class="bi bi-telephone" style="color:var(--text-muted);flex-shrink:0;"></i> <?= e($order['phone']) ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($order['delivery_address'])): ?>
        <div style="background:var(--navy-2);border:1px solid var(--navy-border);border-radius:8px;padding:10px 12px;font-size:.78rem;color:var(--text-secondary);line-height:1.55;">
            <i class="bi bi-geo-alt-fill" style="color:var(--blue-light);margin-right:4px;"></i>
            <?= nl2br(e($order['delivery_address'])) ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- PAYMENT -->
    <div class="panel" style="padding:20px;">
        <div class="panel-title" style="font-size:.82rem;margin-bottom:16px;">
            <i class="bi bi-credit-card-fill" style="color:var(--cyan);"></i> Payment
        </div>
        <div style="display:grid;gap:11px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:.75rem;color:var(--text-muted);">Method</span>
                <span style="font-weight:600;font-size:.85rem;display:flex;align-items:center;gap:6px;">
                    <i class="bi <?= $order['payment_method'] === 'Card' ? 'bi-credit-card-2-front-fill' : 'bi-cash-coin' ?>"
                       style="color:<?= $order['payment_method'] === 'Card' ? 'var(--cyan)' : 'var(--orange)' ?>;"></i>
                    <?= e($order['payment_method']) ?>
                </span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:.75rem;color:var(--text-muted);">Pay Status</span>
                <?= status_badge($order['payment_status'] ?? 'pending') ?>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:.75rem;color:var(--text-muted);">Order Status</span>
                <?= status_badge($order['order_status']) ?>
            </div>
            <?php if ($order['transaction_ref']): ?>
            <div style="background:var(--green-soft);border:1px solid rgba(16,185,129,.25);border-radius:8px;padding:10px 12px;">
                <div style="font-size:.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px;">Transaction Ref</div>
                <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.82rem;color:var(--green);word-break:break-all;"><?= e($order['transaction_ref']) ?></div>
            </div>
            <?php else: ?>
            <div style="font-size:.75rem;color:var(--text-muted);font-style:italic;">
                <?= $order['payment_method'] === 'COD' ? 'Cash collected on delivery' : 'No transaction ref recorded' ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- SUMMARY -->
    <div class="panel" style="padding:20px;">
        <div class="panel-title" style="font-size:.82rem;margin-bottom:16px;">
            <i class="bi bi-calculator-fill" style="color:var(--orange);"></i> Order Summary
        </div>
        <div style="display:grid;gap:9px;">
            <div style="display:flex;justify-content:space-between;font-size:.85rem;color:var(--text-secondary);">
                <span>Subtotal (<?= count($items) ?> item<?= count($items) != 1 ? 's' : '' ?>)</span>
                <strong><?= money((float) $order['total_price']) ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.85rem;color:var(--text-secondary);">
                <span>Shipping</span>
                <strong style="color:var(--green);">Free</strong>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.85rem;color:var(--text-secondary);">
                <span>Tax</span>
                <strong>Rs. 0.00</strong>
            </div>
            <div style="height:1px;background:var(--navy-border);margin:4px 0;"></div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;">Total</span>
                <span style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.1rem;color:var(--blue-light);">
                    <?= money((float) $order['total_price']) ?>
                </span>
            </div>
        </div>

        <?php if ($isCancelled): ?>
        <div style="margin-top:14px;padding:10px 12px;background:rgba(239,68,68,.07);border:1px solid rgba(239,68,68,.2);border-radius:8px;font-size:.75rem;color:var(--red);display:flex;align-items:center;gap:7px;">
            <i class="bi bi-x-circle-fill"></i> Stock restored on cancellation
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════
     ORDER ITEMS WITH PRODUCT PHOTOS
     ══════════════════════════════════════════════════════════════ -->
<div class="panel" style="padding:0;overflow:hidden;">
    <div style="padding:16px 22px;border-bottom:1px solid var(--navy-border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-family:'Syne',sans-serif;font-weight:700;font-size:.95rem;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-bag-check-fill" style="color:var(--blue-light);"></i>
            Ordered Items
            <span style="font-size:.78rem;color:var(--text-muted);font-weight:400;">(<?= count($items) ?>)</span>
        </span>
        <span style="font-size:.72rem;color:var(--text-muted);display:flex;align-items:center;gap:5px;">
            <i class="bi bi-images" style="color:var(--text-muted);"></i> Photos from product gallery
        </span>
    </div>

    <div style="padding:16px 22px;display:flex;flex-direction:column;gap:12px;">
    <?php foreach ($items as $item):
        $imgPath = $item['gallery_img'] ?? $item['fallback_img'] ?? null;
        $imgSrc  = ($imgPath && file_exists(__DIR__ . '/../' . $imgPath))
                   ? '../' . $imgPath
                   : '../assets/images/product-placeholder.svg';
    ?>
        <div style="display:flex;align-items:center;gap:16px;padding:14px 16px;background:var(--navy-2);border:1px solid var(--navy-border);border-radius:11px;transition:all var(--transition);"
             onmouseover="this.style.borderColor='rgba(59,130,246,.3)';this.style.background='var(--navy-card)'"
             onmouseout="this.style.borderColor='var(--navy-border)';this.style.background='var(--navy-2)'">

            <!-- Photo -->
            <a href="../product.php?id=<?= (int) $item['product_id'] ?>" target="_blank" style="flex-shrink:0;display:block;" title="Open product">
                <img src="<?= e($imgSrc) ?>"
                     alt="<?= e($item['product_name']) ?>"
                     style="width:76px;height:64px;object-fit:cover;border-radius:10px;border:1.5px solid var(--navy-border);background:var(--navy-card);display:block;transition:transform .25s ease;"
                     onmouseover="this.style.transform='scale(1.07)'"
                     onmouseout="this.style.transform='scale(1)'"
                     onerror="this.src='../assets/images/product-placeholder.svg'">
            </a>

            <!-- Name -->
            <div style="flex:1;min-width:0;">
                <a href="../product.php?id=<?= (int) $item['product_id'] ?>" target="_blank"
                   style="font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;color:var(--text-primary);display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:4px;text-decoration:none;"
                   onmouseover="this.style.color='var(--blue-light)'"
                   onmouseout="this.style.color='var(--text-primary)'">
                    <?= e($item['product_name']) ?>
                </a>
                <div style="font-size:.75rem;color:var(--text-muted);">
                    Product #<?= (int) $item['product_id'] ?>
                </div>
            </div>

            <!-- Unit price -->
            <div style="text-align:center;flex-shrink:0;min-width:96px;">
                <div style="font-size:.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:3px;">Unit Price</div>
                <div style="font-size:.88rem;font-weight:600;color:var(--text-secondary);"><?= money((float) $item['price']) ?></div>
            </div>

            <!-- Qty -->
            <div style="text-align:center;flex-shrink:0;">
                <div style="font-size:.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:3px;">Qty</div>
                <span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;background:var(--blue-glow);border:1px solid rgba(59,130,246,.3);border-radius:9px;font-family:'Syne',sans-serif;font-weight:800;font-size:.9rem;color:var(--blue-light);">
                    <?= (int) $item['quantity'] ?>
                </span>
            </div>

            <!-- Subtotal -->
            <div style="text-align:right;flex-shrink:0;min-width:110px;">
                <div style="font-size:.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:3px;">Subtotal</div>
                <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1rem;color:var(--blue-light);">
                    <?= money((float) $item['price'] * (int) $item['quantity']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <!-- Footer total -->
    <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 22px;border-top:1px solid var(--navy-border);background:rgba(59,130,246,.02);">
        <div style="font-size:.82rem;color:var(--text-muted);">
            <i class="bi bi-bag-check"></i>
            <?= count($items) ?> item<?= count($items) != 1 ? 's' : '' ?> · Free shipping · <?= date('d M Y', strtotime($order['created_at'])) ?>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:.82rem;color:var(--text-muted);">Order Total</span>
            <strong style="font-family:'Syne',sans-serif;font-size:1.3rem;color:var(--blue-light);">
                <?= money((float) $order['total_price']) ?>
            </strong>
        </div>
    </div>
</div>

<!-- TIMELINE CSS — self-contained, fixed 4-column grid, never overflows -->
<style>
.order-timeline {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0;
    position: relative;
    width: 100%;
}

.tl-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
}

/* Horizontal connector lines sit at top, behind the circle */
.tl-connector-left,
.tl-connector-right {
    position: absolute;
    top: 19px; /* half of circle height (38px / 2) */
    height: 2px;
    width: 50%;
    z-index: 0;
    transition: background .35s ease;
}

.tl-connector-left  { left: 0; }
.tl-connector-right { right: 0; left: 50%; }
.tl-none            { background: transparent !important; }

/* The step circle */
.tl-circle {
    position: relative;
    z-index: 1;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .95rem;
    background: var(--navy-2);
    border: 2px solid var(--navy-border);
    color: var(--text-muted);
    transition: all .35s ease;
    margin-bottom: 10px;
}

.tl-step.reached .tl-circle {
    background: var(--step-color, var(--blue));
    border-color: var(--step-color, var(--blue));
    color: white;
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--step-color, var(--blue)) 20%, transparent);
}

.tl-step.active .tl-circle {
    animation: tl-pulse 2s ease-in-out infinite;
}

@keyframes tl-pulse {
    0%, 100% { box-shadow: 0 0 0 4px color-mix(in srgb, var(--step-color, var(--blue)) 20%, transparent); }
    50%       { box-shadow: 0 0 0 8px color-mix(in srgb, var(--step-color, var(--blue)) 10%, transparent); }
}

/* Step label */
.tl-label {
    text-align: center;
    padding: 0 4px;
}

.tl-label strong {
    display: block;
    font-family: 'Syne', sans-serif;
    font-size: .78rem;
    font-weight: 700;
    color: var(--text-muted);
    margin-bottom: 2px;
    transition: color .3s;
}

.tl-label small {
    font-size: .68rem;
    color: var(--text-muted);
    opacity: .7;
}

.tl-step.reached .tl-label strong { color: var(--text-primary); }
.tl-step.active  .tl-label strong { color: var(--text-primary); }

/* Responsive */
@media (max-width: 900px) {
    div[style*="grid-template-columns:1fr 1fr 1fr"] { grid-template-columns: 1fr !important; }
}

@media (max-width: 640px) {
    .order-timeline { grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .tl-connector-left, .tl-connector-right { display: none; }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
