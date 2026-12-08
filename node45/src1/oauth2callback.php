<?php

use Google\Client;
use Google\Service\Oauth2;

session_start();
require_once __DIR__ . '/utils.php';

if (!googleLoginEnabled()) {
    http_response_code(404);
    exit('Google prihlásenie nie je nastavené.');
}

require_once __DIR__ . '/../../hrusovsky_zadanie1/vendor/autoload.php';

$client = new Client();
$client->setClientId(getenv('GOOGLE_CLIENT_ID'));
$client->setClientSecret(getenv('GOOGLE_CLIENT_SECRET'));
$client->setRedirectUri(getenv('GOOGLE_REDIRECT_URI'));
$client->addScope(['email', 'profile']);

if (isset($_GET['error'])) {
    unset($_SESSION['oauth_state']);
    http_response_code(400);
    exit('Google prihlásenie bolo prerušené. <a href="login.php">Späť na prihlásenie</a>');
}

if (!isset($_GET['code'])) {
    $state = bin2hex(random_bytes(32));
    $_SESSION['oauth_state'] = $state;
    $client->setState($state);
    header('Location: ' . $client->createAuthUrl());
    exit;
}

$expectedState = $_SESSION['oauth_state'] ?? null;
$state = $_GET['state'] ?? null;
unset($_SESSION['oauth_state']);
if (!is_string($expectedState) || !is_string($state) || !hash_equals($expectedState, $state)
    || !is_string($_GET['code'])) {
    http_response_code(400);
    exit('Platnosť prihlásenia vypršala. <a href="login.php">Skúsiť znova</a>');
}

try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (isset($token['error'])) {
        throw new RuntimeException('Google rejected the authorization code');
    }
    $client->setAccessToken($token);
    $account = (new Oauth2($client))->userinfo->get();
    if (!$account->getVerifiedEmail() || !$account->getId()) {
        throw new RuntimeException('Google account has no verified identity');
    }
} catch (Exception $error) {
    error_log('Google sign-in failed: ' . $error::class);
    http_response_code(400);
    exit('Google prihlásenie sa nepodarilo. <a href="login.php">Späť na prihlásenie</a>');
}

session_regenerate_id(true);
$_SESSION = [
    'loggedin' => true,
    'full_name' => $account->getName() ?: $account->getEmail(),
    'email' => $account->getEmail(),
    'gid' => $account->getId(),
];
header('Location: index.php');
exit;
