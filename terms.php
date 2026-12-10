<?php
require_once __DIR__ . '/includes/init.php';

$hotelName = bv_setting($conn, 'hotel_name', 'Bella Vista Hotel & Events Place');
$terms     = bv_setting($conn, 'terms_and_conditions', '');
$cancel    = bv_setting($conn, 'cancellation_policy', '');
$checkIn   = bv_setting($conn, 'check_in_time', '2:00 PM');
$checkOut  = bv_setting($conn, 'check_out_time', '12:00 NN');
$deadline  = bv_setting($conn, 'payment_deadline_days', '2');
$pct       = bv_setting($conn, 'partial_payment_percent', '30');

$fromKey = (string) ($_GET['from'] ?? '');
$backTargets = [
    'guest'        => ['guest/guest_dashboard.php', 'Back to my dashboard'],
    'receptionist' => ['receptionist/dashboard.php', 'Back to front desk dashboard'],
    'superadmin'   => ['superadmin/dashboard.php', 'Back to admin dashboard'],
];
$backHref  = $backTargets[$fromKey][0] ?? 'index.php';
$backLabel = $backTargets[$fromKey][1] ?? 'Back to hotel home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Terms &amp; Conditions | <?= bv_e($hotelName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{--ink:#2b2a26;--soft:#74766c;--line:rgba(24,22,20,.10);--rose:#8a4a60;--sage:#4f7a52;--pink:#f4bbce}
body{margin:0;color:var(--ink);font-family:'Segoe UI',Arial,sans-serif;background:radial-gradient(circle at 88% -8%,rgba(244,187,206,.55),transparent 46%),#faf7f5}
.sheet{max-width:900px;margin:44px auto;border:1px solid rgba(24,22,20,.08);border-radius:22px;background:#fff;padding:42px;box-shadow:0 20px 50px rgba(24,22,20,.08)}
h1{font-family:Georgia,serif;font-size:34px;margin:0 0 6px;color:var(--ink)}
h3{font-family:Georgia,serif;font-size:22px;color:var(--ink)}
.eyebrow{color:var(--rose);font-size:10px;letter-spacing:3px;font-weight:700}
p,li{color:#4a4c42;font-size:13px;line-height:2}
.rule{display:flex;gap:14px;padding:14px 0;border-bottom:1px solid rgba(24,22,20,.08)}
.rule i{color:var(--sage);margin-top:4px}
.rule strong{display:block;font-size:12px;color:var(--ink)}
a.back{color:var(--rose);font-size:11px;text-decoration:none;font-weight:700}
.note{margin-top:26px;padding:14px 16px;border-radius:12px;background:#fdf1f4;border:1px solid rgba(244,187,206,.8);font-size:11.5px;color:#7d3d53;line-height:1.8}
</style>
<?= bv_theme_boot('') ?>
</head>
<body>
<div class="sheet">
    <div class="eyebrow"><?= bv_e(strtoupper($hotelName)) ?></div>
    <h1>Terms &amp; Conditions</h1>
    <p style="color:var(--soft);font-size:11px;">Last updated <?= date('F d, Y') ?></p>

    <div style="margin:26px 0;"><?= nl2br(bv_e($terms)) ?></div>

    <h3>Key policies</h3>
    <div class="rule"><i class="fa-solid fa-clock"></i><div><strong>Check-in and check-out</strong>
        Check-in from <?= bv_e($checkIn) ?>; check-out until <?= bv_e($checkOut) ?>.</div></div>
    <div class="rule"><i class="fa-solid fa-money-bill-wave"></i><div><strong>Payments</strong>
        A <?= bv_e($pct) ?>% initial payment confirms a reservation. Balances are due
        <?= bv_e($deadline) ?> day(s) before arrival or at check-in.</div></div>
    <div class="rule"><i class="fa-solid fa-ban"></i><div><strong>Cancellation</strong> <?= bv_e($cancel) ?></div></div>
    <div class="rule"><i class="fa-solid fa-qrcode"></i><div><strong>Reservation QR code</strong>
        Every confirmed reservation receives a QR code that contains a secure reference only.
        Guest details stay in the hotel database and are retrieved by authorized staff.</div></div>

    <div class="note">
        This page is for reading. When you book, the same terms open in a window with a confirmation
        box that you must tick before the reservation can be confirmed.
    </div>

    <div style="margin-top:28px;"><a class="back" href="<?= bv_e($backHref) ?>">&larr; <?= bv_e($backLabel) ?></a></div>
</div>
</body>
</html>
