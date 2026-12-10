<?php
/**
 * Bella Vista | Session keep-alive
 * Called by the dashboard pages every four minutes so an in-use session never
 * expires mid-task. Touches only the portal that asked.
 */
require_once __DIR__ . '/includes/session.php';

$portal = (string) ($_GET['bv_portal'] ?? 'guest');
if (!in_array($portal, ['guest', 'staff', 'admin'], true)) {
    $portal = 'guest';
}

bv_session_boot($portal);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode([
    'ok'        => true,
    'portal'    => $portal,
    'signed_in' => !empty($_SESSION['user_id']),
    'server'    => date('c'),
]);
