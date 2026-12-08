<?php
// restricted.php

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.php");
    exit;
}

$pageTitle  = 'Zabezpečená stránka';
$activePage = '';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>

<main class="page-main" style="max-width:680px;">
    <h1 class="page-title">🔒 Zabezpečená stránka</h1>

    <div class="card">
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px;">
            <div style="width:60px;height:60px;border-radius:50%;background:linear-gradient(135deg,#1565c0,#42a5f5);color:#fff;display:flex;align-items:center;justify-content:center;font-family:'Oswald',sans-serif;font-size:1.4rem;flex-shrink:0;">
                <?= htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['full_name'], 0, 2))) ?>
            </div>
            <div>
                <h2 style="font-size:1.3rem;margin-bottom:4px;">Vitaj, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>
                <p style="color:#718096;font-size:.88rem;">📧 <?= htmlspecialchars($_SESSION['email']) ?></p>
            </div>
        </div>

        <?php if (isset($_SESSION['gid'])): ?>
            <div class="alert alert-info">🌐 Si prihlásený cez <strong>Google účet</strong> (ID: <?= htmlspecialchars($_SESSION['gid']) ?>)</div>
        <?php else: ?>
            <div class="alert alert-info">🔑 Si prihlásený cez <strong>lokálne konto</strong>.</div>
            <?php if (isset($_SESSION['created_at'])): ?>
                <p style="font-size:.88rem;color:#718096;margin-top:8px;">📅 Konto vytvorené: <?= htmlspecialchars($_SESSION['created_at']) ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;">
            <a href="profile.php" class="btn btn-primary">⚙ Môj profil</a>
            <a href="import.php" class="btn btn-secondary">📥 Import CSV</a>
            <a href="index.php" class="btn btn-secondary">🏠 Domov</a>
            <a href="logout.php" class="btn btn-danger">🚪 Odhlásiť sa</a>
        </div>
    </div>
</main>
</body>
</html>
