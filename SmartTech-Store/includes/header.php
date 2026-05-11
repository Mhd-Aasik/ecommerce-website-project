<?php
/**
 * SmartTech Store — Site Header
 * functions.php is ALWAYS the first require — it calls session_start()
 * before any output. There is NO closing ?> before the HTML below;
 * instead we use ob_start() inside functions.php as a safety net.
 */
require_once __DIR__ . '/functions.php';

$user        = current_user();
$cartCount   = cart_count();
$currentPage = basename($_SERVER['PHP_SELF']);

// Flush ob buffer before HTML output begins
// (ob_start in functions.php catches any accidental early output)
// We just continue — PHP echoes everything after this point as normal HTML.
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
    <meta name="description" content="SmartTech Store — Sri Lanka's #1 electronics store. Premium smartphones, laptops, gaming gear &amp; smart home devices delivered island-wide.">
    <meta name="theme-color" content="#07080f">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
    /* ── LIVE SEARCH DROPDOWN ───────────────────────────────── */
    .search-wrapper { position: relative; }

    .search-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        min-width: 340px;
        background: var(--navy-2);
        border: 1px solid var(--navy-border);
        border-radius: var(--radius);
        box-shadow: 0 20px 60px rgba(0,0,0,.65);
        z-index: 2000;
        display: none;
        overflow: hidden;
    }
    .search-dropdown.open { display: block; animation: sdSlide .15s ease; }
    @keyframes sdSlide {
        from { opacity:0; transform:translateY(-6px); }
        to   { opacity:1; transform:translateY(0); }
    }

    .sd-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        text-decoration: none;
        color: var(--text-primary);
        border-bottom: 1px solid rgba(30,40,69,.5);
        transition: background .15s;
        outline: none;
    }
    .sd-item:last-of-type { border-bottom: none; }
    .sd-item:hover, .sd-item:focus { background: var(--blue-glow); color: var(--text-primary); }

    .sd-img {
        width: 42px; height: 36px;
        object-fit: cover; border-radius: 6px;
        border: 1px solid var(--navy-border);
        background: var(--navy-card); flex-shrink: 0;
    }
    .sd-name {
        font-family: 'Syne', sans-serif; font-size: .82rem; font-weight: 700;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        flex: 1; min-width: 0;
    }
    .sd-meta { font-size: .7rem; color: var(--text-muted); margin-top: 1px; }
    .sd-price {
        font-family: 'Syne', sans-serif; font-weight: 700;
        font-size: .82rem; color: var(--blue-light); flex-shrink: 0;
    }
    .sd-footer {
        padding: 9px 14px;
        background: var(--navy-card);
        border-top: 1px solid var(--navy-border);
        font-size: .73rem; color: var(--text-muted); text-align: center;
    }
    .sd-footer a { color: var(--blue-light); font-weight: 600; text-decoration: none; }
    .sd-loading, .sd-empty {
        padding: 20px; text-align: center;
        color: var(--text-muted); font-size: .82rem;
    }
    .sd-loading i { animation: spin .7s linear infinite; display:block; font-size:1.2rem; margin-bottom:6px; }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ── USER DROPDOWN ─────────────────────────────────────── */
    .user-dropdown {
        position: absolute;
        top: calc(100% + 8px); right: 0;
        width: 200px;
        background: var(--navy-2);
        border: 1px solid var(--navy-border);
        border-radius: var(--radius);
        box-shadow: 0 20px 50px rgba(0,0,0,.55);
        z-index: 1500; overflow: hidden;
        display: none;
    }
    .user-dropdown.open { display: block; animation: sdSlide .15s ease; }
    .user-dropdown a {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 14px;
        color: var(--text-secondary); font-size: .82rem;
        text-decoration: none; transition: background .15s;
    }
    .user-dropdown a:hover { background: rgba(255,255,255,.04); color: var(--text-primary); }
    .user-dropdown a i { width: 16px; text-align: center; color: var(--text-muted); }

    /* ── MOBILE SEARCH ─────────────────────────────────────── */
    .mobile-search-bar {
        display: none;
        padding: 10px 16px;
        background: var(--navy-2);
        border-bottom: 1px solid var(--navy-border);
    }
    .mobile-search-bar.open { display: block; }

    @media (max-width: 768px) {
        .search-wrapper { display: none !important; }
        #mobileSearchBtn { display: flex !important; }
    }
    </style>
</head>
<body>

<nav class="smartnav" id="mainNav">
    <div class="container" style="position:relative;">

        <!-- BRAND -->
        <a class="brand" href="index.php">
            <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
            SmartTech
        </a>

        <!-- NAV LINKS -->
        <ul class="nav-links" id="navLinks">
            <li><a href="index.php"    class="<?= $currentPage === 'index.php'    ? 'active' : '' ?>"><i class="bi bi-house"></i> Home</a></li>
            <li><a href="products.php" class="<?= $currentPage === 'products.php' ? 'active' : '' ?>"><i class="bi bi-grid"></i> Products</a></li>
            <li><a href="coupons.php"  class="<?= $currentPage === 'coupons.php'  ? 'active' : '' ?>"><i class="bi bi-ticket-perforated"></i> Coupons</a></li>
            <?php if ($user): ?>
                <li><a href="orders.php"   class="<?= $currentPage === 'orders.php'   ? 'active' : '' ?>"><i class="bi bi-receipt"></i> My Orders</a></li>
                <li><a href="wishlist.php" class="<?= $currentPage === 'wishlist.php' ? 'active' : '' ?>"><i class="bi bi-heart"></i> Wishlist</a></li>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <li>
                    <a href="admin/index.php" style="color:var(--orange);">
                        <i class="bi bi-speedometer2"></i> Admin
                        <span style="font-size:.58rem;background:var(--orange-soft);color:var(--orange);border:1px solid rgba(249,115,22,.3);border-radius:20px;padding:1px 6px;font-weight:700;margin-left:2px;">Panel</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>

        <!-- RIGHT ACTIONS -->
        <div class="nav-actions">

            <!-- Live Search (desktop) -->
            <div class="search-wrapper" id="searchWrapper">
                <form class="search-form" action="products.php" method="get" id="searchForm" autocomplete="off" role="search">
                    <input type="search" name="q" id="searchInput"
                           placeholder="Search products…"
                           value="<?= e($_GET['q'] ?? '') ?>"
                           aria-label="Search products"
                           style="width:190px;">
                    <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
                </form>
                <div class="search-dropdown" id="searchDropdown" role="listbox" aria-label="Search results"></div>
            </div>

            <!-- Mobile search toggle (hidden on desktop via CSS) -->
            <button id="mobileSearchBtn" class="cart-btn" title="Search" style="display:none;" aria-label="Search">
                <i class="bi bi-search"></i>
            </button>

            <!-- Cart -->
            <a class="cart-btn" href="cart.php" title="Shopping Cart" aria-label="Cart (<?= $cartCount ?> items)">
                <i class="bi bi-bag2"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= min($cartCount, 99) ?></span>
                <?php endif; ?>
            </a>

            <!-- User area -->
            <?php if ($user): ?>
                <div style="position:relative;">
                    <button id="userMenuBtn" aria-expanded="false" aria-haspopup="true"
                            style="display:flex;align-items:center;gap:8px;background:var(--navy-card);border:1px solid var(--navy-border);border-radius:24px;padding:6px 14px 6px 6px;cursor:pointer;color:var(--text-primary);font-family:'DM Sans',sans-serif;font-size:.82rem;font-weight:600;transition:var(--transition);">
                        <div style="width:26px;height:26px;background:var(--gradient-blue);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:800;color:white;flex-shrink:0;">
                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                        </div>
                        <span><?= e(explode(' ', $user['name'])[0]) ?></span>
                        <i class="bi bi-chevron-down" style="font-size:.55rem;color:var(--text-muted);"></i>
                    </button>

                    <div class="user-dropdown" id="userMenu" role="menu">
                        <div style="padding:12px 14px;border-bottom:1px solid var(--navy-border);">
                            <div style="font-size:.82rem;font-weight:700;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($user['name']) ?></div>
                            <div style="font-size:.72rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($user['email']) ?></div>
                        </div>
                        <?php
                        $menuLinks = [
                            ['bi-person-fill',    'My Profile', 'profile.php'],
                            ['bi-receipt',        'My Orders',  'orders.php'],
                            ['bi-heart-fill',     'Wishlist',   'wishlist.php'],
                        ];
                        if (is_admin()) {
                            $menuLinks[] = ['bi-speedometer2', 'Admin Panel', 'admin/index.php'];
                        }
                        foreach ($menuLinks as [$icon, $label, $href]):
                        ?>
                            <a href="<?= $href ?>" role="menuitem">
                                <i class="bi <?= $icon ?>"></i> <?= $label ?>
                            </a>
                        <?php endforeach; ?>
                        <div style="border-top:1px solid var(--navy-border);padding:6px;">
                            <a href="logout.php" role="menuitem"
                               style="color:var(--red) !important;">
                                <i class="bi bi-box-arrow-right" style="color:var(--red) !important;"></i> Sign Out
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php"    class="btn-secondary btn-sm">Login</a>
                <a href="register.php" class="btn-primary btn-sm">Register</a>
            <?php endif; ?>

            <!-- Mobile menu toggle -->
            <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </div>

    <!-- Mobile search bar (toggled by button above) -->
    <div class="mobile-search-bar" id="mobileSearchBar">
        <form action="products.php" method="get" role="search" class="search-form"
              style="width:100%;border-radius:10px;max-width:100%;">
            <input type="search" name="q" placeholder="Search products…"
                   style="flex:1;width:100%;" aria-label="Search products">
            <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
        </form>
    </div>
</nav>

<main>

<?php
// Flash messages — rendered after <main> opens, not before headers
$successMsg = flash('success');
$errorMsg   = flash('error');
?>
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
/* SmartTech — Navigation & Live Search
   All DOM interaction runs after the page loads (DOMContentLoaded).
   No session/header interaction here — pure client-side JS only. */
document.addEventListener('DOMContentLoaded', function () {

    // ── Mobile nav toggle ────────────────────────────────────────
    var navToggle = document.getElementById('navToggle');
    var navLinks  = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function () {
            var open = navLinks.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            navToggle.querySelector('i').className = open ? 'bi bi-x-lg' : 'bi bi-list';
        });
    }

    // ── Mobile search toggle ─────────────────────────────────────
    var mobileSearchBtn = document.getElementById('mobileSearchBtn');
    var mobileSearchBar = document.getElementById('mobileSearchBar');
    if (mobileSearchBtn && mobileSearchBar) {
        mobileSearchBtn.addEventListener('click', function () {
            mobileSearchBar.classList.toggle('open');
            if (mobileSearchBar.classList.contains('open')) {
                mobileSearchBar.querySelector('input')?.focus();
            }
        });
    }

    // ── User dropdown ────────────────────────────────────────────
    var userBtn  = document.getElementById('userMenuBtn');
    var userMenu = document.getElementById('userMenu');
    if (userBtn && userMenu) {
        userBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = userMenu.classList.toggle('open');
            userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
            userMenu.classList.remove('open');
            if (userBtn) userBtn.setAttribute('aria-expanded', 'false');
        });
        userMenu.addEventListener('click', function (e) { e.stopPropagation(); });
    }

    // ── Live Search ──────────────────────────────────────────────
    var searchInput    = document.getElementById('searchInput');
    var searchDropdown = document.getElementById('searchDropdown');
    var searchWrapper  = document.getElementById('searchWrapper');
    if (!searchInput || !searchDropdown || !searchWrapper) return;

    var searchTimer = null;
    var lastQuery   = '';

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        var q = this.value.trim();
        if (q === lastQuery) return;
        lastQuery = q;
        if (q.length < 2) { closeDropdown(); return; }

        searchDropdown.innerHTML = '<div class="sd-loading"><i class="bi bi-arrow-repeat"></i>Searching…</div>';
        openDropdown();
        searchTimer = setTimeout(function () { doSearch(q); }, 300);
    });

    searchInput.addEventListener('focus', function () {
        if (this.value.trim().length >= 2 && searchDropdown.children.length) openDropdown();
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
        if (!searchWrapper.contains(e.target)) closeDropdown();
    });

    // Keyboard navigation in dropdown
    searchInput.addEventListener('keydown', function (e) {
        var items = Array.from(searchDropdown.querySelectorAll('.sd-item'));
        var idx   = items.indexOf(document.activeElement);
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            var next = items[idx + 1] || items[0];
            if (next) next.focus();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (idx <= 0) searchInput.focus();
            else if (items[idx - 1]) items[idx - 1].focus();
        } else if (e.key === 'Escape') {
            closeDropdown();
            searchInput.blur();
        }
    });

    function openDropdown()  { searchDropdown.classList.add('open'); }
    function closeDropdown() { searchDropdown.classList.remove('open'); }

    function doSearch(q) {
        fetch('search.php?ajax=1&q=' + encodeURIComponent(q))
            .then(function (r) {
                if (!r.ok) throw new Error('Network error');
                return r.json();
            })
            .then(function (data) { renderResults(data, q); })
            .catch(function () {
                searchDropdown.innerHTML = '<div class="sd-empty">Search unavailable. Try browsing products.</div>';
                openDropdown();
            });
    }

    function renderResults(items, q) {
        if (!items.length) {
            searchDropdown.innerHTML =
                '<div class="sd-empty"><i class="bi bi-search" style="display:block;font-size:1.3rem;margin-bottom:6px;opacity:.35;"></i>'
                + 'No results for "<strong>' + esc(q) + '</strong>"</div>';
            openDropdown();
            return;
        }
        var html = '';
        items.forEach(function (item) {
            var stockBadge = item.stock <= 0
                ? ' &middot; <span style="color:var(--red);">Out of stock</span>'
                : (item.stock <= 5 ? ' &middot; <span style="color:var(--orange);">Only ' + item.stock + ' left</span>' : '');
            html += '<a class="sd-item" href="' + esc(item.url) + '" tabindex="0" role="option">'
                  + '<img class="sd-img" src="' + esc(item.img) + '" alt="" loading="lazy" onerror="this.src=\'assets/images/product-placeholder.svg\'">'
                  + '<div style="flex:1;min-width:0;">'
                  + '<div class="sd-name">' + esc(item.name) + '</div>'
                  + '<div class="sd-meta"><i class="bi bi-tag" style="font-size:.62rem;margin-right:2px;"></i>' + esc(item.cat) + stockBadge + '</div>'
                  + '</div>'
                  + '<div class="sd-price">' + esc(item.price) + '</div>'
                  + '</a>';
        });
        html += '<div class="sd-footer">'
              + items.length + ' result' + (items.length !== 1 ? 's' : '') + ' &nbsp;·&nbsp; '
              + '<a href="products.php?q=' + encodeURIComponent(q) + '">View all &rarr;</a>'
              + '</div>';
        searchDropdown.innerHTML = html;
        openDropdown();
    }

    function esc(str) {
        return String(str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
});
</script>
