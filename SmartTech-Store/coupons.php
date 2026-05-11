<?php
$page_title = 'Coupons & Deals';
require_once __DIR__ . '/includes/functions.php';
ensure_coupon_schema();

$coupons = db()->query(
    'SELECT *
     FROM coupons
     WHERE status = "active"
       AND (starts_at IS NULL OR starts_at <= NOW())
       AND (expires_at IS NULL OR expires_at >= NOW())
       AND (usage_limit IS NULL OR used_count < usage_limit)
     ORDER BY discount_type DESC, discount_value DESC'
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section-pad">
    <div class="section-head fade-up">
        <span class="section-label">Smart Savings</span>
        <h1 style="font-size:1.8rem;font-weight:800;">Coupons & Deals</h1>
        <p style="color:var(--text-muted);max-width:620px;line-height:1.7;">
            Use these promo codes at checkout. Discounts are validated again when the order is placed.
        </p>
    </div>

    <?php if (!$coupons): ?>
        <div class="empty-state">
            <i class="bi bi-ticket-perforated"></i>
            <p>No active coupons right now. Check again soon.</p>
        </div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($coupons as $coupon): ?>
                <?php
                $isPercent = $coupon['discount_type'] === 'percentage';
                $headline = $isPercent
                    ? number_format((float) $coupon['discount_value'], 0) . '% OFF'
                    : money((float) $coupon['discount_value']) . ' OFF';
                ?>
                <div class="panel fade-up" style="position:relative;overflow:hidden;">
                    <div style="position:absolute;top:14px;right:14px;color:var(--blue-light);font-size:1.4rem;">
                        <i class="bi bi-ticket-perforated-fill"></i>
                    </div>
                    <div style="font-family:'Syne',sans-serif;font-size:1.7rem;font-weight:800;color:var(--text-primary);margin-bottom:6px;">
                        <?= e($headline) ?>
                    </div>
                    <div style="font-size:.86rem;color:var(--text-secondary);line-height:1.6;min-height:44px;">
                        <?= e($coupon['description'] ?: 'Limited-time SmartTech promo code.') ?>
                    </div>
                    <div style="margin:16px 0;padding:12px 14px;background:var(--navy-2);border:1px dashed var(--blue);border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <strong style="font-family:'Syne',sans-serif;color:var(--blue-light);letter-spacing:.08em;">
                            <?= e($coupon['code']) ?>
                        </strong>
                        <button type="button" class="btn-secondary btn-sm" onclick="navigator.clipboard?.writeText('<?= e($coupon['code']) ?>'); this.innerHTML='<i class=&quot;bi bi-check-lg&quot;></i> Copied';">
                            <i class="bi bi-clipboard"></i> Copy
                        </button>
                    </div>
                    <div style="display:grid;gap:6px;font-size:.78rem;color:var(--text-muted);">
                        <span><i class="bi bi-bag-check"></i> Minimum order: <?= money((float) $coupon['min_order']) ?></span>
                        <span><i class="bi bi-shield-check"></i> Max discount: <?= $coupon['max_discount'] !== null ? money((float) $coupon['max_discount']) : 'No cap' ?></span>
                        <span><i class="bi bi-clock"></i> Expires: <?= $coupon['expires_at'] ? date('d M Y, H:i', strtotime($coupon['expires_at'])) : 'No expiry' ?></span>
                    </div>
                    <a href="products.php" class="btn-primary mt-3" style="width:100%;justify-content:center;">
                        Shop Now <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
    .grid-3 { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
