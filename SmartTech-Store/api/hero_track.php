<?php
require_once __DIR__ . '/includes/functions.php';
ensure_hero_banner_schema();

$id = max(0, (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
$action = $_GET['action'] ?? $_POST['action'] ?? 'view';

if ($id > 0) {
    if ($action === 'click') {
        db()->prepare('UPDATE hero_banners SET clicks = clicks + 1 WHERE id = ?')->execute([$id]);
        $_SESSION['hero_banner_click_id'] = $id;
    } elseif ($action === 'conversion') {
        db()->prepare('UPDATE hero_banners SET conversions = conversions + 1 WHERE id = ?')->execute([$id]);
    } else {
        db()->prepare('UPDATE hero_banners SET views = views + 1 WHERE id = ?')->execute([$id]);
    }
}

if ($action === 'click') {
    $to = trim((string) ($_GET['to'] ?? 'products.php'));
    if ($to === '' || preg_match('/^\s*(https?:)?\/\//i', $to) || str_contains($to, "\n") || str_contains($to, "\r")) {
        $to = 'products.php';
    }
    redirect($to);
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['ok' => true]);
