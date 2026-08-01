<?php
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$adminUser = current_user();

// Pending questions count for sidebar badge
$pendingQCount = (int) db()->query(
    'SELECT COUNT(*) FROM product_qna q
     LEFT JOIN product_qna a ON a.parent_id = q.qna_id
     WHERE q.parent_id IS NULL AND a.qna_id IS NULL'
)->fetchColumn();
$pendingOCount = (int) db()->query('SELECT COUNT(*) FROM orders WHERE order_status="pending"')->fetchColumn();

// Pending (unread) contact messages count for sidebar badge
ensure_contact_schema();
$pendingMCount = (int) db()->query("SELECT COUNT(*) FROM contact_messages WHERE status='new'")->fetchColumn();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? 'Admin') ?> | SmartTech Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script>
    (function(){
        var t = localStorage.getItem('st-theme') || 'dark';
        document.documentElement.setAttribute('data-theme', t);
    })();
    </script>
    <style>
    /* ═══════════════════════════════════════════════════
       ADMIN DESIGN SYSTEM OVERHAUL
    ═══════════════════════════════════════════════════ */
    body { font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; }

    .admin-layout { display: flex; min-height: 100vh; background: #060b14; }

    /* ── SIDEBAR ── */
    .admin-sidebar {
        width: 248px;
        background: linear-gradient(180deg, #080f1e 0%, #060b14 100%);
        border-right: 1px solid rgba(255,255,255,0.05);
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        position: sticky;
        top: 0;
        height: 100vh;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .sidebar-logo {
        padding: 22px 20px 18px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        display: flex;
        align-items: center;
        gap: 11px;
        font-family: 'Outfit', sans-serif;
        font-weight: 900;
        font-size: 1.05rem;
        color: #fff;
        letter-spacing: -0.01em;
    }

    .sidebar-logo .brand-icon {
        width: 34px; height: 34px;
        background: linear-gradient(135deg, #3b82f6, #06b6d4);
        border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1rem; color: white;
        box-shadow: 0 0 16px rgba(59,130,246,0.5);
        flex-shrink: 0;
    }

    .sidebar-logo span {
        font-size: 0.65rem;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.3);
        display: block;
        margin-top: 1px;
    }

    .sidebar-nav { padding: 12px 12px; flex: 1; }

    .sidebar-section-label {
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.22);
        padding: 14px 10px 5px;
        font-family: 'Outfit', sans-serif;
    }

    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 9px;
        color: rgba(255,255,255,0.45);
        font-size: 0.855rem;
        font-weight: 500;
        transition: all 0.18s ease;
        margin-bottom: 1px;
        text-decoration: none;
        position: relative;
    }

    .sidebar-link i {
        width: 18px; text-align: center; font-size: 0.95rem;
        flex-shrink: 0;
    }

    .sidebar-link:hover {
        background: rgba(255,255,255,0.06);
        color: rgba(255,255,255,0.85);
    }

    .sidebar-link.active {
        background: linear-gradient(135deg, rgba(59,130,246,0.18), rgba(6,182,212,0.1));
        color: #93c5fd;
        border: 1px solid rgba(59,130,246,0.2);
    }

    .sidebar-link.active i { color: #60a5fa; }

    .sb-badge {
        margin-left: auto;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        font-size: 0.6rem;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 10px;
        font-family: 'Outfit', sans-serif;
        min-width: 18px;
        text-align: center;
        flex-shrink: 0;
    }

    .sb-badge.orange { background: linear-gradient(135deg, #f97316, #ea580c); }

    .sidebar-footer {
        padding: 14px 16px;
        border-top: 1px solid rgba(255,255,255,0.05);
    }

    .sidebar-user-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 10px;
        margin-bottom: 10px;
    }

    .sidebar-user-avatar {
        width: 34px; height: 34px;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 800; color: white; font-size: 0.85rem;
        flex-shrink: 0;
        font-family: 'Outfit', sans-serif;
    }

    /* ── MAIN AREA ── */
    .admin-main {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        display: flex;
        flex-direction: column;
        min-height: 0;
        background: #060b14;
    }

    .admin-topbar {
        background: rgba(8,15,30,0.92);
        backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(255,255,255,0.05);
        padding: 0 28px;
        height: 62px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .admin-topbar-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .admin-breadcrumb {
        font-size: 0.72rem;
        color: rgba(255,255,255,0.3);
        font-weight: 500;
    }

    .admin-breadcrumb span { color: rgba(255,255,255,0.6); }

    .admin-page-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 800;
        color: #fff;
        letter-spacing: -0.02em;
    }

    .topbar-divider {
        width: 1px; height: 24px;
        background: rgba(255,255,255,0.08);
    }

    .topbar-time {
        font-size: 0.78rem;
        color: rgba(255,255,255,0.3);
        font-family: 'Outfit', sans-serif;
        font-variant-numeric: tabular-nums;
    }

    .admin-topbar-right { display: flex; align-items: center; gap: 10px; }

    .topbar-icon-btn {
        width: 36px; height: 36px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,0.5);
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.18s;
        position: relative;
        cursor: pointer;
    }

    .topbar-icon-btn:hover {
        background: rgba(255,255,255,0.09);
        color: rgba(255,255,255,0.85);
    }

    .topbar-notif {
        position: absolute;
        top: -4px; right: -4px;
        width: 9px; height: 9px;
        background: #ef4444;
        border-radius: 50%;
        border: 2px solid #060b14;
    }

    .admin-content {
        padding: 28px;
        flex: 1;
    }

    /* ── METRIC CARDS ── */
    .metric-card {
        background: linear-gradient(145deg, #0d1525, #0a1020);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 14px;
        padding: 22px;
        position: relative;
        overflow: hidden;
        transition: all 0.22s ease;
        cursor: default;
    }

    .metric-card:hover {
        border-color: rgba(255,255,255,0.12);
        transform: translateY(-2px);
        box-shadow: 0 16px 48px rgba(0,0,0,0.5);
    }

    .metric-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 1px;
    }

    .metric-card.blue::before  { background: linear-gradient(90deg, transparent, #3b82f6, transparent); }
    .metric-card.cyan::before  { background: linear-gradient(90deg, transparent, #06b6d4, transparent); }
    .metric-card.green::before { background: linear-gradient(90deg, transparent, #10b981, transparent); }
    .metric-card.orange::before{ background: linear-gradient(90deg, transparent, #f97316, transparent); }
    .metric-card::after { display: none; }

    .metric-card-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px; }

    .metric-icon {
        width: 42px; height: 42px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem;
    }

    .metric-icon.blue   { background: rgba(59,130,246,0.12);  color: #60a5fa; }
    .metric-icon.cyan   { background: rgba(6,182,212,0.12);   color: #22d3ee; }
    .metric-icon.green  { background: rgba(16,185,129,0.12);  color: #34d399; }
    .metric-icon.orange { background: rgba(249,115,22,0.12);  color: #fb923c; }

    .metric-trend {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 20px;
        font-family: 'Outfit', sans-serif;
    }

    .metric-trend.up   { background: rgba(16,185,129,0.12); color: #34d399; }
    .metric-trend.warn { background: rgba(249,115,22,0.12); color: #fb923c; }
    .metric-trend.info { background: rgba(59,130,246,0.12); color: #60a5fa; }

    .metric-value {
        font-family: 'Outfit', sans-serif;
        font-size: 2.1rem;
        font-weight: 900;
        letter-spacing: -0.03em;
        color: #fff;
        line-height: 1;
        margin-bottom: 5px;
    }

    .metric-label {
        color: rgba(255,255,255,0.38);
        font-size: 0.78rem;
        font-weight: 500;
    }

    /* ── PANEL ── */
    .panel {
        background: linear-gradient(145deg, #0d1525, #0a1020);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 14px;
        padding: 20px;
    }

    .panel-hd {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.06);
    }

    .panel-hd-title {
        font-family: 'Outfit', sans-serif;
        font-weight: 700;
        font-size: 0.9rem;
        color: #e2e8f0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .panel-hd-title i { font-size: 1rem; }

    /* ── ADMIN TABLE ── */
    .admin-table { width: 100%; border-collapse: collapse; }

    .admin-table thead th {
        padding: 10px 16px;
        text-align: left;
        font-family: 'Outfit', sans-serif;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.25);
        border-bottom: 1px solid rgba(255,255,255,0.06);
        white-space: nowrap;
    }

    .admin-table tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        font-size: 0.855rem;
        color: rgba(255,255,255,0.6);
        vertical-align: middle;
    }

    .admin-table tbody tr:hover td {
        background: rgba(255,255,255,0.025);
        color: rgba(255,255,255,0.85);
    }

    .admin-table tbody tr:last-child td { border-bottom: none; }

    /* ── QUESTION CARD ── */
    .q-card {
        background: rgba(59,130,246,0.04);
        border: 1px solid rgba(59,130,246,0.12);
        border-radius: 10px;
        padding: 14px;
        margin: 0 14px 10px;
    }

    .q-card-product {
        font-size: 0.78rem;
        font-weight: 700;
        color: #60a5fa;
        margin-bottom: 4px;
        font-family: 'Outfit', sans-serif;
    }

    .q-card-question {
        font-size: 0.83rem;
        color: rgba(255,255,255,0.8);
        line-height: 1.5;
        margin-bottom: 6px;
    }

    .q-card-meta {
        font-size: 0.7rem;
        color: rgba(255,255,255,0.28);
        margin-bottom: 10px;
    }

    .q-answer-wrap {
        display: flex;
        gap: 8px;
    }

    .q-answer-wrap textarea {
        flex: 1;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 8px;
        color: rgba(255,255,255,0.8);
        font-size: 0.8rem;
        padding: 8px 12px;
        resize: none;
        font-family: 'Plus Jakarta Sans', sans-serif;
        transition: border-color 0.18s;
    }

    .q-answer-wrap textarea:focus {
        outline: none;
        border-color: rgba(59,130,246,0.5);
        background: rgba(59,130,246,0.06);
    }

    .q-answer-btn {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0 14px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        font-family: 'Outfit', sans-serif;
        transition: all 0.18s;
        display: flex;
        align-items: center;
        gap: 5px;
        box-shadow: 0 4px 14px rgba(59,130,246,0.35);
    }

    .q-answer-btn:hover {
        background: linear-gradient(135deg, #60a5fa, #3b82f6);
        box-shadow: 0 6px 20px rgba(59,130,246,0.5);
        transform: translateY(-1px);
    }

    /* ── PROGRESS BAR ── */
    .prog-bar-wrap { margin-bottom: 12px; }
    .prog-bar-label {
        display: flex; justify-content: space-between;
        font-size: 0.78rem; margin-bottom: 5px;
        color: rgba(255,255,255,0.6);
    }
    .prog-bar-label strong { color: rgba(255,255,255,0.85); }
    .prog-bar-track {
        height: 6px;
        background: rgba(255,255,255,0.06);
        border-radius: 3px;
        overflow: hidden;
    }
    .prog-bar-fill {
        height: 100%;
        border-radius: 3px;
        transition: width 1s cubic-bezier(0.4,0,0.2,1);
    }

    /* ── STOCK INDICATOR ── */
    .stock-row {
        display: flex; align-items: center;
        justify-content: space-between;
        padding: 9px 16px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        gap: 10px;
    }
    .stock-row:last-child { border-bottom: none; }
    .stock-name {
        font-size: 0.8rem;
        color: rgba(255,255,255,0.6);
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        flex: 1; min-width: 0;
    }
    .stock-pill {
        font-size: 0.68rem;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 10px;
        flex-shrink: 0;
        font-family: 'Outfit', sans-serif;
    }
    .stock-pill.critical { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.25); }
    .stock-pill.low      { background: rgba(249,115,22,0.15); color: #fb923c; border: 1px solid rgba(249,115,22,0.25); }
    .stock-pill.zero     { background: rgba(127,29,29,0.3);   color: #fca5a5; border: 1px solid rgba(239,68,68,0.2); }

    /* ── QUICK ACTION BUTTONS ── */
    .qa-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .qa-btn {
        display: flex; flex-direction: column; align-items: center; gap: 7px;
        padding: 14px 10px;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 10px;
        color: rgba(255,255,255,0.6);
        text-decoration: none;
        font-size: 0.75rem;
        font-weight: 600;
        transition: all 0.18s;
        text-align: center;
    }
    .qa-btn i { font-size: 1.1rem; }
    .qa-btn:hover {
        background: rgba(255,255,255,0.08);
        color: rgba(255,255,255,0.9);
        border-color: rgba(255,255,255,0.14);
        transform: translateY(-2px);
    }
    .qa-btn.primary {
        background: linear-gradient(135deg, rgba(59,130,246,0.18), rgba(6,182,212,0.1));
        border-color: rgba(59,130,246,0.25);
        color: #93c5fd;
    }
    .qa-btn.primary:hover {
        background: linear-gradient(135deg, rgba(59,130,246,0.28), rgba(6,182,212,0.18));
        border-color: rgba(59,130,246,0.4);
        color: #bfdbfe;
    }

    /* ── RESPONSIVE ── */
    .admin-menu-toggle { display: none; }
    .admin-sidebar-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.55);
        z-index: 190;
    }
    @media (max-width: 768px) {
        .admin-menu-toggle { display: flex; }
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 200;
            transform: translateX(-100%);
            transition: transform 0.25s ease;
            box-shadow: 0 0 40px rgba(0,0,0,0.5);
        }
        .admin-sidebar.is-open { transform: translateX(0); }
        .admin-sidebar-backdrop.is-open { display: block; }
        /* Nested overflow-y:auto + 100vh sticky headers are unreliable on
           mobile browsers (dynamic address-bar height causes the topbar to
           scroll away). Let the page scroll naturally and pin the topbar
           with position:fixed instead, so it's visible at all times. */
        .admin-main { overflow-y: visible; overflow-x: hidden; }
        .admin-topbar {
            position: fixed;
            left: 0; right: 0; top: 0;
            padding: 0 14px;
            z-index: 250;
        }
        .admin-content { padding: 16px; padding-top: calc(62px + 16px); }
        .admin-breadcrumb { display: none; }
        .topbar-divider { display: none; }
        .admin-topbar-right { gap: 6px; }
        .admin-topbar-right a[title="View Live Store"] { display: none; }
    }
    @media (max-width: 480px) {
        .admin-page-title { font-size: 0.95rem; }
        .topbar-time { display: none; }
        .admin-topbar-right a.btn-secondary.btn-sm { font-size: 0 !important; padding: 8px 10px !important; }
        .admin-topbar-right a.btn-secondary.btn-sm i { font-size: .95rem !important; }
    }

    /* ── LIGHT MODE ADMIN ──────────────────────────────────── */
    [data-theme="light"] .admin-layout { background: #f0f4ff; }
    [data-theme="light"] .admin-sidebar { background: linear-gradient(180deg,#fff,#f8faff); border-right-color: rgba(0,0,0,0.08); }
    [data-theme="light"] .sidebar-logo { border-bottom-color: rgba(0,0,0,0.08); color: #0f172a; }
    [data-theme="light"] .sidebar-section-label { color: rgba(0,0,0,0.3); }
    [data-theme="light"] .sidebar-link { color: rgba(0,0,0,0.45); }
    [data-theme="light"] .sidebar-link:hover { background: rgba(0,0,0,0.04); color: rgba(0,0,0,0.8); }
    [data-theme="light"] .sidebar-link.active { background: rgba(37,99,235,0.1); color: #1d4ed8; border-color: rgba(37,99,235,0.2); }
    [data-theme="light"] .sidebar-link.active i { color: #2563eb; }
    [data-theme="light"] .sidebar-footer { border-top-color: rgba(0,0,0,0.08); }
    [data-theme="light"] .sidebar-user-card { background: rgba(0,0,0,0.03); border-color: rgba(0,0,0,0.07); }
    [data-theme="light"] .admin-main { background: #f0f4ff; }
    [data-theme="light"] .admin-topbar { background: rgba(255,255,255,0.95); border-bottom-color: rgba(0,0,0,0.08); }
    [data-theme="light"] .admin-page-title { color: #0f172a; }
    [data-theme="light"] .topbar-icon-btn { background: rgba(0,0,0,0.04); border-color: rgba(0,0,0,0.08); color: rgba(0,0,0,0.45); }
    [data-theme="light"] .topbar-icon-btn:hover { background: rgba(0,0,0,0.07); color: rgba(0,0,0,0.8); }
    [data-theme="light"] .topbar-time { color: rgba(0,0,0,0.35); }
    [data-theme="light"] .metric-card { background: #fff; border-color: rgba(0,0,0,0.07); box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    [data-theme="light"] .metric-card:hover { box-shadow: 0 12px 36px rgba(0,0,0,0.1); }
    [data-theme="light"] .metric-value { color: #0f172a; }
    [data-theme="light"] .metric-label { color: rgba(0,0,0,0.4); }
    [data-theme="light"] .panel { background: #fff; border-color: rgba(0,0,0,0.07); }
    [data-theme="light"] .panel-hd { border-bottom-color: rgba(0,0,0,0.06); }
    [data-theme="light"] .panel-hd-title { color: #0f172a; }
    [data-theme="light"] .admin-table thead th { color: rgba(0,0,0,0.35); border-bottom-color: rgba(0,0,0,0.06); }
    [data-theme="light"] .admin-table tbody td { color: rgba(0,0,0,0.6); border-bottom-color: rgba(0,0,0,0.04); }
    [data-theme="light"] .admin-table tbody tr:hover td { background: rgba(0,0,0,0.02); color: rgba(0,0,0,0.85); }
    [data-theme="light"] .q-card { background: rgba(37,99,235,0.04); border-color: rgba(37,99,235,0.12); }
    [data-theme="light"] .q-card-question { color: rgba(0,0,0,0.78); }
    [data-theme="light"] .q-card-meta { color: rgba(0,0,0,0.3); }
    [data-theme="light"] .q-answer-wrap textarea { background: rgba(0,0,0,0.03); border-color: rgba(0,0,0,0.1); color: rgba(0,0,0,0.78); }
    [data-theme="light"] .q-answer-wrap textarea:focus { border-color: rgba(37,99,235,0.4); background: rgba(37,99,235,0.04); }
    [data-theme="light"] .prog-bar-label { color: rgba(0,0,0,0.55); }
    [data-theme="light"] .prog-bar-label strong { color: rgba(0,0,0,0.82); }
    [data-theme="light"] .prog-bar-track { background: rgba(0,0,0,0.06); }
    [data-theme="light"] .stock-row { border-bottom-color: rgba(0,0,0,0.05); }
    [data-theme="light"] .stock-name { color: rgba(0,0,0,0.55); }
    [data-theme="light"] .qa-btn { background: rgba(0,0,0,0.03); border-color: rgba(0,0,0,0.07); color: rgba(0,0,0,0.55); }
    [data-theme="light"] .qa-btn:hover { background: rgba(0,0,0,0.06); color: rgba(0,0,0,0.88); }
    [data-theme="light"] .qa-btn.primary { background: rgba(37,99,235,0.08); border-color: rgba(37,99,235,0.2); color: #1d4ed8; }
    [data-theme="light"] .qa-btn.primary:hover { background: rgba(37,99,235,0.14); color: #1d4ed8; }
    [data-theme="light"] .alert-success { background: rgba(5,150,105,0.08); border-color: rgba(5,150,105,0.2); color: #047857; }
    [data-theme="light"] .alert-danger { background: rgba(220,38,38,0.08); border-color: rgba(220,38,38,0.2); color: #b91c1c; }
    [data-theme="light"] body { background: #f0f4ff; color: #0f172a; }

    /* ── ADMIN THEME TOGGLE ─────────────────────────────────── */
    .admin-theme-toggle {
        position: relative;
        width: 48px; height: 26px;
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 13px;
        cursor: pointer;
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 5px;
        transition: background 0.3s ease, border-color 0.3s ease;
        outline: none;
    }
    .admin-theme-toggle:focus-visible { box-shadow: 0 0 0 3px rgba(59,130,246,0.4); }
    [data-theme="light"] .admin-theme-toggle { background: rgba(0,0,0,0.06); border-color: rgba(0,0,0,0.12); }
    .admin-theme-toggle .t-sun  { font-size: 10px; color: #fbbf24; z-index:1; }
    .admin-theme-toggle .t-moon { font-size: 10px; color: #a5b4fc; z-index:1; }
    .admin-theme-toggle .t-thumb {
        position: absolute; top: 3px; left: 3px;
        width: 18px; height: 18px;
        background: linear-gradient(135deg,#6366f1,#4f46e5);
        border-radius: 50%;
        transition: transform 0.3s cubic-bezier(0.34,1.56,.64,1), background 0.3s;
        box-shadow: 0 2px 6px rgba(99,102,241,.5);
        z-index: 2;
    }
    [data-theme="light"] .admin-theme-toggle .t-thumb {
        transform: translateX(22px);
        background: linear-gradient(135deg,#f59e0b,#d97706);
        box-shadow: 0 2px 6px rgba(245,158,11,.5);
    }
    </style>
</head>
<body>
<div class="admin-layout">

<!-- SIDEBAR -->
<aside class="admin-sidebar">
    <div class="sidebar-logo">
        <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
        <div>
            SmartTech
            <span>Admin Panel</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Overview</div>
        <a href="index.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
            <?php if ($pendingOCount > 0): ?><span class="sb-badge orange"><?= $pendingOCount ?></span><?php endif; ?>
        </a>

        <div class="sidebar-section-label">Catalog</div>
        <a href="products.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'products.php' ? 'active' : '' ?>">
            <i class="bi bi-box-seam-fill"></i> Products
        </a>
        <a href="hero_banners.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'hero_banners.php' ? 'active' : '' ?>">
            <i class="bi bi-stars"></i> Hero Banner Management
        </a>

        <div class="sidebar-section-label">Commerce</div>
        <a href="orders.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'orders.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt-cutoff"></i> Orders
            <?php if ($pendingOCount > 0): ?><span class="sb-badge orange"><?= $pendingOCount ?></span><?php endif; ?>
        </a>
        <a href="coupons.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'coupons.php' ? 'active' : '' ?>">
            <i class="bi bi-ticket-perforated-fill"></i> Coupons
        </a>
        <a href="users.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Users
        </a>

        <div class="sidebar-section-label">Support</div>
        <a href="index.php#questions" class="sidebar-link <?php if(basename($_SERVER['PHP_SELF'])==='index.php' && isset($_GET['tab']) && $_GET['tab']==='questions') echo 'active'; ?>">
            <i class="bi bi-chat-dots-fill"></i> Q&amp;A Questions
            <?php if ($pendingQCount > 0): ?><span class="sb-badge"><?= $pendingQCount ?></span><?php endif; ?>
        </a>
        <a href="messages.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'messages.php' ? 'active' : '' ?>">
            <i class="bi bi-envelope-fill"></i> Contact Messages
            <?php if ($pendingMCount > 0): ?><span class="sb-badge"><?= $pendingMCount ?></span><?php endif; ?>
        </a>

        <div class="sidebar-section-label">Security</div>
        <a href="password_resets.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'password_resets.php' ? 'active' : '' ?>">
            <i class="bi bi-key-fill"></i> Reset Requests
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user-card">
            <div class="sidebar-user-avatar"><?= strtoupper(substr($adminUser['name'], 0, 1)) ?></div>
            <div>
                <div style="font-size:.82rem;font-weight:700;color:rgba(255,255,255,.8);"><?= e(explode(' ', $adminUser['name'])[0]) ?></div>
                <div style="font-size:.68rem;color:rgba(255,255,255,.3);">Administrator</div>
            </div>
        </div>
        <div style="display:grid;gap:4px;">
            <a href="../index.php" class="sidebar-link" style="font-size:.8rem;"><i class="bi bi-shop-window"></i> Live Storefront</a>
            <a href="../logout.php" class="sidebar-link" style="font-size:.8rem;color:rgba(239,68,68,.7);"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
        </div>
    </div>
</aside>

<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>

<!-- MAIN -->
<div class="admin-main">
    <div class="admin-topbar">
        <div class="admin-topbar-left">
            <span class="admin-page-title"><?= e($page_title ?? 'Dashboard') ?></span>
            <div class="topbar-divider"></div>
            <span class="admin-breadcrumb">SmartTech &rsaquo; <span><?= e($page_title ?? 'Dashboard') ?></span></span>
        </div>
        <div class="admin-topbar-right">
            <span class="topbar-time" id="topbarClock"></span>
            <a href="../products.php" target="_blank" class="topbar-icon-btn" title="View Live Store">
                <i class="bi bi-arrow-up-right-square"></i>
            </a>
            <?php if ($pendingOCount > 0): ?>
            <a href="orders.php" class="topbar-icon-btn" title="<?= $pendingOCount ?> pending orders">
                <i class="bi bi-bell-fill"></i>
                <span class="topbar-notif"></span>
            </a>
            <?php endif; ?>
            <button id="adminThemeToggle" class="admin-theme-toggle" title="Toggle theme" aria-label="Toggle theme">
                <span class="t-sun"><i class="bi bi-sun-fill"></i></span>
                <span class="t-moon"><i class="bi bi-moon-stars-fill"></i></span>
                <span class="t-thumb"></span>
            </button>
            <a href="../index.php" class="btn-secondary btn-sm" style="font-size:.78rem;padding:6px 14px;">
                <i class="bi bi-shop"></i> Store
            </a>
            <button type="button" class="topbar-icon-btn admin-menu-toggle" id="adminMenuToggle" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </div>
    <div class="admin-content">
    <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($msg) ?></div>
    <?php endif; ?>
<script>
(function(){
    function tick(){
        const now = new Date();
        const h = now.getHours().toString().padStart(2,'0');
        const m = now.getMinutes().toString().padStart(2,'0');
        const s = now.getSeconds().toString().padStart(2,'0');
        const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
        const el = document.getElementById('topbarClock');
        if(el) el.textContent = days[now.getDay()] + ' ' + h + ':' + m + ':' + s;
    }
    tick(); setInterval(tick, 1000);
})();

// Admin theme toggle
(function(){
    var btn = document.getElementById('adminThemeToggle');
    var html = document.documentElement;
    function getTheme(){ return localStorage.getItem('st-theme') || 'dark'; }
    function applyTheme(t){
        html.setAttribute('data-theme', t);
        localStorage.setItem('st-theme', t);
    }
    applyTheme(getTheme());
    if(btn){
        btn.addEventListener('click', function(){
            var t = getTheme() === 'dark' ? 'light' : 'dark';
            applyTheme(t);
        });
    }
})();

// Admin mobile sidebar (off-canvas nav drawer)
(function(){
    var toggle = document.getElementById('adminMenuToggle');
    var sidebar = document.querySelector('.admin-sidebar');
    var backdrop = document.getElementById('adminSidebarBackdrop');
    if (!toggle || !sidebar || !backdrop) return;

    function openMenu(){
        sidebar.classList.add('is-open');
        backdrop.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }
    function closeMenu(){
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    toggle.addEventListener('click', function(){
        sidebar.classList.contains('is-open') ? closeMenu() : openMenu();
    });
    backdrop.addEventListener('click', closeMenu);
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') closeMenu();
    });
    // Close the drawer automatically once a nav link is tapped
    sidebar.querySelectorAll('a.sidebar-link').forEach(function(link){
        link.addEventListener('click', closeMenu);
    });
})();
</script>
