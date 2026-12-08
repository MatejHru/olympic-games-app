<?php
// login.php

session_start();
$returnPage = ($_GET['next'] ?? null) === 'import' ? 'import.php' : 'index.php';

if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: ' . $returnPage);
    exit;
}

require_once __DIR__ . '/../../hrusovsky_zadanie1/vendor/autoload.php';
require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';
require_once __DIR__ . '/utils.php';

use RobThree\Auth\Providers\Qr\BaconQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

$errors = '';
$email  = '';
$google_auth_url = 'oauth2callback.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrfToken();

    $email         = trim(postText('email'));
    $user_password = postText('password');
    $totp          = trim(postText('totp'));

    if (isEmpty($email)) {
        $errors = "Nevyplnený e-mail.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors = "E-mail nie je v správnom formáte.";
    } elseif (isEmpty($user_password)) {
        $errors = "Nevyplnené heslo.";
    } elseif (!preg_match('/^\d{6}$/D', $totp)) {
        $errors = "Zadajte šesťciferný kód pre 2FA.";
    }

    if (empty($errors)) {
        $pdo  = connectDatabase($hostname, $database, $username, $password);
        $stmt = $pdo->prepare(
            "SELECT account_id, name, email, password_hash, tfa_secret, created_at
             FROM user_account WHERE email = :email"
        );
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);

        if ($stmt->execute()) {
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $hashed_password = $row['password_hash'];

                if (password_verify($user_password, $hashed_password)) {
                    $tfa = new TwoFactorAuth(new BaconQrCodeProvider());
                    if ($tfa->verifyCode($row['tfa_secret'], $totp, 2)) {
                        session_regenerate_id(true);
                        $_SESSION['loggedin']   = true;
                        $_SESSION['user_id']    = $row['account_id'];
                        $_SESSION['full_name']  = $row['name'];
                        $_SESSION['email']      = $row['email'];
                        $_SESSION['created_at'] = $row['created_at'];

                        $hist = $pdo->prepare(
                            "INSERT INTO login_history (user_id, login_type) VALUES (:user_id, 'LOCAL')"
                        );
                        $hist->execute([':user_id' => $row['account_id']]);

                        header('Location: ' . $returnPage);
                        exit;
                    } else {
                        $errors = "Nesprávne prihlasovacie údaje.";
                    }
                } else {
                    $errors = "Nesprávne prihlasovacie údaje.";
                }
            } else {
                $errors = "Nesprávne prihlasovacie údaje.";
            }
        } else {
            $errors = "Chyba prihlásenia.";
        }
        unset($stmt, $pdo);
    }
}

$pageTitle  = 'Prihlásenie';
$activePage = 'login';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        .auth-wrap {
            max-width: 440px;
            margin: 60px auto;
            padding: 0 16px;
        }
        .auth-logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .auth-logo h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 2rem;
            color: #1565c0;
        }
        .auth-logo p { color: #718096; font-size: .9rem; margin-top: 4px; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<div class="auth-wrap">
    <div class="auth-logo">
        <h1>🏟 Prihlásenie</h1>
        <p>Vitajte späť! Zadajte svoje prihlasovacie údaje.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">⚠ <?= htmlspecialchars($errors) ?></div>
    <?php endif; ?>

    <div class="card">
        <form action="" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" name="email" id="email"
                       placeholder="jan.novak@example.com"
                       value="<?= htmlspecialchars($email) ?>"
                       required autocomplete="email">
            </div>

            <div class="form-group">
                <label for="password">Heslo</label>
                <input type="password" name="password" id="password"
                       required autocomplete="current-password" placeholder="••••••••">
            </div>

            <div class="form-group">
                <label for="totp">Kód 2FA</label>
                <input type="text" name="totp" id="totp"
                       placeholder="123456"
                       maxlength="6" inputmode="numeric"
                       autocomplete="one-time-code" required>
                <div class="form-hint">6-ciferný kód z vašej autentifikačnej aplikácie.</div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Prihlásiť sa</button>
        </form>

        <?php if ($returnPage === 'index.php' && googleLoginEnabled()): ?>
        <div class="divider">alebo</div>

        <a class="btn-google" href="<?= filter_var($google_auth_url, FILTER_SANITIZE_URL) ?>">
            <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.2l6.8-6.8C35.8 2.5 30.2 0 24 0 14.6 0 6.6 5.5 2.7 13.5l7.9 6.1C12.5 13.2 17.8 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17z"/><path fill="#FBBC05" d="M10.6 28.4A14.5 14.5 0 0 1 9.5 24c0-1.5.3-3 .7-4.4L2.3 13.5A24 24 0 0 0 0 24c0 3.8.9 7.4 2.5 10.6l8.1-6.2z"/><path fill="#34A853" d="M24 48c6.2 0 11.4-2.1 15.2-5.6l-7.5-5.8c-2.1 1.4-4.7 2.2-7.7 2.2-6.2 0-11.5-4.2-13.4-9.8l-7.9 6.1C6.6 42.5 14.6 48 24 48z"/><path fill="none" d="M0 0h48v48H0z"/></svg>
            Prihlásiť sa cez Google
        </a>
        <?php endif; ?>
    </div>

    <p style="text-align:center;margin-top:16px;font-size:.9rem;color:#718096;">
        Nemáte konto? <a href="register.php" style="color:#1e88e5;font-weight:600;">Zaregistrujte sa</a>
    </p>
</div>

<script>
// Front-end validation: totp must be exactly 6 digits
const totpInput = document.getElementById('totp');
totpInput.addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').substring(0, 6);
    this.setCustomValidity(this.value.length === 6 || this.value.length === 0 ? '' : 'Kód musí mať 6 číslic.');
});
</script>
</body>
</html>
