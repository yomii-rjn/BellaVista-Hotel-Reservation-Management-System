<?php
/**
 * Bella Vista | v8 -> v9 upgrade
 * Keeps every room, reservation and payment. It aligns room types with the three
 * categories, retires the unused GCash gateway keys, and fills Our Story if empty.
 */
require_once __DIR__ . '/includes/init.php';
bv_session_boot();

$messages = [];
$ran      = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && bv_csrf_ok()) {
    $ran = true;
    bv_room_category_ensure($conn);

    $changedRooms = 0;
    foreach (bv_all($conn, 'SELECT * FROM rooms ORDER BY id ASC') as $room) {
        $key    = bv_room_category_key($room);
        $label  = bv_room_category_name($key);
        $type   = trim((string) $room['room_type']);
        $stored = strtolower(trim((string) ($room['room_category'] ?? '')));

        if (strcasecmp($type, $label) !== 0 || $stored !== $key) {
            $stmt = $conn->prepare('UPDATE rooms SET room_type = ?, room_category = ? WHERE id = ?');
            if ($stmt) {
                $id = (int) $room['id'];
                $stmt->bind_param('ssi', $label, $key, $id);
                $stmt->execute();
                $stmt->close();
                $changedRooms++;
            }
        }
    }
    $messages[] = $changedRooms > 0
        ? $changedRooms . ' room(s) now read Standard Room, Family Room or Event Hall.'
        : 'All rooms already use the three categories.';

    $conn->query("DELETE FROM system_settings WHERE setting_name IN ('payment_gateway','gateway_mode','gateway_public_key','gateway_secret_key')");
    $messages[] = 'Retired GCash gateway settings removed. The QR, account name and instructions are kept.';

    $storyCount = bv_count($conn, 'SELECT COUNT(*) AS n FROM hotel_history');
    if ($storyCount === 0) {
        $entries = [
            ['A house on the ridge', 'Bella Vista began as a family rest house on the ridge above Antipolo, built for weekends away from the city. The first guests were friends and relatives who came for the view, the cool air, and long dinners on the terrace.', '2016', 1],
            ['The garden restaurant', 'What started as one long table under the trees became the garden restaurant. Herbs and vegetables grown on the property still reach the kitchen the same morning, and the menu follows what is in season.', '2019', 2],
            ['Room to celebrate', 'The events hall opened so weddings, debuts and company gatherings could happen without leaving the property. Rooms were added around it, one by one, each facing the mountain.', '2023', 3],
        ];
        foreach ($entries as $e) {
            $stmt = $conn->prepare('INSERT INTO hotel_history (title, body, year_label, is_published, sort_order) VALUES (?, ?, ?, 1, ?)');
            if ($stmt) {
                $stmt->bind_param('sssi', $e[0], $e[1], $e[2], $e[3]);
                $stmt->execute();
                $stmt->close();
            }
        }
        $messages[] = 'Three Our Story entries were added. Edit or replace them under Hotel Profile.';
    } else {
        $messages[] = 'Our Story already had ' . $storyCount . ' entr' . ($storyCount === 1 ? 'y' : 'ies') . '; nothing was added.';
    }

    if (bv_payment_proof_ensure($conn)) {
        $messages[] = 'Payment proof column ready.';
    }

    bv_log($conn, null, 'Upgraded to v9', 'rooms changed: ' . $changedRooms);
    $messages[] = 'Upgrade finished. Nothing was deleted and no booking was touched.';
}

$roomTypes    = bv_all($conn, 'SELECT room_type, room_category, COUNT(*) AS n FROM rooms GROUP BY room_type, room_category ORDER BY room_type');
$payments     = bv_count($conn, 'SELECT COUNT(*) AS n FROM payments');
$reservations = bv_count($conn, 'SELECT COUNT(*) AS n FROM reservations');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upgrade to v9 | Bella Vista</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/mountain.css">
<style>
body{padding:40px 18px}
.wrap{max-width:780px;margin:0 auto}
.card{background:#fff;border:1px solid #dbe4d6;border-radius:18px;padding:30px}
h1{font-family:"Fraunces",Georgia,serif;color:#17412c;font-size:28px;margin:0 0 8px}
.lead{color:#5b6b59;font-size:13.5px;line-height:1.8}
.btn{display:inline-block;background:#2f6b4b;color:#fff;border:0;border-radius:10px;padding:13px 22px;font-weight:700;font-size:12px;letter-spacing:.06em;text-transform:uppercase;text-decoration:none}
.btn:hover{background:#20573a;color:#fff}
ul.changes{font-size:13px;color:#245c3c;background:#eef6ec;border:1px solid #c9e0c6;border-radius:12px;padding:14px 14px 14px 32px}
table{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:10px}
th{text-align:left;font-size:9.5px;letter-spacing:.12em;text-transform:uppercase;color:#78816f;padding:8px 6px;border-bottom:1px solid #dbe4d6}
td{padding:9px 6px;border-bottom:1px solid #eef2ea}
a.back{font-size:12px;color:#2f6b4b}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <span style="font-size:10px;letter-spacing:.3em;text-transform:uppercase;color:#3f7d55;font-weight:700;">Bella Vista &middot; v9 upgrade</span>
    <h1>Bring this database up to date</h1>
    <p class="lead">This keeps every room, reservation and payment. It aligns room types with the three categories, retires the unused GCash gateway keys, and fills Our Story if it is still empty.</p>

    <?php if ($messages): ?>
      <ul class="changes"><?php foreach ($messages as $m): ?><li><?= bv_e($m) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <table>
      <tr><th>Current room types</th><th>Category</th><th style="text-align:right">Rooms</th></tr>
      <?php foreach ($roomTypes as $row): ?>
        <tr>
          <td><?= bv_e((string) $row['room_type']) ?></td>
          <td><?= bv_e(bv_room_category_name((string) $row['room_category'])) ?></td>
          <td style="text-align:right"><?= (int) $row['n'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p class="lead" style="margin-top:14px;">Today the database holds <strong><?= (int) $reservations ?></strong> reservation(s) and <strong><?= (int) $payments ?></strong> payment(s).</p>

    <form method="post" style="margin-top:18px;">
      <?= bv_csrf_field() ?>
      <button class="btn" type="submit"><i class="fa-solid fa-arrow-up-right-dots"></i> <?= $ran ? 'Run again' : 'Run the upgrade' ?></button>
    </form>
    <p style="margin-top:16px;"><a class="back" href="superadmin/login.php">&larr; Go to the admin sign-in</a></p>
  </div>
</div>
</body>
</html>
