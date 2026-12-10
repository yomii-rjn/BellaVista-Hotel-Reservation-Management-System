<?php
/**
 * Bella Vista | One-press v6 upgrade
 * Open http://localhost/bella_vista/upgrade_v6.php once after copying v6 in.
 * repair_database.php runs the same upgrade automatically.
 */
define('BV_SKIP_SCHEMA_GUARD', true);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/upgrade.php';

$report   = bv_upgrade_v6($conn);
$problems = bv_schema_problems($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bella Vista v6 upgrade</title>
<style>
    body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:26px;
        background:radial-gradient(circle at 85% 5%, rgba(145,92,110,.24), transparent 42%), #faf7f5;
        color:#2b2a26; font-family:'Segoe UI', Arial, sans-serif; }
    .box { max-width:720px; width:100%; border:1px solid rgba(24,22,20,.12); border-radius:20px;
        background:rgba(232,232,232,.05); padding:32px; }
    .tag { color:#8a4a60; font-size:10px; font-weight:700; letter-spacing:3px; }
    h1 { font-family:Georgia,serif; font-size:26px; margin:12px 0 6px; }
    p { font-size:12.5px; line-height:1.9; color:rgba(24,22,20,.72); }
    ul { font-size:12px; line-height:2; color:#4f7a52; background:rgba(184,214,176,.08);
        border:1px solid rgba(184,214,176,.25); border-radius:10px; padding:14px 14px 14px 30px; }
    .bad { color:#a94f5c; background:rgba(231,155,155,.08); border-color:rgba(231,155,155,.3); }
    a { display:inline-block; margin-top:16px; background:#f4bbce; color:#181b14; padding:11px 18px;
        border-radius:9px; font-size:11px; font-weight:800; letter-spacing:1px; text-decoration:none; }
</style>
</head>
<body>
<div class="box">
    <div class="tag">BELLA VISTA V6</div>
    <h1>Upgrade finished</h1>
    <p>Nothing was deleted. Rooms, guests, reservations and payments are untouched.</p>

    <ul>
        <?php foreach ($report as $line): ?>
            <li><?= bv_e($line) ?></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($problems): ?>
        <ul class="bad">
            <?php foreach ($problems as $problem): ?>
                <li><?= bv_e($problem) ?></li>
            <?php endforeach; ?>
        </ul>
        <p>Some tables are still missing. Open <strong>repair_database.php</strong> and press REPAIR NOW.</p>
    <?php else: ?>
        <p>Database check: all tables and columns are present.</p>
    <?php endif; ?>

    <a href="index.php">OPEN THE HOTEL WEBSITE</a>
</div>
</body>
</html>
