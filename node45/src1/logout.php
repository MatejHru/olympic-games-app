<?php
// logout.php – odhlásenie používateľa

session_start();

// Uvoľnenie session premenných
$_SESSION = array();
session_unset();

session_destroy();  // Vymazanie session

header('Location: index.php');  // Presmerovanie na úvodnú stránku
exit;