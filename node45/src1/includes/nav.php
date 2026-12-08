<?php
/**
 * includes/nav.php – Shared navigation bar
 * Requires session_start() to be called before including.
 * Set $activePage = 'olympionici' etc. to highlight the active link.
 */
$activePage = $activePage ?? '';
$loggedIn   = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
?>
<nav class="site-nav">
    <a class="brand" href="index.php">🏟 Olympic Games</a>
    <ul>
        <li><a href="index.php"         <?= $activePage === 'index'       ? 'class="active"' : '' ?>>Domov</a></li>
        <li><a href="olympionici.php"   <?= $activePage === 'olympionici' ? 'class="active"' : '' ?>>🏅 Olympionici</a></li>
        <li><a href="import.php"        <?= $activePage === 'import'      ? 'class="active"' : '' ?>>📥 Import športovcov</a></li>
        <?php if (!$loggedIn): ?>
            <li><a href="register.php"  <?= $activePage === 'register'    ? 'class="active"' : '' ?>>Registrácia</a></li>
            <li><a href="login.php"     <?= $activePage === 'login'       ? 'class="active"' : '' ?>>Prihlásenie</a></li>
        <?php endif; ?>
    </ul>
    <div class="nav-user">
        <?php if ($loggedIn): ?>
            <span class="user-label">
                <?= isset($_SESSION['gid']) ? '🌐' : '👤' ?>
                <?= htmlspecialchars($_SESSION['full_name']) ?>
            </span>
            <a class="btn-profile" href="profile.php" title="Profil a história prihlásení">⚙ Profil</a>
            <a href="logout.php">Odhlásiť</a>
        <?php else: ?>
            <a href="login.php">Prihlásiť sa</a>
        <?php endif; ?>
    </div>
</nav>
