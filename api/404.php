<?php
$page_title = '404 — Page Not Found';
http_response_code(404);
require_once __DIR__ . '/includes/header.php';
?>
<div class="error-page">
    <div class="fade-up">
        <div class="error-code">404</div>
        <h1 style="font-family:'Outfit',sans-serif;font-weight:900;font-size:1.8rem;letter-spacing:-.03em;margin-bottom:12px;">Page Not Found</h1>
        <p style="color:var(--text2);max-width:400px;margin:0 auto 32px;line-height:1.7;">
            The page you're looking for doesn't exist or may have been moved.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="index.php" class="btn-primary btn-lg"><i class="bi bi-house-fill"></i> Back to Home</a>
            <a href="products.php" class="btn-secondary" style="padding:13px 24px;"><i class="bi bi-bag2"></i> Browse Products</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
