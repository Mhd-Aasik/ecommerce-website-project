<?php
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/functions.php';
$user        = current_user();
$cartCount   = cart_count();
$currentPage = basename($_SERVER['PHP_SELF']);
?><!doctype html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
    <meta name="description" content="SmartTech — Sri Lanka's #1 electronics store.">
    <meta name="theme-color" content="#04060e">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script>(function(){var t=localStorage.getItem('st-theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script>
    <style>
    /* NAVBAR — COMPLETE PROFESSIONAL REBUILD */
    .smartnav {
        position: sticky; top: 0; z-index: 1000;
        background: rgba(4,6,14,0.96);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        border-bottom: 1px solid rgba(255,255,255,0.07);
        height: 64px;
    }
    [data-theme="light"] .smartnav {
        background: rgba(255,255,255,0.97);
        border-bottom-color: rgba(0,0,0,0.08);
        box-shadow: 0 1px 20px rgba(0,0,0,0.06);
    }

    .nav-inner {
        max-width: 1360px; margin: 0 auto;
        padding: 0 24px;
        height: 64px;
        display: flex; align-items: center; gap: 0;
    }

    /* ── BRAND ── */
    .brand {
        display: flex; align-items: center; gap: 9px;
        text-decoration: none; flex-shrink: 0;
        margin-right: 28px;
    }
    .brand-icon {
        width: 36px; height: 36px;
        background: linear-gradient(135deg, #3b82f6, #06b6d4);
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 1rem; flex-shrink: 0;
        box-shadow: 0 0 16px rgba(59,130,246,0.4);
    }
    .brand-name {
        font-family: 'Outfit', sans-serif;
        font-weight: 900; font-size: 1.15rem;
        color: #fff; letter-spacing: -0.02em;
        white-space: nowrap;
    }
    [data-theme="light"] .brand-name { color: #0f172a; }

    /* ── NAV LINKS ── */
    .nav-links {
        display: flex; align-items: center;
        list-style: none; gap: 2px;
        margin: 0; padding: 0; flex: 1;
    }
    .nav-link {
        display: inline-flex; align-items: center;
        padding: 7px 12px; border-radius: 8px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 0.875rem; font-weight: 600;
        color: rgba(255,255,255,0.55);
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.18s ease;
        border: 1px solid transparent;
    }
    .nav-link:hover {
        color: rgba(255,255,255,0.92);
        background: rgba(255,255,255,0.06);
    }
    .nav-link.active {
        color: #60a5fa;
        background: rgba(59,130,246,0.1);
        border-color: rgba(59,130,246,0.18);
    }
    .nav-admin {
        color: rgba(251,146,60,0.85) !important;
    }
    .nav-admin:hover {
        background: rgba(249,115,22,0.1) !important;
        color: #fb923c !important;
    }
    .admin-pill {
        margin-left: 5px;
        font-size: 0.6rem; font-weight: 800;
        letter-spacing: 0.06em;
        background: rgba(249,115,22,0.15);
        color: #fb923c;
        border: 1px solid rgba(249,115,22,0.3);
        border-radius: 12px; padding: 1px 6px;
        vertical-align: middle;
        font-family: 'Outfit', sans-serif;
    }
    /* light mode nav */
    [data-theme="light"] .nav-link { color: #475569; }
    [data-theme="light"] .nav-link:hover { color: #0f172a; background: rgba(0,0,0,0.04); }
    [data-theme="light"] .nav-link.active { color: #1d4ed8; background: rgba(37,99,235,0.08); border-color: rgba(37,99,235,0.18); }
    [data-theme="light"] .nav-admin { color: #c2410c !important; }
    [data-theme="light"] .admin-pill { background: rgba(234,88,12,0.1); color: #c2410c; border-color: rgba(234,88,12,0.25); }

    /* ── NAV ACTIONS (right side) ── */
    .nav-actions {
        display: flex; align-items: center;
        gap: 8px; margin-left: auto; flex-shrink: 0;
    }

    /* ── SEARCH BOX ── */
    .nav-search-box {
        display: flex; align-items: center;
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 10px;
        padding: 0 12px;
        height: 38px;
        transition: all 0.2s ease;
        gap: 8px;
    }
    .nav-search-box:focus-within {
        background: rgba(59,130,246,0.08);
        border-color: rgba(59,130,246,0.35);
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    }
    .nav-search-icon { color: rgba(255,255,255,0.35); font-size: 0.85rem; flex-shrink: 0; }
    .nav-search-input {
        background: transparent; border: none; outline: none;
        color: #fff; font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 0.855rem; width: 180px;
    }
    .nav-search-input::placeholder { color: rgba(255,255,255,0.35); }
    [data-theme="light"] .nav-search-box { background: #f1f5f9; border-color: rgba(0,0,0,0.1); }
    [data-theme="light"] .nav-search-box:focus-within { background: #fff; border-color: rgba(37,99,235,0.4); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
    [data-theme="light"] .nav-search-icon { color: #94a3b8; }
    [data-theme="light"] .nav-search-input { color: #0f172a; }
    [data-theme="light"] .nav-search-input::placeholder { color: #94a3b8; }

    /* ── ICON BUTTON (mobile search) ── */
    .nav-icon-btn {
        width: 38px; height: 38px;
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,0.55); font-size: 0.95rem;
        cursor: pointer; transition: all 0.18s;
        flex-shrink: 0;
    }
    .nav-icon-btn:hover { background: rgba(255,255,255,0.1); color: #fff; }
    [data-theme="light"] .nav-icon-btn { background: #f1f5f9; border-color: rgba(0,0,0,0.1); color: #64748b; }
    [data-theme="light"] .nav-icon-btn:hover { background: #e2e8f0; color: #0f172a; }

    /* ── THEME TOGGLE ── */
    .theme-toggle-btn {
        position: relative; width: 52px; height: 28px;
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.14);
        border-radius: 14px; cursor: pointer;
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 6px; flex-shrink: 0; outline: none;
        transition: all 0.25s ease;
    }
    .theme-toggle-btn:hover { background: rgba(255,255,255,0.12); }
    .theme-toggle-btn:focus-visible { box-shadow: 0 0 0 3px rgba(59,130,246,0.4); }
    .theme-icon-sun  { font-size: 11px; color: #fbbf24; z-index: 1; line-height: 1; }
    .theme-icon-moon { font-size: 11px; color: #a5b4fc; z-index: 1; line-height: 1; }
    .theme-toggle-thumb {
        position: absolute; top: 3px; left: 3px;
        width: 20px; height: 20px; border-radius: 50%;
        background: linear-gradient(135deg, #6366f1, #4f46e5);
        box-shadow: 0 2px 8px rgba(99,102,241,0.55);
        z-index: 2;
        transition: transform 0.3s cubic-bezier(0.34,1.56,0.64,1), background 0.3s ease, box-shadow 0.3s ease;
    }
    [data-theme="dark"]  .theme-toggle-thumb { transform: translateX(0); }
    [data-theme="light"] .theme-toggle-thumb {
        transform: translateX(24px);
        background: linear-gradient(135deg, #f59e0b, #d97706);
        box-shadow: 0 2px 8px rgba(245,158,11,0.55);
    }
    [data-theme="light"] .theme-toggle-btn { background: rgba(0,0,0,0.06); border-color: rgba(0,0,0,0.12); }

    /* ── CART BUTTON ── */
    .nav-cart-btn {
        position: relative;
        display: inline-flex; align-items: center; gap: 7px;
        padding: 8px 16px 8px 13px;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        border: none; border-radius: 22px;
        color: #fff !important; text-decoration: none;
        font-family: 'Outfit', sans-serif;
        font-size: 0.875rem; font-weight: 700;
        letter-spacing: 0.01em;
        transition: all 0.2s ease;
        box-shadow: 0 4px 18px rgba(59,130,246,0.38);
        flex-shrink: 0; white-space: nowrap;
    }
    .nav-cart-btn:hover {
        background: linear-gradient(135deg, #60a5fa, #3b82f6);
        box-shadow: 0 6px 26px rgba(59,130,246,0.58);
        transform: translateY(-1px); color: #fff !important;
    }
    .nav-cart-btn i { font-size: 0.95rem; }
    .nav-cart-label { font-weight: 700; }
    .nav-cart-badge {
        position: absolute; top: -7px; right: -7px;
        background: linear-gradient(135deg, #f97316, #ef4444);
        color: #fff; font-family: 'Outfit', sans-serif;
        font-size: 0.6rem; font-weight: 900;
        min-width: 19px; height: 19px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        border: 2px solid var(--bg); padding: 0 3px;
        animation: cartPulse 2.5s ease infinite;
    }
    @keyframes cartPulse {
        0%,100% { box-shadow: 0 2px 6px rgba(239,68,68,0.4); }
        50%      { box-shadow: 0 2px 14px rgba(239,68,68,0.7); }
    }
    [data-theme="light"] .nav-cart-badge { border-color: #f0f4ff; }

    /* ── USER BUTTON ── */
    .nav-user-wrap { position: relative; }
    .nav-user-btn {
        display: flex; align-items: center; gap: 8px;
        padding: 5px 12px 5px 5px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 24px; cursor: pointer;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 0.855rem; font-weight: 600;
        color: rgba(255,255,255,0.8);
        transition: all 0.18s ease;
    }
    .nav-user-btn:hover { background: rgba(255,255,255,0.09); color: #fff; border-color: rgba(255,255,255,0.16); }
    .nav-user-avatar {
        width: 26px; height: 26px;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-family: 'Outfit', sans-serif; font-size: 0.72rem;
        font-weight: 800; color: #fff; flex-shrink: 0;
    }
    .nav-user-name { max-width: 90px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .nav-user-chevron { font-size: 0.55rem; color: rgba(255,255,255,0.35); margin-left: 2px; }
    [data-theme="light"] .nav-user-btn { background: #f1f5f9; border-color: rgba(0,0,0,0.1); color: #475569; }
    [data-theme="light"] .nav-user-btn:hover { background: #e2e8f0; color: #0f172a; border-color: rgba(0,0,0,0.14); }
    [data-theme="light"] .nav-user-chevron { color: #94a3b8; }

    /* ── USER DROPDOWN ── */
    .user-dropdown {
        position: absolute; top: calc(100% + 8px); right: 0;
        width: 210px;
        background: #0e1526;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.7), 0 0 0 1px rgba(255,255,255,0.04);
        z-index: 1500; overflow: hidden;
        display: none;
        animation: ddSlide 0.15s ease;
    }
    .user-dropdown.open { display: block; }
    @keyframes ddSlide { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:none; } }
    .user-dropdown a {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 14px; color: rgba(255,255,255,0.6);
        font-size: 0.84rem; text-decoration: none;
        transition: all 0.15s;
    }
    .user-dropdown a:hover { background: rgba(255,255,255,0.05); color: #fff; }
    .user-dropdown a i { width: 16px; text-align: center; color: rgba(255,255,255,0.35); font-size: 0.9rem; }
    .user-dropdown a:hover i { color: #60a5fa; }
    .ud-header { padding: 12px 14px; border-bottom: 1px solid rgba(255,255,255,0.07); }
    .ud-name { font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 0.875rem; color: #fff; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ud-email { font-size: 0.72rem; color: rgba(255,255,255,0.3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ud-divider { border-top: 1px solid rgba(255,255,255,0.07); padding: 4px; }
    .ud-logout { color: rgba(248,113,113,0.8) !important; }
    .ud-logout:hover { background: rgba(239,68,68,0.08) !important; color: #f87171 !important; }
    .ud-logout i { color: rgba(248,113,113,0.5) !important; }
    .ud-logout:hover i { color: #f87171 !important; }
    [data-theme="light"] .user-dropdown { background: #fff; border-color: rgba(0,0,0,0.1); box-shadow: 0 16px 50px rgba(0,0,0,0.15); }
    [data-theme="light"] .user-dropdown a { color: #475569; }
    [data-theme="light"] .user-dropdown a:hover { background: #f8faff; color: #0f172a; }
    [data-theme="light"] .user-dropdown a i { color: #94a3b8; }
    [data-theme="light"] .user-dropdown a:hover i { color: #2563eb; }
    [data-theme="light"] .ud-header { border-bottom-color: rgba(0,0,0,0.07); }
    [data-theme="light"] .ud-name { color: #0f172a; }
    [data-theme="light"] .ud-email { color: #94a3b8; }
    [data-theme="light"] .ud-divider { border-top-color: rgba(0,0,0,0.07); }
    [data-theme="light"] .ud-logout { color: #dc2626 !important; }
    [data-theme="light"] .ud-logout:hover { background: rgba(220,38,38,0.06) !important; }
    [data-theme="light"] .ud-logout i { color: rgba(220,38,38,0.6) !important; }

    /* ── SEARCH DROPDOWN ── */
    .search-wrapper { position: relative; }
    .search-dropdown {
        position: absolute; top: calc(100% + 8px); left: 0; right: 0;
        min-width: 320px;
        background: #0e1526;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.7);
        z-index: 2000; display: none; overflow: hidden;
    }
    .search-dropdown.open { display: block; animation: ddSlide .15s ease; }
    .sd-item { display:flex; align-items:center; gap:12px; padding:10px 14px; text-decoration:none; color:rgba(255,255,255,0.7); border-bottom:1px solid rgba(255,255,255,0.05); transition:background .15s; outline:none; }
    .sd-item:last-of-type { border-bottom:none; }
    .sd-item:hover,.sd-item:focus { background:rgba(59,130,246,0.08); color:#fff; }
    .sd-img { width:40px; height:34px; object-fit:cover; border-radius:7px; border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.04); flex-shrink:0; }
    .sd-name { font-family:'Outfit',sans-serif; font-size:.82rem; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; flex:1; min-width:0; color:#e2e8f0; }
    .sd-meta { font-size:.7rem; color:rgba(255,255,255,0.3); margin-top:1px; }
    .sd-price { font-family:'Outfit',sans-serif; font-weight:800; font-size:.82rem; color:#60a5fa; flex-shrink:0; }
    .sd-footer { padding:9px 14px; background:rgba(0,0,0,0.2); border-top:1px solid rgba(255,255,255,0.06); font-size:.73rem; color:rgba(255,255,255,0.35); text-align:center; }
    .sd-footer a { color:#60a5fa; font-weight:600; text-decoration:none; }
    .sd-loading,.sd-empty { padding:20px; text-align:center; color:rgba(255,255,255,0.3); font-size:.82rem; }
    .sd-loading i { animation:spin .7s linear infinite; display:block; font-size:1.2rem; margin-bottom:6px; }
    @keyframes spin { to { transform:rotate(360deg); } }
    [data-theme="light"] .search-dropdown { background:#fff; border-color:rgba(0,0,0,0.1); box-shadow:0 16px 50px rgba(0,0,0,0.14); }
    [data-theme="light"] .sd-item { color:#475569; border-bottom-color:rgba(0,0,0,0.05); }
    [data-theme="light"] .sd-item:hover { background:rgba(37,99,235,0.05); color:#0f172a; }
    [data-theme="light"] .sd-name { color:#0f172a; }
    [data-theme="light"] .sd-meta { color:#94a3b8; }
    [data-theme="light"] .sd-price { color:#1d4ed8; }
    [data-theme="light"] .sd-footer { background:#f8faff; border-top-color:rgba(0,0,0,0.06); color:#94a3b8; }

    /* ── NAV TOGGLE (mobile) ── */
    .nav-toggle { display:none; width:38px; height:38px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1); border-radius:10px; align-items:center; justify-content:center; color:rgba(255,255,255,0.7); font-size:1.1rem; cursor:pointer; transition:all .18s; flex-shrink:0; }
    .nav-toggle:hover { background:rgba(255,255,255,0.1); color:#fff; }
    [data-theme="light"] .nav-toggle { background:#f1f5f9; border-color:rgba(0,0,0,0.1); color:#475569; }
    [data-theme="light"] .nav-toggle:hover { background:#e2e8f0; color:#0f172a; }

    /* ── MOBILE SEARCH BAR ── */
    .mobile-search-bar { display:none; padding:10px 16px; border-bottom:1px solid rgba(255,255,255,0.07); background:rgba(4,6,14,0.98); }
    .mobile-search-bar.open { display:block; }
    [data-theme="light"] .mobile-search-bar { background:#fff; border-bottom-color:rgba(0,0,0,0.08); }

    /* ── RESPONSIVE ── */
    @media (max-width: 1024px) {
        .nav-links { display:none; }
        .nav-toggle { display:flex; }
        #searchWrapper .nav-search-box { display:none !important; }
        #mobileSearchBtn { display:flex !important; }
        .nav-inner { position:relative; }
        .nav-cart-label { display:none; }
        .nav-cart-btn { padding:9px 11px; border-radius:12px; }
        .nav-user-name { display:none; }
        .nav-user-chevron { display:none; }
        .nav-user-btn { padding:5px; border-radius:50%; }
        /* Desktop user-dropdown avatar button is hidden on mobile — its
           account links live inside the sliding drawer instead. */
        .nav-user-wrap { display:none; }
    }

    /* ── EXTRA-NARROW PHONES: keep nav-actions from overflowing so the
       hamburger button always stays visible and tappable ── */
    @media (max-width: 420px) {
        .nav-inner { padding: 0 12px; gap: 4px; }
        .nav-actions { gap: 3px; }
        .brand { margin-right: 8px; }
        .brand-name { display: none; }
        .theme-toggle-btn { transform: scale(.82); margin: 0 -5px; }
    }

    /* ══════════════════════════════════════════════════════════════
       MOBILE DRAWER — slides in from the left, ChatGPT-style
       ══════════════════════════════════════════════════════════════ */
    .mobile-drawer-overlay {
        position: fixed; inset: 0;
        background: rgba(4,6,14,0.6);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        z-index: 1999;
        opacity: 0;
        pointer-events: none;
        transition: opacity .25s ease;
    }
    .mobile-drawer-overlay.open { opacity: 1; pointer-events: all; }

    .mobile-drawer {
        position: fixed; top: 0; left: 0; bottom: 0;
        width: 300px; max-width: 84vw;
        background: #0a0e1a;
        border-right: 1px solid rgba(255,255,255,0.08);
        z-index: 2000;
        display: flex; flex-direction: column;
        transform: translateX(-100%);
        transition: transform .3s cubic-bezier(.4,0,.2,1);
        box-shadow: 20px 0 60px rgba(0,0,0,0.4);
        overflow-y: auto;
    }
    .mobile-drawer.open { transform: translateX(0); }
    [data-theme="light"] .mobile-drawer { background: #fff; border-right-color: rgba(0,0,0,0.08); }

    .mobile-drawer-head {
        display: flex; align-items: center; justify-content: space-between;
        padding: 18px 16px; flex-shrink: 0;
        border-bottom: 1px solid rgba(255,255,255,0.07);
    }
    [data-theme="light"] .mobile-drawer-head { border-bottom-color: rgba(0,0,0,0.07); }
    .mobile-drawer-brand { display: flex; align-items: center; gap: 9px; text-decoration: none; }
    .mobile-drawer-brand span { font-family:'Outfit',sans-serif; font-weight:900; font-size:1.05rem; color:#fff; letter-spacing:-.02em; }
    [data-theme="light"] .mobile-drawer-brand span { color:#0f172a; }
    .mobile-drawer-close {
        width: 34px; height: 34px; border-radius: 10px;
        background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
        color: rgba(255,255,255,0.7); display:flex; align-items:center; justify-content:center;
        cursor: pointer; transition: all .18s;
    }
    .mobile-drawer-close:hover { background: rgba(255,255,255,0.12); color:#fff; }
    [data-theme="light"] .mobile-drawer-close { background:#f1f5f9; border-color:rgba(0,0,0,0.1); color:#475569; }
    [data-theme="light"] .mobile-drawer-close:hover { background:#e2e8f0; color:#0f172a; }

    .mobile-drawer-user {
        display: flex; align-items: center; gap: 12px;
        padding: 16px; margin: 12px 12px 0;
        background: rgba(59,130,246,0.08);
        border: 1px solid rgba(59,130,246,0.18);
        border-radius: 14px; flex-shrink: 0;
    }
    .mobile-drawer-avatar {
        width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0;
        background: linear-gradient(135deg,#3b82f6,#06b6d4);
        display:flex; align-items:center; justify-content:center;
        color:#fff; font-weight:800; font-size:1.05rem;
    }
    .mobile-drawer-uname { font-family:'Plus Jakarta Sans',sans-serif; font-weight:700; font-size:.92rem; color:#fff; }
    [data-theme="light"] .mobile-drawer-uname { color:#0f172a; }
    .mobile-drawer-uemail { font-size:.76rem; color:rgba(255,255,255,0.45); margin-top:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    [data-theme="light"] .mobile-drawer-uemail { color:#64748b; }

    .mobile-drawer-links {
        display: flex; flex-direction: column; gap: 2px;
        padding: 14px 12px; flex: 1;
    }
    .mobile-drawer-link {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 14px; border-radius: 11px;
        font-family:'Plus Jakarta Sans',sans-serif; font-weight: 600; font-size: .92rem;
        color: rgba(255,255,255,0.68); text-decoration: none;
        transition: all .15s ease;
    }
    .mobile-drawer-link i { width: 20px; text-align: center; font-size: 1rem; color: rgba(255,255,255,0.4); }
    .mobile-drawer-link:hover { background: rgba(255,255,255,0.06); color: #fff; }
    .mobile-drawer-link:hover i { color: #60a5fa; }
    .mobile-drawer-link.active { background: rgba(59,130,246,0.12); color: #60a5fa; }
    .mobile-drawer-link.active i { color: #60a5fa; }
    .mobile-drawer-admin { color: #fbbf24 !important; }
    .mobile-drawer-admin i { color: #fbbf24 !important; }
    [data-theme="light"] .mobile-drawer-link { color: #475569; }
    [data-theme="light"] .mobile-drawer-link i { color: #94a3b8; }
    [data-theme="light"] .mobile-drawer-link:hover { background: #f8faff; color: #0f172a; }
    [data-theme="light"] .mobile-drawer-link.active { background: rgba(37,99,235,0.1); color: #2563eb; }
    [data-theme="light"] .mobile-drawer-link.active i { color: #2563eb; }

    .mobile-drawer-divider { height: 1px; background: rgba(255,255,255,0.07); margin: 6px 14px; }
    [data-theme="light"] .mobile-drawer-divider { background: rgba(0,0,0,0.07); }

    .mobile-drawer-footer { padding: 14px 12px 18px; flex-shrink: 0; border-top: 1px solid rgba(255,255,255,0.07); }
    [data-theme="light"] .mobile-drawer-footer { border-top-color: rgba(0,0,0,0.07); }

    .mobile-drawer-theme {
        width: 100%; display: flex; align-items: center; justify-content: space-between;
        padding: 11px 14px; border-radius: 11px; margin-bottom: 8px;
        background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08);
        color: rgba(255,255,255,0.75); font-family:'Plus Jakarta Sans',sans-serif; font-weight:600; font-size:.86rem;
        cursor: pointer;
    }
    .mobile-drawer-theme i { margin-right: 8px; color: #60a5fa; }
    [data-theme="light"] .mobile-drawer-theme { background:#f1f5f9; border-color:rgba(0,0,0,0.08); color:#475569; }

    .mobile-drawer-logout {
        display: flex; align-items: center; gap: 10px;
        padding: 11px 14px; border-radius: 11px;
        color: #f87171; text-decoration: none; font-weight: 600; font-size: .9rem;
        background: rgba(248,113,113,0.08);
    }
    .mobile-drawer-logout:hover { background: rgba(248,113,113,0.15); }

    .mobile-drawer-auth { display: flex; gap: 8px; }
    .mobile-drawer-auth a { flex: 1; text-align: center; }

    /* ── LIGHT MODE FULL OVERRIDES ─────────────────────────── */
    [data-theme="light"] body { background:#f0f4ff; color:#0f172a; }
    [data-theme="light"] h1,[data-theme="light"] h2,[data-theme="light"] h3,
    [data-theme="light"] h4,[data-theme="light"] h5,[data-theme="light"] h6 { color:#0f172a; }
    [data-theme="light"] .section-title { color:#0f172a; }
    [data-theme="light"] .section-label { background:rgba(37,99,235,0.08); border-color:rgba(37,99,235,0.2); color:#2563eb; }
    [data-theme="light"] .trust-strip { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .trust-feature strong { color:#0f172a; }
    [data-theme="light"] .product-card { background:#fff; border-color:rgba(0,0,0,0.08); box-shadow:0 2px 12px rgba(0,0,0,0.06); }
    [data-theme="light"] .product-card:hover { border-color:rgba(37,99,235,0.3); box-shadow:0 16px 48px rgba(0,0,0,0.1); }
    [data-theme="light"] .product-img-wrap { background:#f8faff; }
    [data-theme="light"] .product-name a { color:#0f172a; }
    [data-theme="light"] .product-name a:hover { color:#1d4ed8; }
    [data-theme="light"] .product-price { color:#0f172a; }
    [data-theme="light"] .product-badge { background:#f1f5f9 !important; color:#475569 !important; border-color:rgba(0,0,0,0.08) !important; }
    [data-theme="light"] .btn-secondary { background:#f1f5f9; color:#475569; border-color:rgba(0,0,0,0.1); }
    [data-theme="light"] .btn-secondary:hover { background:rgba(37,99,235,0.08); border-color:rgba(37,99,235,0.2); color:#2563eb; }
    [data-theme="light"] .btn-home-view { background:rgba(37,99,235,0.08); border-color:rgba(37,99,235,0.2); color:#1d4ed8 !important; }
    [data-theme="light"] .btn-home-view:hover { background:rgba(37,99,235,0.15); color:#1d4ed8 !important; }
    [data-theme="light"] .cat-pill { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .cat-pill strong { color:#0f172a; }
    [data-theme="light"] .cat-pill:hover { border-color:rgba(37,99,235,0.2); box-shadow:0 8px 24px rgba(0,0,0,0.08); }
    [data-theme="light"] .showcase-cell { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .showcase-cell strong { color:#0f172a; }
    [data-theme="light"] .deals-ticker-wrap { background:linear-gradient(135deg,#eff6ff,#f0f9ff); border-color:rgba(37,99,235,0.15); }
    [data-theme="light"] .deals-ticker::before { background:linear-gradient(to right,#eff6ff,transparent); }
    [data-theme="light"] .deals-ticker::after  { background:linear-gradient(to left,#eff6ff,transparent); }
    [data-theme="light"] .deal-chip { background:rgba(37,99,235,0.06); border-color:rgba(37,99,235,0.15); }
    [data-theme="light"] .deal-chip-name { color:#475569; }
    [data-theme="light"] .deal-chip-price { color:#1d4ed8; }
    [data-theme="light"] .deals-ticker-cta { color:#1d4ed8; border-left-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .promo-banner { background:linear-gradient(135deg,#eff6ff,#f0f9ff); border-color:rgba(37,99,235,0.15); }
    [data-theme="light"] .promo-icon-bubble { background:rgba(37,99,235,0.08); border-color:rgba(37,99,235,0.15); color:#2563eb; }
    [data-theme="light"] .flash-sale-banner { background:linear-gradient(135deg,#fff5f5,#fff1f2); border-color:rgba(220,38,38,0.15); }
    [data-theme="light"] .flash-deal-card { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .flash-deal-name { color:#0f172a; }
    [data-theme="light"] .testimonial-card { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .testimonial-card:hover { border-color:rgba(37,99,235,0.2); box-shadow:0 16px 40px rgba(0,0,0,0.08); }
    [data-theme="light"] .test-text { color:#475569; }
    [data-theme="light"] .test-name { color:#0f172a; }
    [data-theme="light"] .trust-numbers { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .trust-num strong { color:#0f172a; }
    [data-theme="light"] .trust-num-sep { background:rgba(0,0,0,0.08); }
    [data-theme="light"] .sh-stat strong { color:#0f172a; }
    [data-theme="light"] .sh-stat span { color:#94a3b8; }
    [data-theme="light"] .sh-stat-div { background:rgba(0,0,0,0.1); }
    [data-theme="light"] .sh-sub { color:#475569; }
    [data-theme="light"] .trust-pill { background:rgba(5,150,105,0.08); border-color:rgba(5,150,105,0.2); }
    [data-theme="light"] .promo-float { background:linear-gradient(135deg,#fff,#f8faff); border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .showcase-cell { background:#fff; border-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .form-control { background:#f8faff; border-color:rgba(0,0,0,0.1); color:#0f172a; }
    [data-theme="light"] .form-control:focus { background:#fff; border-color:rgba(37,99,235,0.35); }
    [data-theme="light"] .page-link { background:#fff; border-color:rgba(0,0,0,0.1); color:#475569; }
    [data-theme="light"] .page-link:hover { background:rgba(37,99,235,0.08); border-color:rgba(37,99,235,0.2); color:#2563eb; }
    [data-theme="light"] .page-link.active { background:#2563eb; border-color:#2563eb; color:#fff; }
    [data-theme="light"] .site-footer { background:#fff; border-top-color:rgba(0,0,0,0.08); }
    [data-theme="light"] .footer-desc { color:#64748b; }
    [data-theme="light"] .footer-col-title { color:#64748b; }
    [data-theme="light"] .footer-links a { color:#64748b; }
    [data-theme="light"] .footer-links a:hover { color:#0f172a; }
    [data-theme="light"] .footer-bottom p { color:#94a3b8; }
    [data-theme="light"] .social-link { background:#f1f5f9; border-color:rgba(0,0,0,0.08); color:#64748b; }
    [data-theme="light"] .social-link:hover { background:rgba(37,99,235,0.08); color:#2563eb; }
    [data-theme="light"] .alert-info { background:rgba(37,99,235,0.08); border-color:rgba(37,99,235,0.2); color:#1d4ed8; }
    [data-theme="light"] .alert-success { background:rgba(5,150,105,0.08); border-color:rgba(5,150,105,0.2); color:#065f46; }
    [data-theme="light"] .alert-danger { background:rgba(220,38,38,0.08); border-color:rgba(220,38,38,0.2); color:#991b1b; }
    [data-theme="light"] .stock-badge:not(.out):not(.low) { background:rgba(5,150,105,0.1); color:#065f46; border-color:rgba(5,150,105,0.2); }
    [data-theme="light"] .stock-badge.low { background:rgba(217,119,6,0.1); color:#92400e; border-color:rgba(217,119,6,0.2); }
    [data-theme="light"] .stock-badge.out { background:rgba(220,38,38,0.08); color:#991b1b; border-color:rgba(220,38,38,0.18); }
    /* smooth transitions */
    body, .smartnav, .product-card, .cat-pill, .testimonial-card, .trust-strip, .showcase-cell,
    .deals-ticker-wrap, .deal-chip, .flash-deal-card, .trust-numbers, .promo-banner,
    .btn-secondary, .form-control, .site-footer, .section-label { transition: background 0.3s ease, border-color 0.3s ease, color 0.3s ease; }

    /* TOP UTILITY BAR */
    .topbar {
        background: var(--bg2);
        border-bottom: 1px solid var(--border);
        font-size: .74rem;
        color: var(--text2);
    }
    .topbar-inner {
        max-width: 1360px; margin: 0 auto; padding: 7px 24px;
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
    }
    .topbar-msg { display: flex; align-items: center; gap: 18px; overflow: hidden; white-space: nowrap; }
    .topbar-msg span { display: inline-flex; align-items: center; gap: 6px; }
    .topbar-msg i { color: var(--blue2); }
    .topbar-links { display: flex; align-items: center; gap: 18px; flex-shrink: 0; }
    .topbar-links a { color: var(--text2); text-decoration: none; transition: var(--t); }
    .topbar-links a:hover { color: var(--blue2); }
    .topbar-links a i { margin-right: 4px; }
    @media (max-width: 860px) {
        .topbar-msg span:nth-child(2) { display: none; }
    }
    @media (max-width: 640px) {
        .topbar { display: none; }
    }
</style>
</head>
<body>

<div class="topbar">
    <div class="topbar-inner">
        <div class="topbar-msg">
            <span><i class="bi bi-truck"></i> Free Delivery Island-Wide, no minimum order</span>
            <span><i class="bi bi-shield-check"></i> Official Warranty on all products</span>
        </div>
        <div class="topbar-links">
            <a href="orders.php"><i class="bi bi-box-seam"></i>Track Order</a>
            <a href="contact.php"><i class="bi bi-question-circle"></i>Help Center</a>
            <a href="contact.php"><i class="bi bi-headset"></i>Contact Us</a>
        </div>
    </div>
</div>

<nav class="smartnav" id="mainNav">
    <div class="nav-inner">

        <!-- BRAND -->
        <a class="brand" href="index.php">
            <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
            <span class="brand-name">SmartTech</span>
        </a>

        <!-- NAV LINKS -->
        <ul class="nav-links" id="navLinks">
            <li><a href="index.php"    class="nav-link <?= $currentPage==='index.php'    ?'active':''?>">Home</a></li>
            <li><a href="products.php" class="nav-link <?= $currentPage==='products.php' ?'active':''?>">Products</a></li>
            <li><a href="coupons.php"  class="nav-link <?= $currentPage==='coupons.php'  ?'active':''?>">Coupons</a></li>
            <?php if ($user): ?>
            <li><a href="orders.php"   class="nav-link <?= $currentPage==='orders.php'   ?'active':''?>">My Orders</a></li>
            <li><a href="wishlist.php" class="nav-link <?= $currentPage==='wishlist.php' ?'active':''?>">Wishlist</a></li>
            <?php endif; ?>
            <?php if (is_admin()): ?>
            <li><a href="admin/index.php" class="nav-link nav-admin">Admin <span class="admin-pill">Panel</span></a></li>
            <?php endif; ?>
        </ul>

        <!-- RIGHT ACTIONS -->
        <div class="nav-actions">

            <!-- Search box (desktop) -->
            <div class="search-wrapper" id="searchWrapper">
                <div class="nav-search-box">
                    <i class="bi bi-search nav-search-icon"></i>
                    <form action="products.php" method="get" id="searchForm" autocomplete="off" role="search" style="display:flex;flex:1;">
                        <input type="search" name="q" id="searchInput" class="nav-search-input"
                               placeholder="Search products…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
                    </form>
                </div>
                <div class="search-dropdown" id="searchDropdown" role="listbox"></div>
            </div>

            <!-- Mobile search icon -->
            <button id="mobileSearchBtn" class="nav-icon-btn" style="display:none;" aria-label="Search">
                <i class="bi bi-search"></i>
            </button>

            <!-- Theme toggle -->
            <button id="themeToggle" class="theme-toggle-btn" aria-label="Toggle theme">
                <span class="theme-icon-sun"><i class="bi bi-sun-fill"></i></span>
                <span class="theme-icon-moon"><i class="bi bi-moon-stars-fill"></i></span>
                <span class="theme-toggle-thumb"></span>
            </button>

            <!-- Cart toggle button -->
            <a href="cart.php" class="nav-cart-btn" aria-label="View cart">
                <i class="bi bi-bag2-fill"></i>
                <span class="nav-cart-label">Cart</span>
                <span class="nav-cart-badge" id="cartBadgeNav" style="<?= $cartCount > 0 ? '' : 'display:none' ?>"><?= min($cartCount,99) ?></span>
            </a>

            <!-- User -->
            <?php if ($user): ?>
            <div class="nav-user-wrap">
                <button id="userMenuBtn" class="nav-user-btn" aria-expanded="false" aria-haspopup="true">
                    <div class="nav-user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
                    <span class="nav-user-name"><?= e(explode(' ',$user['name'])[0]) ?></span>
                    <i class="bi bi-chevron-down nav-user-chevron"></i>
                </button>
                <div class="user-dropdown" id="userMenu" role="menu">
                    <div class="ud-header">
                        <div class="ud-name"><?= e($user['name']) ?></div>
                        <div class="ud-email"><?= e($user['email']) ?></div>
                    </div>
                    <a href="profile.php"  role="menuitem"><i class="bi bi-person-fill"></i> My Profile</a>
                    <a href="orders.php"   role="menuitem"><i class="bi bi-receipt"></i> My Orders</a>
                    <a href="wishlist.php" role="menuitem"><i class="bi bi-heart-fill"></i> Wishlist</a>
                    <?php if (is_admin()): ?>
                    <a href="admin/index.php" role="menuitem"><i class="bi bi-speedometer2"></i> Admin Panel</a>
                    <?php endif; ?>
                    <div class="ud-divider">
                        <a href="logout.php" class="ud-logout" role="menuitem">
                            <i class="bi bi-box-arrow-right"></i> Sign Out
                        </a>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <a href="login.php"    class="btn-secondary btn-sm">Login</a>
            <a href="register.php" class="btn-primary  btn-sm">Register</a>
            <?php endif; ?>

            <!-- Mobile hamburger -->
            <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </div>

    <!-- Mobile search bar -->
    <div class="mobile-search-bar" id="mobileSearchBar">
        <div class="search-wrapper" id="mobileSearchWrapper" style="width:100%;">
            <form action="products.php" method="get" role="search" style="display:flex;gap:8px;align-items:center;">
                <div class="nav-search-box" style="flex:1;">
                    <i class="bi bi-search nav-search-icon"></i>
                    <input type="search" name="q" id="mobileSearchInput" class="nav-search-input" placeholder="Search products…" style="width:100%;" aria-label="Search">
                </div>
            </form>
            <div class="search-dropdown" id="mobileSearchDropdown" role="listbox"></div>
        </div>
    </div>
</nav>

<!-- MOBILE DRAWER (slides in from left) -->
<div class="mobile-drawer-overlay" id="mobileDrawerOverlay"></div>
<aside class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
    <div class="mobile-drawer-head">
        <a href="index.php" class="mobile-drawer-brand">
            <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
            <span>SmartTech</span>
        </a>
        <button class="mobile-drawer-close" id="mobileDrawerClose" aria-label="Close menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <?php if ($user): ?>
    <div class="mobile-drawer-user">
        <div class="mobile-drawer-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
        <div style="min-width:0;">
            <div class="mobile-drawer-uname"><?= e($user['name']) ?></div>
            <div class="mobile-drawer-uemail"><?= e($user['email']) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <nav class="mobile-drawer-links">
        <a href="index.php" class="mobile-drawer-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-house-door-fill"></i> Home
        </a>
        <a href="products.php" class="mobile-drawer-link <?= $currentPage === 'products.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-fill"></i> Products
        </a>
        <a href="coupons.php" class="mobile-drawer-link <?= $currentPage === 'coupons.php' ? 'active' : '' ?>">
            <i class="bi bi-ticket-perforated-fill"></i> Coupons
        </a>
        <?php if ($user): ?>
        <div class="mobile-drawer-divider"></div>
        <a href="profile.php" class="mobile-drawer-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-fill"></i> My Profile
        </a>
        <a href="orders.php" class="mobile-drawer-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> My Orders
        </a>
        <a href="wishlist.php" class="mobile-drawer-link <?= $currentPage === 'wishlist.php' ? 'active' : '' ?>">
            <i class="bi bi-heart-fill"></i> Wishlist
        </a>
        <?php endif; ?>
        <?php if (is_admin()): ?>
        <div class="mobile-drawer-divider"></div>
        <a href="admin/index.php" class="mobile-drawer-link mobile-drawer-admin">
            <i class="bi bi-speedometer2"></i> Admin Panel
        </a>
        <?php endif; ?>
    </nav>

    <div class="mobile-drawer-footer">
        <button class="mobile-drawer-theme" id="mobileThemeToggle" type="button">
            <span><i class="bi bi-moon-stars-fill"></i> Dark / Light Mode</span>
            <i class="bi bi-arrow-left-right" style="font-size:.8rem;opacity:.5;"></i>
        </button>
        <?php if ($user): ?>
        <a href="logout.php" class="mobile-drawer-logout">
            <i class="bi bi-box-arrow-right"></i> Sign Out
        </a>
        <?php else: ?>
        <div class="mobile-drawer-auth">
            <a href="login.php" class="btn-secondary btn-sm">Login</a>
            <a href="register.php" class="btn-primary btn-sm">Register</a>
        </div>
        <?php endif; ?>
    </div>
</aside>

<main>

<?php $successMsg=flash('success'); $errorMsg=flash('error'); ?>
<?php if ($successMsg): ?>
<div class="container" style="padding-top:14px;">
    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($successMsg) ?></div>
</div>
<?php endif; ?>
<?php if ($errorMsg): ?>
<div class="container" style="padding-top:14px;">
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($errorMsg) ?></div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function(){
    // Mobile sliding drawer
    var navToggle     = document.getElementById('navToggle');
    var drawer         = document.getElementById('mobileDrawer');
    var drawerOverlay  = document.getElementById('mobileDrawerOverlay');
    var drawerClose    = document.getElementById('mobileDrawerClose');
    if (navToggle && drawer && drawerOverlay) {
        function setDrawerOpen(open) {
            drawer.classList.toggle('open', open);
            drawerOverlay.classList.toggle('open', open);
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            var icon = navToggle.querySelector('i');
            if (icon) icon.className = open ? 'bi bi-x-lg' : 'bi bi-list';
            document.body.style.overflow = open ? 'hidden' : '';
        }
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setDrawerOpen(!drawer.classList.contains('open'));
        });
        if (drawerClose) drawerClose.addEventListener('click', function () { setDrawerOpen(false); });
        drawerOverlay.addEventListener('click', function () { setDrawerOpen(false); });
        drawer.addEventListener('click', function (e) {
            if (e.target.closest('a')) setDrawerOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setDrawerOpen(false);
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1024) setDrawerOpen(false);
        });
    }
    var mobileThemeToggle = document.getElementById('mobileThemeToggle');
    if (mobileThemeToggle) {
        mobileThemeToggle.addEventListener('click', function () {
            var mainToggle = document.getElementById('themeToggle');
            if (mainToggle) mainToggle.click();
        });
    }
    // Mobile search
    var mSearchBtn = document.getElementById('mobileSearchBtn');
    var mSearchBar = document.getElementById('mobileSearchBar');
    if(mSearchBtn && mSearchBar){
        mSearchBtn.addEventListener('click', function(){
            mSearchBar.classList.toggle('open');
            if(mSearchBar.classList.contains('open')) mSearchBar.querySelector('input')?.focus();
        });
    }
    // User dropdown
    var userBtn  = document.getElementById('userMenuBtn');
    var userMenu = document.getElementById('userMenu');
    if(userBtn && userMenu){
        userBtn.addEventListener('click', function(e){
            e.stopPropagation();
            var open = userMenu.classList.toggle('open');
            userBtn.setAttribute('aria-expanded', open);
        });
        document.addEventListener('click', function(){ userMenu.classList.remove('open'); });
        userMenu.addEventListener('click', function(e){ e.stopPropagation(); });
    }
    // Live search — wired up for both the desktop nav box and the
    // mobile search bar, since each has its own input/dropdown/wrapper.
    function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function initLiveSearch(inputId, dropdownId, wrapperId){
        var sInput = document.getElementById(inputId);
        var sDropdown = document.getElementById(dropdownId);
        var sWrapper = document.getElementById(wrapperId);
        if(!sInput || !sDropdown) return;
        var timer = null, lastQ = '';
        sInput.addEventListener('input', function(){
            clearTimeout(timer);
            var q = this.value.trim();
            if(q === lastQ) return; lastQ = q;
            if(q.length < 2){ sDropdown.classList.remove('open'); return; }
            sDropdown.innerHTML = '<div class="sd-loading"><i class="bi bi-arrow-repeat"></i>Searching…</div>';
            sDropdown.classList.add('open');
            timer = setTimeout(function(){ doSearch(q); }, 300);
        });
        document.addEventListener('click', function(e){ if(sWrapper && !sWrapper.contains(e.target)) sDropdown.classList.remove('open'); });
        sInput.addEventListener('keydown', function(e){
            var items = Array.from(sDropdown.querySelectorAll('.sd-item'));
            var idx = items.indexOf(document.activeElement);
            if(e.key==='ArrowDown'){ e.preventDefault(); (items[idx+1]||items[0])?.focus(); }
            else if(e.key==='ArrowUp'){ e.preventDefault(); idx<=0 ? sInput.focus() : items[idx-1]?.focus(); }
            else if(e.key==='Escape'){ sDropdown.classList.remove('open'); sInput.blur(); }
        });
        function doSearch(q){
            fetch('search.php?ajax=1&q='+encodeURIComponent(q))
            .then(function(r){ return r.json(); })
            .then(function(data){ renderResults(data,q); })
            .catch(function(){ sDropdown.innerHTML='<div class="sd-empty">Search unavailable.</div>'; });
        }
        function renderResults(items, q){
            if(!items.length){ sDropdown.innerHTML='<div class="sd-empty"><i class="bi bi-search" style="display:block;font-size:1.3rem;margin-bottom:6px;opacity:.3;"></i>No results for "'+esc(q)+'"</div>'; return; }
            var html='';
            items.forEach(function(item){
                var stock = item.stock<=0 ? ' · <span style="color:#f87171">Out of stock</span>' : item.stock<=5 ? ' · <span style="color:#fb923c">Only '+item.stock+' left</span>' : '';
                html += '<a class="sd-item" href="'+esc(item.url)+'" tabindex="0">'
                      + '<img class="sd-img" src="'+esc(item.img)+'" alt="" loading="lazy" onerror="this.src=\'assets/images/product-placeholder.svg\'">'
                      + '<div style="flex:1;min-width:0;"><div class="sd-name">'+esc(item.name)+'</div>'
                      + '<div class="sd-meta">'+esc(item.cat)+stock+'</div></div>'
                      + '<div class="sd-price">'+esc(item.price)+'</div></a>';
            });
            html += '<div class="sd-footer">'+items.length+' result'+(items.length!==1?'s':'')+' &nbsp;·&nbsp; <a href="products.php?q='+encodeURIComponent(q)+'">View all →</a></div>';
            sDropdown.innerHTML = html;
            sDropdown.classList.add('open');
        }
    }
    initLiveSearch('searchInput', 'searchDropdown', 'searchWrapper');
    initLiveSearch('mobileSearchInput', 'mobileSearchDropdown', 'mobileSearchWrapper');
});
// Theme toggle
(function(){
    var btn = document.getElementById('themeToggle');
    var html = document.documentElement;
    function getTheme(){ return localStorage.getItem('st-theme')||'dark'; }
    function applyTheme(t){
        html.setAttribute('data-theme',t);
        localStorage.setItem('st-theme',t);
        var meta = document.querySelector('meta[name="theme-color"]');
        if(meta) meta.setAttribute('content', t==='light' ? '#f0f4ff' : '#04060e');
    }
    applyTheme(getTheme());
    if(btn){
        btn.addEventListener('click', function(){
            var t = getTheme()==='dark' ? 'light' : 'dark';
            applyTheme(t);
        });
    }
})();
</script>
