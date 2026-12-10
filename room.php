<?php
/**
 * Bella Vista | public room and venue detail
 *
 * Reached from "View more" on the home page and on the listings page, so it has
 * to work without signing in. Booking still happens inside the guest portal.
 */
require_once __DIR__ . '/includes/public_layout.php';

$id = (int) ($_GET['id'] ?? 0);
$room = null;

if ($id > 0) {
    $stmt = $conn->prepare('SELECT * FROM rooms WHERE id = ? AND is_active = 1 LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $room = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

if (!$room) {
    bv_site_head($conn, 'Listing not found', 'rooms');
    echo '<main class="shell" style="padding:80px 0 100px;text-align:center;">
            <span class="eyebrow" style="justify-content:center;">Not found</span>
            <h1 style="font-size:clamp(30px,4vw,44px);margin-top:14px;">This listing is no longer available</h1>
            <p class="lede" style="margin:12px auto 0;max-width:48ch;">It may have been retired or hidden by the hotel. Everything currently open is on the listings page.</p>
            <a class="btn btn-solid" style="margin-top:26px;" href="rooms.php?type=all">Browse rooms &amp; venues</a>
          </main>';
    bv_site_foot($conn);
    exit();
}

$category = bv_room_category_key($room);
$isVenue  = bv_room_is_venue($room);
$code     = bv_room_code($room);
$type     = (string) $room['room_type'];
$checkInTime  = bv_setting($conn, 'check_in_time', '2:00 PM');
$checkOutTime = bv_setting($conn, 'check_out_time', '12:00 NN');

/* Main photo first, then the extra room photos uploaded by the hotel. */
$gallery = [];
if (trim((string) $room['image']) !== '') {
    $gallery[] = ['path' => (string) $room['image'], 'caption' => $type];
}
foreach (bv_room_photos($conn, $id) as $photo) {
    if (trim((string) $photo['image_path']) !== '') {
        $gallery[] = [
            'path'    => (string) $photo['image_path'],
            'caption' => trim((string) $photo['caption']) !== '' ? (string) $photo['caption'] : $type,
        ];
    }
}

$checkIn  = trim((string) ($_GET['check_in'] ?? ''));
$checkOut = trim((string) ($_GET['check_out'] ?? ''));
$dateError = '';
$isFree    = null;

if ($checkIn !== '' || $checkOut !== '') {
    if (!bv_valid_dates($checkIn, $checkOut)) {
        $dateError = 'Choose a check-in date from today and a later check-out date.';
        $checkIn   = '';
        $checkOut  = '';
    } else {
        $isFree = !bv_room_is_busy($conn, $id, $checkIn, $checkOut) && $room['status'] !== 'maintenance';
    }
}

$statusChip = '';

if ($isFree === true) {
    $statusChip = '<span class="bv-rd__chip bv-rd__chip--good"><i class="fa-solid fa-circle-check"></i> Available for your dates</span>';
} elseif ($isFree === false) {
    $statusChip = '<span class="bv-rd__chip bv-rd__chip--busy"><i class="fa-solid fa-circle-xmark"></i> Booked for your dates</span>';
}

$query      = ($checkIn !== '' && $checkOut !== '') ? '&check_in=' . rawurlencode($checkIn) . '&check_out=' . rawurlencode($checkOut) : '';
$extraFee   = (float) $room['extra_person_fee'];
$description = trim((string) $room['description']);

/* "View More" opens these details in a pop-up: the pop-up asks for
   this same page with quick=1, which returns only the details block. */
$isQuick = (isset($_GET['quick']) && (string) $_GET['quick'] === '1');

if (!$isQuick) {
    bv_site_head($conn, $type, $isVenue ? 'venues' : 'rooms');
}

$roomUi = __DIR__ . '/bv_room_ui.php';

if (is_file($roomUi)) {
    if ($isQuick) {
        $bv_room_ui_silent = true;
    }

    include $roomUi;

    unset($bv_room_ui_silent);
}
?>

<?php if (!$isQuick): ?>
<main>
    <div class="shell">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="rooms.php?type=<?= $isVenue ? 'venues' : 'rooms' ?>"><?= $isVenue ? 'Event venues' : 'Rooms' ?></a>
            <i class="fa-solid fa-chevron-right"></i>
            <span><?= bv_e($code) ?></span>
        </nav>
<?php endif; ?>

        <div class="bv-quick-payload">
        <div class="detail">
            <div>
                <div class="gallery-main">
                    <?php if ($gallery): ?>
                        <img id="bvMainPhoto" src="<?= bv_e($gallery[0]['path']) ?>" alt="<?= bv_e($gallery[0]['caption']) ?>">
                    <?php else: ?>
                        <div style="height:100%;display:grid;place-items:center;color:#b98e9c;font-size:44px;">
                            <i class="fa-solid <?= $isVenue ? 'fa-champagne-glasses' : 'fa-bed' ?>"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (count($gallery) > 1): ?>
                    <div class="thumbs">
                        <?php foreach ($gallery as $i => $photo): ?>
                            <button type="button" class="thumb<?= $i === 0 ? ' is-active' : '' ?>"
                                    data-photo="<?= bv_e($photo['path']) ?>"
                                    aria-label="Show photo <?= $i + 1 ?>">
                                <img src="<?= bv_e($photo['path']) ?>" alt="">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-body">
                <span class="eyebrow"><?= bv_e(bv_room_category_name($category)) ?></span>
                <h1><?= bv_e($type) ?></h1>

                <div class="detail-meta">
                    <span class="chip chip--rose"><i class="fa-solid fa-hashtag"></i> <?= bv_e($code) ?></span>
                    <span class="chip"><i class="fa-solid fa-user-group"></i> Up to <?= (int) $room['pax'] ?> guests</span>
                    <span class="chip chip--quiet"><i class="fa-solid fa-bed"></i> <?= (int) $room['base_pax'] ?> included</span>
                </div>

                <div class="price-tag">
                    <strong><?= bv_money($room['price']) ?></strong>
                    <span>per night<?= $extraFee > 0 ? ' &middot; extra guest ' . bv_money($extraFee) . ' / night' : '' ?></span>
                </div>

                <?php if ($description !== ''): ?>
                    <div class="prose" style="margin-top:22px;"><?= nl2br(bv_e($description)) ?></div>
                <?php endif; ?>



            </div>
        </div>

        <div class="bv-rd-wrap">
            <?= bv_room_info_html($room, [
                'is_venue'    => $isVenue,
                'check_in'    => $checkInTime,
                'check_out'   => $checkOutTime,
                'terms'       => 'terms.php',
                'status_chip' => $statusChip,
            ]) ?>
        </div>

<?php if ($isQuick): ?>
        <div class="bv-quick-cta">
            <a class="btn btn-solid" href="guest/guest_reservation.php?room_id=<?= (int) $id ?><?= bv_e($query) ?>">
                <i class="fa-solid fa-calendar-check"></i> Book this <?= $isVenue ? 'venue' : 'room' ?>
            </a>
            <a class="btn btn-line" href="room.php?id=<?= (int) $id ?><?= bv_e($query) ?>">
                <i class="fa-solid fa-up-right-from-square"></i> Open the full page
            </a>
        </div>
<?php endif; ?>
        </div><!-- /.bv-quick-payload -->

<?php if (!$isQuick): ?>
        <div class="cards cards--2" style="margin-bottom:66px;">
            <div class="panel">
                <h3>Check these dates</h3>
                <p class="note" style="margin-top:6px;">We will tell you straight away whether this <?= $isVenue ? 'venue' : 'room' ?> is free.</p>

                <?php if ($dateError !== ''): ?>
                    <div class="alert-soft" style="margin-top:14px;"><?= bv_e($dateError) ?></div>
                <?php elseif ($isFree !== null): ?>
                    <div class="alert-soft <?= $isFree ? 'alert-soft--green' : '' ?>" style="margin-top:14px;">
                        <?php if ($isFree): ?>
                            <strong>Available.</strong> Free from <?= bv_e(bv_short_date($checkIn)) ?> to <?= bv_e(bv_short_date($checkOut)) ?>.
                        <?php else: ?>
                            <strong>Not available.</strong> Those dates are already taken - try another set.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="GET" action="room.php" style="margin-top:16px;">
                    <input type="hidden" name="id" value="<?= (int) $id ?>">
                    <div class="book-grid">
                        <div class="field">
                            <label for="ci">Check-in</label>
                            <input id="ci" type="date" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= bv_e($checkIn) ?>" required>
                        </div>
                        <div class="field">
                            <label for="co">Check-out</label>
                            <input id="co" type="date" name="check_out" min="<?= date('Y-m-d') ?>" value="<?= bv_e($checkOut) ?>" required>
                        </div>
                    </div>
                    <button class="btn btn-line btn-block" type="submit" style="margin-top:14px;">
                        <i class="fa-solid fa-calendar-day"></i> Check availability
                    </button>
                </form>
            </div>

            <div class="panel">
                <h3>Reserve this <?= $isVenue ? 'venue' : 'room' ?></h3>
                <p class="note" style="margin-top:6px;">
                    Sign in to hold it. Rates are confirmed on your booking summary before anything is paid.
                </p>

                <div class="detail-actions">
                    <a class="btn btn-solid btn-block" href="guest/guest_reservation.php?room_id=<?= (int) $id ?><?= bv_e($query) ?>">
                        <i class="fa-solid fa-calendar-check"></i> Book this <?= $isVenue ? 'venue' : 'room' ?>
                    </a>
                    <a class="btn btn-line btn-block" href="guest/guest_login.php">
                        <i class="fa-solid fa-right-to-bracket"></i> Sign in first
                    </a>
                    <a class="btn btn-line btn-block" href="rooms.php?type=<?= $isVenue ? 'venues' : 'rooms' ?><?= bv_e($query) ?>">
                        <i class="fa-solid fa-arrow-left"></i> Back to listings
                    </a>
                </div>

                <div class="book-times" style="margin-top:20px;">
                    <span>Check-in <b><?= bv_e($checkInTime) ?></b></span>
                    <span>Check-out <b><?= bv_e($checkOutTime) ?></b></span>
                </div>
            </div>
        </div>
    </div>
</main>
<?php endif; ?>

<?php if (!$isQuick && count($gallery) > 1): ?>
<script>
(function () {
    var main = document.getElementById('bvMainPhoto');
    var thumbs = document.querySelectorAll('[data-photo]');
    if (!main || !thumbs.length) { return; }

    Array.prototype.forEach.call(thumbs, function (button) {
        button.addEventListener('click', function () {
            main.src = button.getAttribute('data-photo');
            Array.prototype.forEach.call(thumbs, function (other) { other.classList.remove('is-active'); });
            button.classList.add('is-active');
        });
    });
})();
</script>
<?php endif; ?>

<?php
if (!$isQuick) {
    bv_site_foot($conn);
}
?>
