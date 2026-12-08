<?php
// olympionici.php – Tabuľka olympionikov s filtrovaním, zoraďovaním a stránkovaním (back-end)

session_start();
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';

// ─── Pripojenie k DB ───────────────────────────────────────────────────────
$pdo = connectDatabase($hostname, $database, $username, $password);

// ─── Načítanie dostupných rokov a disciplín pre dropdown filtre ────────────
$years       = [];
$disciplines = [];

if ($pdo) {
    $stmt = $pdo->query("SELECT DISTINCT og.year FROM olympic_games og ORDER BY og.year DESC");
    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->query("SELECT DISTINCT d.name FROM discipline d ORDER BY d.name ASC");
    $disciplines = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ─── Filtre z GET parametrov ──────────────────────────────────────────────
$filterYear = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: null;
$filterDisc = trim(filter_input(INPUT_GET, 'discipline') ?: '') ?: null;

// ─── Zoraďovanie ─────────────────────────────────────────────────────────
$allowedSortCols = ['surname', 'year', 'discipline'];
$sortCol = isset($_GET['sort']) && in_array($_GET['sort'], $allowedSortCols, true) ? $_GET['sort'] : '';
$sortDir = isset($_GET['dir'])  && in_array($_GET['dir'],  ['asc', 'desc'],       true) ? $_GET['dir']  : '';

// ─── Stránkovanie ─────────────────────────────────────────────────────────
$allowedPerPage = [10, 20, 50, 100, 0]; // 0 = všetky
$requestedPerPage = filter_input(INPUT_GET, 'per_page', FILTER_VALIDATE_INT);
$perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

// ─── Zostavenie WHERE ─────────────────────────────────────────────────────
$whereClauses = [];
$params       = [];

if ($filterYear !== null) {
    $whereClauses[] = 'og.year = :year';
    $params[':year'] = $filterYear;
}
if ($filterDisc !== null) {
    $whereClauses[] = 'd.name = :discipline';
    $params[':discipline'] = $filterDisc;
}

$whereSQL = count($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// ─── Mapovanie zoraďovacieho stĺpca na SQL výraz ─────────────────────────
$sortMap = [
    'surname'    => 'p.last_name',
    'year'       => 'og.year',
    'discipline' => 'd.name',
];

$orderSQL = '';
if ($sortCol !== '' && $sortDir !== '') {
    $dir      = strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC';
    $orderSQL = 'ORDER BY ' . $sortMap[$sortCol] . ' ' . $dir . ', r.result_id ASC';
} else {
    $orderSQL = 'ORDER BY og.year ASC, p.last_name ASC';
}

// ─── Počet všetkých záznamov (pre stránkovanie) ───────────────────────────
$totalRows = 0;
if ($pdo) {
    try {
        $countSql = "
            SELECT COUNT(*)
            FROM result r
            JOIN person        p      ON r.person_id     = p.person_id
            JOIN olympic_games og     ON r.olympics_id   = og.oh_id
            JOIN city          ci     ON og.city_id      = ci.city_id
            JOIN country       c_host ON ci.country_id   = c_host.country_id
            JOIN discipline    d      ON r.discipline_id = d.discipline_id
            $whereSQL
        ";
        $cStmt = $pdo->prepare($countSql);
        $cStmt->execute($params);
        $totalRows = (int) $cStmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Olympic athlete count failed: ' . $e->getMessage());
        $dbError = 'Zoznam olympionikov sa nepodarilo načítať.';
    }
}

// ─── Výpočet stránkovania ─────────────────────────────────────────────────
$totalPages = ($perPage > 0 && $totalRows > 0) ? (int) ceil($totalRows / $perPage) : 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($perPage > 0) ? ($page - 1) * $perPage : 0;

// ─── Hlavný SQL dopyt s LIMIT / OFFSET ───────────────────────────────────
$limitSQL = ($perPage > 0) ? "LIMIT :limit OFFSET :offset" : '';

$sql = "
    SELECT
        p.person_id,
        p.first_name,
        p.last_name,
        og.year,
        c_birth.name  AS represented_country,
        c_host.name   AS host_country,
        d.name        AS discipline,
        r.placement
    FROM result r
    JOIN person        p       ON r.person_id     = p.person_id
    JOIN olympic_games og      ON r.olympics_id   = og.oh_id
    JOIN city          ci      ON og.city_id      = ci.city_id
    JOIN country       c_host  ON ci.country_id   = c_host.country_id
    LEFT JOIN city     bc      ON p.birth_city_id = bc.city_id
    LEFT JOIN country  c_birth ON bc.country_id   = c_birth.country_id
    JOIN discipline    d       ON r.discipline_id = d.discipline_id
    $whereSQL
    $orderSQL
    $limitSQL
";

$rows = [];
if ($pdo) {
    try {
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        if ($perPage > 0) {
            $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Olympic athlete list failed: ' . $e->getMessage());
        $dbError = 'Zoznam olympionikov sa nepodarilo načítať.';
    }
}

// ─── Pomocné funkcie ──────────────────────────────────────────────────────

/** Vráti URL s updatnutým parametrom, zachová ostatné */
function buildUrl(array $overrides = []): string {
    $base = array_merge([
        'year'       => '',
        'discipline' => '',
        'sort'       => '',
        'dir'        => '',
        'per_page'   => 20,
        'page'       => 1,
    ], $_GET, $overrides);
    $base = array_filter($base, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($base);
}

/** Cyklus zoraďovania: žiadne → asc/desc (podla stlpca) → opacny smer → žiadne */
function sortUrl(string $col, string $currentCol, string $currentDir): string {
    $initialDir  = $col === 'year' ? 'desc' : 'asc';
    $oppositeDir = $initialDir === 'asc' ? 'desc' : 'asc';

    if ($currentCol !== $col || $currentDir === '') {
        return buildUrl(['sort' => $col, 'dir' => $initialDir, 'page' => 1]);
    }

    if ($currentDir === $initialDir) {
        return buildUrl(['sort' => $col, 'dir' => $oppositeDir, 'page' => 1]);
    }

    return buildUrl(['sort' => '', 'dir' => '', 'page' => 1]);
}

/** Ikona zoraďovania */
function sortIcon(string $col, string $currentCol, string $currentDir): string {
    if ($currentCol !== $col || $currentDir === '') return '<span class="sort-icon">⇅</span>';
    return $currentDir === 'asc'
        ? '<span class="sort-icon active">▲</span>'
        : '<span class="sort-icon active">▼</span>';
}

$colCount = 6 - ($filterYear !== null ? 1 : 0) - ($filterDisc !== null ? 1 : 0);
$pageTitle  = 'Olympionici';
$activePage = 'olympionici';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        /* ── Filtre ── */
        .filters {
            background:#fff; border-radius:10px; padding:16px 20px;
            box-shadow:0 2px 8px rgba(0,0,0,.07); margin-bottom:16px;
            display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;
        }
        .filter-group { display:flex; flex-direction:column; gap:4px; }
        .filter-group label { font-size:.82rem; font-weight:600; color:#4a5568; }
        .filter-group select {
            padding:8px 12px; border:1.5px solid #cbd5e0; border-radius:6px;
            font-size:.93rem; min-width:160px; background:#fafbfc;
            font-family:'Inter',sans-serif;
        }
        .filter-group select:focus { outline:none; border-color:#1e88e5; }
        .filters .btn { align-self:flex-end; }
        .active-filters { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
        .badge {
            background:#dbeafe; color:#1e40af;
            padding:4px 10px; border-radius:12px; font-size:.8rem; font-weight:600;
        }
        /* ── Table extras ── */
        .name-link { color:#1e88e5; text-decoration:none; font-weight:600; }
        .name-link:hover { text-decoration:underline; }
        .no-data { text-align:center; padding:32px; color:#a0aec0; }
        /* ── Info + per-page bar ── */
        .bar {
            display:flex; justify-content:space-between; align-items:center;
            flex-wrap:wrap; gap:10px; margin-bottom:10px;
        }
        .bar .info { color:#718096; font-size:.88rem; }
        .per-page-form { display:flex; align-items:center; gap:8px; font-size:.88rem; }
        .per-page-form select {
            padding:5px 10px; border:1.5px solid #cbd5e0; border-radius:6px;
            background:#fff; font-family:'Inter',sans-serif;
        }
        /* ── Pagination ── */
        .pagination {
            display:flex; flex-wrap:wrap; gap:4px;
            justify-content:center; margin-top:16px; padding-bottom:8px;
        }
        .pagination a, .pagination span {
            display:inline-block; padding:6px 13px;
            border:1.5px solid #cbd5e0; border-radius:6px;
            text-decoration:none; font-size:.85rem; color:#1e88e5;
            background:#fff; transition:background .15s;
        }
        .pagination a:hover { background:#dbeafe; }
        .pagination span.current {
            background:#1e88e5; color:#fff; border-color:#1e88e5; font-weight:700;
        }
        .pagination span.dots { border:none; background:none; color:#a0aec0; }

        @media (max-width: 768px) {
            .filters { padding: 12px; gap: 10px; }
            .filter-group { flex: 1 1 100%; }
            .filter-group select { width: 100%; min-width: 0; }
            .filters .btn { width: 100%; text-align: center; }

            .bar { flex-direction: column; align-items: stretch; gap: 8px; }
            .bar .info { font-size: .82rem; }
            .per-page-form { justify-content: space-between; }

            .pagination { justify-content: flex-start; overflow-x: auto; padding-bottom: 4px; }
            .pagination a, .pagination span { white-space: nowrap; }
        }

        @media (max-width: 480px) {
            .active-filters { gap: 6px; }
            .badge { font-size: .74rem; }
            .name-link { display: inline-block; max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: bottom; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/cookie_banner.php'; ?>

<main class="page-main">
    <h1 class="page-title">🏅 Olympionici</h1>

    <!-- Filtre -->
    <form method="GET" action="olympionici.php" class="filters">
        <div class="filter-group">
            <label for="f_year">Rok</label>
            <select name="year" id="f_year">
                <option value="">– Všetky roky –</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= (int)$y ?>" <?= $filterYear === (int)$y ? 'selected' : '' ?>>
                        <?= (int)$y ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="f_disc">Kategória / Šport</label>
            <select name="discipline" id="f_disc">
                <option value="">– Všetky kategórie –</option>
                <?php foreach ($disciplines as $disc): ?>
                    <option value="<?= htmlspecialchars($disc) ?>" <?= $filterDisc === $disc ? 'selected' : '' ?>>
                        <?= htmlspecialchars($disc) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($sortCol !== ''): ?>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sortCol) ?>">
            <input type="hidden" name="dir"  value="<?= htmlspecialchars($sortDir) ?>">
        <?php endif; ?>
        <input type="hidden" name="per_page" value="<?= $perPage ?>">
        <button type="submit" class="btn btn-primary">Filtrovať</button>
        <?php if ($filterYear !== null || $filterDisc !== null): ?>
            <a href="<?= buildUrl(['year' => '', 'discipline' => '', 'page' => 1]) ?>" class="btn btn-danger">✕ Zrušiť filtre</a>
        <?php endif; ?>
    </form>

    <!-- Aktívne filtre -->
    <?php if ($filterYear !== null || $filterDisc !== null): ?>
    <div class="active-filters">
        <?php if ($filterYear !== null): ?><span class="badge">📅 Rok: <?= $filterYear ?></span><?php endif; ?>
        <?php if ($filterDisc !== null): ?><span class="badge">🏊 Kategória: <?= htmlspecialchars($filterDisc) ?></span><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (isset($dbError)): ?>
        <p style="color:red;"><strong>Chyba DB:</strong> <?= htmlspecialchars($dbError) ?></p>
    <?php endif; ?>

    <!-- Info bar + per-page selector -->
    <div class="bar">
        <span class="info">
            <?php if ($perPage > 0): ?>
                Zobrazené záznamy <strong><?= $totalRows > 0 ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $totalRows) ?></strong>
                z <strong><?= $totalRows ?></strong>
            <?php else: ?>
                Zobrazených všetkých <strong><?= $totalRows ?></strong> záznamov
            <?php endif; ?>
            <?php if ($sortCol !== '' && $sortDir !== ''): ?>
                &nbsp;· Zoradené: <strong><?= htmlspecialchars($sortCol) ?></strong>
                (<?= $sortDir === 'asc' ? '▲' : '▼' ?>)
            <?php endif; ?>
        </span>
        <form method="GET" action="olympionici.php" class="per-page-form">
            <?php if ($filterYear !== null): ?><input type="hidden" name="year"       value="<?= $filterYear ?>"> <?php endif; ?>
            <?php if ($filterDisc !== null): ?><input type="hidden" name="discipline" value="<?= htmlspecialchars($filterDisc) ?>"> <?php endif; ?>
            <?php if ($sortCol !== ''): ?>
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sortCol) ?>">
                <input type="hidden" name="dir"  value="<?= htmlspecialchars($sortDir) ?>">
            <?php endif; ?>
            <input type="hidden" name="page" value="1">
            <label for="per_page_sel">Na stránku:</label>
            <select name="per_page" id="per_page_sel" onchange="this.form.submit()">
                <?php foreach ([10, 20, 50, 100] as $opt): ?>
                    <option value="<?= $opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                <?php endforeach; ?>
                <option value="0" <?= $perPage === 0 ? 'selected' : '' ?>>Všetky</option>
            </select>
        </form>
    </div>

    <!-- Tabuľka -->
    <div class="table-responsive card" style="padding:0;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>
                        <a href="<?= sortUrl('surname', $sortCol, $sortDir) ?>">
                            Priezvisko, Meno <?= sortIcon('surname', $sortCol, $sortDir) ?>
                        </a>
                    </th>
                    <?php if ($filterYear === null): ?>
                    <th>
                        <a href="<?= sortUrl('year', $sortCol, $sortDir) ?>">
                            Rok <?= sortIcon('year', $sortCol, $sortDir) ?>
                        </a>
                    </th>
                    <?php endif; ?>
                    <th>Reprezentovaná krajina</th>
                    <?php if ($filterDisc === null): ?>
                    <th>
                        <a href="<?= sortUrl('discipline', $sortCol, $sortDir) ?>">
                            Kategória <?= sortIcon('discipline', $sortCol, $sortDir) ?>
                        </a>
                    </th>
                    <?php endif; ?>
                    <th>Krajina konania OH</th>
                    <th style="text-align:center;">Umiestnenie</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="<?= $colCount ?>" class="no-data">
                            Žiadne záznamy nevyhovujú zadaným kritériám.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row):
                        $pl = $row['placement'];
                        $medalClass = $pl == 1 ? 'medal-1' : ($pl == 2 ? 'medal-2' : ($pl == 3 ? 'medal-3' : ''));
                        $medalEmoji = $pl == 1 ? '🥇' : ($pl == 2 ? '🥈' : ($pl == 3 ? '🥉' : ''));
                        $backUrl = urlencode('olympionici.php' . (count($_GET) ? '?' . http_build_query($_GET) : ''));
                    ?>
                    <tr>
                        <td>
                            <a class="name-link"
                               href="olympionik_detail.php?id=<?= (int)$row['person_id'] ?>&back=<?= $backUrl ?>">
                                <?= htmlspecialchars($row['last_name']) ?>, <?= htmlspecialchars($row['first_name']) ?>
                            </a>
                        </td>
                        <?php if ($filterYear === null): ?>
                            <td><?= (int)$row['year'] ?></td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($row['represented_country'] ?? '–') ?></td>
                        <?php if ($filterDisc === null): ?>
                            <td><?= htmlspecialchars($row['discipline']) ?></td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($row['host_country']) ?></td>
                        <td class="placement <?= $medalClass ?>">
                            <?= $medalEmoji ?> <?= $pl !== null ? (int)$pl : '–' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Stránkovanie -->
    <?php if ($perPage > 0 && $totalPages > 1): ?>
    <nav class="pagination" aria-label="Stránkovanie">
        <?php
        // Predchádzajúca stránka
        if ($page > 1): ?>
            <a href="<?= buildUrl(['page' => $page - 1]) ?>">&laquo; Predch.</a>
        <?php endif;

        // Čísla stránok s elipsami
        $window = 2; // počet stránok okolo aktuálnej
        for ($i = 1; $i <= $totalPages; $i++):
            if ($i === 1 || $i === $totalPages || abs($i - $page) <= $window):
                if ($i === $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= buildUrl(['page' => $i]) ?>"><?= $i ?></a>
                <?php endif;
            elseif ($i === $page - $window - 1 || $i === $page + $window + 1): ?>
                <span class="dots">…</span>
            <?php endif;
        endfor;

        // Nasledujúca stránka
        if ($page < $totalPages): ?>
            <a href="<?= buildUrl(['page' => $page + 1]) ?>">Ďalšia &raquo;</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>

</main>
</body>
</html>
