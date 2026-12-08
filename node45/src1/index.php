<?php
session_start();
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';

$pageTitle  = 'Domov – Olympic Games';
$activePage = 'index';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        .hero {
            background: linear-gradient(135deg, #1565c0 0%, #1e88e5 50%, #42a5f5 100%);
            color: #fff;
            padding: 64px 24px;
            text-align: center;
            border-radius: 12px;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(21,101,192,.3);
        }
        .hero h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 2.8rem;
            letter-spacing: .04em;
            margin-bottom: 12px;
        }
        .hero p { font-size: 1.05rem; opacity: .9; max-width: 560px; margin: 0 auto 24px; }
        .hero-btns { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .hero .btn-light {
            background: rgba(255,255,255,.15);
            color: #fff;
            border: 1.5px solid rgba(255,255,255,.5);
            padding: 11px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: .95rem;
            transition: background .15s;
        }
        .hero .btn-light:hover { background: rgba(255,255,255,.3); }
        .hero .btn-white {
            background: #fff;
            color: #1565c0;
            border: none;
            padding: 11px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: .95rem;
            transition: box-shadow .15s;
        }
        .hero .btn-white:hover { box-shadow: 0 4px 12px rgba(0,0,0,.2); }

        .pages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
        }
        .page-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,.07);
            padding: 22px 18px;
            text-align: center;
            text-decoration: none;
            color: #1a202c;
            transition: box-shadow .15s, transform .15s;
            border: 1.5px solid transparent;
        }
        .page-card:hover {
            box-shadow: 0 6px 20px rgba(21,101,192,.15);
            transform: translateY(-3px);
            border-color: #90caf9;
        }
        .page-card .icon { font-size: 2.4rem; margin-bottom: 10px; }
        .page-card .label { font-family: 'Oswald', sans-serif; font-size: 1rem; font-weight: 700; color: #1565c0; }
        .page-card .desc  { font-size: .8rem; color: #718096; margin-top: 6px; line-height: 1.4; }

        .info-row {
            display: flex; align-items: center; gap: 12px;
            background: #fff; border-radius: 10px;
            padding: 16px 20px; margin-bottom: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,.07);
        }
        .info-row .avatar {
            width: 48px; height: 48px; border-radius: 50%;
            background: linear-gradient(135deg, #1565c0, #42a5f5);
            color: #fff; display: flex; align-items: center; justify-content: center;
            font-family: 'Oswald', sans-serif; font-size: 1.1rem; flex-shrink: 0;
        }
        .info-row .info h3 { font-size: 1rem; margin-bottom: 2px; }
        .info-row .info p  { font-size: .85rem; color: #718096; }

        @media (max-width: 768px) {
            .hero { padding: 46px 16px; margin-bottom: 20px; }
            .hero h1 { font-size: 2.1rem; }
            .hero p { font-size: .95rem; margin-bottom: 16px; }
            .hero-btns { gap: 8px; }
            .pages-grid { grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px; }
            .page-card { padding: 16px 12px; }
            .page-card .icon { font-size: 2rem; }
        }

        @media (max-width: 480px) {
            .hero { border-radius: 8px; padding: 34px 12px; }
            .hero h1 { font-size: 1.7rem; }
            .hero-btns a { width: 100%; }

            .info-row {
                flex-direction: column;
                align-items: flex-start;
                padding: 12px;
                gap: 8px;
            }
            .info-row .avatar { width: 42px; height: 42px; font-size: 1rem; }
            .info-row .info { width: 100%; }
            .info-row .btn { width: 100%; margin-left: 0 !important; }

            .pages-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<main class="page-main">

    <!-- Hero -->
    <div class="hero">
        <h1>🏟 Olympic Games APP</h1>
        <p>Prehľad slovenských olympionikov, ich výsledkov a histórie olympijských hier.</p>
        <div class="hero-btns">
            <a class="btn-white" href="olympionici.php">🏅 Zobraziť olympionikov</a>
            <?php if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true): ?>
                <a class="btn-light" href="login.php">Prihlásiť sa</a>
                <a class="btn-light" href="register.php">Registrácia</a>
            <?php else: ?>
                <a class="btn-light" href="profile.php">⚙ Môj profil</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Logged-in user info -->
    <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
    <div class="info-row">
        <div class="avatar">
            <?= htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['full_name'], 0, 2))) ?>
        </div>
        <div class="info">
            <h3>Vitaj, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h3>
            <p>
                📧 <?= htmlspecialchars($_SESSION['email']) ?>
                &nbsp;·&nbsp;
                <?php if (isset($_SESSION['gid'])): ?>
                    🌐 Prihlásený cez Google
                <?php else: ?>
                    🔑 Lokálne konto
                    <?php if (isset($_SESSION['created_at'])): ?>
                        &nbsp;· Vytvorené: <?= htmlspecialchars($_SESSION['created_at']) ?>
                    <?php endif; ?>
                <?php endif; ?>
            </p>
        </div>
        <a href="profile.php" class="btn btn-secondary" style="margin-left:auto;white-space:nowrap;">⚙ Profil</a>
    </div>
    <?php endif; ?>

    <!-- Page cards -->
    <div class="card">
        <div class="card-title">Navigácia</div>
        <div class="pages-grid">
            <a class="page-card" href="olympionici.php">
                <div class="icon">🏅</div>
                <div class="label">Olympionici</div>
                <div class="desc">Prehľad so filtrovaním, zoraďovaním a stránkovaním</div>
            </a>
            <a class="page-card" href="import.php">
                <div class="icon">📥</div>
                <div class="label">Import športovcov</div>
                <div class="desc">Nahratie olympionikov a výsledkov zo súboru CSV</div>
            </a>
            <?php if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true): ?>
                <a class="page-card" href="register.php">
                    <div class="icon">📝</div>
                    <div class="label">Registrácia</div>
                    <div class="desc">Vytvorenie nového konta s 2FA ochranou</div>
                </a>
                <a class="page-card" href="login.php">
                    <div class="icon">🔑</div>
                    <div class="label">Prihlásenie</div>
                    <div class="desc">Lokálne konto alebo Google OAuth2</div>
                </a>
            <?php else: ?>
                <a class="page-card" href="profile.php">
                    <div class="icon">⚙</div>
                    <div class="label">Môj profil</div>
                    <div class="desc">Zmena mena, hesla a história prihlásení</div>
                </a>
                <a class="page-card" href="logout.php">
                    <div class="icon">🚪</div>
                    <div class="label">Odhlásiť sa</div>
                    <div class="desc">Ukončenie aktuálnej relácie</div>
                </a>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>
