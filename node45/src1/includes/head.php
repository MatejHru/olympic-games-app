<?php
/**
 * includes/head.php – Shared HTML <head> with Google Fonts + global CSS
 * Usage: require_once __DIR__ . '/includes/head.php';
 * Before including, set $pageTitle = 'Page Title';
 */
$pageTitle = $pageTitle ?? 'Olympic Games';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<!-- Google Fonts: Inter (body) + Oswald (headings) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500;700&display=swap" rel="stylesheet">
<style>
    /* ── Reset & Base ────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 16px; }
    body {
        font-family: 'Inter', sans-serif;
        background: #f0f4f8;
        color: #1a202c;
        line-height: 1.6;
        min-height: 100vh;
    }
    h1, h2, h3, h4 { font-family: 'Oswald', sans-serif; font-weight: 700; }

    /* ── Navigation ──────────────────────────────────── */
    .site-nav {
        background: linear-gradient(135deg, #1565c0, #1e88e5);
        padding: 0 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,.2);
        position: sticky;
        top: 0;
        z-index: 100;
    }
    .site-nav .brand {
        color: #fff;
        font-family: 'Oswald', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        padding: 14px 0;
        text-decoration: none;
        letter-spacing: .05em;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .site-nav ul {
        list-style: none;
        display: flex;
        flex-wrap: wrap;
        gap: 2px;
        padding: 6px 0;
    }
    .site-nav ul li a {
        display: block;
        padding: 8px 14px;
        color: #bbdefb;
        text-decoration: none;
        border-radius: 6px;
        font-size: .9rem;
        font-weight: 500;
        transition: background .15s, color .15s;
    }
    .site-nav ul li a:hover,
    .site-nav ul li a.active {
        background: rgba(255,255,255,.18);
        color: #fff;
    }
    .nav-user {
        color: #bbdefb;
        font-size: .88rem;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 0;
    }
    .nav-user .user-label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 500;
    }
    .nav-user a {
        background: rgba(255,255,255,.15);
        color: #fff;
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: .85rem;
        transition: background .15s;
    }
    .nav-user a:hover { background: rgba(255,255,255,.3); }
    .nav-user a.btn-profile {
        background: rgba(255,255,255,.1);
        border: 1px solid rgba(255,255,255,.25);
    }

    /* ── Main content wrapper ────────────────────────── */
    .page-main {
        max-width: 1200px;
        margin: 36px auto;
        padding: 0 20px;
    }
    .page-title {
        font-family: 'Oswald', sans-serif;
        font-size: 1.8rem;
        color: #1565c0;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* ── Card ────────────────────────────────────────── */
    .card {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,.08);
        padding: 24px 28px;
        margin-bottom: 24px;
    }
    .card-title {
        font-family: 'Oswald', sans-serif;
        font-size: 1.1rem;
        color: #1565c0;
        margin-bottom: 16px;
        padding-bottom: 8px;
        border-bottom: 2px solid #e3f0fc;
    }

    /* ── Forms ───────────────────────────────────────── */
    .form-group {
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        font-weight: 600;
        font-size: .88rem;
        color: #4a5568;
        margin-bottom: 6px;
        letter-spacing: .01em;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
        display: block;
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #cbd5e0;
        border-radius: 6px;
        font-size: .95rem;
        font-family: 'Inter', sans-serif;
        background: #fafbfc;
        color: #1a202c;
        transition: border-color .2s, box-shadow .2s;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #1e88e5;
        box-shadow: 0 0 0 3px rgba(30,136,229,.15);
        background: #fff;
    }
    .form-group input:invalid:not(:placeholder-shown) {
        border-color: #e53e3e;
    }
    .form-group input:valid:not(:placeholder-shown) {
        border-color: #38a169;
    }
    .form-hint {
        font-size: .78rem;
        color: #718096;
        margin-top: 4px;
    }

    /* ── Buttons ─────────────────────────────────────── */
    .btn {
        display: inline-block;
        padding: 10px 22px;
        border: none;
        border-radius: 6px;
        font-size: .95rem;
        font-family: 'Inter', sans-serif;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        text-align: center;
        transition: background .15s, transform .1s, box-shadow .15s;
    }
    .btn:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(0,0,0,.15); }
    .btn:active { transform: translateY(0); }
    .btn-primary  { background: #1e88e5; color: #fff; }
    .btn-primary:hover  { background: #1565c0; }
    .btn-success  { background: #38a169; color: #fff; }
    .btn-success:hover  { background: #2f855a; }
    .btn-danger   { background: #e53e3e; color: #fff; }
    .btn-danger:hover   { background: #c53030; }
    .btn-secondary { background: #edf2f7; color: #4a5568; border: 1.5px solid #cbd5e0; }
    .btn-secondary:hover { background: #e2e8f0; }
    .btn-google {
        background: #fff;
        color: #4a5568;
        border: 1.5px solid #cbd5e0;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-size: .95rem;
        font-family: 'Inter', sans-serif;
        font-weight: 600;
        width: 100%;
        padding: 11px 22px;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        transition: background .15s, box-shadow .15s;
    }
    .btn-google:hover { background: #f7fafc; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
    .btn-full { width: 100%; }

    /* ── Alerts ──────────────────────────────────────── */
    .alert {
        padding: 12px 16px;
        border-radius: 6px;
        font-size: .92rem;
        margin-bottom: 16px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .alert-error   { background: #fff5f5; color: #c53030; border-left: 4px solid #fc8181; }
    .alert-success { background: #f0fff4; color: #276749; border-left: 4px solid #68d391; }
    .alert-info    { background: #ebf8ff; color: #2b6cb0; border-left: 4px solid #63b3ed; }
    .alert ul { padding-left: 16px; margin: 0; }

    /* ── Tables ──────────────────────────────────────── */
    .table-responsive { overflow-x: auto; border-radius: 8px; }
    .data-table { border-collapse: collapse; width: 100%; }
    .data-table thead tr { background: linear-gradient(135deg, #1565c0, #1e88e5); color: #fff; }
    .data-table thead th {
        padding: 12px 16px;
        text-align: left;
        font-family: 'Oswald', sans-serif;
        font-size: .9rem;
        letter-spacing: .04em;
        white-space: nowrap;
    }
    .data-table thead th a { color: #fff; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
    .data-table thead th a:hover { text-decoration: underline; }
    .data-table tbody tr { transition: background .1s; }
    .data-table tbody tr:nth-child(even) { background: #f7fafc; }
    .data-table tbody tr:hover { background: #ebf8ff; }
    .data-table tbody td { padding: 10px 16px; border-bottom: 1px solid #e2e8f0; font-size: .91rem; }
    .data-table .placement { font-weight: 700; text-align: center; }
    .medal-1 { color: #806600; }
    .medal-2 { color: #4a5568; }
    .medal-3 { color: #9c4b14; }
    .sort-icon { opacity: .5; font-size: .72rem; }
    .sort-icon.active { opacity: 1; color: #ffd700; }

    /* ── Divider ─────────────────────────────────────── */
    .divider {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #a0aec0;
        font-size: .85rem;
        margin: 20px 0;
    }
    .divider::before, .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }

    /* ── Cookie banner ───────────────────────────────── */
    #cookie-banner {
        position: fixed;
        bottom: 0; left: 0; right: 0;
        background: #1a202c;
        color: #e2e8f0;
        padding: 16px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        z-index: 9999;
        box-shadow: 0 -4px 16px rgba(0,0,0,.3);
        font-size: .88rem;
    }
    #cookie-banner p { flex: 1; min-width: 200px; }
    #cookie-banner a { color: #63b3ed; }
    #cookie-banner .cookie-actions { display: flex; gap: 10px; flex-shrink: 0; }

    /* ── Responsive ──────────────────────────────────── */
    @media (max-width: 768px) {
        .site-nav { padding: 8px 16px; flex-direction: column; align-items: stretch; gap: 10px; }
        .site-nav .brand { justify-content: center; padding: 4px 0; }
        .site-nav ul { justify-content: center; gap: 6px; }
        .site-nav ul li a { padding: 8px 10px; }
        .nav-user {
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px solid rgba(255,255,255,0.12);
        }

        .page-main { padding: 0 14px; margin: 22px auto; }
        .page-title { font-size: 1.45rem; }
        .card { padding: 18px 14px; }

        .data-table thead th, .data-table tbody td { padding: 9px 10px; font-size: .84rem; }

        #cookie-banner { padding: 12px 14px; }
        #cookie-banner .cookie-actions { width: 100%; }
        #cookie-banner .cookie-actions .btn { flex: 1; }
    }

    @media (max-width: 480px) {
        html { font-size: 14px; }

        .site-nav ul { justify-content: flex-start; }
        .site-nav ul li { flex: 1 1 calc(50% - 6px); }
        .site-nav ul li a { text-align: center; }

        .page-main { padding: 0 10px; margin: 16px auto; }
        .card { border-radius: 8px; }

        .alert { flex-direction: column; }
        .form-group input,
        .form-group select,
        .form-group textarea { padding: 10px 12px; }

        /* Full width action buttons only in form/content contexts on small screens. */
        .card form .btn,
        .hero-btns .btn-light,
        .hero-btns .btn-white,
        .auth-wrap .btn,
        .info-row .btn { width: 100%; }
    }
</style>
