<?php
require_once __DIR__ . '/includes/db.php';
header('Content-Type: application/json; charset=UTF-8');

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = db()->prepare(
    'SELECT p.product_id, p.name, p.price, p.image, c.name AS category_name,
            COALESCE(
                (SELECT pi2.image_path FROM product_images pi2 WHERE pi2.product_id = p.product_id ORDER BY pi2.sort_order ASC LIMIT 1),
                p.image
            ) AS display_img
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.status = "active" AND (p.name LIKE ? OR p.description LIKE ?)
     ORDER BY p.name ASC LIMIT 6'
);
$stmt->execute(["%$q%", "%$q%"]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$out = [];
foreach ($results as $r) {
    $img = $r['display_img'] ?? $r['image'] ?? null;
    $out[] = [
        'id'       => (int) $r['product_id'],
        'name'     => $r['name'],
        'price'    => 'Rs. ' . number_format((float) $r['price'], 2),
        'category' => $r['category_name'],
        'img'      => ($img && file_exists(__DIR__ . '/' . $img)) ? $img : 'assets/images/product-placeholder.svg',
        'url'      => 'product.php?id=' . (int) $r['product_id'],
    ];
}

echo json_encode($out);
