<?php
// Handles both full-page search and AJAX JSON search
require_once __DIR__ . '/includes/functions.php';

$q = trim($_GET['q'] ?? '');

// AJAX / JSON mode
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    if (strlen($q) < 2) { echo json_encode([]); exit; }

    $stmt = db()->prepare(
        'SELECT p.product_id, p.name, p.price, p.stock,
                c.name AS cat_name,
                COALESCE(
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.sort_order ASC LIMIT 1),
                    p.image
                ) AS img
         FROM products p
         JOIN categories c ON c.category_id = p.category_id
         WHERE p.status = "active" AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
         ORDER BY p.product_id DESC LIMIT 6'
    );
    $stmt->execute(["%$q%", "%$q%", "%$q%"]);
    $results = $stmt->fetchAll();

    $out = [];
    foreach ($results as $r) {
        $img = ($r['img'] && file_exists(__DIR__ . '/' . $r['img'])) ? $r['img'] : 'assets/images/product-placeholder.svg';
        $out[] = [
            'id'    => (int) $r['product_id'],
            'name'  => $r['name'],
            'price' => 'Rs. ' . number_format((float) $r['price'], 2),
            'cat'   => $r['cat_name'],
            'stock' => (int) $r['stock'],
            'img'   => $img,
            'url'   => 'product.php?id=' . (int) $r['product_id'],
        ];
    }
    echo json_encode($out);
    exit;
}

// Full-page search — redirect to products.php with query
header('Location: products.php?q=' . urlencode($q));
exit;
