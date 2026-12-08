<?php

function postText(string $name): string
{
    $value = $_POST[$name] ?? null;
    return is_string($value) ? $value : '';
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function verifyCsrfToken(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Platnosť formulára vypršala. Obnovte stránku a skúste znova.');
    }
}

function canManageOlympicData(): bool
{
    if (empty($_SESSION['user_id']) || isset($_SESSION['gid'])) {
        return false;
    }
    $editors = array_map('trim', explode(',', strtolower(getenv('OLYMPICS_EDITORS') ?: '')));
    return in_array(strtolower($_SESSION['email'] ?? ''), $editors, true);
}

function googleLoginEnabled(): bool
{
    return (bool) (getenv('GOOGLE_CLIENT_ID') && getenv('GOOGLE_CLIENT_SECRET') && getenv('GOOGLE_REDIRECT_URI'));
}
// utils.php – pomocné funkcie pre validáciu a prácu s používateľmi

/**
 * Skontroluje, či je zadaná hodnota prázdna (null, prázdny reťazec, len medzery).
 */
function isEmpty(?string $value): bool {
    return $value === null || trim($value) === '';
}

/**
 * Skontroluje, či používateľ s daným e-mailom už existuje v databáze.
 */
function userExist(PDO $pdo, string $email): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_account WHERE email = :email");
    $stmt->execute([':email' => $email]);
    return (int) $stmt->fetchColumn() > 0;
}
