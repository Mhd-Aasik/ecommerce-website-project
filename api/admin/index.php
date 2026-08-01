<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/header.php';

// QUERIES (all column names verified against database.sql)
$totalUsers    = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalProducts = (int) db()->query('SELECT COUNT(*) FROM products WHERE status="active"')->fetchColumn();
$totalOrders   = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue  = (float) db()->query('SELECT COALESCE(SUM(total_price),0) FROM orders WHERE order_status IN ("processing","completed")')->fetchColumn();
$pendingOrders = (int) db()->query('SELECT COUNT(*) FROM orders WHERE order_status="pending"')->fetchColumn();
$todayRevenue  = (float) db()->query('SELECT COALESCE(SUM(total_price),0) FROM orders WHERE order_status IN ("processing","completed") AND DATE(created_at)=CURDATE()')->fetchColumn();
$todayOrders   = (int) db()->query('SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()')->fetchColumn();
$inactiveProds = (int) db()->query('SELECT COUNT(*) FROM products WHERE status="inactive"')->fetchColumn();
$totalUsers_new= (int) db()->query('SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()')->fetchColumn();

$recentOrders = db()->query(
    'SELECT o.order_id, o.total_price, o.order_status, o.payment_method, o.created_at,
            u.name AS customer_name, u.email
     FROM orders o
     JOIN users u ON u.user_id = o.user_id
     ORDER BY o.created_at DESC LIMIT 8'
)->fetchAll();

$lowStock = db()->query(
    'SELECT name, stock FROM products WHERE stock > 0 AND stock <= 5 AND status="active" ORDER BY stock ASC LIMIT 6'
)->fetchAll();

$outOfStock = db()->query(
    'SELECT product_id, name FROM products WHERE stock = 0 AND status="active" ORDER BY product_id DESC LIMIT 5'
)->fetchAll();

$pendingQs = db()->query(
    'SELECT q.qna_id, q.product_id, q.body, q.created_at,
            p.name AS product_name, u.name AS asker
     FROM product_qna q
     JOIN products p ON p.product_id = q.product_id
     JOIN users u ON u.user_id = q.user_id
     LEFT JOIN product_qna a ON a.parent_id = q.qna_id
     WHERE q.parent_id IS NULL AND a.qna_id IS NULL
     ORDER BY q.created_at DESC LIMIT 6'
)->fetchAll();

// FIX: correct column is "price" not "unit_price"
$topProducts = [];
try {
    $topProducts = db()->query(
        'SELECT p.name, SUM(oi.quantity) AS sold, SUM(oi.quantity * oi.price) AS revenue
         FROM order_items oi
         JOIN products p ON p.product_id = oi.product_id
         GROUP BY oi.product_id ORDER BY sold DESC LIMIT 6'
    )->fetchAll();
} catch (Throwable $e) { $topProducts = []; }
$maxSold = $topProducts ? max(array_column($topProducts, 'sold')) : 1;

// 7-day chart
$weekRevenue = db()->query(
    'SELECT DATE(created_at) AS day, COALESCE(SUM(total_price),0) AS rev
     FROM orders WHERE order_status IN ("processing","completed")
     AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at) ORDER BY day ASC'
)->fetchAll(PDO::FETCH_KEY_PAIR);
$days7 = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $days7[$d] = (float)($weekRevenue[$d] ?? 0);
}
$maxRev = max(array_values($days7)) ?: 1;

// Order status breakdown
$statusRows = db()->query('SELECT order_status, COUNT(*) AS cnt FROM orders GROUP BY order_status')->fetchAll();
$statusMap  = [];
foreach ($statusRows as $r) $statusMap[$r['order_status']] = (int)$r['cnt'];

function obadge(string $s): string {
    $cls = ['pending'=>'badge-warning','processing'=>'badge-info','completed'=>'badge-success','cancelled'=>'badge-danger'][$s] ?? 'badge-secondary';
    return '<span class="badge '.$cls.'">'.ucfirst(htmlspecialchars($s,ENT_QUOTES)).'</span>';
}
?>
<!--- inline dash styles --->
<style>
.dg4{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:16px}
.dg3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
.dgm{display:grid;grid-template-columns:1fr 295px;gap:18px;align-items:start}
.dcol{display:grid;gap:16px}
@media(max-width:1100px){.dg4{grid-template-columns:repeat(2,1fr)}.dgm{grid-template-columns:1fr}}
@media(max-width:600px){.dg4{grid-template-columns:1fr 1fr}.dg3{grid-template-columns:1fr}}

/* bar chart */
.bwrap{display:flex;align-items:flex-end;gap:5px;height:78px;padding:2px 4px}
.bcol{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;cursor:default}
.bamt{font-size:.52rem;color:rgba(255,255,255,.25);font-family:'Outfit',sans-serif;white-space:nowrap;min-height:14px;display:flex;align-items:flex-end}
.bbar{width:100%;border-radius:5px 5px 2px 2px;min-height:4px;transition:height .9s cubic-bezier(.4,0,.2,1)}
.bday{font-size:.58rem;color:rgba(255,255,255,.22);font-family:'Outfit',sans-serif}
[data-theme="light"] .bamt{color:rgba(0,0,0,.28)}
[data-theme="light"] .bday{color:rgba(0,0,0,.25)}

/* today cards */
.tstrip{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px}
.tcard{border-radius:12px;padding:14px 16px;display:flex;align-items:center;gap:12px;border:1px solid}
.tico{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
.tval{font-family:'Outfit',sans-serif;font-weight:900;font-size:1.05rem;line-height:1;margin-bottom:3px}
.tlbl{font-size:.68rem;opacity:.55}
@media(max-width:700px){.tstrip{grid-template-columns:1fr}}

/* status strip */
.sstrip{display:flex;gap:10px;flex-wrap:wrap;padding:14px 16px}
.schip{flex:1;min-width:58px;display:flex;flex-direction:column;align-items:center;gap:3px}
.sval{font-family:'Outfit',sans-serif;font-weight:900;font-size:1.15rem;line-height:1}
.slbl{font-size:.6rem;color:rgba(255,255,255,.3);text-transform:uppercase;letter-spacing:.05em;text-align:center}
[data-theme="light"] .slbl{color:rgba(0,0,0,.38)}
.sbar{width:100%;height:4px;background:rgba(255,255,255,.06);border-radius:2px;overflow:hidden}
[data-theme="light"] .sbar{background:rgba(0,0,0,.07)}
.sbfill{height:100%;border-radius:2px;transition:width 1s ease}
</style>

<!-- KPI CARDS -->
<div class="dg4">
    <div class="metric-card blue">
        <div class="metric-card-header">
            <div class="metric-icon blue"><i class="bi bi-people-fill"></i></div>
            <span class="metric-trend info"><?= $totalUsers_new ?> today</span>
        </div>
        <div class="metric-value"><?= number_format($totalUsers) ?></div>
        <div class="metric-label">Total Users</div>
    </div>
    <div class="metric-card cyan">
        <div class="metric-card-header">
            <div class="metric-icon cyan"><i class="bi bi-box-seam-fill"></i></div>
            <span class="metric-trend info"><?= $inactiveProds ?> draft</span>
        </div>
        <div class="metric-value"><?= number_format($totalProducts) ?></div>
        <div class="metric-label">Active Products</div>
    </div>
    <div class="metric-card orange">
        <div class="metric-card-header">
            <div class="metric-icon orange"><i class="bi bi-receipt-cutoff"></i></div>
            <span class="metric-trend warn"><?= $pendingOrders ?> pending</span>
        </div>
        <div class="metric-value"><?= number_format($totalOrders) ?></div>
        <div class="metric-label">Total Orders</div>
    </div>
    <div class="metric-card green">
        <div class="metric-card-header">
            <div class="metric-icon green"><i class="bi bi-cash-stack"></i></div>
            <span class="metric-trend up">+<?= money($todayRevenue) ?> today</span>
        </div>
        <div class="metric-value" style="font-size:1.35rem"><?= money($totalRevenue) ?></div>
        <div class="metric-label">Total Revenue (Paid)</div>
    </div>
</div>

<!-- TODAY STRIP -->
<div class="tstrip">
    <div class="tcard" style="background:rgba(16,185,129,.06);border-color:rgba(16,185,129,.18)">
        <div class="tico" style="background:rgba(16,185,129,.12);color:#34d399"><i class="bi bi-sun-fill"></i></div>
        <div><div class="tval" style="color:#34d399"><?= money($todayRevenue) ?></div><div class="tlbl" style="color:#34d399">Today's Revenue</div></div>
    </div>
    <div class="tcard" style="background:rgba(59,130,246,.06);border-color:rgba(59,130,246,.18)">
        <div class="tico" style="background:rgba(59,130,246,.12);color:#60a5fa"><i class="bi bi-bag-check-fill"></i></div>
        <div><div class="tval" style="color:#60a5fa"><?= $todayOrders ?></div><div class="tlbl" style="color:#60a5fa">Today's Orders</div></div>
    </div>
    <div class="tcard" style="background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.18)">
        <div class="tico" style="background:rgba(239,68,68,.12);color:#f87171"><i class="bi bi-clock-history"></i></div>
        <div><div class="tval" style="color:#f87171"><?= $pendingOrders ?></div><div class="tlbl" style="color:#f87171">Awaiting Processing</div></div>
    </div>
</div>

<!-- MAIN GRID -->
<div class="dgm">
<div class="dcol">

<!-- 7-DAY CHART -->
<div class="panel" style="padding:0;overflow:hidden">
    <div class="panel-hd">
        <span class="panel-hd-title"><i class="bi bi-bar-chart-fill" style="color:#60a5fa"></i> Revenue — Last 7 Days</span>
        <span style="font-size:.68rem;color:rgba(255,255,255,.22)">Green = today</span>
    </div>
    <div style="padding:14px 18px 12px">
        <div class="bwrap">
        <?php foreach ($days7 as $day => $rev):
            $pct = $maxRev > 0 ? ($rev / $maxRev) : 0;
            $isT = ($day === date('Y-m-d'));
            $h   = max(4, (int)($pct * 68));
            $clr = $isT ? 'linear-gradient(180deg,#34d399,#059669)' : 'linear-gradient(180deg,#3b82f6,#1d4ed8)';
            $op  = $pct > 0 ? 1 : 0.15;
        ?>
        <div class="bcol" title="<?= date('D M j',strtotime($day)).': '.money($rev) ?>">
            <div class="bamt"><?= $rev>0 ? 'Rs.'.number_format($rev,0) : '' ?></div>
            <div class="bbar" style="height:<?=$h?>px;background:<?=$clr?>;opacity:<?=$op?>;<?=$isT?'box-shadow:0 0 8px rgba(52,211,153,.4)':''?>"></div>
            <div class="bday"><?= date('D',strtotime($day)) ?></div>
        </div>
        <?php endforeach ?>
        </div>
    </div>
</div>

<!-- ORDER STATUS -->
<div class="panel" style="padding:0;overflow:hidden">
    <div class="panel-hd">
        <span class="panel-hd-title"><i class="bi bi-pie-chart-fill" style="color:#fb923c"></i> Order Status</span>
        <a href="orders.php" style="font-size:.72rem;color:#60a5fa;font-weight:700;text-decoration:none">All orders →</a>
    </div>
    <div class="sstrip">
    <?php
    $sDef = ['pending'=>['#fbbf24','Pending'],'processing'=>['#60a5fa','Processing'],'completed'=>['#34d399','Completed'],'cancelled'=>['#f87171','Cancelled']];
    foreach ($sDef as $k => [$col,$lbl]):
        $cnt = $statusMap[$k] ?? 0;
        $pct = $totalOrders > 0 ? round($cnt/$totalOrders*100) : 0;
    ?>
    <div class="schip">
        <div class="sval" style="color:<?=$col?>"><?=$cnt?></div>
        <div class="slbl"><?=$lbl?></div>
        <div class="sbar"><div class="sbfill" style="width:<?=$pct?>%;background:<?=$col?>"></div></div>
    </div>
    <?php endforeach ?>
    </div>
</div>

<!-- RECENT ORDERS -->
<div class="panel" style="padding:0;overflow:hidden">
    <div class="panel-hd">
        <span class="panel-hd-title"><i class="bi bi-receipt-cutoff" style="color:#fb923c"></i> Recent Orders</span>
        <a href="orders.php" style="font-size:.72rem;color:#60a5fa;font-weight:700;text-decoration:none">View all →</a>
    </div>
    <div style="overflow-x:auto">
    <table class="admin-table">
        <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Method</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recentOrders as $o): ?>
        <tr>
            <td><b style="color:#60a5fa;font-family:'Outfit',sans-serif">#<?=(int)$o['order_id']?></b></td>
            <td>
                <div style="font-weight:700;color:rgba(255,255,255,.85);font-size:.83rem"><?=e($o['customer_name'])?></div>
                <div style="font-size:.68rem;color:rgba(255,255,255,.27)"><?=e($o['email'])?></div>
            </td>
            <td><b style="font-family:'Outfit',sans-serif;color:rgba(255,255,255,.85)"><?=money((float)$o['total_price'])?></b></td>
            <td style="font-size:.77rem"><?=e($o['payment_method'])?></td>
            <td><?=obadge($o['order_status'])?></td>
            <td style="font-size:.68rem;color:rgba(255,255,255,.27);white-space:nowrap"><?=date('d M, H:i',strtotime($o['created_at']))?></td>
            <td><a href="order_details.php?id=<?=(int)$o['order_id']?>" style="font-size:.72rem;color:#60a5fa;font-weight:700;text-decoration:none">View →</a></td>
        </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Q&A PANEL -->
<?php if ($pendingQs): ?>
<div class="panel" style="padding:0;overflow:hidden" id="questions">
    <div class="panel-hd">
        <span class="panel-hd-title" style="color:#a78bfa"><i class="bi bi-chat-dots-fill" style="color:#a78bfa"></i>
            Unanswered Questions
            <span style="background:rgba(167,139,250,.15);border:1px solid rgba(167,139,250,.25);color:#c4b5fd;font-size:.62rem;padding:2px 8px;border-radius:10px;margin-left:6px;font-family:'Outfit',sans-serif;font-weight:800"><?=count($pendingQs)?></span>
        </span>
        <span style="font-size:.7rem;color:rgba(255,255,255,.25)">Reply inline below</span>
    </div>
    <div style="padding:12px 12px 4px">
    <?php foreach ($pendingQs as $q): ?>
    <div class="q-card">
        <div class="q-card-product">
            <i class="bi bi-box-seam" style="font-size:.72rem"></i>
            <a href="../product.php?id=<?=(int)$q['product_id']?>#qa" style="color:#60a5fa;text-decoration:none" target="_blank"><?=e($q['product_name'])?></a>
        </div>
        <div class="q-card-question">"<?=e($q['body'])?>"</div>
        <div class="q-card-meta"><i class="bi bi-person-circle"></i> <?=e($q['asker'])?> &nbsp;·&nbsp; <i class="bi bi-clock"></i> <?=date('d M Y, H:i',strtotime($q['created_at']))?></div>
        <form action="../product_interaction.php" method="post">
            <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="answer">
            <input type="hidden" name="product_id" value="<?=(int)$q['product_id']?>">
            <input type="hidden" name="question_id" value="<?=(int)$q['qna_id']?>">
            <div class="q-answer-wrap">
                <textarea name="answer_body" rows="2" placeholder="Type your answer here…" required></textarea>
                <button type="submit" class="q-answer-btn"><i class="bi bi-reply-fill"></i> Reply</button>
            </div>
        </form>
    </div>
    <?php endforeach ?>
    </div>
    <div style="padding:8px 14px 12px"><a href="../products.php" style="font-size:.73rem;color:#60a5fa;font-weight:600;text-decoration:none">Manage all products →</a></div>
</div>
<?php endif ?>

</div><!-- /left col -->

<!-- RIGHT SIDEBAR -->
<div class="dcol">

<!-- QUICK ACTIONS -->
<div class="panel" style="padding:16px">
    <div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:.82rem;color:rgba(255,255,255,.6);margin-bottom:12px;letter-spacing:-.01em">⚡ Quick Actions</div>
    <div class="qa-grid">
        <a href="products.php?action=add" class="qa-btn primary"><i class="bi bi-plus-circle-fill"></i>Add Product</a>
        <a href="orders.php" class="qa-btn"><i class="bi bi-receipt-cutoff"></i>Orders</a>
        <a href="coupons.php" class="qa-btn"><i class="bi bi-ticket-perforated-fill"></i>Coupons</a>
        <a href="users.php" class="qa-btn"><i class="bi bi-people-fill"></i>Users</a>
    </div>
</div>

<!-- TOP PRODUCTS -->
<?php if ($topProducts): ?>
<div class="panel" style="padding:0;overflow:hidden">
    <div class="panel-hd">
        <span class="panel-hd-title"><i class="bi bi-trophy-fill" style="color:#fbbf24"></i> Top Selling</span>
    </div>
    <div style="padding:12px 0 6px">
    <?php
    $barColors = ['linear-gradient(90deg,#3b82f6,#06b6d4)','linear-gradient(90deg,#10b981,#34d399)','linear-gradient(90deg,#f97316,#fb923c)','linear-gradient(90deg,#ec4899,#f472b6)','linear-gradient(90deg,#8b5cf6,#a78bfa)','linear-gradient(90deg,#06b6d4,#22d3ee)'];
    $lblColors  = ['#60a5fa','#34d399','#fb923c','#f472b6','#a78bfa','#22d3ee'];
    foreach ($topProducts as $i => $tp):
        $pct = $maxSold > 0 ? ((int)$tp['sold']/$maxSold*100) : 0;
    ?>
    <div class="prog-bar-wrap" style="padding:0 16px">
        <div class="prog-bar-label">
            <strong style="font-size:.77rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:160px"><?=e($tp['name'])?></strong>
            <span style="font-family:'Outfit',sans-serif;font-weight:800;font-size:.73rem;color:<?=$lblColors[$i%6]?>;flex-shrink:0"><?=(int)$tp['sold']?> sold</span>
        </div>
        <div class="prog-bar-track"><div class="prog-bar-fill" style="width:<?=$pct?>%;background:<?=$barColors[$i%6]?>"></div></div>
    </div>
    <?php endforeach ?>
    </div>
</div>
<?php endif ?>

<!-- STOCK ALERTS -->
<?php if ($outOfStock || $lowStock): ?>
<div class="panel" style="padding:0;overflow:hidden">
    <div class="panel-hd">
        <span class="panel-hd-title" style="color:#fb923c"><i class="bi bi-exclamation-triangle-fill" style="color:#fb923c"></i> Stock Alerts</span>
        <a href="products.php" style="font-size:.7rem;color:#60a5fa;font-weight:700;text-decoration:none">Manage →</a>
    </div>
    <?php foreach ($outOfStock as $p): ?>
    <div class="stock-row"><span class="stock-name"><?=e($p['name'])?></span><span class="stock-pill zero">OUT</span></div>
    <?php endforeach ?>
    <?php foreach ($lowStock as $p): ?>
    <div class="stock-row"><span class="stock-name"><?=e($p['name'])?></span><span class="stock-pill <?=$p['stock']<=2?'critical':'low'?>"><?=(int)$p['stock']?> left</span></div>
    <?php endforeach ?>
</div>
<?php endif ?>

<!-- CATALOG HEALTH -->
<div class="panel" style="padding:16px">
    <div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:.82rem;color:rgba(255,255,255,.6);margin-bottom:13px">📊 Catalog Health</div>
    <?php
    $healthRows = [
        ['Active Products',   $totalProducts,       '#34d399'],
        ['Inactive / Draft',  $inactiveProds,       '#fb923c'],
        ['Out of Stock',      count($outOfStock),    '#f87171'],
        ['Low Stock (≤5)',    count($lowStock),      '#fbbf24'],
        ['Unanswered Q&As',  count($pendingQs),     '#c4b5fd'],
    ];
    foreach ($healthRows as [$lbl,$val,$clr]): ?>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:.8rem;margin-bottom:9px">
        <span style="color:rgba(255,255,255,.42)"><?=$lbl?></span>
        <strong style="color:<?=$clr?>;font-family:'Outfit',sans-serif"><?=$val?></strong>
    </div>
    <?php endforeach ?>
</div>

</div><!-- /right -->
</div><!-- /main grid -->

<?php require_once __DIR__ . '/footer.php'; ?>
