<?php
/**
 * Shared Terms & Conditions text (now editable from the super admin dashboard).
 */
require_once __DIR__ . '/includes/init.php';

function bv_terms_text(mysqli $conn): string
{
    return bv_setting($conn, 'terms_and_conditions', 'Terms and conditions have not been configured yet.');
}

if (basename((string) ($_SERVER['PHP_SELF'] ?? '')) === 'terms_content.php') {
    header('Content-Type: text/plain; charset=utf-8');
    echo bv_terms_text($conn);
    exit();
}
