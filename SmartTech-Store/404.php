<?php
$page_title = 'Page Not Found';
require_once __DIR__ . '/includes/header.php';
http_response_code(404);
?>
<div class="container" style="padding:100px 24px;text-align:center;">
    <div style="max-width:480px;margin:0 auto;">
        <div style="font-family:'Syne',sans-serif;font-size:8rem;font-weight:800;color:var(--navy-border);line-height:1;margin-bottom:0;letter-spacing:-.04em;">404</div>
        <div style="width:60px;height:3px;background:var(--gradient-blue);border-radius:2px;margin:0 auto 24px;"></div>
        <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:10px;">Page Not Found</h1>
        <p style="color:var(--text-muted);font-size:.95rem;line-height:1.7;margin-bottom:32px;">
            The page you're looking for doesn't exist or may have been moved. Let's get you back to shopping.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="index.php" class="btn-primary btn-lg"><i class="bi bi-house-fill"></i> Go Home</a>
            <a href="products.php" class="btn-secondary btn-lg"><i class="bi bi-bag2"></i> Browse Products</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
