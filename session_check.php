<?php
/**
 * Bella Vista | Session diagnostics
 * Open this in the same browser that keeps signing you out. It shows exactly how
 * the session is behaving - no passwords, no personal data, safe to screenshot.
 */
define('BV_SKIP_SCHEMA_GUARD', true);

require_once __DIR__ . '/includes/init.php';

$portal   = bv_current_portal();
$name     = session_name();
$sid      = session_id();
$savePath = (string) ($GLOBALS['bv_session_store'] ?? ini_get('session.save_path'));
$cookie   = session_get_cookie_params();
$userId   = (int) ($_SESSION['user_id'] ?? 0);
$remember = (string) ($_COOKIE[bv_remember_cookie_name()] ?? '');
$tokens   = bv_count($conn, 'SELECT COUNT(*) AS n FROM remember_tokens WHERE expires_at > NOW()');

$sessionFile = '';
if ($sid !== '' && $savePath !== '') {
    foreach (explode(';', $savePath) as $dir) {
        $dir = trim($dir);
        if ($dir !== '' && is_file($dir . '/sess_' . $sid)) {
            $sessionFile = $dir . '/sess_' . $sid;
            break;
        }
    }
}

$activity = bv_count($conn, 'SELECT COUNT(*) AS n FROM staff_activity WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Session check | Bella Vista</title>
<style>
    body { margin:0; padding:30px 18px; background:radial-gradient(circle at 85% 5%, rgba(244,187,206,.55), transparent 42%), #faf7f5;
        color:#2b2a26; font-family:'Segoe UI', Arial, sans-serif; }
    .box { max-width:840px; margin:0 auto; border:1px solid rgba(24,22,20,.12); border-radius:18px;
        background:rgba(232,232,232,.05); padding:28px; }
    .tag { color:#8a4a60; font-size:10px; font-weight:700; letter-spacing:3px; }
    h1 { font-family:Georgia,serif; font-size:24px; margin:10px 0 4px; }
    p.lead { font-size:12px; color:rgba(24,22,20,.66); line-height:1.9; }
    table { width:100%; border-collapse:collapse; font-size:12px; margin-top:16px; }
    td { padding:9px 8px; border-bottom:1px solid rgba(24,22,20,.05); vertical-align:top; }
    td:first-child { color:#74766c; width:230px; }
    .ok { color:#4f7a52; } .warn { color:#96701f; } .bad { color:#a94f5c; }
    .btn { display:inline-block; margin-top:18px; background:#f4bbce; color:#181b14; padding:10px 16px;
        border-radius:9px; font-size:11px; font-weight:800; letter-spacing:1px; text-decoration:none; }
    a.plain { color:#4f7a52; font-size:11px; text-decoration:none; margin-left:12px; }
</style>
</head>
<body>
<div class="box">
    <div class="tag">BELLA VISTA</div>
    <h1>Session check</h1>
    <p class="lead">Open this page in the browser where you get signed out. Nothing here is private - you can screenshot it.</p>

    <table>
        <tr><td>Portal detected</td><td><strong><?= bv_e($portal) ?></strong></td></tr>
        <tr><td>Session name</td><td><?= bv_e($name) ?></td></tr>
        <tr><td>Session id</td><td><?= $sid !== '' ? bv_e(substr($sid, 0, 10)) . '&hellip;' : '<span class="bad">none</span>' ?></td></tr>
        <tr><td>Session folder in use</td><td><?= bv_e($savePath !== '' ? $savePath : '(PHP default)') ?></td></tr>
        <tr><td>Session file on disk</td><td>
            <?php if ($sessionFile !== ''): ?>
                <span class="ok">found</span><br><span style="font-size:11px;color:#74766c;"><?= bv_e($sessionFile) ?></span>
            <?php else: ?>
                <span class="warn">not created yet (normal on the first page)</span>
            <?php endif; ?>
        </td></tr>
        <tr><td>Cookie path</td><td><?= bv_e((string) $cookie['path']) ?></td></tr>
        <tr><td>Cookie lifetime</td><td><?= (int) $cookie['lifetime'] ?> seconds (<?= round(((int) $cookie['lifetime']) / 3600, 1) ?> hours)</td></tr>
        <tr><td>Cookie HttpOnly / SameSite</td><td><?= $cookie['httponly'] ? 'yes' : 'no' ?> / <?= bv_e((string) ($cookie['samesite'] ?? 'unset')) ?></td></tr>
        <tr><td>Signed in now</td><td>
            <?php if ($userId > 0): ?>
                <span class="ok">yes</span> - user #<?= $userId ?>, role <?= bv_e((string) ($_SESSION['role'] ?? '')) ?>
            <?php else: ?>
                <span class="bad">no session user</span>
            <?php endif; ?>
        </td></tr>
        <tr><td>Stay-signed-in cookie</td><td>
            <?php if ($remember !== ''): ?>
                <span class="ok">present</span> - a lost session restores itself
            <?php else: ?>
                <span class="warn">absent</span> - sign out and in again to create one
            <?php endif; ?>
        </td></tr>
        <tr><td>Active device tokens in database</td><td><?= (int) $tokens ?></td></tr>
        <tr><td>Staff activity rows (24h)</td><td><?= (int) $activity ?></td></tr>
    </table>

    <a class="btn" href="index.php">BACK TO THE SITE</a>
    <a class="plain" href="session_check.php">Reload this page</a>
</div>
</body>
</html>
