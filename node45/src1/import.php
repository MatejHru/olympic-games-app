<?php
// import.php
// Nacitanie olympijskych dat z CSV suboru do databazy.
// Ocakavany format CSV (oddelovac ;):
//   placing;discipline;name;surname;birth_Day;birth_place;birth_country;death_day;death_place;death_contry;oh_type;oh_year;oh_city;oh_country

session_start();
header('Content-Type: text/html; charset=UTF-8');
require_once __DIR__ . '/utils.php';

$isLoggedIn = ($_SESSION['loggedin'] ?? false) === true;
$canEdit = $isLoggedIn && canManageOlympicData();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost && !$canEdit) {
    http_response_code(403);
    exit('Na správu olympijských údajov potrebuješ oprávnenie.');
}
if ($isLoggedIn && !$canEdit) {
    http_response_code(403);
}

// ─────────────────────────────────────────────
// POMOCNE FUNKCIE PRE PRACU S DATABAZOU
// ─────────────────────────────────────────────

/**
 * Konvertuje datum z formatu D.M.YYYY (z CSV) na YYYY-MM-DD (MySQL DATE).
 * Ak je retazec prazdny alebo nema spravny format, vrati null.
 */
function convertDate(string $raw): ?string {
    $raw = trim($raw);
    if ($raw === '') return null;
    if (!preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/D', $raw, $parts)) return null;
    [, $day, $month, $year] = $parts;
    if (!checkdate((int)$month, (int)$day, (int)$year)) return null;
    return sprintf('%04d-%02d-%02d', (int)$year, (int)$month, (int)$day);
}

/**
 * Najde krajinu podla nazvu, alebo ju vytvori.
 * Tabulka: country (country_id, name, code)
 */
function getOrCreateCountry(PDO $pdo, string $name): int {
    $name = trim($name);
    $stmt = $pdo->prepare("SELECT country_id FROM country WHERE name = :name LIMIT 1");
    $stmt->execute([':name' => $name]);
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;

    $stmt = $pdo->prepare("INSERT IGNORE INTO country (name, code) VALUES (:name, NULL)");
    $stmt->execute([':name' => $name]);

    $newId = (int) $pdo->lastInsertId();
    if ($newId > 0) return $newId;

    // Duplicate – nacitaj existujuci zaznam
    $stmt = $pdo->prepare("SELECT country_id FROM country WHERE name = :name LIMIT 1");
    $stmt->execute([':name' => $name]);
    return (int) $stmt->fetchColumn();
}

/**
 * Nájde mesto podľa názvu a krajiny alebo ho vytvorí.
 * Tabulka: city (city_id, name, country_id)
 */
function getOrCreateCity(PDO $pdo, string $cityName, int $countryId): int {
    $city = [':name' => trim($cityName), ':country_id' => $countryId];
    $lookup = $pdo->prepare("SELECT city_id FROM city WHERE name = :name AND country_id = :country_id FOR UPDATE");
    $lookup->execute($city);
    if ($id = $lookup->fetchColumn()) return (int) $id;

    $insert = $pdo->prepare("INSERT INTO city (name, country_id) VALUES (:name, :country_id)
                            ON DUPLICATE KEY UPDATE city_id = city_id");
    $insert->execute($city);
    $lookup->execute($city);
    $id = $lookup->fetchColumn();
    if (!$id) {
        throw new InvalidArgumentException('Mesto sa nepodarilo priradiť ku krajine. Skontrolujte schému databázy.');
    }
    return (int) $id;
}

/**
 * Najde disciplinu podla nazvu, alebo ju vytvori.
 * Tabulka: discipline (discipline_id, name)
 */
function getOrCreateDiscipline(PDO $pdo, string $name): int {
    $name = trim($name);
    $stmt = $pdo->prepare("SELECT discipline_id FROM discipline WHERE name = :name LIMIT 1");
    $stmt->execute([':name' => $name]);
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;

    $stmt = $pdo->prepare("INSERT IGNORE INTO discipline (name) VALUES (:name)");
    $stmt->execute([':name' => $name]);

    $newId = (int) $pdo->lastInsertId();
    if ($newId > 0) return $newId;

    // Duplicate – nacitaj existujuci zaznam
    $stmt = $pdo->prepare("SELECT discipline_id FROM discipline WHERE name = :name LIMIT 1");
    $stmt->execute([':name' => $name]);
    return (int) $stmt->fetchColumn();
}

/**
 * Najde olympijske hry podla roku a typu, alebo ich vytvori.
 * Tabulka: olympic_games (oh_id, year, oh_order, type, city_id)
 */
function getOrCreateGames(PDO $pdo, int $year, string $type, int $cityId): int {
    $allowedTypes = ['LOH', 'ZOH'];
    if (!in_array($type, $allowedTypes, true)) {
        throw new InvalidArgumentException("Neplatny typ hier: '$type'. Povolene hodnoty su: " . implode(', ', $allowedTypes));
    }

    $stmt = $pdo->prepare("SELECT oh_id FROM olympic_games WHERE year = :year AND type = :type LIMIT 1");
    $stmt->execute([':year' => $year, ':type' => $type]);
    $id = $stmt->fetchColumn();
    if ($id) return (int) $id;

    // oh_order = poradie hier daneho typu (pocet existujucich zaznamov tohto typu + 1)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM olympic_games WHERE type = :type");
    $stmt->execute([':type' => $type]);
    $ohOrder = (int) $stmt->fetchColumn() + 1;

    $stmt = $pdo->prepare("INSERT INTO olympic_games (year, oh_order, type, city_id) VALUES (:year, :oh_order, :type, :city_id)");
    $stmt->execute([':year' => $year, ':oh_order' => $ohOrder, ':type' => $type, ':city_id' => $cityId]);
    return (int) $pdo->lastInsertId();
}

/**
 * Najde osobu podla mena, priezviska a mesta narodenia, alebo ju vytvori.
 * Tabulka: person (person_id, first_name, last_name, birth_day, birth_city_id, death_day, death_city_id)
 */
function getOrCreatePerson(
    PDO $pdo,
    string $firstName,
    string $lastName,
    string $birthDay,
    int $birthCityId,
    ?string $deathDay,
    ?int $deathCityId
): int {
    $stmt = $pdo->prepare(
        "SELECT person_id, death_day, death_city_id FROM person
         WHERE first_name = :first_name AND last_name = :last_name
           AND birth_day = :birth_day AND birth_city_id = :birth_city_id
         LIMIT 1"
    );
    $stmt->execute([':first_name' => $firstName, ':last_name' => $lastName, ':birth_day' => $birthDay, ':birth_city_id' => $birthCityId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $id = (int) $existing['person_id'];

        // Ak mame nove udaje o umrti a v DB su NULL, aktualizuj ich
        $needsUpdate = ($deathDay !== null && $existing['death_day'] === null)
                    || ($deathCityId !== null && $existing['death_city_id'] === null);

        if ($needsUpdate) {
            $updateDay  = $deathDay    ?? $existing['death_day'];
            $updateCity = $deathCityId ?? $existing['death_city_id'];
            $pdo->prepare(
                "UPDATE person SET death_day = :death_day, death_city_id = :death_city_id WHERE person_id = :person_id"
            )->execute([
                ':death_day'    => $updateDay,
                ':death_city_id'=> $updateCity,
                ':person_id'    => $id,
            ]);
        }

        return $id;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO person (first_name, last_name, birth_day, birth_city_id, death_day, death_city_id)
         VALUES (:first_name, :last_name, :birth_day, :birth_city_id, :death_day, :death_city_id)"
    );
    $stmt->execute([
        ':first_name'    => $firstName,
        ':last_name'     => $lastName,
        ':birth_day'     => $birthDay,
        ':birth_city_id' => $birthCityId,
        ':death_day'     => $deathDay,
        ':death_city_id' => $deathCityId,
    ]);
    return (int) $pdo->lastInsertId();
}

// ─────────────────────────────────────────────
// HLAVNA FUNKCIA IMPORTU
// ─────────────────────────────────────────────

function importRow(PDO $pdo, array $row): array {
    try {
        $g = fn(string $key) => trim($row[$key] ?? '');
        foreach (['name', 'surname', 'birth_place', 'birth_country', 'oh_city', 'oh_country', 'discipline'] as $required) {
            if ($g($required) === '') throw new InvalidArgumentException("Chýba hodnota $required.");
        }
        $birthDay = convertDate($g('birth_day'));
        if ($birthDay === null) throw new InvalidArgumentException('Dátum narodenia nie je platný.');

        // 1. Krajina a mesto narodenia
        $birthCountryId = getOrCreateCountry($pdo, $g('birth_country'));
        $birthCityId    = getOrCreateCity($pdo, $g('birth_place'), $birthCountryId);

        // 2. Krajina a mesto umrtia (mozu byt prazdne)
        $deathCityId = null;
        if ($g('death_place') !== '') {
            // Krajina umrtia – ak chyba, pouzi krajinu narodenia ako fallback
            $deathCountryName = $g('death_contry') !== '' ? $g('death_contry') : $g('birth_country');
            $deathCountryId   = getOrCreateCountry($pdo, $deathCountryName);
            $deathCityId      = getOrCreateCity($pdo, $g('death_place'), $deathCountryId);
        }

        // 3. Osoba – kluce su lowercase kvoli normalizacii hlavicky
        $personId = getOrCreatePerson(
            $pdo,
            $g('name'),
            $g('surname'),
            $birthDay,
            $birthCityId,
            convertDate($g('death_day')),
            $deathCityId
        );

        // 4. Mesto a krajina konania OH
        $hostCountryId = getOrCreateCountry($pdo, $g('oh_country'));
        $hostCityId    = getOrCreateCity($pdo, $g('oh_city'), $hostCountryId);

        // 5. Olympijske hry
        $gamesId = getOrCreateGames(
            $pdo,
            (int) $g('oh_year'),
            strtoupper($g('oh_type')),
            $hostCityId
        );

        // 6. Disciplina
        $disciplineId = getOrCreateDiscipline($pdo, $g('discipline'));

        // 7. Vysledok
        $stmt = $pdo->prepare(
            "INSERT INTO result (placement, person_id, olympics_id, discipline_id)
             VALUES (:placement, :person_id, :olympics_id, :discipline_id)
             ON DUPLICATE KEY UPDATE placement = VALUES(placement)"
        );
        $stmt->execute([
            ':placement'     => filter_var($g('placing'), FILTER_VALIDATE_INT) ?: throw new InvalidArgumentException('Chýba platné umiestnenie.'),
            ':person_id'     => $personId,
            ':olympics_id'   => $gamesId,
            ':discipline_id' => $disciplineId,
        ]);

        return ['status' => 'ok', 'message' => "Vlozeny (person_id=$personId, games_id=$gamesId, discipline_id=$disciplineId)"];

    } catch (InvalidArgumentException $e) {
        return ['status' => 'skip', 'message' => "Preskoceny – " . $e->getMessage()];
    } catch (PDOException $e) {
        error_log('Olympic result import failed: ' . $e->getMessage());
        return ['status' => 'error', 'message' => 'Výsledok sa nepodarilo uložiť.'];
    }
}

// ─────────────────────────────────────────────
// FUNKCIA: IMPORT HARKU 2 (olympijske hry)
// Format: type;year;order;city;country;code
// ─────────────────────────────────────────────

/**
 * Importuje jeden riadok z druheho harku (zoznam olympijskych hier).
 * Ocakavane kluce: type, year, order, city, country, code
 */
function importGamesRow(PDO $pdo, array $row): array {
    try {
        $g = fn(string $key) => trim($row[$key] ?? '');

        $type    = strtoupper($g('type'));
        $year    = (int) $g('year');
        $ohOrder = (int) $g('order');
        $cityName    = $g('city');
        $countryName = $g('country');
        $code        = $g('code');

        if ($cityName === '' || $countryName === '') {
            throw new InvalidArgumentException('Chýba mesto alebo krajina konania hier.');
        }

        $allowedTypes = ['LOH', 'ZOH'];
        if (!in_array($type, $allowedTypes, true)) {
            throw new InvalidArgumentException("Neplatny typ hier: '$type'.");
        }
        if ($year < 1850 || $year > 2100) {
            throw new InvalidArgumentException("Neplatny rok: '$year'.");
        }

        // Krajina
        $countryId = getOrCreateCountry($pdo, $countryName);

        // Aktualizuj code, ak je zname
        if ($code !== '') {
            $pdo->prepare("UPDATE country SET code = :code WHERE country_id = :id AND (code IS NULL OR code = '')")
                ->execute([':code' => $code, ':id' => $countryId]);
        }

        // Mesto
        $cityId = getOrCreateCity($pdo, $cityName, $countryId);

        // Olympijske hry
        $stmt = $pdo->prepare("SELECT oh_id FROM olympic_games WHERE year = :year AND type = :type LIMIT 1");
        $stmt->execute([':year' => $year, ':type' => $type]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            // Aktualizuj oh_order a city_id ak uz existuje
            $pdo->prepare("UPDATE olympic_games SET oh_order = :oh_order, city_id = :city_id WHERE oh_id = :oh_id")
                ->execute([':oh_order' => $ohOrder, ':city_id' => $cityId, ':oh_id' => $existingId]);
            return ['status' => 'ok', 'message' => "Aktualizovane OH $type $year (oh_id=$existingId)"];
        }

        $stmt = $pdo->prepare(
            "INSERT INTO olympic_games (year, oh_order, type, city_id) VALUES (:year, :oh_order, :type, :city_id)"
        );
        $stmt->execute([':year' => $year, ':oh_order' => $ohOrder, ':type' => $type, ':city_id' => $cityId]);
        $newId = (int) $pdo->lastInsertId();

        return ['status' => 'ok', 'message' => "Vlozene OH $type $year (oh_id=$newId)"];

    } catch (InvalidArgumentException $e) {
        return ['status' => 'skip', 'message' => "Preskoceny – " . $e->getMessage()];
    } catch (PDOException $e) {
        error_log('Olympic games import failed: ' . $e->getMessage());
        return ['status' => 'error', 'message' => 'Olympijské hry sa nepodarilo uložiť.'];
    }
}

// ─────────────────────────────────────────────
// POMOCNA FUNKCIA: spracuj CSV subor
// ─────────────────────────────────────────────

/**
 * Otvori CSV subor, precita hlavicku a spracuje kazdy riadok pomocou $callback.
 * Vracia pole vysledkov vo formate ['line'=>int,'status'=>string,'message'=>string].
 */
/**
 * Otvori CSV subor, precita hlavicku a spracuje kazdy riadok pomocou $callback.
 * Vracia pole vysledkov vo formate ['line'=>int,'status'=>string,'message'=>string].
 */
function processCsvFile(PDO $pdo, string $tmpPath, callable $callback): array {
    $results = [];

    $handle = fopen($tmpPath, 'r');
    if ($handle === false) {
        return [['line' => 0, 'status' => 'error', 'message' => 'Nepodarilo sa otvorit subor.']];
    }

    $rawHeaders = fgetcsv($handle, 0, ';', '"', '\\');
    if (!$rawHeaders) {
        fclose($handle);
        return [['line' => 0, 'status' => 'error', 'message' => 'CSV subor nema platnu hlavicku.']];
    }
    $headers = [];
    foreach ($rawHeaders as $h) {
        $headers[] = strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF"));
    }
    if (in_array('', $headers, true) || count(array_unique($headers)) !== count($headers)) {
        fclose($handle);
        return [['line' => 1, 'status' => 'error', 'message' => 'CSV má prázdny alebo opakovaný názov stĺpca.']];
    }
    $lineNumber = 1;
    while (($row = fgetcsv($handle, 0, ';', '"', '\\')) !== false) {
        $lineNumber++;

        // Kontrola, či riadok nie je prázdny (niekedy Excel nechá prázdne riadky na konci)
        if (array_filter($row) === [] && count($row) === 1 && $row[0] === null) {
            continue;
        }

        if (count($row) !== count($headers)) {
            $results[] = [
                    'line'    => $lineNumber,
                    'status'  => 'skip',
                    'message' => "Pocet stlpcov nezodpoveda hlavicke (" . count($row) . " vs " . count($headers) . ")",
            ];
            continue;
        }

        $pdo->beginTransaction();
        try {
            $result = $callback(array_combine($headers, $row));
            if ($result['status'] === 'ok') {
                $pdo->commit();
            } elseif ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $result['line']    = $lineNumber;
        $results[]         = $result;
    }

    fclose($handle);
    return $results;
}
// ─────────────────────────────────────────────
// SPRACOVANIE FORMULARA
// ─────────────────────────────────────────────

$results        = [];   // harok 1 – vysledky sportovci
$resultsGames   = [];   // harok 2 – olympijske hry
$csvParsed      = false;
$gamesParsed    = false;
$deleteMsg      = null;

if ($isPost) {
    verifyCsrfToken();
    require_once __DIR__ . '/../../hrusovsky_zadanie1/config.php';

    $conn = connectDatabase($hostname, $database, $username, $password);
    if (!$conn) {
        die("Nepodarilo sa pripojit k databaze.");
    }

    // ── VYMAZANIE OLYMPIJSKYCH UDAJOV ──────────────────────────────────────
    if (isset($_POST['action']) && $_POST['action'] === 'delete_data') {
        try {
            $conn->beginTransaction();
            $conn->exec("DELETE FROM result");
            $conn->exec("DELETE FROM person");
            $conn->exec("DELETE FROM olympic_games");
            $conn->exec("DELETE FROM discipline");
            $conn->exec("DELETE FROM city");
            $conn->exec("DELETE FROM country");
            $conn->commit();
            $deleteMsg = ['type' => 'success', 'text' => 'Všetky olympijské dáta boli úspešne vymazané. Import môžete spustiť znova.'];
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('Olympic data deletion failed: ' . $e->getMessage());
            $deleteMsg = ['type' => 'error', 'text' => 'Údaje sa nepodarilo vymazať.'];
        }
    } else {
        // ── HAROK 2: Olympijske hry ──
        if (isset($_FILES['csv_games']) && $_FILES['csv_games']['error'] === UPLOAD_ERR_OK) {
            $file2 = $_FILES['csv_games'];
            $ext2  = strtolower(pathinfo($file2['name'], PATHINFO_EXTENSION));
            if ($ext2 !== 'csv') {
                die("Harok 2: Povolene su iba CSV subory.");
            }
            $resultsGames = processCsvFile(
                $conn,
                $file2['tmp_name'],
                fn(array $row) => importGamesRow($conn, $row)
            );
            $gamesParsed = true;
        }

        // ── HAROK 1: Sportovci / vysledky ──
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['csv_file'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($ext !== 'csv') {
                die("Harok 1: Povolene su iba CSV subory.");
            }
            $results   = processCsvFile(
                $conn,
                $file['tmp_name'],
                fn(array $row) => importRow($conn, $row)
            );
            $csvParsed = true;
        }
    }
}

// ─────────────────────────────────────────────
// ZOBRAZENIE HTML STRANKY
// ─────────────────────────────────────────────

function summaryRow(array $results): array {
    $ok = $skip = $error = 0;
    foreach ($results as $r) {
        if ($r['status'] === 'ok')        $ok++;
        elseif ($r['status'] === 'skip')  $skip++;
        elseif ($r['status'] === 'error') $error++;
    }
    return compact('ok', 'skip', 'error');
}

$sum1 = summaryRow($results);
$sum2 = summaryRow($resultsGames);

$pageTitle  = 'Import športovcov';
$activePage = 'import';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <style>
        fieldset {
            border: 1.5px solid #e2e8f0; border-radius: 8px;
            padding: 20px 24px; margin-bottom: 20px; background: #fafbfc;
            min-inline-size: 0;
        }
        .import-access .btn { margin-top: 16px; }
        fieldset legend {
            font-family: 'Oswald', sans-serif; font-weight: 700;
            color: #1565c0; padding: 0 8px; font-size: 1rem;
        }
        fieldset pre {
            background: #edf2f7; padding: 8px 12px; border-radius: 4px;
            font-size: .8rem; overflow-x: auto; margin: 8px 0; color: #4a5568;
        }
        input[type="file"] {
            display: block; margin-top: 10px;
            padding: 8px; border: 1.5px dashed #cbd5e0; border-radius: 6px;
            background: #fff; width: 100%; cursor: pointer; font-size: .9rem;
        }
        input[type="file"]:hover { border-color: #1e88e5; }
        .import-result { margin-top: 24px; }
        .result-table { border-collapse: collapse; width: 100%; font-size: .86rem; }
        .result-table th {
            background: #edf2f7; color: #4a5568;
            padding: 8px 12px; text-align: left;
            font-family: 'Oswald', sans-serif; font-size: .82rem; letter-spacing: .04em;
        }
        .result-table td { padding: 7px 12px; border-bottom: 1px solid #e2e8f0; }
        .result-table tr:last-child td { border-bottom: none; }
        td.ok    { color: #276749; font-weight: 600; }
        td.skip  { color: #c05621; font-weight: 600; }
        td.error { color: #c53030; font-weight: 600; }
        .summary-bar {
            display: flex; flex-wrap: wrap; gap: 16px; align-items: center;
            background: #edf2f7; border-radius: 6px; padding: 10px 16px;
            font-size: .88rem; margin-bottom: 12px;
        }
        .summary-bar .ok-c    { color: #276749; font-weight: 700; }
        .summary-bar .skip-c  { color: #c05621; font-weight: 700; }
        .summary-bar .error-c { color: #c53030; font-weight: 700; }
        .danger-zone {
            border: 1.5px solid #fc8181; border-radius: 8px; padding: 20px 24px;
            background: #fff5f5; margin-top: 32px;
        }
        .danger-zone h3 { font-family: 'Oswald', sans-serif; color: #c53030; margin-bottom: 8px; }
        .danger-zone p { font-size: .88rem; color: #742a2a; margin-bottom: 12px; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/nav.php'; ?>

<main class="page-main">
    <h1 class="page-title">📥 Import športovcov</h1>

    <?php if (!$canEdit): ?>
        <section class="card import-access">
            <h2 class="card-title">Nahratie olympionikov a výsledkov</h2>
            <?php if ($isLoggedIn): ?>
                <p>Tento účet nemá oprávnenie na nahrávanie. Na import CSV sa prihlás lokálnym účtom editora.</p>
            <?php else: ?>
                <p>Súbory CSV môžu nahrávať používatelia s oprávnením editora.</p>
                <a class="btn btn-primary" href="login.php?next=import">Prihlásiť sa na import</a>
            <?php endif; ?>
        </section>
    <?php else: ?>

    <?php if ($deleteMsg): ?>
        <div class="alert alert-<?= $deleteMsg['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($deleteMsg['text']) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="import">

            <fieldset>
                <legend>Hárok 2 – Olympijské hry</legend>
                <p style="font-size:.88rem;color:#718096;">Spracuj ako prvý – OH musia existovať pred výsledkami.</p>
                <pre>type;year;order;city;country;code</pre>
                <input type="file" name="csv_games" accept=".csv">
                <small style="color:#718096;">Nepovinné – naplní / aktualizuje zoznam OH</small>
            </fieldset>

            <fieldset>
                <legend>Hárok 1 – Športovci / výsledky</legend>
                <pre>placing;discipline;name;surname;birth_day;birth_place;birth_country;death_day;death_place;death_contry;oh_type;oh_year;oh_city;oh_country</pre>
                <small>Dátumy zadaj vo formáte D.M.RRRR.</small>
                <input type="file" name="csv_file" accept=".csv">
                <small style="color:#718096;">Nepovinné</small>
            </fieldset>

            <button type="submit" class="btn btn-primary">📤 Nahrať a importovať</button>
        </form>
    </div>

    <!-- Výsledky importu Hárok 2 -->
    <?php if ($gamesParsed): ?>
    <div class="card import-result">
        <div class="card-title">Výsledky – Hárok 2 (Olympijské hry)</div>
        <div class="summary-bar">
            Spolu: <strong><?= count($resultsGames) ?></strong> riadkov &nbsp;|&nbsp;
            <span class="ok-c">✔ <?= $sum2['ok'] ?> vložených</span>
            <span class="skip-c">⚠ <?= $sum2['skip'] ?> preskočených</span>
            <span class="error-c">✘ <?= $sum2['error'] ?> chýb</span>
        </div>
        <div style="overflow-x:auto;">
            <table class="result-table">
                <thead><tr><th>Riadok</th><th>Status</th><th>Správa</th></tr></thead>
                <tbody>
                <?php foreach ($resultsGames as $r): ?>
                <tr>
                    <td><?= (int)$r['line'] ?></td>
                    <td class="<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></td>
                    <td><?= htmlspecialchars($r['message']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Výsledky importu Hárok 1 -->
    <?php if ($csvParsed): ?>
    <div class="card import-result">
        <div class="card-title">Výsledky – Hárok 1 (Športovci / výsledky)</div>
        <div class="summary-bar">
            Spolu: <strong><?= count($results) ?></strong> riadkov &nbsp;|&nbsp;
            <span class="ok-c">✔ <?= $sum1['ok'] ?> vložených</span>
            <span class="skip-c">⚠ <?= $sum1['skip'] ?> preskočených</span>
            <span class="error-c">✘ <?= $sum1['error'] ?> chýb</span>
        </div>
        <div style="overflow-x:auto;">
            <table class="result-table">
                <thead><tr><th>Riadok</th><th>Status</th><th>Správa</th></tr></thead>
                <tbody>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td><?= (int)$r['line'] ?></td>
                    <td class="<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></td>
                    <td><?= htmlspecialchars($r['message']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Nebezpečná zóna: vymazanie dát -->
    <div class="danger-zone">
        <h3>⚠ Vymazanie olympijských dát</h3>
        <p>
            Táto akcia <strong>nenávratne vymaže</strong> všetky záznamy z tabuliek
            <code>result</code>, <code>person</code>, <code>olympic_games</code>,
            <code>discipline</code>, <code>city</code> a <code>country</code>.
            Funkcia importu zostane zachovaná – dáta bude možné nahrať znova.
        </p>
        <form method="POST" onsubmit="return confirm_delete(event)">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="delete_data">
            <button type="submit" class="btn btn-danger" id="delete-btn">🗑 Vymazať všetky olympijské dáta</button>
        </form>
    </div>
    <?php endif; ?>
</main>

<?php if ($canEdit): ?>
<script>
// Nahradenie alert()/confirm() vlastnou inline validáciou – bez vyskakovacích okien
let deleteClicked = false;
function confirm_delete(e) {
    if (!deleteClicked) {
        e.preventDefault();
        const btn = document.getElementById('delete-btn');
        btn.textContent = '⚠ Kliknutím potvrďte – dáta budú nenávratne vymazané';
        btn.style.background = '#742a2a';
        deleteClicked = true;
        return false;
    }
    return true;
}
</script>
<?php endif; ?>
</body>
</html>
