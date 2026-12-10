<?php
/**
 * Bella Vista | Database & environment report
 * Open: http://localhost/bella_vista/setup_check.php
 */
define('BV_SKIP_SCHEMA_GUARD', true);
require_once __DIR__ . '/includes/init.php';

$dbName = '';
$row = $conn->query('SELECT DATABASE() AS db');
if ($row) {
    $dbName = (string) ($row->fetch_assoc()['db'] ?? '');
}

$problems = bv_schema_problems($conn);
$map = bv_schema_map($conn);

$tableCounts = [];
foreach (array_keys($map ?? []) as $table) {
    $count = bv_all($conn, 'SELECT COUNT(*) AS n FROM `' . $table . '`');
    $tableCounts[$table] = $count ? (int) $count[0]['n'] : 0;
}

$testQueries = [
    'Reservations total'      => 'SELECT COUNT(*) AS n FROM reservations',
    'Available rooms'         => "SELECT COUNT(*) AS n FROM rooms WHERE status = 'available' AND is_active = 1",
    'Occupied rooms'          => "SELECT COUNT(*) AS n FROM rooms WHERE status = 'occupied'",
    'Pending payments'        => "SELECT COUNT(*) AS n FROM reservations WHERE balance > 0 AND status IN ('pending','confirmed','checked_in')",
    'Revenue this month'      => 'SELECT COALESCE(SUM(amount),0) AS n FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE()) AND verified = 1',
    'Reservation by status'   => 'SELECT status, COUNT(*) AS n FROM reservations GROUP BY status',
    "Today's arrivals"        => "SELECT COUNT(*) AS n FROM reservations WHERE check_in = CURDATE() AND status IN ('pending','confirmed','checked_in')",
    'Rooms with photos'       => "SELECT COUNT(*) AS n FROM rooms WHERE image <> ''",
    'Settings loaded'         => 'SELECT COUNT(*) AS n FROM system_settings',
    'Staff activity log'      => 'SELECT COUNT(*) AS n FROM staff_activity',
];

$results = [];
foreach ($testQueries as $label => $query) {
    $res = $conn->query($query);
    $results[$label] = $res === false
        ? ['ok' => false, 'detail' => 'Table or column missing', 'sql' => $conn->error]
        : ['ok' => true, 'detail' => 'OK', 'sql' => ''];
}

$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$allOk = $problems === [] && $phpOk && extension_loaded('mysqli');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database Report | Bella Vista</title>
<style>
    :root { --pink:#f4bbce; --mint:#4f7a52; --muted:#b9bdb4; }
    body { margin:0; padding:34px 18px; background:radial-gradient(circle at 85% 5%,rgba(244,187,206,.55),transparent 42%),#faf7f5;
           color:#2b2a26; font-family:'Segoe UI',Arial,sans-serif; }
    .wrap { max-width:900px; margin:0 auto; }
    .tag { color:var(--pink); font-size:10px; letter-spacing:3px; font-weight:700; }
    h1 { font-family:Georgia,serif; font-size:30px; margin:10px 0 6px; }
    p.lead { color:rgba(24,22,20,.66); font-size:12px; line-height:1.9; margin:0 0 22px; }
    .card { border:1px solid rgba(24,22,20,.10); border-radius:16px; background:rgba(232,232,232,.045); padding:20px; margin-bottom:18px; }
    h2 { font-family:Georgia,serif; font-size:18px; margin:0 0 14px; }
    table { width:100%; border-collapse:collapse; font-size:12px; }
    th, td { text-align:left; padding:8px 6px; border-bottom:1px solid rgba(24,22,20,.09); }
    td.right { text-align:right; }
    .ok { color:var(--mint); }
    .bad { color:var(--pink); }
    .banner { border-radius:14px; padding:16px 18px; font-size:13px; line-height:1.8; margin-bottom:20px; }
    .banner.good { background:rgba(85,122,79,.10); border:1px solid rgba(184,214,176,.4); color:var(--mint); }
    .banner.bad { background:rgba(145,92,110,.18); border:1px solid rgba(244,187,206,.35); color:var(--pink); }
    code { background:rgba(24,22,20,.10); padding:2px 6px; border-radius:5px; font-size:11px; }
    a { color:var(--mint); font-size:12px; }
    .steps { font-size:12px; line-height:2.1; color:rgba(24,22,20,.78); }
</style>
</head>
<body>
<div class="wrap">
    <div class="tag">BELLA VISTA</div>
    <h1>Database &amp; environment report</h1>
    <p class="lead">This page checks the PHP setup, the MySQL connection, and whether the imported database matches what the system expects.</p>

    <div class="banner <?= $allOk ? 'good' : 'bad' ?>">
        <?php if ($allOk): ?>
            Everything checks out. The database matches this version and all test queries ran.
        <?php else: ?>
            Something needs fixing — see the details below, then reload this page.
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Environment</h2>
        <table>
            <tr><td>PHP version</td><td class="right <?= $phpOk ? 'ok' : 'bad' ?>"><?= bv_e(PHP_VERSION) ?> <?= $phpOk ? '' : '(8.0+ required)' ?></td></tr>
            <tr><td>mysqli extension</td><td class="right <?= extension_loaded('mysqli') ? 'ok' : 'bad' ?>"><?= extension_loaded('mysqli') ? 'loaded' : 'MISSING' ?></td></tr>
            <tr><td>MySQL server</td><td class="right"><?= bv_e($conn->server_info) ?></td></tr>
            <tr><td>Database in use</td><td class="right <?= $dbName === 'bella_vista_db' ? 'ok' : 'bad' ?>"><?= bv_e($dbName !== '' ? $dbName : 'not selected') ?></td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Tables found</h2>
        <?php if ($tableCounts): ?>
            <table>
                <tr><th>Table</th><th class="right">Rows</th></tr>
                <?php foreach ($tableCounts as $table => $count): ?>
                    <tr><td><?= bv_e($table) ?></td><td class="right"><?= (int) $count ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p class="bad" style="font-size:12px;">No tables found — the SQL file has not been imported yet.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Schema check</h2>
        <?php if (!$problems): ?>
            <p class="ok" style="font-size:12px;">All required tables and columns are present.</p>
        <?php else: ?>
            <table>
                <?php foreach ($problems as $problem): ?>
                    <tr><td class="bad"><?= bv_e($problem) ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Dashboard queries</h2>
        <table>
            <tr><th>Query</th><th class="right">Result</th></tr>
            <?php foreach ($results as $label => $result): ?>
                <tr>
                    <td><?= bv_e($label) ?></td>
                    <td class="right <?= $result['ok'] ? 'ok' : 'bad' ?>">
                        <?= $result['ok'] ? 'OK' : bv_e($result['detail'])
                            . ($result['sql'] !== '' ? '<br><span style="font-size:10px;">' . bv_e($result['sql']) . '</span>' : '') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card">
        <h2>If anything is red</h2>
        <div class="steps">
            1. Open <code>http://localhost/phpmyadmin</code><br>
            2. Click <strong>Import</strong><br>
            3. Choose <code>bella_vista_db.sql</code> from your <code>bella_vista</code> folder<br>
            4. Click <strong>Go</strong>, then reload this page
        </div>
        <p style="font-size:11px;color:var(--muted);margin-bottom:0;">
            Importing replaces the tables and clears old test data. If your MySQL root account has a password,
            put it in <code>db.php</code> first, or the connection check above will stay red.
        </p>
    </div>

    <p><a href="index.php">&larr; Back to the hotel home page</a></p>
</div>
</body>
</html>
