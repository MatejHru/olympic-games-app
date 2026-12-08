<?php
// register.php

session_start();
header('Cache-Control: no-store');

if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../../hrusovsky_zadanie1/vendor/autoload.php';
require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';
require_once __DIR__ . '/utils.php';

use RobThree\Auth\Providers\Qr\BaconQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

$errors      = [];
$reg_status  = null;
$qr_code     = null;
$user_secret = null;
$name = $email = '';

$pdo = connectDatabase($hostname, $database, $username, $password);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrfToken();

    $name            = trim(postText('name'));
    $email           = trim(postText('email'));
    $accountPassword = postText('password');
    $password_repeat = postText('password_repeat');

    // Validácia mena
    if (isEmpty($name)) {
        $errors[] = "Nevyplnené meno.";
    } elseif (mb_strlen($name) > 100) {
        $errors[] = "Meno môže mať najviac 100 znakov.";
    } elseif (!preg_match('/^[\p{L} \'-]+$/u', $name)) {
        $errors[] = "Meno obsahuje nepovolené znaky.";
    }

    // Validácia e-mailu
    if (isEmpty($email)) {
        $errors[] = "Nevyplnený e-mail.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "E-mail nie je v správnom formáte.";
    } elseif (mb_strlen($email) > 100) {
        $errors[] = "E-mail môže mať najviac 100 znakov.";
    } elseif (userExist($pdo, $email)) {
        $errors[] = "Používateľ s týmto e-mailom už existuje.";
    }

    // Validácia hesla
    if (isEmpty($accountPassword)) {
        $errors[] = "Nevyplnené heslo.";
    } elseif (mb_strlen($accountPassword) < 8) {
        $errors[] = "Heslo musí mať aspoň 8 znakov.";
    } elseif ($accountPassword !== $password_repeat) {
        $errors[] = "Heslá sa nezhodujú.";
    }

    if (empty($errors)) {
        $pw_hash = password_hash($accountPassword, PASSWORD_ARGON2ID);

        $tfa = new TwoFactorAuth(new BaconQrCodeProvider(4, '#ffffff', '#000000', 'svg'));
        $user_secret = $tfa->createSecret();
        $qr_code     = $tfa->getQRCodeImageAsDataUri('Olympic Games APP', $user_secret);

        $stmt = $pdo->prepare(
            "INSERT INTO user_account (name, email, password_hash, tfa_secret, created_at)
             VALUES (:name, :email, :password_hash, :tfa_secret, NOW())"
        );
        try {
            $stmt->execute([
                ':name'          => $name,
                ':email'         => $email,
                ':password_hash' => $pw_hash,
                ':tfa_secret'    => $user_secret,
            ]);
            $reg_status = 'success';
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) throw $error;
            $errors[] = "Používateľ s týmto e-mailom už existuje.";
        }
        unset($stmt);
    }

    unset($pdo);
}

$pageTitle  = 'Registrácia';
$activePage = 'register';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        .auth-wrap { max-width: 480px; margin: 50px auto; padding: 0 16px; }
        .auth-logo { text-align: center; margin-bottom: 24px; }
        .auth-logo h1 { font-family: 'Oswald', sans-serif; font-size: 2rem; color: #1565c0; }
        .auth-logo p { color: #718096; font-size: .9rem; margin-top: 4px; }
        .qr-box {
            background: #f0f8f4; border: 1.5px solid #68d391; border-radius: 8px;
            padding: 24px; text-align: center; margin-top: 8px;
        }
        .qr-box img { margin: 12px auto; display: block; }
        .secret-code {
            font-family: 'Courier New', monospace; font-size: 1.05rem;
            background: #e8f4ea; padding: 6px 14px; border-radius: 4px;
            display: inline-block; letter-spacing: 3px; font-weight: 700; color: #276749;
        }
        .qr-important { background: #fff8e1; border-left: 4px solid #f6ad55; padding: 10px 14px; border-radius: 4px; font-size: .88rem; margin-top: 12px; color: #744210; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<div class="auth-wrap">
    <div class="auth-logo">
        <h1>📝 Registrácia</h1>
        <p>Vytvorte si nové konto pre Olympic Games APP.</p>
    </div>

    <?php if ($reg_status === 'success'): ?>
        <div class="alert alert-success">✔ Registrácia prebehla úspešne!</div>
        <div class="qr-box">
            <h2 style="font-size:1.15rem;margin-bottom:8px;">🔒 Nastavenie 2FA</h2>
            <p style="font-size:.9rem;color:#4a5568;">Naskenujte QR kód alebo zadajte kód manuálne do aplikácie Google Authenticator / Authy:</p>
            <img src="<?= $qr_code ?>" alt="QR kód pre 2FA" width="200" height="200">
            <p style="margin-top:8px;font-size:.85rem;color:#718096;">Manuálny kód:</p>
            <span class="secret-code"><?= htmlspecialchars($user_secret) ?></span>
            <div class="qr-important">⚠ <strong>Uložte si tento kód teraz</strong> – po opustení stránky ho už neuvidíte!</div>
            <a href="login.php" class="btn btn-primary" style="margin-top:16px;display:inline-block;">Pokračovať na prihlásenie →</a>
        </div>
    <?php else: ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="form-group">
                    <label for="name">Celé meno</label>
                    <input type="text" name="name" id="name"
                           placeholder="napr. Ján Novák"
                           value="<?= htmlspecialchars($name) ?>"
                           required maxlength="100">
                    <div class="form-hint">Maximálne 100 znakov, iba písmená a medzery.</div>
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" name="email" id="email"
                           placeholder="jan.novak@example.com"
                           value="<?= htmlspecialchars($email) ?>"
                           required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="password">Heslo</label>
                    <input type="password" name="password" id="password"
                           required minlength="8" placeholder="••••••••">
                    <div class="form-hint">Minimálne 8 znakov.</div>
                </div>

                <div class="form-group">
                    <label for="password_repeat">Heslo znova</label>
                    <input type="password" name="password_repeat" id="password_repeat"
                           required minlength="8" placeholder="••••••••">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Vytvoriť konto</button>
            </form>
        </div>

        <p style="text-align:center;margin-top:16px;font-size:.9rem;color:#718096;">
            Máte už konto? <a href="login.php" style="color:#1e88e5;font-weight:600;">Prihláste sa</a>
        </p>

        <script>
        const pw  = document.getElementById('password');
        const pw2 = document.getElementById('password_repeat');
        function checkPw() {
            pw2.setCustomValidity(pw2.value && pw.value !== pw2.value ? 'Heslá sa nezhodujú.' : '');
        }
        pw.addEventListener('input', checkPw);
        pw2.addEventListener('input', checkPw);
        </script>
    <?php endif; ?>
</div>
</body>
</html>
