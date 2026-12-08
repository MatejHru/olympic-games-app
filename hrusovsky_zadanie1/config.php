<?php

$hostname = getenv('DB_HOST') ?: '127.0.0.1';
$database = getenv('DB_NAME') ?: 'olympics';
$username = getenv('DB_USER') ?: 'olympics';
$password = getenv('DB_PASSWORD') ?: '';

function connectDatabase(string $host, string $db, string $user, string $password): PDO
{
    return new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
