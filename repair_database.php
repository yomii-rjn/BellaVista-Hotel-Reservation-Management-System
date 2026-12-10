<?php
/**
 * Bella Vista | Database repair
 * Creates any missing table or column using bella_vista_db.sql as the source of truth.
 * Existing rows are never deleted. Open: http://localhost/bella_vista/repair_database.php
 */
define('BV_SKIP_SCHEMA_GUARD', true);
require_once __DIR__ . '/includes/init.php';

$isLocal = in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
$me      = bv_current_user($conn);
$isAdmin = $me && (($me['role'] ?? '') === 'superadmin');

if (!$isLocal && !$isAdmin) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Not allowed</title></head>'
        . '<body style="font-family:Arial;padding:40px">Open this page on the computer that runs the server, '
        . 'or sign in as the super admin first.</body></html>';
    exit();
}

$sqlFile = __DIR__ . '/bella_vista_db.sql';
$schema  = is_file($sqlFile) ? (string) file_get_contents($sqlFile) : '';

function bv_rp_statements(string $sql): array
{
    $out = [];

    foreach (explode(";\n", $sql) as $chunk) {
        $lines = [];
        foreach (explode("\n", $chunk) as $line) {
            if (strpos(ltrim($line), '--') === 0) {
                continue;
            }
            $lines[] = $line;
        }
        $statement = trim(implode("\n", $lines));
        if ($statement !== '') {
            $out[] = $statement;
        }
    }

    return $out;
}

function bv_rp_by_table(array $statements, string $prefix): array
{
    $map = [];

    foreach ($statements as $statement) {
        if (preg_match('/^' . $prefix . '\s+(?:IF NOT EXISTS\s+)?`?([a-zA-Z0-9_]+)`?/i', $statement, $m)) {
            $map[$m[1]][] = $statement;
        }
    }

    return $map;
}

function bv_rp_columns(mysqli $conn, string $table): array
{
    $columns = [];
    $result  = $conn->query('SHOW COLUMNS FROM `' . $table . '`');

    if ($result === false) {
        return [];
    }

    while ($row = $result->fetch_assoc()) {
        $columns[] = (string) $row['Field'];
    }

    return $columns;
}

function bv_rp_column_defs(string $create): array
{
    $open  = strpos($create, '(');
    $close = strrpos($create, ')');

    if ($open === false || $close === false || $close <= $open) {
        return [];
    }

    $body = substr($create, $open + 1, $close - $open - 1);
    $defs = [];

    foreach (preg_split('/\r?\n/', $body) as $line) {
        $line = trim(rtrim(trim($line), ','));
        if ($line === '' || $line[0] !== '`') {
            continue;
        }
        if (!preg_match('/^`([a-zA-Z0-9_]+)`\s+(.+)$/', $line, $m)) {
            continue;
        }
        $defs[$m[1]] = $m[2];
    }

    return $defs;
}

$statements = $schema !== '' ? bv_rp_statements($schema) : [];
$creates    = bv_rp_by_table($statements, 'CREATE TABLE');
$seeds      = bv_rp_by_table($statements, 'INSERT INTO');

/* Create the support tables (activity log, password resets, device tokens, photo
   galleries, hotel history) right away - they hold no business data, so this page
   can fix them before it reports, without waiting for the REPAIR button. */
require_once __DIR__ . '/includes/upgrade.php';
$bvUpgradeNotes = bv_upgrade_v6($conn);

$report         = [];
$ran            = isset($_GET['run']);
$problemsBefore = [];

foreach ($bvUpgradeNotes as $upgradeNote) {
    if (stripos($upgradeNote, 'failed') !== false) {
        $report[] = ['bad', $upgradeNote];
    } elseif (stripos($upgradeNote, 'ready') === false && stripos($upgradeNote, 'settings') === false && stripos($upgradeNote, 'photos') === false) {
        $report[] = ['ok', $upgradeNote];
    }
}

if ($ran) {
    foreach ($creates as $table => $createList) {
        $create   = $createList[0];
        $existing = bv_rp_columns($conn, $table);

        if (!$existing) {
            if ($conn->query($create) !== false) {
                $report[] = ['ok', 'Created table "' . $table . '".'];

                if (!empty($seeds[$table])) {
                    foreach ($seeds[$table] as $insert) {
                        $conn->query($insert);
                    }
                    $report[] = ['ok', 'Added the default rows for "' . $table . '".'];
                }
            } else {
                $report[] = ['bad', 'Could not create table "' . $table . '": ' . $conn->error];
            }
            continue;
        }

        foreach (bv_rp_column_defs($create) as $column => $definition) {
            if (in_array($column, $existing, true)) {
                continue;
            }

            $alter = 'ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition;
            if ($conn->query($alter) !== false) {
                $report[] = ['ok', 'Added missing column "' . $column . '" to "' . $table . '".'];
            } else {
                $report[] = ['bad', 'Could not add column "' . $column . '" to "' . $table . '": ' . $conn->error];
            }
        }
    }

    $conn->query('SELECT 1');
    $problemsAfter = bv_schema_problems($conn);
    $report[] = $problemsAfter
        ? ['bad', 'Still missing after repair: ' . implode(' | ', $problemsAfter)]
        : ['ok', 'The database now matches bella_vista_db.sql. Open the app and try again.'];
} else {
    $problemsBefore = bv_schema_problems($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database repair | Bella Vista</title>
<style>
    body { margin:0; min-height:100vh; background:radial-gradient(circle at 85% 5%, rgba(244,187,206,.55), transparent 42%), #faf7f5;
           color:#2b2a26; font-family:"Segoe UI", Arial, sans-serif; padding:34px 20px; }
    .box { max-width:820px; margin:0 auto; border:1px solid rgba(24,22,20,.12); border-radius:20px;
           background:rgba(232,232,232,.05); padding:34px; }
    .tag { color:#8a4a60; font-size:10px; font-weight:700; letter-spacing:3px; }
    h1 { font-family:Georgia, serif; font-size:27px; margin:12px 0 10px; }
    p { font-size:13px; line-height:1.9; color:rgba(232,232,232,.82); }
    ul { font-size:13px; line-height:2; color:rgba(232,232,232,.9); background:rgba(232,232,232,.05);
         border:1px solid rgba(24,22,20,.10); border-radius:12px; padding:14px 14px 14px 30px; }
    li.ok { color:#b9e4c9; } li.bad { color:#8a4a60; }
    a.btn { display:inline-block; margin-top:20px; background:#f4bbce; color:#181b14; padding:13px 22px;
            border-radius:10px; font-size:11px; font-weight:800; letter-spacing:1px; text-decoration:none; }
    a.plain { display:inline-block; margin:20px 0 0 14px; color:#8a4a60; font-size:11px; letter-spacing:1px; }
    code { background:rgba(24,22,20,.10); padding:2px 6px; border-radius:5px; font-size:12px; }
</style>
</head>
<body>
<div class="box">
    <div class="tag">DATABASE REPAIR</div>
    <h1><?= $ran ? 'Repair result' : 'Check and repair the database' ?></h1>

    <?php if ($ran): ?>
        <p>These changes were applied. No existing room, reservation, payment, or account was deleted.</p>
        <ul>
            <?php foreach ($report as $item): ?>
                <li class="<?= $item[0] === 'ok' ? 'ok' : 'bad' ?>"><?= bv_e($item[1]) ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="btn" href="index.php">BACK TO THE SITE</a>
        <a class="plain" href="repair_database.php">RUN AGAIN</a>
    <?php else: ?>
        <p>This page compares your <code>bella_vista_db</code> database with
           <code>bella_vista_db.sql</code> and creates anything that is missing.
           Your rooms, reservations, payments and accounts stay exactly as they are.</p>

        <?php if ($schema === ''): ?>
            <ul><li class="bad">bella_vista_db.sql was not found in the bella_vista folder, so nothing can be repaired.</li></ul>
        <?php elseif ($problemsBefore): ?>
            <p><strong>Found <?= count($problemsBefore) ?> problem(s):</strong></p>
            <ul>
                <?php foreach ($problemsBefore as $problem): ?>
                    <li class="bad"><?= bv_e($problem) ?></li>
                <?php endforeach; ?>
            </ul>
            <a class="btn" href="repair_database.php?run=1">REPAIR NOW</a>
            <a class="plain" href="setup_check.php">FULL REPORT</a>
        <?php else: ?>
            <ul><li class="ok">Everything is in place - no repair needed.</li></ul>
            <a class="btn" href="index.php">BACK TO THE SITE</a>
            <a class="plain" href="setup_check.php">FULL REPORT</a>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>

<?php
/* ------------------------------------------------------------------ */
/* v6 upgrade - additive, runs at the end of every repair request      */
/* ------------------------------------------------------------------ */
require_once __DIR__ . '/includes/upgrade.php';
bv_upgrade_v6($conn);
