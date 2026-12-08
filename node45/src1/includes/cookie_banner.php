<?php
/**
 * includes/cookie_banner.php – Cookie consent banner
 * Shows only until user clicks Accept. Uses a cookie to remember consent.
 */
if (!isset($_COOKIE['cookie_consent'])): ?>
<div id="cookie-banner">
    <p>
        🍪 Táto stránka používa <strong>súbory cookies</strong> a ukladá osobné údaje (e-mail, meno)
        za účelom autentifikácie a vedenia histórie prihlásení.
        Viac informácií nájdete v našich
        <a href="#" onclick="return false;">podmienkach ochrany súkromia</a>.
    </p>
    <div class="cookie-actions">
        <button class="btn btn-primary" onclick="acceptCookies()">Prijať</button>
        <button class="btn btn-secondary" onclick="document.getElementById('cookie-banner').remove()">Zavrieť</button>
    </div>
</div>
<script>
function acceptCookies() {
    // Uloží súhlas ako cookie na 365 dní
    const d = new Date();
    d.setFullYear(d.getFullYear() + 1);
    document.cookie = 'cookie_consent=1; expires=' + d.toUTCString() + '; path=/; SameSite=Lax';
    document.getElementById('cookie-banner').remove();
}
</script>
<?php endif; ?>
