<?php
$page_title = 'Hero Banner Management';
require_once __DIR__ . '/header.php';
ensure_hero_banner_schema();

$uploadDir = __DIR__ . '/../uploads/hero/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

function saveHeroUpload(array $file, ?string $current = null): ?string
{
    global $uploadDir;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || empty($file['name'])) {
        return $current;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Image upload failed.');
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($allowed[$info['mime']])) {
        throw new RuntimeException('Only JPG, PNG, WEBP, and GIF images are allowed.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Banner images must be 5MB or smaller.');
    }
    $name = 'hero-' . time() . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $name)) {
        throw new RuntimeException('Could not save banner image.');
    }
    return 'uploads/hero/' . $name;
}

function heroDateValue(?string $value): string
{
    if (!$value) return '';
    return date('Y-m-d\TH:i', strtotime($value));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_settings') {
            hero_slider_setting('auto_slider', isset($_POST['auto_slider']) ? '1' : '0');
            hero_slider_setting('slider_speed', (string) max(2500, min(15000, (int) ($_POST['slider_speed'] ?? 5200))));
            $dealEnd = trim($_POST['flash_deal_end'] ?? '');
            hero_slider_setting('flash_deal_end', $dealEnd !== '' ? date('Y-m-d H:i:s', strtotime($dealEnd)) : '');
            flash('success', 'Slider settings saved.');
            redirect('hero_banners.php');
        }

        if ($action === 'reorder') {
            $order = array_filter(array_map('intval', explode(',', $_POST['banner_order'] ?? '')));
            $stmt = db()->prepare('UPDATE hero_banners SET sort_order = ? WHERE id = ?');
            foreach ($order as $i => $id) {
                $stmt->execute([$i + 1, $id]);
            }
            flash('success', 'Banner order updated.');
            redirect('hero_banners.php');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = db()->prepare('SELECT image, mobile_image FROM hero_banners WHERE id = ?');
            $stmt->execute([$id]);
            $banner = $stmt->fetch();
            if ($banner) {
                foreach (['image', 'mobile_image'] as $field) {
                    $path = $banner[$field] ?? '';
                    if ($path && str_starts_with($path, 'uploads/hero/')) {
                        $abs = __DIR__ . '/../' . $path;
                        if (file_exists($abs)) @unlink($abs);
                    }
                }
                db()->prepare('DELETE FROM hero_banners WHERE id = ?')->execute([$id]);
                flash('success', 'Banner deleted permanently.');
            }
            redirect('hero_banners.php');
        }

        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = ($_POST['status'] ?? '') === 'active' ? 'inactive' : 'active';
            db()->prepare('UPDATE hero_banners SET status = ? WHERE id = ?')->execute([$status, $id]);
            flash('success', 'Banner status changed.');
            redirect('hero_banners.php');
        }

        if (in_array($action, ['create', 'update'], true)) {
            $id = (int) ($_POST['id'] ?? 0);
            $current = null;
            if ($action === 'update') {
                $stmt = db()->prepare('SELECT * FROM hero_banners WHERE id = ?');
                $stmt->execute([$id]);
                $current = $stmt->fetch();
                if (!$current) {
                    flash('error', 'Banner not found.');
                    redirect('hero_banners.php');
                }
            }

            $title = trim($_POST['title'] ?? '');
            if ($title === '') {
                flash('error', 'Product name is required.');
                redirect('hero_banners.php');
            }

            $productId = (int) ($_POST['product_id'] ?? 0);
            $data = [
                'title' => $title,
                'subtitle' => trim($_POST['subtitle'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'product_id' => $productId > 0 ? $productId : null,
                'image' => saveHeroUpload($_FILES['image'] ?? [], $current['image'] ?? null),
                'mobile_image' => saveHeroUpload($_FILES['mobile_image'] ?? [], $current['mobile_image'] ?? null),
                'button_text' => trim($_POST['button_text'] ?? 'Shop Now') ?: 'Shop Now',
                'button_link' => trim($_POST['button_link'] ?? ''),
                'price' => ($_POST['price'] ?? '') !== '' ? max(0, (float) $_POST['price']) : null,
                'discount' => max(0, min(95, (int) ($_POST['discount'] ?? 0))),
                'status' => in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active',
                'sort_order' => max(0, (int) ($_POST['sort_order'] ?? 0)),
                'start_date' => trim($_POST['start_date'] ?? '') ?: null,
                'end_date' => trim($_POST['end_date'] ?? '') ?: null,
            ];

            if (!$data['button_link'] && $data['product_id']) {
                $data['button_link'] = 'product.php?id=' . $data['product_id'];
            }

            if ($action === 'create') {
                if (!$data['sort_order']) {
                    $data['sort_order'] = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM hero_banners')->fetchColumn();
                }
                db()->prepare(
                    'INSERT INTO hero_banners (title, subtitle, description, product_id, image, mobile_image, button_text, button_link, price, discount, status, sort_order, start_date, end_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute(array_values($data));
                flash('success', 'Hero banner added.');
            } else {
                db()->prepare(
                    'UPDATE hero_banners SET title=?, subtitle=?, description=?, product_id=?, image=?, mobile_image=?, button_text=?, button_link=?, price=?, discount=?, status=?, sort_order=?, start_date=?, end_date=? WHERE id=?'
                )->execute([...array_values($data), $id]);
                flash('success', 'Hero banner updated.');
            }
            redirect('hero_banners.php');
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        redirect('hero_banners.php');
    }
}

$products = db()->query(
    'SELECT product_id, name, price,
            COALESCE((SELECT image_path FROM product_images pi WHERE pi.product_id = products.product_id ORDER BY sort_order ASC, image_id ASC LIMIT 1), image) AS display_img
     FROM products
     WHERE status = "active"
     ORDER BY name ASC'
)->fetchAll();

$banners = db()->query(
    'SELECT hb.*, p.name AS linked_product
     FROM hero_banners hb
     LEFT JOIN products p ON p.product_id = hb.product_id
     ORDER BY hb.sort_order ASC, hb.id DESC'
)->fetchAll();

$totalViews = array_sum(array_map(fn($b) => (int) $b['views'], $banners));
$totalClicks = array_sum(array_map(fn($b) => (int) $b['clicks'], $banners));
$totalConversions = array_sum(array_map(fn($b) => (int) $b['conversions'], $banners));
$mostViewed = $banners ? array_reduce($banners, fn($carry, $b) => !$carry || (int) $b['views'] > (int) $carry['views'] ? $b : $carry) : null;
$bestPerforming = $banners ? array_reduce($banners, fn($carry, $b) => !$carry || (int) $b['conversions'] > (int) $carry['conversions'] ? $b : $carry) : null;
$autoSlider = hero_slider_setting('auto_slider') !== '0';
$sliderSpeed = (int) hero_slider_setting('slider_speed');
$flashDealEndRaw = hero_slider_setting('flash_deal_end');
$flashDealEndValue = $flashDealEndRaw ? heroDateValue($flashDealEndRaw) : '';
?>

<div class="hero-admin-wrap">
    <div class="hero-admin-head">
        <div>
            <span class="section-label">Premium homepage showcase</span>
            <h1>Hero Banner Management</h1>
            <p>Control the first product showcase customers see on the homepage.</p>
        </div>
        <a href="../index.php" target="_blank" class="btn-primary"><i class="bi bi-eye-fill"></i> View Homepage</a>
    </div>

    <div class="hero-metric-grid">
        <div class="metric-card blue"><div class="metric-card-header"><div class="metric-icon blue"><i class="bi bi-images"></i></div></div><div class="metric-value"><?= count($banners) ?></div><div class="metric-label">Total banners</div></div>
        <div class="metric-card cyan"><div class="metric-card-header"><div class="metric-icon cyan"><i class="bi bi-eye-fill"></i></div></div><div class="metric-value"><?= number_format($totalViews) ?></div><div class="metric-label">Banner views</div></div>
        <div class="metric-card orange"><div class="metric-card-header"><div class="metric-icon orange"><i class="bi bi-cursor-fill"></i></div></div><div class="metric-value"><?= number_format($totalClicks) ?></div><div class="metric-label">Banner clicks</div></div>
        <div class="metric-card green"><div class="metric-card-header"><div class="metric-icon green"><i class="bi bi-bag-check-fill"></i></div></div><div class="metric-value"><?= number_format($totalConversions) ?></div><div class="metric-label">Conversions</div></div>
    </div>

    <div class="hero-admin-grid">
        <form class="panel hero-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="panel-title"><i class="bi bi-plus-circle-fill" style="color:var(--blue2);"></i> Add Banner</div>

            <div class="form-group">
                <label class="form-label">Product Name *</label>
                <input class="form-control" name="title" placeholder="iPhone 15 Pro Max" required>
            </div>
            <div class="form-group">
                <label class="form-label">Tagline</label>
                <input class="form-control" name="subtitle" placeholder="Titanium power. Pro camera. All-day performance.">
            </div>
            <div class="form-group">
                <label class="form-label">Short Admin Note</label>
                <textarea class="form-control" name="description" rows="2" placeholder="Internal campaign note, optional."></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Link Product</label>
                <select class="form-select" name="product_id" id="newProductSelect">
                    <option value="">No linked product</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['product_id'] ?>" data-price="<?= e((string) $p['price']) ?>" data-image="../<?= e(product_image($p['display_img'])) ?>"><?= e($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="hero-pair-grid">
                <div class="form-group"><label class="form-label">Price</label><input class="form-control" type="number" step="0.01" min="0" name="price" id="newPrice"></div>
                <div class="form-group"><label class="form-label">Discount %</label><input class="form-control" type="number" min="0" max="95" name="discount" value="10"></div>
            </div>
            <div class="form-group"><label class="form-label">Product Photo</label><input class="form-control" type="file" name="image" accept="image/*" onchange="previewHeroImage(this,'newPreview')"><small style="display:block;color:var(--text3);margin-top:6px;">This one photo is used for both phone and desktop.</small></div>
            <div class="hero-pair-grid">
                <div class="form-group"><label class="form-label">Button Text</label><input class="form-control" name="button_text" value="Shop Now"></div>
                <div class="form-group"><label class="form-label">Button Link</label><input class="form-control" name="button_link" placeholder="../products.php"></div>
            </div>
            <div class="hero-pair-grid">
                <div class="form-group"><label class="form-label">Start Date</label><input class="form-control" type="datetime-local" name="start_date"></div>
                <div class="form-group"><label class="form-label">End Date</label><input class="form-control" type="datetime-local" name="end_date"></div>
            </div>
            <div class="hero-pair-grid">
                <div class="form-group"><label class="form-label">Sort Order</label><input class="form-control" type="number" min="0" name="sort_order" placeholder="Auto"></div>
                <div class="form-group"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="hero-preview-card" id="newPreview">
                <span>Live Preview</span>
                <strong>Premium product showcase</strong>
                <small>Select an image or linked product to preview the banner visual.</small>
            </div>
            <button class="btn-primary w-100" style="justify-content:center;padding:12px;"><i class="bi bi-cloud-upload-fill"></i> Publish Banner</button>
        </form>

        <div style="display:flex;flex-direction:column;gap:16px;">
            <form class="panel" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_settings">
                <div class="panel-title"><i class="bi bi-sliders" style="color:var(--cyan);"></i> Slider Controls</div>
                <label class="hero-toggle"><input type="checkbox" name="auto_slider" <?= $autoSlider ? 'checked' : '' ?>> <span>Enable auto slider</span></label>
                <div class="form-group">
                    <label class="form-label">Slider Speed: <strong id="speedValue"><?= $sliderSpeed ?></strong> ms</label>
                    <input type="range" name="slider_speed" min="2500" max="15000" step="500" value="<?= $sliderSpeed ?>" oninput="document.getElementById('speedValue').textContent=this.value" style="width:100%;">
                </div>
                <div class="form-group">
                    <label class="form-label">Flash Deal Countdown Ends At</label>
                    <input class="form-control" type="datetime-local" name="flash_deal_end" value="<?= e($flashDealEndValue) ?>">
                    <small style="display:block;color:var(--text3);margin-top:6px;">Leave blank to auto-reset the countdown to the end of each day.</small>
                </div>
                <button class="btn-secondary"><i class="bi bi-check-lg"></i> Save Settings</button>
            </form>

            <div class="panel">
                <div class="panel-title"><i class="bi bi-graph-up-arrow" style="color:var(--green);"></i> Banner Analytics</div>
                <div class="hero-insight"><span>Most Viewed</span><strong><?= e($mostViewed['title'] ?? 'No data yet') ?></strong><small><?= number_format((int) ($mostViewed['views'] ?? 0)) ?> views</small></div>
                <div class="hero-insight"><span>Best Performing</span><strong><?= e($bestPerforming['title'] ?? 'No data yet') ?></strong><small><?= number_format((int) ($bestPerforming['conversions'] ?? 0)) ?> conversions</small></div>
                <div class="hero-insight"><span>Click Rate</span><strong><?= $totalViews > 0 ? number_format(($totalClicks / $totalViews) * 100, 1) : '0.0' ?>%</strong><small>Clicks divided by views</small></div>
            </div>
        </div>
    </div>

    <form method="post" class="panel">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="reorder">
        <input type="hidden" name="banner_order" id="bannerOrder">
        <div class="panel-hd" style="padding:0 0 16px;margin-bottom:16px;">
            <div class="panel-hd-title"><i class="bi bi-list-stars"></i> Active Campaign Queue</div>
            <button class="btn-secondary btn-sm"><i class="bi bi-arrow-down-up"></i> Save Drag Order</button>
        </div>

        <div class="hero-banner-list" id="bannerList">
            <?php foreach ($banners as $banner):
                $img = '../' . product_image($banner['image'] ?? '');
                $rate = (int) $banner['views'] > 0 ? ((int) $banner['clicks'] / (int) $banner['views']) * 100 : 0;
            ?>
            <div class="hero-banner-row" draggable="true" data-id="<?= (int) $banner['id'] ?>">
                <div class="drag-handle"><i class="bi bi-grip-vertical"></i></div>
                <img src="<?= e($img) ?>" alt="<?= e($banner['title']) ?>" onerror="this.src='../assets/images/product-placeholder.svg'">
                <div class="hero-row-main">
                    <div><strong><?= e($banner['title']) ?></strong> <?= status_badge($banner['status']) ?></div>
                    <small><?= e($banner['subtitle'] ?: 'No tagline') ?></small>
                    <div class="hero-row-stats">
                        <span><i class="bi bi-eye"></i> <?= number_format((int) $banner['views']) ?></span>
                        <span><i class="bi bi-cursor"></i> <?= number_format((int) $banner['clicks']) ?></span>
                        <span><i class="bi bi-bag-check"></i> <?= number_format((int) $banner['conversions']) ?></span>
                        <span>CTR <?= number_format($rate, 1) ?>%</span>
                    </div>
                </div>
                <div class="hero-row-actions">
                    <button type="button" class="btn-secondary btn-sm" onclick="toggleEdit(<?= (int) $banner['id'] ?>)"><i class="bi bi-pencil-fill"></i> Edit</button>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $banner['id'] ?>">
                        <input type="hidden" name="status" value="<?= e($banner['status']) ?>">
                        <button class="btn-secondary btn-sm"><i class="bi bi-power"></i> <?= $banner['status'] === 'active' ? 'Disable' : 'Enable' ?></button>
                    </form>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Permanently delete this hero banner?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $banner['id'] ?>">
                        <button class="btn-secondary btn-sm" style="color:var(--red);" title="Delete banner"><i class="bi bi-trash3-fill"></i></button>
                    </form>
                </div>
            </div>

            <div class="hero-edit-panel" id="edit-<?= (int) $banner['id'] ?>">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= (int) $banner['id'] ?>">
                    <div class="hero-edit-grid">
                        <div class="form-group"><label class="form-label">Product Name</label><input class="form-control" name="title" value="<?= e($banner['title']) ?>" required></div>
                        <div class="form-group"><label class="form-label">Tagline</label><input class="form-control" name="subtitle" value="<?= e($banner['subtitle'] ?? '') ?>"></div>
                        <div class="form-group"><label class="form-label">Price</label><input class="form-control" type="number" step="0.01" min="0" name="price" value="<?= e((string) ($banner['price'] ?? '')) ?>"></div>
                        <div class="form-group"><label class="form-label">Discount %</label><input class="form-control" type="number" min="0" max="95" name="discount" value="<?= (int) $banner['discount'] ?>"></div>
                        <div class="form-group"><label class="form-label">Linked Product</label><select class="form-select" name="product_id"><option value="">None</option><?php foreach ($products as $p): ?><option value="<?= (int) $p['product_id'] ?>" <?= (int) $banner['product_id'] === (int) $p['product_id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active" <?= $banner['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $banner['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
                        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Product Photo</label><input class="form-control" type="file" name="image" accept="image/*"><small style="display:block;color:var(--text3);margin-top:6px;">This one photo is used for both phone and desktop. Leave blank to keep the current photo.</small></div>
                        <div class="form-group"><label class="form-label">Button Text</label><input class="form-control" name="button_text" value="<?= e($banner['button_text']) ?>"></div>
                        <div class="form-group"><label class="form-label">Button Link</label><input class="form-control" name="button_link" value="<?= e($banner['button_link'] ?? '') ?>"></div>
                        <div class="form-group"><label class="form-label">Start Date</label><input class="form-control" type="datetime-local" name="start_date" value="<?= e(heroDateValue($banner['start_date'] ?? null)) ?>"></div>
                        <div class="form-group"><label class="form-label">End Date</label><input class="form-control" type="datetime-local" name="end_date" value="<?= e(heroDateValue($banner['end_date'] ?? null)) ?>"></div>
                        <div class="form-group"><label class="form-label">Sort Order</label><input class="form-control" type="number" min="0" name="sort_order" value="<?= (int) $banner['sort_order'] ?>"></div>
                        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Short Admin Note</label><textarea class="form-control" name="description" rows="2"><?= e($banner['description'] ?? '') ?></textarea></div>
                    </div>
                    <button class="btn-primary"><i class="bi bi-check-lg"></i> Save Banner</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </form>
</div>

<style>
.hero-admin-wrap{display:flex;flex-direction:column;gap:18px}.hero-admin-head{display:flex;align-items:end;justify-content:space-between;gap:18px;flex-wrap:wrap}.hero-admin-head h1{font-size:1.65rem;margin:4px 0 4px}.hero-admin-head p{color:var(--text2);margin:0}.hero-metric-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.hero-admin-grid{display:grid;grid-template-columns:minmax(360px,1fr) 360px;gap:16px;align-items:start}.hero-form{padding:22px}.hero-preview-card{min-height:230px;border:1px solid rgba(255,255,255,.12);border-radius:18px;background:radial-gradient(circle at 70% 22%,rgba(56,189,248,.22),transparent 32%),linear-gradient(135deg,#07172f,#020617);display:flex;flex-direction:column;justify-content:flex-end;padding:20px;margin:8px 0 16px;overflow:hidden;background-size:cover;background-position:center}.hero-preview-card span{color:#93c5fd;font-size:.72rem;font-weight:900;text-transform:uppercase;letter-spacing:.08em}.hero-preview-card strong{color:#fff;font-family:'Outfit',sans-serif;font-size:1.35rem;margin-top:4px}.hero-preview-card small{color:rgba(226,232,240,.72);margin-top:5px}.hero-toggle{display:flex;align-items:center;gap:10px;padding:12px;border:1px solid var(--border);border-radius:12px;background:rgba(255,255,255,.035);margin:12px 0 16px;color:var(--text2);font-weight:700}.hero-insight{padding:12px 0;border-bottom:1px solid var(--border)}.hero-insight:last-child{border-bottom:0}.hero-insight span,.hero-row-stats span{color:var(--text3);font-size:.72rem;text-transform:uppercase;letter-spacing:.07em}.hero-insight strong{display:block;color:var(--text);font-family:'Outfit',sans-serif;font-size:1rem;margin-top:4px}.hero-insight small{color:var(--text2)}.hero-banner-list{display:flex;flex-direction:column;gap:10px}.hero-banner-row{display:flex;align-items:center;gap:14px;border:1px solid var(--border);border-radius:14px;background:rgba(255,255,255,.035);padding:12px}.hero-banner-row.drag-over{border-color:var(--blue);background:rgba(59,130,246,.08)}.drag-handle{color:var(--text3);font-size:1.2rem;cursor:grab}.hero-banner-row img{width:112px;height:72px;object-fit:cover;border-radius:10px;background:var(--bg2);border:1px solid var(--border)}.hero-row-main{flex:1;min-width:0}.hero-row-main strong{font-family:'Outfit',sans-serif;color:var(--text)}.hero-row-main small{display:block;color:var(--text2);margin-top:4px}.hero-row-stats{display:flex;gap:12px;flex-wrap:wrap;margin-top:9px}.hero-row-stats span{text-transform:none;letter-spacing:0}.hero-row-actions{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;flex-shrink:0}.hero-row-actions .btn-secondary{flex-shrink:0;white-space:nowrap}.hero-row-actions form{display:flex}.hero-row-actions form .btn-secondary{padding:7px 12px;min-width:38px;justify-content:center}.hero-edit-panel{display:none;border:1px solid var(--border);border-radius:14px;background:var(--bg);padding:16px;margin-top:-6px}.hero-edit-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}.hero-pair-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;min-width:0}.hero-pair-grid .form-group{min-width:0}.hero-pair-grid .form-control,.hero-pair-grid .form-select{width:100%;box-sizing:border-box}@media(max-width:1180px){.hero-admin-grid,.hero-metric-grid{grid-template-columns:1fr 1fr}.hero-admin-grid>form{grid-column:1/-1}}@media(max-width:1000px){.hero-banner-row{flex-wrap:wrap}.hero-row-actions{width:100%;justify-content:flex-start;margin-top:4px}}@media(max-width:720px){.hero-admin-grid,.hero-metric-grid,.hero-edit-grid{grid-template-columns:1fr}.hero-banner-row{align-items:flex-start;flex-direction:column}.hero-banner-row img{width:100%;height:170px}.hero-row-actions{justify-content:flex-start}}@media(max-width:480px){.hero-pair-grid{grid-template-columns:1fr}}
</style>

<script>
function toggleEdit(id){
    var el = document.getElementById('edit-' + id);
    if (!el) return;
    el.style.display = el.style.display === 'block' ? 'none' : 'block';
}
function previewHeroImage(input, previewId){
    var preview = document.getElementById(previewId);
    if (!preview || !input.files || !input.files[0]) return;
    var reader = new FileReader();
    reader.onload = function(e){ preview.style.backgroundImage = 'linear-gradient(180deg, transparent, rgba(2,6,23,.78)), url(' + e.target.result + ')'; };
    reader.readAsDataURL(input.files[0]);
}
(function(){
    var select = document.getElementById('newProductSelect');
    if (!select) return;
    select.addEventListener('change', function(){
        var opt = select.options[select.selectedIndex];
        var price = document.getElementById('newPrice');
        var preview = document.getElementById('newPreview');
        if (price && opt.dataset.price) price.value = opt.dataset.price;
        if (preview && opt.dataset.image) preview.style.backgroundImage = 'linear-gradient(180deg, transparent, rgba(2,6,23,.78)), url(' + opt.dataset.image + ')';
    });
})();
(function(){
    var list = document.getElementById('bannerList');
    var order = document.getElementById('bannerOrder');
    if (!list || !order) return;
    var dragged = null;
    function sync(){ order.value = Array.from(list.querySelectorAll('.hero-banner-row')).map(function(row){ return row.dataset.id; }).join(','); }
    list.addEventListener('dragstart', function(e){ dragged = e.target.closest('.hero-banner-row'); if (dragged) e.dataTransfer.effectAllowed = 'move'; });
    list.addEventListener('dragover', function(e){
        var row = e.target.closest('.hero-banner-row');
        if (!row || row === dragged) return;
        e.preventDefault();
        row.classList.add('drag-over');
        var rect = row.getBoundingClientRect();
        list.insertBefore(dragged, e.clientY > rect.top + rect.height / 2 ? row.nextSibling : row);
        sync();
    });
    list.addEventListener('dragleave', function(e){ var row = e.target.closest('.hero-banner-row'); if (row) row.classList.remove('drag-over'); });
    list.addEventListener('drop', function(){ list.querySelectorAll('.drag-over').forEach(function(row){ row.classList.remove('drag-over'); }); sync(); });
    sync();
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
