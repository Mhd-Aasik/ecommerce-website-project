<?php
$page_title = 'Product Management';
require_once __DIR__ . '/header.php';
ensure_product_pricing_schema();

$uploadDir = __DIR__ . '/../uploads/products/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);

$allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

/**
 * Save a single uploaded file, return relative path or null.
 */
function saveUploadedFile(array $file): ?string
{
    global $uploadDir, $allowedMimes;
    if (empty($file['name']) || !is_uploaded_file($file['tmp_name'])) return null;
    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) return null;
    $ext      = $allowedMimes[$mime];
    $filename = 'product-' . time() . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) return null;
    return 'uploads/products/' . $filename;
}

// POST HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action    = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    // DELETE PRODUCT
    if ($action === 'delete_product') {
        // Remove image files
        $imgs = db()->prepare('SELECT image_path FROM product_images WHERE product_id = ?');
        $imgs->execute([$productId]);
        foreach ($imgs->fetchAll() as $img) {
            $abs = __DIR__ . '/../' . $img['image_path'];
            if (file_exists($abs)) @unlink($abs);
        }
        db()->prepare('DELETE FROM products WHERE product_id = ?')->execute([$productId]);
        flash('success', 'Product deleted.');
        redirect('products.php');
    }

    // DELETE SINGLE GALLERY IMAGE
    if ($action === 'delete_image') {
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $row     = db()->prepare('SELECT image_path, product_id FROM product_images WHERE image_id = ?');
        $row->execute([$imageId]);
        $img = $row->fetch();
        if ($img) {
            $abs = __DIR__ . '/../' . $img['image_path'];
            if (file_exists($abs)) @unlink($abs);
            db()->prepare('DELETE FROM product_images WHERE image_id = ?')->execute([$imageId]);

            // If deleted was the primary, sync products.image to next available
            $next = db()->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC LIMIT 1');
            $next->execute([$img['product_id']]);
            $nextImg = $next->fetchColumn();
            db()->prepare('UPDATE products SET image = ? WHERE product_id = ?')
               ->execute([$nextImg ?: null, $img['product_id']]);

            flash('success', 'Image removed.');
        }
        redirect('products.php');
    }

    // UPLOAD MORE IMAGES to existing product
    if ($action === 'upload_images' && $productId > 0) {
        $files    = $_FILES['extra_images'] ?? [];
        $saved    = 0;
        $maxOrder = (int) db()->prepare('SELECT COALESCE(MAX(sort_order),0) FROM product_images WHERE product_id = ?')
            ->execute([$productId]) ? 0 : 0;
        $moStmt = db()->prepare('SELECT COALESCE(MAX(sort_order),0) FROM product_images WHERE product_id = ?');
        $moStmt->execute([$productId]);
        $maxOrder = (int) $moStmt->fetchColumn();

        $insertStmt = db()->prepare(
            'INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)'
        );

        if (!empty($files['name']) && is_array($files['name'])) {
            foreach ($files['name'] as $i => $name) {
                if ($name === '') continue;
                $single = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                $path = saveUploadedFile($single);
                if ($path) {
                    $insertStmt->execute([$productId, $path, ++$maxOrder]);
                    $saved++;
                    // Sync first image to products.image
                    if ($maxOrder === 1) {
                        db()->prepare('UPDATE products SET image = ? WHERE product_id = ?')
                           ->execute([$path, $productId]);
                    }
                }
            }
        }
        flash($saved > 0 ? 'success' : 'error', $saved > 0 ? "$saved image(s) uploaded." : 'No valid images uploaded.');
        redirect('products.php');
    }

    // CREATE / UPDATE PRODUCT
    $categoryId  = (int) ($_POST['category_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = max(0, (float) ($_POST['price'] ?? 0));
    $stock       = max(0, (int) ($_POST['stock'] ?? 0));
    $imageUrl    = trim($_POST['image'] ?? '');
    $status      = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
    // Parse old_price — null if empty (no discount)
    $oldPriceRaw = trim($_POST['old_price'] ?? '');
    $oldPrice    = ($oldPriceRaw !== '' && (float)$oldPriceRaw > 0) ? (float)$oldPriceRaw : null;

    if ($name === '' || $categoryId < 1 || $price <= 0) {
        flash('error', 'Please fill in category, product name, and a valid price.');
        redirect('products.php');
    }

    if ($action === 'create') {
        // Insert product first (need product_id for images)
        $stmt = db()->prepare(
            'INSERT INTO products (category_id, name, description, price, old_price, stock, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$categoryId, $name, $description, $price, $oldPrice, $stock, $imageUrl ?: null, $status]);
        $newId = (int) db()->lastInsertId();

        // Handle multi-file upload
        $files = $_FILES['images'] ?? [];
        if (!empty($files['name']) && is_array($files['name'])) {
            $insertStmt = db()->prepare(
                'INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)'
            );
            $order   = 0;
            $firstImg = null;
            foreach ($files['name'] as $i => $fname) {
                if ($fname === '') continue;
                $single = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                $path = saveUploadedFile($single);
                if ($path) {
                    $insertStmt->execute([$newId, $path, ++$order]);
                    if ($firstImg === null) $firstImg = $path;
                }
            }
            // Sync primary image
            if ($firstImg) {
                db()->prepare('UPDATE products SET image = ? WHERE product_id = ?')
                   ->execute([$firstImg, $newId]);
            }
        }

        flash('success', 'Product "' . $name . '" created successfully.');
        redirect('products.php');
    }

    if ($action === 'update') {
        // Handle single cover image upload for update
        $coverFile = $_FILES['cover_image'] ?? [];
        if (!empty($coverFile['name']) && is_uploaded_file($coverFile['tmp_name'])) {
            $path = saveUploadedFile($coverFile);
            if ($path) $imageUrl = $path;
        }

        db()->prepare(
            'UPDATE products SET category_id=?, name=?, description=?, price=?, old_price=?, stock=?, status=?'
            . ($imageUrl ? ', image=?' : '') . ' WHERE product_id=?'
        )->execute($imageUrl
            ? [$categoryId, $name, $description, $price, $oldPrice, $stock, $status, $imageUrl, $productId]
            : [$categoryId, $name, $description, $price, $oldPrice, $stock, $status, $productId]
        );
        flash('success', 'Product updated successfully.');
        redirect('products.php');
    }
}

// LOAD DATA
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$products   = db()->query(
    'SELECT p.*, c.name AS cat_name,
            (SELECT COUNT(*) FROM product_images pi WHERE pi.product_id = p.product_id) AS img_count
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     ORDER BY p.product_id DESC'
)->fetchAll();
?>

<!-- ── PAGE LAYOUT ─────────────────────────────────────────────────────── -->
<div style="position:static;display:flex;flex-direction:column;gap:16px;">

    <!-- ══ LEFT: ADD PRODUCT PANEL ══════════════════════════════════════════ -->
    <div style="position:sticky;top:76px;display:flex;flex-direction:column;gap:16px;">

        <!-- ADD FORM -->
        <form class="panel" method="post" enctype="multipart/form-data" style="padding:22px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">

            <div class="panel-title" style="font-size:.9rem;">
                <i class="bi bi-plus-circle-fill" style="color:var(--blue2);"></i> Add New Product
            </div>

            <div class="form-group">
                <label class="form-label">Category *</label>
                <select class="form-select" name="category_id" required>
                    <option value="">Select category…</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Product Name *</label>
                <input class="form-control" name="name" placeholder="e.g. Galaxy Nova X5 Pro" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="Full product description…"></textarea>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Price (Rs.) *</label>
                    <input class="form-control" type="number" step="0.01" min="1" name="price" placeholder="0.00" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Old Price (optional)</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="old_price" placeholder="Before discount">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Stock *</label>
                    <input class="form-control" type="number" min="0" name="stock" placeholder="0" value="0" required>
                </div>
            </div>

            <!-- MULTI-IMAGE UPLOAD -->
            <div class="form-group mt-3">
                <label class="form-label">
                    <i class="bi bi-images" style="color:var(--blue2);"></i>
                    Product Photos <small style="color:var(--text3);font-weight:400;">(select multiple)</small>
                </label>
                <div style="border:2px dashed var(--border);border-radius:10px;padding:18px;text-align:center;transition:border-color var(--t);cursor:pointer;position:relative;"
                     id="dropZone"
                     ondragover="event.preventDefault();this.style.borderColor='var(--blue)'"
                     ondragleave="this.style.borderColor='var(--border)'"
                     ondrop="handleDrop(event)">
                    <i class="bi bi-cloud-upload" style="font-size:1.6rem;color:var(--text3);display:block;margin-bottom:8px;"></i>
                    <p style="font-size:.8rem;color:var(--text3);margin-bottom:8px;">Drag & drop images here or</p>
                    <label style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;background:var(--blue-glow);border:1px solid rgba(59,130,246,.3);border-radius:8px;color:var(--blue2);font-size:.82rem;font-weight:600;cursor:pointer;">
                        <i class="bi bi-folder2-open"></i> Browse Files
                        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif"
                               id="imageInput" onchange="previewImages(this)" style="display:none;">
                    </label>
                    <p style="font-size:.7rem;color:var(--text3);margin-top:8px;">JPG, PNG, WEBP, GIF · Max 5 files</p>
                </div>

                <!-- Preview strip -->
                <div id="imagePreviewStrip" class="img-upload-preview" style="display:none;margin-top:10px;"></div>
            </div>

            <div class="form-group">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <button class="btn-primary w-100" style="justify-content:center;padding:12px;">
                <i class="bi bi-plus-lg"></i> Add Product
            </button>
        </form>
    </div>

    <!-- ══ RIGHT: PRODUCTS TABLE ════════════════════════════════════════════ -->
    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
            <div>
                <span class="section-label">Catalog</span>
                <h2 style="font-size:1.15rem;font-weight:800;margin:0;">
                    All Products
                    <span style="font-size:.82rem;color:var(--text3);font-weight:400;">(<?= count($products) ?>)</span>
                </h2>
            </div>
            <div style="display:flex;gap:8px;">
                <input type="search" id="productSearch" placeholder="Search products…"
                       class="form-control" style="width:200px;padding:8px 14px;font-size:.85rem;"
                       oninput="filterProducts(this.value)">
            </div>
        </div>

        <?php if (!$products): ?>
            <div class="empty-state">
                <i class="bi bi-box-seam"></i>
                <p>No products yet. Add your first product using the form.</p>
            </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;" id="productList">
        <?php foreach ($products as $product):
            // Load gallery images for this product
            $gallStmt = db()->prepare(
                'SELECT image_id, image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC'
            );
            $gallStmt->execute([$product['product_id']]);
            $gallImgs = $gallStmt->fetchAll();

            $primarySrc = null;
            if ($gallImgs) {
                $f = $gallImgs[0]['image_path'];
                $primarySrc = ($f && file_exists(__DIR__ . '/../' . $f)) ? '../' . $f : '../assets/images/product-placeholder.svg';
            } else {
                $primarySrc = '../' . product_image($product['image']);
            }

            $stock = (int) $product['stock'];
            $sc    = $stock <= 0 ? 'badge-cancelled' : ($stock <= 5 ? 'badge-pending' : 'badge-completed');
        ?>
            <div class="product-admin-row" data-name="<?= e(strtolower($product['name'])) ?>"
                 style="background:var(--card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">

                <!-- PRODUCT HEADER ROW -->
                <div style="display:flex;align-items:center;gap:14px;padding:14px 18px;">

                    <!-- Primary Image (clickable gallery preview) -->
                    <div style="position:relative;flex-shrink:0;">
                        <img src="<?= e($primarySrc) ?>"
                             alt="<?= e($product['name']) ?>"
                             style="width:72px;height:60px;object-fit:cover;border-radius:9px;border:1px solid var(--border);background:var(--bg2);cursor:pointer;transition:transform .2s;"
                             onclick="toggleGalleryPanel(<?= (int) $product['product_id'] ?>)"
                             onmouseover="this.style.transform='scale(1.05)'"
                             onmouseout="this.style.transform='scale(1)'"
                             onerror="this.src='../assets/images/product-placeholder.svg'"
                             title="Click to manage photos">
                        <?php if ($product['img_count'] > 0): ?>
                            <span style="position:absolute;bottom:-6px;right:-6px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:white;font-size:.62rem;font-weight:700;border-radius:20px;padding:2px 6px;border:2px solid var(--bg);">
                                <?= (int) $product['img_count'] ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Name + Category -->
                    <div style="flex:1;min-width:0;">
                        <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.92rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:3px;">
                            <?= e($product['name']) ?>
                        </div>
                        <div style="font-size:.75rem;color:var(--text3);">
                            <i class="bi <?= e(category_icon($product['cat_name'])) ?>" style="color:var(--blue2);margin-right:3px;"></i>
                            <?= e($product['cat_name']) ?>
                        </div>
                    </div>

                    <!-- Price -->
                    <div style="text-align:right;min-width:90px;">
                        <div style="font-size:.85rem;"><?= render_price_stack($product) ?></div>
                        <span class="badge <?= $sc ?>" style="font-size:.65rem;"><?= $stock ?> stock</span>
                    </div>

                    <!-- Status -->
                    <div><?= status_badge($product['status']) ?></div>

                    <!-- Actions -->
                    <div style="display:flex;gap:6px;flex-shrink:0;">
                        <button onclick="toggleEditPanel(<?= (int) $product['product_id'] ?>)"
                                title="Edit product"
                                style="display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;border:1px solid var(--border);background:var(--bg2);color:var(--text2);font-size:.8rem;cursor:pointer;transition:var(--t);"
                                onmouseover="this.style.borderColor='var(--blue)';this.style.color='var(--blue2)'"
                                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text2)'">
                            <i class="bi bi-pencil-fill"></i>
                        </button>
                        <button onclick="toggleGalleryPanel(<?= (int) $product['product_id'] ?>)"
                                title="Manage photos"
                                style="display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;border:1px solid var(--border);background:var(--bg2);color:var(--text2);font-size:.8rem;cursor:pointer;transition:var(--t);"
                                onmouseover="this.style.borderColor='var(--cyan)';this.style.color='var(--cyan)'"
                                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text2)'">
                            <i class="bi bi-images"></i>
                        </button>
                        <form method="post" onsubmit="return confirm('Permanently delete «<?= e(addslashes($product['name'])) ?>»?\nAll photos will also be deleted.')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_product">
                            <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                            <button type="submit" title="Delete"
                                    style="display:inline-flex;align-items:center;padding:7px 12px;border-radius:8px;border:1px solid rgba(239,68,68,.35);background:rgba(239,68,68,.06);color:var(--red);font-size:.8rem;cursor:pointer;transition:var(--t);"
                                    onmouseover="this.style.background='rgba(239,68,68,.15)'"
                                    onmouseout="this.style.background='rgba(239,68,68,.06)'">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ── EDIT PANEL (hidden) ── -->
                <div id="edit-<?= (int) $product['product_id'] ?>" style="display:none;border-top:1px solid var(--border);padding:18px;background:var(--bg);">
                    <div style="font-size:.75rem;color:var(--blue2);font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:14px;">
                        <i class="bi bi-pencil-fill"></i> Edit Product #<?= (int) $product['product_id'] ?>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div class="form-group" style="margin:0;">
                                <label class="form-label">Category</label>
                                <select class="form-select" name="category_id" style="font-size:.82rem;">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['category_id'] ?>"
                                            <?= (int) $cat['category_id'] === (int) $product['category_id'] ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" style="font-size:.82rem;">
                                    <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;grid-column:span 2;">
                                <label class="form-label">Product Name</label>
                                <input class="form-control" name="name" value="<?= e($product['name']) ?>" style="font-size:.85rem;" required>
                            </div>
                            <div class="form-group" style="margin:0;grid-column:span 2;">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="2" style="font-size:.82rem;"><?= e($product['description'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label">Price (Rs.)</label>
                                <input class="form-control" type="number" step="0.01" min="0" name="price" value="<?= e((string) $product['price']) ?>" style="font-size:.85rem;" required>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label">Old Price</label>
                                <input class="form-control" type="number" step="0.01" min="0" name="old_price" value="<?= e((string) ($product['old_price'] ?? '')) ?>" style="font-size:.85rem;">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label">Stock</label>
                                <input class="form-control" type="number" min="0" name="stock" value="<?= (int) $product['stock'] ?>" style="font-size:.85rem;" required>
                            </div>
                            <div class="form-group" style="margin:0;grid-column:span 2;">
                                <label class="form-label">Replace Cover Image <small style="color:var(--text3);">(optional)</small></label>
                                <input class="form-control" type="file" name="cover_image" accept="image/*" style="font-size:.82rem;padding:7px;">
                            </div>
                        </div>
                        <div style="margin-top:14px;display:flex;gap:10px;">
                            <button class="btn-primary" style="flex:1;justify-content:center;padding:10px;">
                                <i class="bi bi-check-lg"></i> Save Changes
                            </button>
                            <button type="button" onclick="toggleEditPanel(<?= (int) $product['product_id'] ?>)"
                                    class="btn-secondary" style="padding:10px 18px;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>

                <!-- ── GALLERY PANEL (hidden) ── -->
                <div id="gallery-<?= (int) $product['product_id'] ?>" style="display:none;border-top:1px solid var(--border);padding:18px;background:var(--bg);">
                    <div style="font-size:.75rem;color:var(--cyan);font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:14px;">
                        <i class="bi bi-images"></i> Photo Gallery — <?= (int) $product['img_count'] ?> image<?= $product['img_count'] != 1 ? 's' : '' ?>
                    </div>

                    <!-- Existing images grid -->
                    <?php if ($gallImgs): ?>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;" id="gallGrid-<?= (int) $product['product_id'] ?>">
                        <?php foreach ($gallImgs as $gi):
                            $gSrc = ($gi['image_path'] && file_exists(__DIR__ . '/../' . $gi['image_path']))
                                    ? '../' . $gi['image_path']
                                    : '../assets/images/product-placeholder.svg';
                        ?>
                            <div style="position:relative;width:80px;height:68px;border-radius:8px;overflow:hidden;border:1px solid var(--border);flex-shrink:0;group;">
                                <img src="<?= e($gSrc) ?>" alt=""
                                     style="width:100%;height:100%;object-fit:cover;display:block;"
                                     onerror="this.src='../assets/images/product-placeholder.svg'">
                                <!-- Delete overlay -->
                                <form method="post"
                                      onsubmit="return confirm('Remove this photo?')"
                                      style="position:absolute;inset:0;background:rgba(0,0,0,0);display:flex;align-items:center;justify-content:center;transition:background .2s;"
                                      onmouseover="this.style.background='rgba(0,0,0,.55)';this.querySelector('button').style.opacity='1'"
                                      onmouseout="this.style.background='rgba(0,0,0,0)';this.querySelector('button').style.opacity='0'">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_image">
                                    <input type="hidden" name="image_id" value="<?= (int) $gi['image_id'] ?>">
                                    <button type="submit"
                                            style="background:var(--red);border:none;color:white;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;cursor:pointer;opacity:0;transition:opacity .2s;">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                        <div style="color:var(--text3);font-size:.82rem;font-style:italic;margin-bottom:14px;">
                            No gallery photos yet. Upload some below.
                        </div>
                    <?php endif; ?>

                    <!-- Upload more images -->
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="upload_images">
                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:var(--cyan-soft);border:1px solid rgba(34,211,238,.3);border-radius:8px;color:var(--cyan);font-size:.82rem;font-weight:600;cursor:pointer;transition:var(--t);"
                                   onmouseover="this.style.background='rgba(34,211,238,.2)'" onmouseout="this.style.background='var(--cyan-soft)'">
                                <i class="bi bi-upload"></i> Select More Photos
                                <input type="file" name="extra_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif"
                                       style="display:none;" onchange="previewGallery(this, <?= (int) $product['product_id'] ?>)">
                            </label>
                            <button class="btn-primary btn-sm">
                                <i class="bi bi-cloud-upload"></i> Upload
                            </button>
                            <span style="font-size:.72rem;color:var(--text3);">JPG, PNG, WEBP, GIF</span>
                        </div>
                        <!-- Preview for this product -->
                        <div id="extraPreview-<?= (int) $product['product_id'] ?>" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;"></div>
                    </form>
                </div>

            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
@media (max-width: 1100px) {
    div[style*="grid-template-columns:360px 1fr"] { grid-template-columns: 1fr !important; }
    div[style*="position:sticky;top:76px"] { position: static !important; }
}
</style>

<script>
// Panel toggles
function closeAllPanels(type, exceptId) {
    document.querySelectorAll('[id^="' + type + '-"]').forEach(function(el) {
        if (el.id !== type + '-' + exceptId) el.style.display = 'none';
    });
}

function toggleEditPanel(id) {
    closeAllPanels('edit', id);
    closeAllPanels('gallery', null); // close all gallery panels
    var el = document.getElementById('edit-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

function toggleGalleryPanel(id) {
    closeAllPanels('gallery', id);
    closeAllPanels('edit', null); // close all edit panels
    var el = document.getElementById('gallery-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

// Image preview for new product form
function previewImages(input) {
    var strip = document.getElementById('imagePreviewStrip');
    strip.innerHTML = '';
    strip.style.display = 'none';
    if (!input.files || !input.files.length) return;

    strip.style.display = 'flex';
    Array.from(input.files).slice(0, 8).forEach(function(file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:64px;height:52px;object-fit:cover;border-radius:7px;border:1px solid var(--border);';
            strip.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
    // Update drop zone appearance
    var dz = document.getElementById('dropZone');
    dz.style.borderColor = 'var(--blue)';
    dz.querySelector('p:first-of-type').textContent = input.files.length + ' file(s) selected';
}

// Drag & drop
function handleDrop(event) {
    event.preventDefault();
    document.getElementById('dropZone').style.borderColor = 'var(--border)';
    var input = document.getElementById('imageInput');
    input.files = event.dataTransfer.files;
    previewImages(input);
}

// Gallery extra preview
function previewGallery(input, productId) {
    var strip = document.getElementById('extraPreview-' + productId);
    strip.innerHTML = '';
    if (!input.files || !input.files.length) return;
    Array.from(input.files).slice(0, 8).forEach(function(file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var wrap = document.createElement('div');
            wrap.style.cssText = 'position:relative;width:64px;height:52px;';
            var img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:64px;height:52px;object-fit:cover;border-radius:7px;border:1px solid rgba(34,211,238,.3);';
            wrap.appendChild(img);
            strip.appendChild(wrap);
        };
        reader.readAsDataURL(file);
    });
}

// Product search filter
function filterProducts(query) {
    var q = query.toLowerCase().trim();
    document.querySelectorAll('.product-admin-row').forEach(function(row) {
        var name = row.getAttribute('data-name') || '';
        row.style.display = (!q || name.includes(q)) ? 'block' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
