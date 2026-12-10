<?php
/**
 * Bella Vista | public listings
 *
 * "View more rooms" and "View more venues" from the home page both land here.
 * Every active room and venue is listed - nothing is capped.
 */
require_once __DIR__ . '/includes/public_layout.php';

$views = [
    'all'      => ['label' => 'All stays',    'title' => 'Rooms & venues',        'blurb' => 'Every room, family suite and event hall we have open.'],
    'rooms'    => ['label' => 'Rooms',        'title' => 'Rooms & suites',        'blurb' => 'Standard and family rooms, with the daily rate for each.'],
    'standard' => ['label' => 'Standard',     'title' => 'Standard rooms',        'blurb' => 'Room A, Room B, Room C and the rest of the standard series.'],
    'family'   => ['label' => 'Family',       'title' => 'Family rooms',          'blurb' => 'The FR series: space for the whole family.'],
    'venues'   => ['label' => 'Event venues', 'title' => 'Event halls & venues',  'blurb' => 'The Hall series, for weddings, debuts and corporate events.'],
];

$type = strtolower(trim((string) ($_GET['type'] ?? 'all')));
if (!isset($views[$type])) {
    $type = 'all';
}

$checkIn  = trim((string) ($_GET['check_in'] ?? ''));
$checkOut = trim((string) ($_GET['check_out'] ?? ''));
$error    = '';

if (($checkIn !== '' || $checkOut !== '') && !bv_valid_dates($checkIn, $checkOut)) {
    $error    = 'Choose a check-in date from today and a later check-out date.';
    $checkIn  = '';
    $checkOut = '';
}

$hasSearch = $checkIn !== '' && $checkOut !== '';
$nights    = $hasSearch ? bv_nights($checkIn, $checkOut) : 0;

$allRooms = bv_all($conn, "SELECT * FROM rooms WHERE is_active = 1 AND status <> 'maintenance' ORDER BY room_type ASC, room_no ASC");

$availableIds = [];
if ($hasSearch) {
    foreach (bv_available_rooms($conn, $checkIn, $checkOut) as $row) {
        $availableIds[(int) $row['id']] = true;
    }
}

$counts = ['all' => count($allRooms), 'rooms' => 0, 'standard' => 0, 'family' => 0, 'venues' => 0];
$listed = [];
foreach ($allRooms as $room) {
    $key = bv_room_category_key($room);
    if ($key === 'hall') {
        $counts['venues']++;
    } else {
        $counts['rooms']++;
    }
    $counts[$key] = ($counts[$key] ?? 0) + 1;

    $matches = $type === 'all'
        || ($type === 'rooms' && $key !== 'hall')
        || ($type === 'venues' && $key === 'hall')
        || $type === $key;

    if ($matches) {
        $listed[] = $room;
    }
}

/* Order by category, then by the identifier the guest sees. */
$order = ['standard' => 0, 'family' => 1, 'hall' => 2];
usort($listed, function (array $a, array $b) use ($order): int {
    $ka = $order[bv_room_category_key($a)] ?? 9;
    $kb = $order[bv_room_category_key($b)] ?? 9;
    if ($ka !== $kb) {
        return $ka <=> $kb;
    }
    return strnatcasecmp(bv_room_code($a), bv_room_code($b));
});

$query = $hasSearch ? '&check_in=' . rawurlencode($checkIn) . '&check_out=' . rawurlencode($checkOut) : '';

bv_site_head($conn, $views[$type]['title'], $type === 'venues' ? 'venues' : ($type === 'all' ? '' : 'rooms'));
?>

<main>
    <section class="shell" style="padding-top:34px;">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Browse</span>
        </nav>

        <div class="band-head" style="margin-top:22px;">
            <div>
                <span class="eyebrow">Browse</span>
                <h2 style="font-size:clamp(32px,4vw,48px);"><?= bv_e($views[$type]['title']) ?></h2>
                <p class="lede"><?= bv_e($views[$type]['blurb']) ?></p>
            </div>
            <div class="band-head-actions">
                <a class="btn btn-line btn-sm" href="index.php"><i class="fa-solid fa-house"></i> Back home</a>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert-soft" style="margin-bottom:20px;"><?= bv_e($error) ?></div>
        <?php endif; ?>

        <?php if ($hasSearch): ?>
            <div class="alert-soft alert-soft--green" style="margin-bottom:20px;">
                Showing what is free from <strong><?= bv_e(bv_short_date($checkIn)) ?></strong> to
                <strong><?= bv_e(bv_short_date($checkOut)) ?></strong> (<?= (int) $nights ?> night<?= $nights === 1 ? '' : 's' ?>).
                Rooms that are already booked stay listed, marked clearly.
            </div>
        <?php endif; ?>

        <div class="toolbar">
            <div class="tabs" role="tablist" aria-label="Filter listings">
                <?php foreach ($views as $key => $view): ?>
                    <a class="tab<?= $key === $type ? ' is-active' : '' ?>"
                       role="tab" aria-selected="<?= $key === $type ? 'true' : 'false' ?>"
                       href="rooms.php?type=<?= bv_e($key) ?><?= bv_e($query) ?>">
                        <?= bv_e($view['label']) ?> <span style="opacity:.6;">(<?= (int) ($counts[$key] ?? 0) ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>

            <form class="toolbar-form" method="GET" action="rooms.php">
                <input type="hidden" name="type" value="<?= bv_e($type) ?>">
                <div class="field">
                    <label for="in">Check-in</label>
                    <input id="in" type="date" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= bv_e($checkIn) ?>">
                </div>
                <div class="field">
                    <label for="out">Check-out</label>
                    <input id="out" type="date" name="check_out" min="<?= date('Y-m-d') ?>" value="<?= bv_e($checkOut) ?>">
                </div>
                <button class="btn btn-solid btn-sm" type="submit" style="height:42px;">
                    <i class="fa-solid fa-magnifying-glass"></i> Check
                </button>
            </form>
        </div>

        <?php if ($listed): ?>
            <div class="cards">
                <?php foreach ($listed as $room): ?>
                    <?= bv_room_card($room, [
                        'dates'     => $hasSearch ? [$checkIn, $checkOut] : ['', ''],
                        'available' => $hasSearch ? isset($availableIds[(int) $room['id']]) : null,
                        'words'     => 130,
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pg-blank">
                <i class="fa-regular fa-folder-open"></i>
                <h3>Nothing in this group yet</h3>
                <p>Try another filter, or check back once the hotel publishes more listings.</p>
                <a class="btn btn-line btn-sm" href="rooms.php?type=all">See everything</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="band">
        <div class="shell" style="text-align:center;">
            <span class="eyebrow" style="justify-content:center;">Ready when you are</span>
            <h2 style="margin-top:12px;">Book direct, and keep it simple</h2>
            <p class="lede" style="margin:10px auto 0;max-width:52ch;">Create an account to hold a room or a hall. No booking fee, no middleman.</p>
            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
                <a class="btn btn-solid" href="guest/signup.php"><i class="fa-solid fa-user-plus"></i> Create account</a>
                <a class="btn btn-line" href="guest/guest_login.php"><i class="fa-solid fa-right-to-bracket"></i> Sign in</a>
            </div>
        </div>
    </section>
</main>

<!-- ==========================================
     VIEW MORE POP-UP + ROOM INFORMATION
=========================================== -->

<?php
$roomUi = __DIR__ . '/bv_room_ui.php';

if (is_file($roomUi)) {
    include $roomUi;
}
?>

<?php bv_site_foot($conn); ?>
