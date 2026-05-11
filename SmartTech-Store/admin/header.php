<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$adminUser = current_user();
// No closing ?> before HTML — prevents headers already sent error
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? 'Admin') ?> | SmartTech Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="admin-layout">

<!-- SIDEBAR -->
<aside class="admin-sidebar">
    <div class="sidebar-logo">
        <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
        SmartTech Admin
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Overview</div>
        <a href="index.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="sidebar-section-label">Catalog</div>
        <a href="products.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'products.php' ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> Products
        </a>

        <div class="sidebar-section-label">Commerce</div>
        <a href="orders.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'orders.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> Orders
        </a>
        <a href="coupons.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'coupons.php' ? 'active' : '' ?>">
            <i class="bi bi-ticket-perforated-fill"></i> Coupons
        </a>
        <a href="users.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Users
        </a>

        <div class="sidebar-section-label">Security</div>
        <a href="password_resets.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'password_resets.php' ? 'active' : '' ?>">
            <i class="bi bi-key-fill"></i> Reset Requests
        </a>
    </nav>
    <div class="sidebar-footer">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
            <div style="width:32px;height:32px;background:var(--gradient-blue);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;color:white;font-size:.9rem;flex-shrink:0;">
                <?= strtoupper(substr($adminUser['name'], 0, 1)) ?>
            </div>
            <div>
                <div style="font-size:.82rem;font-weight:600;color:var(--text-primary);"><?= e(explode(' ', $adminUser['name'])[0]) ?></div>
                <div style="font-size:.72rem;color:var(--text-muted);">Administrator</div>
            </div>
        </div>
        <div style="display:grid;gap:6px;">
            <a href="../index.php" class="sidebar-link" style="font-size:.8rem;"><i class="bi bi-shop"></i> View Storefront</a>
            <a href="../logout.php" class="sidebar-link" style="font-size:.8rem;color:var(--red);"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
        </div>
    </div>
</aside>

<!-- MAIN -->
<div class="admin-main">
    <div class="admin-topbar">
        <span class="admin-page-title"><?= e($page_title ?? 'Dashboard') ?></span>
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="../products.php" class="btn-secondary btn-sm" target="_blank"><i class="bi bi-arrow-up-right"></i> Live Store</a>
        </div>
    </div>
    <div class="admin-content">
    <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($msg) ?></div>
    <?php endif; ?>
