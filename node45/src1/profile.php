<?php
// profile.php – Profil používateľa: úprava mena, zmena hesla, história prihlásení

session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';
require_once __DIR__ . '/utils.php';

$pdo = connectDatabase($hostname, $database, $username, $password);
$userId = $_SESSION['user_id'] ?? null;

// Name can be updated for both local and Google logins.
$canEditName = true;
// Password is available only for local accounts.
$isLocalAccount = !isset($_SESSION['gid']);

// ─── Load current user data ────────────────────────────────────────────────
$user = null;
if ($userId && $pdo) {
    $stmt = $pdo->prepare("SELECT account_id, name, email, created_at FROM user_account WHERE account_id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ─── Handle form submissions ───────────────────────────────────────────────
$nameErrors     = [];
$passwordErrors = [];
$nameSuccess    = false;
$passwordSuccess= false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    verifyCsrfToken();

    // ── Update name (local aj Google) ───────────────────────────────────
    if (isset($_POST['action']) && $_POST['action'] === 'update_name') {
        $newName = trim(postText('name'));

        if (isEmpty($newName)) {
            $nameErrors[] = 'Meno nesmie byť prázdne.';
        } elseif (mb_strlen($newName) > 100) {
            $nameErrors[] = 'Meno môže mať najviac 100 znakov.';
        } elseif (!preg_match('/^[\p{L} \'-]+$/u', $newName)) {
            $nameErrors[] = 'Meno obsahuje nepovolené znaky.';
        }

        if (empty($nameErrors)) {
            if ($userId) {
                $stmt = $pdo->prepare("UPDATE user_account SET name = :name WHERE account_id = :id");
                $stmt->execute([':name' => $newName, ':id' => $userId]);
                $user['name'] = $newName;
            }
            $_SESSION['full_name'] = $newName;
            $nameSuccess  = true;
        }
    }

    // ── Change password (iba lokalne konto) ────────────────────────────
    if ($isLocalAccount && isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $currentPw  = postText('current_password');
        $newPw      = postText('new_password');
        $newPwAgain = postText('new_password_repeat');

        // Load current hash
        $stmt = $pdo->prepare("SELECT password_hash FROM user_account WHERE account_id = :id");
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();

        if (isEmpty($currentPw)) {
            $passwordErrors[] = 'Zadajte aktuálne heslo.';
        } elseif (!is_string($hash) || !password_verify($currentPw, $hash)) {
            $passwordErrors[] = 'Aktuálne heslo nie je správne.';
        }

        if (isEmpty($newPw)) {
            $passwordErrors[] = 'Zadajte nové heslo.';
        } elseif (mb_strlen($newPw) < 8) {
            $passwordErrors[] = 'Nové heslo musí mať aspoň 8 znakov.';
        } elseif ($newPw !== $newPwAgain) {
            $passwordErrors[] = 'Nové heslá sa nezhodujú.';
        }

        if (empty($passwordErrors)) {
            $newHash = password_hash($newPw, PASSWORD_ARGON2ID);
            $stmt = $pdo->prepare("UPDATE user_account SET password_hash = :h WHERE account_id = :id");
            $stmt->execute([':h' => $newHash, ':id' => $userId]);
            $passwordSuccess = true;
        }
    }
}

// ─── Load login history ────────────────────────────────────────────────────
$loginHistory = [];
if ($userId && $pdo) {
    try {
        $stmt = $pdo->prepare(
            "SELECT login_type, logged_at
             FROM login_history
             WHERE user_id = :id
             ORDER BY logged_at DESC
             LIMIT 50"
        );
        $stmt->execute([':id' => $userId]);
        $loginHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // ignore if table doesn't exist yet
    }
}

$pageTitle  = 'Môj profil';
$activePage = 'profile';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        @media (max-width: 768px) { .profile-grid { grid-template-columns: 1fr; } }

        .avatar-circle {
            width: 70px; height: 70px; border-radius: 50%;
            background: linear-gradient(135deg, #1565c0, #42a5f5);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Oswald', sans-serif;
            font-size: 1.6rem;
            flex-shrink: 0;
            margin-bottom: 16px;
        }
        .user-meta { font-size: .88rem; color: #718096; margin-top: 4px; }
        .history-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .history-table th {
            background: #edf2f7; color: #4a5568;
            padding: 8px 12px; text-align: left;
            font-family: 'Oswald', sans-serif; font-size: .82rem;
            letter-spacing: .04em;
        }
        .history-table td { padding: 8px 12px; border-bottom: 1px solid #e2e8f0; }
        .history-table tr:last-child td { border-bottom: none; }
        .badge-local { background: #ebf8ff; color: #2b6cb0; padding: 2px 8px; border-radius: 10px; font-size: .78rem; font-weight: 600; }
        .badge-oauth { background: #fff5eb; color: #c05621; padding: 2px 8px; border-radius: 10px; font-size: .78rem; font-weight: 600; }
        .google-account-note { background: #fff8e1; border-left: 4px solid #f6ad55; padding: 12px 16px; border-radius: 6px; font-size: .9rem; color: #744210; }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<main class="page-main">
    <h1 class="page-title">⚙ Môj profil</h1>

    <!-- User summary card -->
    <div class="card">
        <div class="avatar-circle">
            <?= htmlspecialchars(mb_strtoupper(mb_substr($user['name'] ?? $_SESSION['full_name'], 0, 2))) ?>
        </div>
        <h2 style="font-size:1.4rem;margin-bottom:4px;"><?= htmlspecialchars($_SESSION['full_name']) ?></h2>
        <div class="user-meta">📧 <?= htmlspecialchars($_SESSION['email']) ?></div>
        <?php if (isset($_SESSION['gid'])): ?>
            <div class="user-meta" style="margin-top:6px;">🌐 Prihlásený cez Google účet</div>
        <?php elseif (isset($_SESSION['created_at'])): ?>
            <div class="user-meta" style="margin-top:6px;">📅 Konto vytvorené: <?= htmlspecialchars($_SESSION['created_at']) ?></div>
        <?php endif; ?>
    </div>

    <?php if (!$isLocalAccount): ?>
        <div class="google-account-note" style="margin-bottom:24px;">
            ℹ Ste prihlásený cez Google účet. Heslo sa spravuje priamo cez Google.
            Meno v tejto aplikácii si však môžete upraviť nižšie.
        </div>
    <?php endif; ?>

    <?php if ($canEditName): ?>
    <div class="card">
        <div class="card-title">✏ Zmena mena</div>

        <?php if ($nameSuccess): ?>
            <div class="alert alert-success">✔ Meno bolo úspešne zmenené.</div>
        <?php endif; ?>
        <?php if (!empty($nameErrors)): ?>
            <div class="alert alert-error">
                <ul><?php foreach ($nameErrors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="profile.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="update_name">
            <div class="form-group">
                <label for="name">Celé meno</label>
                <input type="text" name="name" id="name"
                       value="<?= htmlspecialchars($user['name'] ?? $_SESSION['full_name']) ?>"
                       required maxlength="100"
                       placeholder="Ján Novák">
                <div class="form-hint">Maximálne 100 znakov, iba písmená.</div>
            </div>
            <button type="submit" class="btn btn-primary">Uložiť meno</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($isLocalAccount): ?>
    <div class="profile-grid">
        <!-- Change password -->
        <div class="card">
            <div class="card-title">🔒 Zmena hesla</div>

            <?php if ($passwordSuccess): ?>
                <div class="alert alert-success">✔ Heslo bolo úspešne zmenené.</div>
            <?php endif; ?>
            <?php if (!empty($passwordErrors)): ?>
                <div class="alert alert-error">
                    <ul><?php foreach ($passwordErrors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="profile.php" novalidate id="pw-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="current_password">Aktuálne heslo</label>
                    <input type="password" name="current_password" id="current_password"
                           required placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label for="new_password">Nové heslo</label>
                    <input type="password" name="new_password" id="new_password"
                           required minlength="8" placeholder="••••••••">
                    <div class="form-hint">Minimálne 8 znakov.</div>
                </div>
                <div class="form-group">
                    <label for="new_password_repeat">Nové heslo znova</label>
                    <input type="password" name="new_password_repeat" id="new_password_repeat"
                           required minlength="8" placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary">Zmeniť heslo</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Login history -->
    <div class="card">
        <div class="card-title">📋 História prihlásení</div>
        <?php if (empty($loginHistory)): ?>
            <p style="color:#718096;text-align:center;padding:16px 0;">Žiadne záznamy o prihlásení.</p>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Dátum a čas</th>
                        <th>Spôsob prihlásenia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loginHistory as $i => $h): ?>
                    <tr>
                        <td style="color:#a0aec0;"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($h['logged_at']) ?></td>
                        <td>
                            <?php if ($h['login_type'] === 'LOCAL'): ?>
                                <span class="badge-local">🔑 Lokálne konto</span>
                            <?php else: ?>
                                <span class="badge-oauth">🌐 Google OAuth</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<script>
// Front-end: check new password match
const npw  = document.getElementById('new_password');
const npw2 = document.getElementById('new_password_repeat');
if (npw && npw2) {
    function checkPw() {
        npw2.setCustomValidity(npw2.value && npw.value !== npw2.value ? 'Heslá sa nezhodujú.' : '');
    }
    npw.addEventListener('input', checkPw);
    npw2.addEventListener('input', checkPw);
}
</script>
</body>
</html>
