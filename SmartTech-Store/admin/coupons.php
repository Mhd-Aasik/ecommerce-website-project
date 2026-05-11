<?php
$page_title = 'Coupon Management';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
ensure_coupon_schema();

function coupon_datetime_or_null(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    $value = str_replace('T', ' ', $value);
    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $couponId = (int) ($_POST['coupon_id'] ?? 0);
        $code = normalize_coupon_code($_POST['code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = in_array($_POST['discount_type'] ?? '', ['percentage', 'fixed'], true) ? $_POST['discount_type'] : 'fixed';
        $value = max(0, (float) ($_POST['discount_value'] ?? 0));
        $minOrder = max(0, (float) ($_POST['min_order'] ?? 0));
        $maxDiscount = ($_POST['max_discount'] ?? '') === '' ? null : max(0, (float) $_POST['max_discount']);
        $usageLimit = ($_POST['usage_limit'] ?? '') === '' ? null : max(0, (int) $_POST['usage_limit']);
        $expiresAt = coupon_datetime_or_null($_POST['expires_at'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($code === '' || $value <= 0) {
            flash('error', 'Coupon code and discount value are required.');
            redirect('coupons.php');
        }

        try {
            if ($couponId > 0) {
                $stmt = db()->prepare(
                    'UPDATE coupons
                     SET code = ?, description = ?, discount_type = ?, discount_value = ?, min_order = ?,
                         max_discount = ?, usage_limit = ?, expires_at = ?, status = ?
                     WHERE coupon_id = ?'
                );
                $stmt->execute([$code, $description, $type, $value, $minOrder, $maxDiscount, $usageLimit, $expiresAt, $status, $couponId]);
                flash('success', 'Coupon updated and saved to the database.');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO coupons (code, description, discount_type, discount_value, min_order, max_discount, usage_limit, expires_at, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$code, $description, $type, $value, $minOrder, $maxDiscount, $usageLimit, $expiresAt, $status]);
                flash('success', 'Coupon created and saved to the database.');
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                flash('error', 'Coupon code already exists. Please use a different code.');
            } else {
                flash('error', 'Could not save coupon: ' . $e->getMessage());
            }
        }
        redirect('coupons.php');
    }

    if ($action === 'toggle') {
        $couponId = (int) ($_POST['coupon_id'] ?? 0);
        db()->prepare(
            'UPDATE coupons
             SET status = IF(status = "active", "inactive", "active")
             WHERE coupon_id = ?'
        )->execute([$couponId]);
        flash('success', 'Coupon status changed.');
        redirect('coupons.php');
    }
}

$editCoupon = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM coupons WHERE coupon_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editCoupon = $stmt->fetch() ?: null;
}

$coupons = db()->query('SELECT * FROM coupons ORDER BY created_at DESC')->fetchAll();
require_once __DIR__ . '/header.php';
?>

<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start;">
    <div class="panel">
        <div class="panel-title">
            <i class="bi bi-ticket-perforated-fill" style="color:var(--blue-light);"></i>
            <?= $editCoupon ? 'Edit Coupon' : 'Create Coupon' ?>
        </div>
        <form method="post" style="display:grid;gap:12px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="coupon_id" value="<?= (int) ($editCoupon['coupon_id'] ?? 0) ?>">

            <div class="form-group" style="margin:0;">
                <label class="form-label">Code</label>
                <input class="form-control" name="code" value="<?= e($editCoupon['code'] ?? '') ?>" placeholder="WELCOME10" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Description</label>
                <input class="form-control" name="description" value="<?= e($editCoupon['description'] ?? '') ?>" placeholder="New customer discount">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Type</label>
                    <select class="form-select" name="discount_type">
                        <?php $selectedType = $editCoupon['discount_type'] ?? 'percentage'; ?>
                        <option value="percentage" <?= $selectedType === 'percentage' ? 'selected' : '' ?>>Percentage</option>
                        <option value="fixed" <?= $selectedType === 'fixed' ? 'selected' : '' ?>>Fixed</option>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Value</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="discount_value" value="<?= e((string) ($editCoupon['discount_value'] ?? '')) ?>" required>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Min Order</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="min_order" value="<?= e((string) ($editCoupon['min_order'] ?? '0')) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Max Discount</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="max_discount" value="<?= e((string) ($editCoupon['max_discount'] ?? '')) ?>">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Usage Limit</label>
                    <input class="form-control" type="number" min="0" name="usage_limit" value="<?= e((string) ($editCoupon['usage_limit'] ?? '')) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Status</label>
                    <?php $selectedStatus = $editCoupon['status'] ?? 'active'; ?>
                    <select class="form-select" name="status">
                        <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Expires At</label>
                <input class="form-control" type="datetime-local" name="expires_at" value="<?= !empty($editCoupon['expires_at']) ? e(date('Y-m-d\TH:i', strtotime($editCoupon['expires_at']))) : '' ?>">
            </div>
            <button class="btn-primary" style="justify-content:center;">
                <i class="bi bi-check-lg"></i> <?= $editCoupon ? 'Save Changes' : 'Create Coupon' ?>
            </button>
            <?php if ($editCoupon): ?>
                <a class="btn-secondary" href="coupons.php" style="justify-content:center;">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="panel" style="padding:0;overflow:hidden;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Discount</th>
                    <th>Rules</th>
                    <th>Used</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$coupons): ?>
                <tr>
                    <td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted);">No coupons created yet.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($coupons as $coupon): ?>
                <tr>
                    <td>
                        <strong style="font-family:'Syne',sans-serif;color:var(--blue-light);"><?= e($coupon['code']) ?></strong>
                        <?php if ($coupon['description']): ?>
                            <div style="font-size:.75rem;color:var(--text-muted);"><?= e($coupon['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($coupon['discount_type'] === 'percentage'): ?>
                            <?= number_format((float) $coupon['discount_value'], 2) ?>%
                        <?php else: ?>
                            <?= money((float) $coupon['discount_value']) ?>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.78rem;color:var(--text-muted);">
                        Min: <?= money((float) $coupon['min_order']) ?><br>
                        Max: <?= $coupon['max_discount'] !== null ? money((float) $coupon['max_discount']) : 'No cap' ?><br>
                        Expires: <?= $coupon['expires_at'] ? date('d M Y, H:i', strtotime($coupon['expires_at'])) : 'Never' ?>
                    </td>
                    <td><?= (int) $coupon['used_count'] ?><?= $coupon['usage_limit'] !== null ? ' / ' . (int) $coupon['usage_limit'] : '' ?></td>
                    <td><?= status_badge($coupon['status']) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <a class="btn-secondary btn-sm" href="coupons.php?edit=<?= (int) $coupon['coupon_id'] ?>">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="coupon_id" value="<?= (int) $coupon['coupon_id'] ?>">
                                <button class="btn-secondary btn-sm">
                                    <i class="bi bi-power"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media (max-width: 1000px) {
    div[style*="grid-template-columns:360px 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
