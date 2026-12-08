<?php
// olympionik_detail.php – Detailná stránka olympionika

session_start();
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';

// ─── ID osoby z URL ───────────────────────────────────────────────────────
$personId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$backUrl  = filter_input(INPUT_GET, 'back') ?: 'olympionici.php';

// Základná bezpečnostná kontrola backUrl – musí začínať olympionici.php
if (!preg_match('/^olympionici\.php(?:\?|$)/', $backUrl)) {
    $backUrl = 'olympionici.php';
}

if (!$personId) {
    header('Location: olympionici.php');
    exit;
}

// ─── Pripojenie k DB ──────────────────────────────────────────────────────
$pdo = connectDatabase($hostname, $database, $username, $password);

if (!$pdo) {
    die('Nepodarilo sa pripojiť k databáze.');
}

// ─── Načítanie základných údajov o osobe ─────────────────────────────────
$person = null;
try {
    $stmt = $pdo->prepare("
        SELECT
            p.person_id,
            p.first_name,
            p.last_name,
            p.birth_day,
            p.death_day,
            bc.name        AS birth_city,
            bc_c.name      AS birth_country,
            dc.name        AS death_city,
            dc_c.name      AS death_country
        FROM person p
        LEFT JOIN city    bc   ON p.birth_city_id = bc.city_id
        LEFT JOIN country bc_c ON bc.country_id   = bc_c.country_id
        LEFT JOIN city    dc   ON p.death_city_id = dc.city_id
        LEFT JOIN country dc_c ON dc.country_id   = dc_c.country_id
        WHERE p.person_id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $personId]);
    $person = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Olympic athlete query failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Detail olympionika je dočasne nedostupný.');
}

if (!$person) {
    header('Location: olympionici.php');
    exit;
}

// ─── Načítanie všetkých výsledkov osoby ──────────────────────────────────
$results = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            r.placement,
            d.name        AS discipline,
            og.year,
            og.type,
            og.oh_order,
            host_city.name    AS host_city,
            host_country.name AS host_country
        FROM result r
        JOIN discipline    d            ON r.discipline_id  = d.discipline_id
        JOIN olympic_games og           ON r.olympics_id    = og.oh_id
        JOIN city          host_city    ON og.city_id       = host_city.city_id
        JOIN country       host_country ON host_city.country_id = host_country.country_id
        WHERE r.person_id = :id
        ORDER BY og.year ASC, d.name ASC
    ");
    $stmt->execute([':id' => $personId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Olympic results query failed: ' . $e->getMessage());
    $dbError = 'Výsledky sa nepodarilo načítať.';
}

// ─── Pomocné funkcie ─────────────────────────────────────────────────────
function formatDate(?string $date): string {
    if (!$date) return '–';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('d. m. Y') : $date;
}

function age(?string $birth, ?string $death): string {
    if (!$birth) return '–';
    try {
        $b = new DateTime($birth);
        $d = $death ? new DateTime($death) : new DateTime();
        $age = $b->diff($d)->y;
        return $death ? "$age rokov (†)" : "$age rokov";
    } catch (Exception $e) {
        return '–';
    }
}
$fullName = $person['first_name'] . ' ' . $person['last_name'];
$pageTitle = $fullName . ' – Olympionici';
$activePage = 'olympionici';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        .athlete-back { margin-bottom: 16px; }
        .athlete-heading { display: flex; align-items: center; gap: 16px; margin-bottom: 20px; }
        .athlete-heading .page-title { margin-bottom: 2px; overflow-wrap: anywhere; }
        .athlete-initials {
            display: grid; place-items: center; flex-shrink: 0;
            width: 56px; height: 56px; border-radius: 50%;
            background: #e3f0fc; color: #1565c0;
            font-family: 'Oswald', sans-serif; font-size: 1.4rem; font-weight: 700;
        }
        .athlete-meta { color: #4a5568; font-size: .9rem; }
        .athlete-facts {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
            gap: 12px 24px; padding-top: 16px; border-top: 1px solid #e2e8f0;
        }
        .athlete-facts dt { color: #4a5568; font-size: .82rem; font-weight: 600; }
        .athlete-facts dd { margin-top: 2px; }
        .athlete-results .data-table { min-width: 34rem; }
        .games-type {
            display: inline-block; padding: 2px 8px; border-radius: 10px;
            font-size: .78rem; font-weight: 700; background: #e3f0fc; color: #1565c0;
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<main class="page-main">
    <a class="btn btn-secondary athlete-back" href="<?= htmlspecialchars($backUrl) ?>">← Späť na zoznam olympionikov</a>

    <section class="card" aria-labelledby="athlete-name">
        <header class="athlete-heading">
            <div class="athlete-initials" aria-hidden="true">
                <?= htmlspecialchars(mb_strtoupper(mb_substr($person['first_name'], 0, 1) . mb_substr($person['last_name'], 0, 1))) ?>
            </div>
            <div>
                <h1 class="page-title" id="athlete-name"><?= htmlspecialchars($fullName) ?></h1>
                <?php if (!isset($dbError)): ?>
                    <p class="athlete-meta">Počet olympijských štartov <?= count($results) ?></p>
                <?php endif; ?>
            </div>
        </header>

        <dl class="athlete-facts">
            <div>
                <dt>Dátum narodenia</dt>
                <dd><?= formatDate($person['birth_day']) ?></dd>
            </div>
            <div>
                <dt>Miesto narodenia</dt>
                <dd>
                    <?= htmlspecialchars($person['birth_city'] ?: '–') ?>
                    <?php if ($person['birth_country']): ?>
                        <span class="athlete-meta">(<?= htmlspecialchars($person['birth_country']) ?>)</span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt>Vek</dt>
                <dd><?= age($person['birth_day'], $person['death_day']) ?></dd>
            </div>
            <?php if ($person['death_day']): ?>
                <div>
                    <dt>Dátum úmrtia</dt>
                    <dd><?= formatDate($person['death_day']) ?></dd>
                </div>
                <div>
                    <dt>Miesto úmrtia</dt>
                    <dd>
                        <?= htmlspecialchars($person['death_city'] ?: '–') ?>
                        <?php if ($person['death_country']): ?>
                            <span class="athlete-meta">(<?= htmlspecialchars($person['death_country']) ?>)</span>
                        <?php endif; ?>
                    </dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="card athlete-results" aria-labelledby="athlete-results">
        <h2 class="card-title" id="athlete-results">Olympijské výsledky</h2>
        <?php if (isset($dbError)): ?>
            <p class="alert alert-error"><?= htmlspecialchars($dbError) ?></p>
        <?php elseif (!$results): ?>
            <p class="athlete-meta">Žiadne zaznamenané výsledky.</p>
        <?php else: ?>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Tabuľka olympijských výsledkov">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Rok</th>
                            <th scope="col">Typ</th>
                            <th scope="col">Miesto konania</th>
                            <th scope="col">Disciplína</th>
                            <th scope="col" class="placement">Umiestnenie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $result):
                            $placement = (int) $result['placement'];
                            $medal = [1 => '🥇', 2 => '🥈', 3 => '🥉'][$placement] ?? '';
                            $medalClass = $medal ? 'medal-' . $placement : '';
                        ?>
                            <tr>
                                <td><?= (int) $result['year'] ?></td>
                                <td><span class="games-type"><?= htmlspecialchars($result['type']) ?></span></td>
                                <td>
                                    <?= htmlspecialchars($result['host_city']) ?>
                                    <span class="athlete-meta">(<?= htmlspecialchars($result['host_country']) ?>)</span>
                                </td>
                                <td><?= htmlspecialchars($result['discipline']) ?></td>
                                <td class="placement <?= $medalClass ?>">
                                    <span aria-hidden="true"><?= $medal ?></span> <?= $placement ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
