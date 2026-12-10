
<?php
require_once __DIR__ . '/includes/public_layout.php';

$hotelName    = bv_site_name($conn);
$tagline      = bv_site_tagline($conn);
$description  = bv_setting($conn, 'hotel_description', '');
$contact      = bv_setting($conn, 'hotel_contact', '');
$hotelEmail   = bv_setting($conn, 'hotel_email', '');
$address      = bv_setting($conn, 'hotel_address', '');
$checkInTime  = bv_setting($conn, 'check_in_time', '2:00 PM');
$checkOutTime = bv_setting($conn, 'check_out_time', '12:00 NN');
$history      = bv_hotel_history($conn);

/* Load rooms and venues */
$allRooms = bv_all($conn, "
    SELECT *
    FROM rooms
    WHERE is_active = 1
    AND status <> 'maintenance'
    ORDER BY room_type ASC, room_no ASC
");

$rooms = [];
$venues = [];

foreach ($allRooms as $row) {
    if (bv_room_is_venue($row)) {
        $venues[] = $row;
    } else {
        $rooms[] = $row;
    }
}

$gallery = bv_all($conn, '
    SELECT *
    FROM hotel_images
    ORDER BY sort_order ASC, id ASC
');

$availableIds = [];
$hasSearch = false;
$dates = ['', ''];
$nights = 0;

bv_site_head($conn, $hotelName, 'home');
?>

<!-- ==========================================
     BELLA VISTA HOMEPAGE CUSTOM STYLES
=========================================== -->

<style>

/* Make sure the hero occupies the full width */

.shell.hero {
    position: relative !important;
    isolation: isolate !important;

    width: 100% !important;
    max-width: none !important;

    min-height: 730px !important;

    margin: 0 !important;

    padding:
        110px
        max(5.5vw, calc((100vw - 1380px) / 2)) !important;

    display: flex !important;
    align-items: center !important;

    box-sizing: border-box !important;

    overflow: hidden !important;

    /* Actual background image */

    background:
        linear-gradient(
            90deg,
            rgba(250, 249, 244, 0.88) 0%,
            rgba(250, 249, 244, 0.76) 30%,
            rgba(250, 249, 244, 0.43) 55%,
            rgba(250, 249, 244, 0.12) 100%
        ) !important;

    background-size: cover !important;
    background-position: center !important;
    background-repeat: no-repeat !important;
}

/* Actual image element */

.hero-background-image {
    position: absolute !important;
    inset: 0 !important;

    display: block !important;

    width: 100% !important;
    height: 100% !important;

    object-fit: cover !important;
    object-position: center 55% !important;

    z-index: -2 !important;

    opacity: 1 !important;

    visibility: visible !important;
}

/* Readability overlay */

.shell.hero::before {
    content: "" !important;

    position: absolute !important;
    inset: 0 !important;

    display: block !important;

    z-index: -1 !important;

    pointer-events: none !important;

    background:
        linear-gradient(
            90deg,
            rgba(250, 249, 244, 0.90) 0%,
            rgba(250, 249, 244, 0.78) 32%,
            rgba(250, 249, 244, 0.40) 60%,
            rgba(250, 249, 244, 0.10) 100%
        ),
        linear-gradient(
            0deg,
            rgba(250, 249, 244, 0.15),
            transparent 45%
        ) !important;
}

/* Remove previous decorative mountain graphic */

.shell.hero::after {
    display: none !important;
    content: none !important;
}

/* Hero text */

.hero-copy {
    position: relative !important;
    z-index: 2 !important;

    width: 100% !important;
    max-width: 780px !important;
}

.hero-copy h1 {
    text-shadow: 0 1px 12px rgba(250, 249, 244, 0.35);
}

.hero-copy .lede {
    max-width: 680px;
}

/* Buttons */

.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

/* Facts */

.hero-facts {
    max-width: 900px;
}

/* Gallery */

.pg-slide img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Story images */

.story img {
    display: block;
    width: 100%;
    height: auto;
    object-fit: cover;
}

/* General image protection */

img {
    max-width: 100%;
}

/* ==========================================
   TABLET
=========================================== */

@media (max-width: 900px) {

    .shell.hero {
        min-height: 680px !important;

        padding: 90px 6vw !important;
    }

    .hero-background-image {
        object-position: 58% center !important;
    }

}

/* ==========================================
   MOBILE
=========================================== */

@media (max-width: 600px) {

    .shell.hero {
        min-height: 690px !important;

        padding: 80px 24px 65px !important;

        background-position: center !important;
    }

    .hero-background-image {
        object-position: 60% center !important;
    }

    .shell.hero::before {
        background:
            linear-gradient(
                90deg,
                rgba(250,249,244,.91),
                rgba(250,249,244,.69)
            ) !important;
    }

    .hero-copy {
        max-width: 100% !important;
    }

    .hero-actions {
        align-items: flex-start;
    }

}


/* ==========================================
   ALIGNMENT FIX
   One shared gutter for the hero and for every
   section below it, and nothing is allowed to
   spill past the right edge of the page.
========================================== */

html,
body {
    max-width: 100%;
    overflow-x: clip;
}

main {
    width: 100%;
    max-width: 100%;
    overflow-x: clip;
}

/* Hero copy and every section share the exact
   same left/right gutter, so all edges line up. */

.shell.hero,
main > .band > .shell {
    box-sizing: border-box !important;
    width: 100% !important;
    max-width: none !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    padding-left: max(5.5vw, calc((100% - 1380px) / 2)) !important;
    padding-right: max(5.5vw, calc((100% - 1380px) / 2)) !important;
}

/* Section heading row: the action button now sits
   inside the page instead of hanging off it. */

.band-head {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: flex-end !important;
    justify-content: space-between !important;
    gap: 18px 40px !important;
    width: 100% !important;
    max-width: 100% !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}

.band-head > * {
    min-width: 0 !important;
}

.band-head-actions {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    flex: 0 1 auto !important;
    margin-left: auto !important;
    max-width: 100% !important;
}

/* Card rows: equal cards that can never widen the
   page again (minmax(0, 1fr) stops card content
   from pushing the grid wider than its container). */

.cards {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    align-items: stretch !important;
    gap: 24px !important;
    width: 100% !important;
    max-width: 100% !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}

.cards > * {
    min-width: 0 !important;
    max-width: 100% !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}

@media (max-width: 1080px) {

    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 20px !important;
    }

}

@media (max-width: 640px) {

    .cards {
        grid-template-columns: minmax(0, 1fr) !important;
        gap: 18px !important;
    }

    .band-head-actions {
        margin-left: 0 !important;
    }

}

/* ==========================================
   SMOOTH POP-UP MODAL
   The overlay fades, the card itself eases up
   and settles, and closing plays in reverse.
========================================== */

.bv-modal {
    opacity: 0;
    transition:
        opacity 0.34s cubic-bezier(0.22, 0.61, 0.36, 1),
        backdrop-filter 0.34s ease,
        -webkit-backdrop-filter 0.34s ease;
    will-change: opacity;
}

.bv-modal.bv-modal--open {
    opacity: 1;
}

.bv-modal-box {
    scale: 0.94;
    translate: 0 18px;
    transition:
        scale 0.38s cubic-bezier(0.22, 0.61, 0.36, 1),
        translate 0.38s cubic-bezier(0.22, 0.61, 0.36, 1),
        opacity 0.30s ease;
    will-change: scale, translate;
}

/* when the wrapper itself is the card that pops */
.bv-modal.bv-modal-box {
    scale: 0.97;
    translate: 0 12px;
}

.bv-modal.bv-modal--open .bv-modal-box,
.bv-modal.bv-modal-box.bv-modal--open {
    scale: 1;
    translate: 0 0;
}

/* don't let a fading pop-up swallow clicks */
.bv-modal--closing {
    pointer-events: none !important;
}

@starting-style {

    .bv-modal {
        opacity: 0;
    }

    .bv-modal-box {
        scale: 0.94;
        translate: 0 18px;
    }

}

@media (prefers-reduced-motion: reduce) {

    .bv-modal,
    .bv-modal-box {
        transition-duration: 1ms !important;
    }

    .bv-modal-box,
    .bv-modal.bv-modal-box {
        scale: 1 !important;
        translate: 0 0 !important;
    }

}


/* ==========================================
   CINEMATIC 3D PROPERTY CAROUSEL
========================================== */

.bv-3d {
    --bv3d-card: clamp(250px, 42vw, 660px);
    --bv3d-h: clamp(280px, 33vw, 470px);
    --bv3d-tilt: 0deg;
    --bv3d-pan: 0deg;
    --bv3d-shift: 0px;

    position: relative;
    margin-top: 30px;
    perspective: 1750px;
    perspective-origin: 50% 44%;
    isolation: isolate;
}

.bv-3d::before {
    content: "";
    position: absolute;
    left: 6%;
    right: 6%;
    top: 2%;
    height: 74%;
    z-index: 0;
    pointer-events: none;
    background: radial-gradient(58% 62% at 50% 46%, rgba(145, 92, 110, .18), transparent 72%);
    filter: blur(12px);
}

/* the whole carousel eases in the first time it is seen */
.bv-3d.is-enabled {
    opacity: 0;
    translate: 0 30px;
    transition:
        opacity .7s ease,
        translate .95s cubic-bezier(.16, 1, .3, 1);
}

.bv-3d.is-enabled.is-live {
    opacity: 1;
    translate: 0 0;
}

.bv-3d__stage {
    position: relative;
    z-index: 1;
    height: var(--bv3d-h);
    transform-style: preserve-3d;
    transform:
        rotateX(var(--bv3d-tilt)) rotateY(var(--bv3d-pan))
        translate3d(0, var(--bv3d-shift), 0);
    will-change: transform;
    touch-action: pan-y;
    cursor: grab;
    outline: none;
}

.bv-3d__stage.is-dragging { cursor: grabbing; }
.bv-3d__stage:focus-visible { outline: 2px solid rgba(145, 92, 110, .55); outline-offset: 10px; }

.bv-3d__card {
    position: absolute;
    top: 0;
    left: 50%;
    width: var(--bv3d-card);
    height: 100%;
    margin: 0 0 0 calc(var(--bv3d-card) / -2);
    padding: 0;
    opacity: 0;
    pointer-events: none;
    transform-style: preserve-3d;
    transform-origin: 50% 50%;
    transform: translate3d(0, 0, -900px) rotateY(0deg) scale(.82);
    /* motion is driven frame by frame in JavaScript */
    transition: none;
    will-change: transform, opacity;
    backface-visibility: hidden;
    -webkit-user-select: none;
    user-select: none;
}

/* with no JavaScript at all, the first photo still shows */
.bv-3d__card.is-active {
    opacity: 1;
    transform: translate3d(0, 0, 60px) rotateY(0deg) scale(1);
}

.bv-3d__frame {
    position: relative;
    height: 100%;
    border-radius: 18px;
    overflow: hidden;
    background: #e7e3d9;
    box-shadow:
        0 46px 74px -34px rgba(24, 22, 20, .62),
        0 8px 22px -12px rgba(24, 22, 20, .35);
}

.bv-3d__frame::before {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    background: #14120f;
    opacity: var(--bv3d-dim, 0);
}

.bv-3d__frame img {
    display: block !important;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    transform: scale(1.02);
    transition: transform 1.4s cubic-bezier(.2, .7, .2, 1);
    pointer-events: none;
}

.bv-3d__card.is-active .bv-3d__frame img { transform: scale(1.07); }

.bv-3d__frame::after {
    content: "";
    position: absolute;
    inset: 0;
    pointer-events: none;
    background:
        linear-gradient(to top, rgba(20, 18, 16, .78) 0%, rgba(20, 18, 16, .24) 33%, transparent 62%),
        radial-gradient(125% 95% at 50% 8%, transparent 52%, rgba(20, 18, 16, .30) 100%);
}

.bv-3d__ph {
    height: 100%;
    display: grid;
    place-items: center;
    gap: 10px;
    color: #8d5f6d;
    font-size: 34px;
    background: linear-gradient(150deg, rgba(145, 92, 110, .34), rgba(232, 231, 224, .95));
}

.bv-3d__ph span {
    font-size: 10.5px;
    letter-spacing: .2em;
    text-transform: uppercase;
}

.bv-3d__sheen {
    position: absolute;
    inset: -30% -60%;
    z-index: 2;
    pointer-events: none;
    opacity: 0;
    background: linear-gradient(105deg, transparent 42%, rgba(255, 255, 255, .38) 50%, transparent 58%);
    transform: translateX(-120%);
}

.bv-3d__card.is-active .bv-3d__sheen {
    animation: bv3dSheen 1.7s .1s cubic-bezier(.3, .6, .3, 1) 1;
}

@keyframes bv3dSheen {
    0%   { transform: translateX(-120%); opacity: 0; }
    16%  { opacity: .85; }
    100% { transform: translateX(120%); opacity: 0; }
}

.bv-3d__cap {
    position: absolute;
    left: 22px;
    right: 22px;
    bottom: 18px;
    z-index: 3;
    margin: 0;
    color: #faf9f4;
    opacity: 0;
    translate: 0 14px;
    transition: opacity .5s ease, translate .65s cubic-bezier(.2, .7, .2, 1);
}

.bv-3d__card.is-active .bv-3d__cap { opacity: 1; translate: 0 0; }

.bv-3d__cap small {
    display: block;
    margin-bottom: 5px;
    font-size: 10.5px;
    letter-spacing: .2em;
    text-transform: uppercase;
    color: rgba(250, 249, 244, .74);
}

.bv-3d__cap strong {
    display: block;
    font-family: inherit;
    font-size: clamp(15px, 1.5vw, 20px);
    font-weight: 600;
    letter-spacing: .01em;
    line-height: 1.3;
}

.bv-3d__nav {
    position: absolute;
    top: calc(var(--bv3d-h) / 2);
    z-index: 6;
    width: 46px;
    height: 46px;
    margin-top: -23px;
    display: grid;
    place-items: center;
    padding: 0;
    border-radius: 999px;
    border: 1px solid rgba(24, 22, 20, .12);
    background: rgba(250, 249, 244, .92);
    color: #181614;
    font-size: 13px;
    cursor: pointer;
    -webkit-backdrop-filter: blur(6px);
    backdrop-filter: blur(6px);
    box-shadow: 0 14px 28px -16px rgba(24, 22, 20, .7);
    transition: transform .25s ease, background .25s ease;
}

.bv-3d__nav:hover { background: #fff; transform: scale(1.07); }
.bv-3d__nav:active { transform: scale(.96); }
.bv-3d__nav--prev { left: max(2px, 1vw); }
.bv-3d__nav--next { right: max(2px, 1vw); }

.bv-3d__foot {
    position: relative;
    z-index: 6;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    margin-top: 22px;
}

.bv-3d__dots { display: flex; align-items: center; gap: 8px; }

.bv-3d__dot {
    width: 7px;
    height: 7px;
    padding: 0;
    border: 0;
    border-radius: 999px;
    background: rgba(24, 22, 20, .18);
    cursor: pointer;
    transition: width .38s cubic-bezier(.2, .7, .2, 1), background .3s ease;
}

.bv-3d__dot.is-active { width: 26px; background: var(--rose, #915c6e); }

.bv-3d__count {
    font-size: 11.5px;
    letter-spacing: .14em;
    color: var(--muted, #6b6b66);
    font-variant-numeric: tabular-nums;
}

.bv-3d__hint {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 11.5px;
    letter-spacing: .04em;
    color: var(--muted, #6b6b66);
}

.bv-3d__hint i { font-size: 10px; color: var(--rose, #915c6e); }

@media (max-width: 820px) {

    .bv-3d { perspective: 1250px; --bv3d-h: 300px; }

    .bv-3d__nav {
        width: 38px;
        height: 38px;
        margin-top: -19px;
        font-size: 11px;
    }

    .bv-3d__cap { left: 16px; right: 16px; bottom: 14px; }

}

@media (max-width: 640px) {

    .bv-3d {
        --bv3d-card: min(76vw, 340px);
        --bv3d-h: 250px;
        perspective: 1000px;
        margin-top: 20px;
    }

    .bv-3d__nav--prev { left: -6px; }
    .bv-3d__nav--next { right: -6px; }
    .bv-3d__foot { margin-top: 16px; gap: 12px; }

}

@media (prefers-reduced-motion: reduce) {

    .bv-3d__card,
    .bv-3d__frame img,
    .bv-3d__cap { transition-duration: 1ms !important; }

    .bv-3d__card.is-active .bv-3d__sheen { animation: none !important; }

}

</style>


<main>

    <!-- ======================================
         HERO SECTION
    ======================================= -->

    <section class="shell hero">

        <!-- ACTUAL MOUNTAIN IMAGE -->

        <img
            class="hero-background-image"
            src="/bella_vista/uploads/bella-vista-mountain-bg.png"
            alt="Bella Vista mountain landscape"
            fetchpriority="high"
            onerror="this.style.display='none'; console.error('Mountain background image not found:', this.src);"
        >

        <div class="hero-copy">

            <span class="eyebrow">
                Welcome to <?= bv_e($hotelName) ?>
            </span>

            <h1>
                Mountain air,<br>
                <em>quiet comfort.</em>
            </h1>

            <p class="lede">
                <?= bv_e($description !== '' ? $description : $tagline) ?>
            </p>

            <div class="hero-actions">

                <a class="btn btn-solid" href="#rooms">
                    <i class="fa-solid fa-bed"></i>
                    Browse rooms
                </a>

                <a class="btn btn-line" href="rooms.php?type=venues">
                    <i class="fa-solid fa-champagne-glasses"></i>
                    Event venues
                </a>

            </div>

            <div class="hero-facts">

                <div class="fact">
                    <b><?= count($rooms) ?></b>
                    <span>Rooms & Suites</span>
                </div>

                <div class="fact">
                    <b><?= count($venues) ?></b>
                    <span>Event venues</span>
                </div>

            </div>

        </div>

    </section>


    <!-- ======================================
         ROOMS AND FAMILY ROOMS
    ======================================= -->

    <section class="band" id="rooms">

        <div class="shell">

            <div class="band-head">

                <div>

                    <span class="eyebrow">Stays</span>

                    <h2>Rooms and Suites</h2>

                    <p class="lede">
                        Calm, bright rooms with mountain light and room to breathe.
                    </p>

                </div>

                <div class="band-head-actions">

                    <a class="btn btn-line btn-sm"
                       href="rooms.php?type=rooms">

                        View all rooms
                        <i class="fa-solid fa-arrow-right"></i>

                    </a>

                </div>

            </div>


            <?php if ($rooms): ?>

                <div class="cards">

                    <?php foreach (array_slice($rooms, 0, 3) as $room): ?>

                        <?= bv_room_card($room, [
                            'dates' => $dates,
                            'available' => null,
                            'words' => 112,
                        ]) ?>

                    <?php endforeach; ?>

                </div>


            <?php else: ?>

                <p class="lede">
                    No rooms are published yet.
                </p>

            <?php endif; ?>

        </div>

    </section>


    <!-- ======================================
         EVENT VENUES
    ======================================= -->

    <?php if ($venues): ?>

    <section class="band band--tint" id="venues">

        <div class="shell">

            <div class="band-head">

                <div>

                    <span class="eyebrow">Celebrations</span>

                    <h2>Event halls &amp; venues</h2>

                    <p class="lede">
                        Weddings, debuts and corporate days,
                        with the mountain as your backdrop.
                    </p>

                </div>

                <div class="band-head-actions">

                    <a class="btn btn-line btn-sm"
                       href="rooms.php?type=venues">

                        View all venues
                        <i class="fa-solid fa-arrow-right"></i>

                    </a>

                </div>

            </div>


            <div class="cards">

                <?php foreach (array_slice($venues, 0, 3) as $venue): ?>

                    <?= bv_room_card($venue, [
                        'dates' => $dates,
                        'available' => null,
                        'words' => 112,
                    ]) ?>

                <?php endforeach; ?>

            </div>


            <?php if (count($venues) > 3): ?>

                <div style="margin-top:28px;text-align:center;">

                    <a class="btn btn-blush"
                       href="rooms.php?type=venues">

                        View more venues
                        <i class="fa-solid fa-arrow-right"></i>

                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <?php endif; ?>


    <!-- ======================================
         PROPERTY GALLERY
    ======================================= -->

    <section class="band" id="property">

        <div class="shell">

            <div class="band-head">

                <div>

                    <span class="eyebrow">The property</span>

                    <h2>Take a look around</h2>

                    <p class="lede">
                        The exteriors, the lobby, the pool
                        and the quiet corners in between.
                    </p>

                </div>


                <?php if ($gallery): ?>

                    <div class="band-head-actions">

                        <span class="bv-3d__hint">
                        </span>

                    </div>

                <?php endif; ?>

            </div>


            <?php if ($gallery): ?>

                <div class="bv-3d" data-bv3d>

                    <div class="bv-3d__stage"
                         data-bv3d-stage
                         tabindex="0"
                         role="region"
                         aria-roledescription="carousel"
                         aria-label="Property photos. Drag, swipe, scroll sideways or use the arrow keys.">

                        <?php $shot = 0; foreach ($gallery as $img): ?>

                            <figure class="bv-3d__card<?= $shot === 0 ? ' is-active' : '' ?>"
                                    data-bv3d-card>

                                <div class="bv-3d__frame">

                                    <?php if (trim((string) $img['image_path']) !== ''): ?>

                                        <img
                                            src="<?= bv_e($img['image_path']) ?>"
                                            alt="<?= bv_e($img['title']) ?>"
                                            loading="<?= $shot < 3 ? 'eager' : 'lazy' ?>"
                                            decoding="async"
                                        >

                                    <?php else: ?>

                                        <div class="bv-3d__ph">

                                            <i class="fa-solid fa-image"></i>

                                            <span>
                                                <?= bv_e(strtoupper((string) $img['title'])) ?>
                                            </span>

                                        </div>

                                    <?php endif; ?>

                                    <span class="bv-3d__sheen" aria-hidden="true"></span>

                                    <figcaption class="bv-3d__cap">

                                        <small>
                                            <?= bv_e(ucfirst((string) $img['category'])) ?>
                                        </small>

                                        <strong>
                                            <?= bv_e($img['title']) ?>
                                        </strong>

                                    </figcaption>

                                </div>

                            </figure>

                        <?php $shot++; endforeach; ?>

                    </div>

                    <button type="button"
                            class="bv-3d__nav bv-3d__nav--prev"
                            data-bv3d-prev
                            aria-label="Previous photo">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <button type="button"
                            class="bv-3d__nav bv-3d__nav--next"
                            data-bv3d-next
                            aria-label="Next photo">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>

                    <div class="bv-3d__foot">

                        <div class="bv-3d__dots" data-bv3d-dots></div>

                        <span class="bv-3d__count"
                              data-bv3d-count
                              aria-live="polite">1 / <?= count($gallery) ?></span>

                    </div>

                </div>

            <?php else: ?>

                <div class="pg-blank">

                    <i class="fa-regular fa-images"></i>

                    <h3>Photos are on their way</h3>

                    <p>
                        The gallery fills up as soon as the hotel
                        uploads its property photos.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- ======================================
         HOTEL HISTORY
    ======================================= -->

    <?php if ($history): ?>

    <section class="band band--tint" id="story">

        <div class="shell">

            <div class="band-head">

                <div>

                    <span class="eyebrow">Our story</span>

                    <h2>
                        The people and the years behind Bella Vista
                    </h2>

                </div>

            </div>


            <?php foreach ($history as $entry): ?>

                <article class="story<?= trim((string) $entry['image_path']) === '' ? ' story--text' : '' ?>">

                    <?php if (trim((string) $entry['image_path']) !== ''): ?>

                        <figure>

                            <img
                                src="<?= bv_e($entry['image_path']) ?>"
                                alt="<?= bv_e($entry['title']) ?>"
                                loading="lazy"
                            >

                        </figure>

                    <?php endif; ?>


                    <div>

                        <?php if (trim((string) $entry['year_label']) !== ''): ?>

                            <div class="story-year">
                                <?= bv_e($entry['year_label']) ?>
                            </div>

                        <?php endif; ?>


                        <h3>
                            <?= bv_e($entry['title']) ?>
                        </h3>

                        <p>
                            <?= nl2br(bv_e($entry['body'])) ?>
                        </p>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <?php endif; ?>


    <!-- ======================================
         CONTACT INFORMATION
    ======================================= -->

    <section class="band" id="find-us">

        <div class="shell">

            <div class="band-head">

                <div>

                    <span class="eyebrow">Find us</span>

                    <h2>Where to go and who to ask</h2>

                </div>

                <div class="band-head-actions">

                    <a class="btn btn-solid btn-sm"
                       href="guest/guest_login.php">

                        <i class="fa-solid fa-calendar-plus"></i>
                        Book a stay

                    </a>

                </div>

            </div>


            <div class="info">

                <div class="info-card">

                    <div class="k">
                        <i class="fa-solid fa-location-dot"></i>
                        Address
                    </div>

                    <div class="v">

                        <?= $address !== ''
                            ? nl2br(bv_e($address))
                            : 'Address to follow'
                        ?>

                    </div>

                </div>


                <div class="info-card">

                    <div class="k">
                        <i class="fa-solid fa-phone"></i>
                        Contact
                    </div>

                    <div class="v">

                        <?php if ($contact !== ''): ?>

                            <a href="tel:<?= bv_e(preg_replace('/[^0-9+]/', '', $contact)) ?>">
                                <?= bv_e($contact) ?>
                            </a>

                            <br>

                        <?php endif; ?>


                        <?php if ($hotelEmail !== ''): ?>

                            <a href="mailto:<?= bv_e($hotelEmail) ?>">
                                <?= bv_e($hotelEmail) ?>
                            </a>

                        <?php endif; ?>


                        <?php if ($contact === '' && $hotelEmail === ''): ?>

                            Contact details to follow

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </section>

</main>


<!-- ==========================================
     PROPERTY GALLERY JAVASCRIPT
=========================================== -->

<script>

/* ==========================================
   CINEMATIC 3D PROPERTY CAROUSEL
   Frame-driven motion: one animation loop eases
   position, depth and parallax together, so the
   carousel glides instead of snapping.
========================================== */

(function () {

    "use strict";

    var root = document.querySelector('[data-bv3d]');

    if (!root) {
        return;
    }

    var stage   = root.querySelector('[data-bv3d-stage]');
    var cards   = Array.prototype.slice.call(root.querySelectorAll('[data-bv3d-card]'));
    var prevBtn = root.querySelector('[data-bv3d-prev]');
    var nextBtn = root.querySelector('[data-bv3d-next]');
    var dotsBox = root.querySelector('[data-bv3d-dots]');
    var counter = root.querySelector('[data-bv3d-count]');

    var total = cards.length;

    if (!total || !stage) {
        return;
    }

    var reduce = false;

    try {
        reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (error) {
        reduce = false;
    }

    function now() {
        return (window.performance && window.performance.now)
            ? window.performance.now()
            : Date.now();
    }

    var pos = 0;
    var tween = null;

    var dragging = false;
    var dragMoved = false;
    var dragStartX = 0;
    var dragStartY = 0;
    var dragStartPos = 0;
    var lastX = 0;
    var lastT = 0;
    var velX = 0;

    var tiltCur = 0;
    var tiltTgt = 0;
    var panCur = 0;
    var panTgt = 0;
    var shiftCur = 0;
    var shiftTgt = 0;

    var cardWidth = 420;
    var running = false;
    var lastFrame = 0;
    var activeIndex = -1;

    var autoTimer = null;
    var wheelLock = false;
    var inView = false;
    var hovering = false;
    var dots = [];

    for (var d = 0; d < total; d++) {
        (function (target) {

            var dot = document.createElement('button');

            dot.type = 'button';
            dot.className = 'bv-3d__dot';
            dot.setAttribute('aria-label', 'Photo ' + (target + 1));

            dot.addEventListener('click', function () {
                go(target);
            });

            dotsBox.appendChild(dot);
            dots.push(dot);

        })(d);
    }

    function measure() {
        var width = cards[0].offsetWidth;

        if (width) {
            cardWidth = width;
        }
    }

    function spread() {
        return cardWidth * (window.innerWidth < 760 ? 0.56 : 0.6);
    }

    function wrapOffset(offset) {
        if (total < 3) {
            return offset;
        }

        var half = total / 2;

        while (offset > half) {
            offset -= total;
        }

        while (offset < -half) {
            offset += total;
        }

        return offset;
    }

    /* easeOutBack with a whisper of overshoot, so arrivals settle softly */
    function ease(t) {
        var c1 = 1.02;
        var c3 = c1 + 1;

        return 1 + c3 * Math.pow(t - 1, 3) + c1 * Math.pow(t - 1, 2);
    }

    function paint() {

        root.style.setProperty('--bv3d-tilt', tiltCur.toFixed(3) + 'deg');
        root.style.setProperty('--bv3d-pan', panCur.toFixed(3) + 'deg');
        root.style.setProperty('--bv3d-shift', shiftCur.toFixed(2) + 'px');

        var step = spread();

        for (var i = 0; i < total; i++) {

            var card = cards[i];
            var offset = wrapOffset(i - pos);
            var dist = Math.abs(offset);
            var sign = offset === 0 ? 0 : (offset > 0 ? 1 : -1);
            var reach = Math.min(dist, 2.4);

            var x = offset * step;
            var y = reach * 10;
            var z = offset === 0 ? 60 : (-170 * reach) - 40;
            var rotate = -sign * reach * 19;
            var scale = 1 - reach * 0.055;
            var opacity = dist > 2.4 ? 0 : Math.max(0.1, 1 - dist * 0.36);
            var dim = Math.min(0.5, Math.max(0, (dist - 0.12) * 0.34));

            card.style.transform =
                'translate3d(' + x.toFixed(1) + 'px, ' + y.toFixed(1) + 'px, ' + z.toFixed(1) + 'px) '
                + 'rotateY(' + rotate.toFixed(2) + 'deg) '
                + 'scale(' + scale.toFixed(3) + ')';

            card.style.opacity = opacity.toFixed(3);
            card.style.setProperty('--bv3d-dim', dim.toFixed(3));
            card.style.pointerEvents = dist < 0.5 ? 'auto' : 'none';

            var layer = String(120 - Math.round(dist * 12));

            if (card.getAttribute('data-layer') !== layer) {
                card.setAttribute('data-layer', layer);
                card.style.zIndex = layer;
            }
        }
    }

    function syncActive() {
        var index = ((Math.round(pos) % total) + total) % total;

        if (index === activeIndex) {
            return;
        }

        activeIndex = index;

        for (var i = 0; i < total; i++) {
            var on = i === index;

            cards[i].classList.toggle('is-active', on);
            cards[i].setAttribute('aria-hidden', on ? 'false' : 'true');
            dots[i].classList.toggle('is-active', on);
            dots[i].setAttribute('aria-current', on ? 'true' : 'false');
        }

        if (counter) {
            counter.textContent = (index + 1) + ' / ' + total;
        }
    }

    function frame(stamp) {
        if (!lastFrame) {
            lastFrame = stamp;
        }

        var dt = Math.min(72, stamp - lastFrame);

        lastFrame = stamp;

        if (tween) {
            var progress = (stamp - tween.start) / tween.dur;

            if (progress >= 1) {
                pos = tween.to;
                tween = null;
            } else {
                pos = tween.from + (tween.to - tween.from) * ease(progress);
            }
        }

        /* exponential smoothing, frame-rate independent */
        var k = 1 - Math.pow(1 - 0.17, dt / 16.67);

        tiltCur += (tiltTgt - tiltCur) * k;
        panCur += (panTgt - panCur) * k;
        shiftCur += (shiftTgt - shiftCur) * k;

        paint();
        syncActive();

        var busy = !!tween || dragging
            || Math.abs(tiltTgt - tiltCur) > 0.02
            || Math.abs(panTgt - panCur) > 0.02
            || Math.abs(shiftTgt - shiftCur) > 0.08;

        if (busy) {
            window.requestAnimationFrame(frame);
        } else {
            running = false;
            lastFrame = 0;
        }
    }

    function start() {
        if (running) {
            return;
        }

        running = true;
        lastFrame = 0;
        window.requestAnimationFrame(frame);
    }

    function moveTo(target, duration) {
        tween = {
            from: pos,
            to: target,
            start: now(),
            dur: reduce ? 1 : (duration || 660)
        };

        start();
    }

    function currentIndex() {
        return tween ? Math.round(tween.to) : Math.round(pos);
    }

    function go(target) {
        var base = currentIndex();
        var delta = target - base;

        if (total > 2) {
            while (delta > total / 2) {
                delta -= total;
            }
            while (delta < -total / 2) {
                delta += total;
            }
        }

        moveTo(base + delta, 680);
        restartAuto();
    }

    /* -------------------- drag -------------------- */

    stage.addEventListener('pointerdown', function (event) {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        dragging = true;
        dragMoved = false;
        dragStartX = event.clientX;
        dragStartY = event.clientY;
        dragStartPos = pos;
        tween = null;
        lastX = event.clientX;
        lastT = now();
        velX = 0;

        stage.classList.add('is-dragging');
        stopAuto();
        start();

        try {
            stage.setPointerCapture(event.pointerId);
        } catch (error) {}
    });

    stage.addEventListener('pointermove', function (event) {
        if (!dragging) {
            return;
        }

        var dx = event.clientX - dragStartX;
        var dy = event.clientY - dragStartY;

        /* a vertical swipe means "scroll the page", not "drag the carousel" */
        if (!dragMoved && Math.abs(dy) > Math.abs(dx) && Math.abs(dy) > 14) {
            dragging = false;
            stage.classList.remove('is-dragging');
            moveTo(Math.round(pos), 420);
            restartAuto();
            return;
        }

        if (Math.abs(dx) > 4) {
            dragMoved = true;
        }

        var stamp = now();
        var elapsed = Math.max(8, stamp - lastT);

        velX = (event.clientX - lastX) / elapsed;
        lastX = event.clientX;
        lastT = stamp;

        pos = dragStartPos - (dx / Math.max(1, spread()));
        start();
    });

    function endDrag() {
        if (!dragging) {
            return;
        }

        dragging = false;
        stage.classList.remove('is-dragging');

        /* a quick flick carries one photo further */
        var flick = 0;

        if (Math.abs(velX) > 0.42) {
            flick = velX < 0 ? 0.42 : -0.42;
        }

        moveTo(Math.round(pos + flick), 720);

        velX = 0;
        restartAuto();
    }

    ['pointerup', 'pointercancel'].forEach(function (name) {
        stage.addEventListener(name, endDrag);
    });

    /* -------------------- controls -------------------- */

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            go(currentIndex() - 1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            go(currentIndex() + 1);
        });
    }

    stage.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            go(currentIndex() + 1);
        }

        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            go(currentIndex() - 1);
        }
    });

    /* sideways trackpad / wheel scrolling moves the carousel,
       vertical scrolling is left alone so the page still scrolls */
    root.addEventListener('wheel', function (event) {
        var dx = event.deltaX;
        var dy = event.deltaY;

        if (Math.abs(dx) <= Math.abs(dy) || Math.abs(dx) < 6) {
            return;
        }

        event.preventDefault();

        if (wheelLock) {
            return;
        }

        wheelLock = true;

        go(currentIndex() + (dx > 0 ? 1 : -1));

        window.setTimeout(function () {
            wheelLock = false;
        }, 420);
    }, { passive: false });

    /* -------------------- autoplay -------------------- */

    function stopAuto() {
        if (autoTimer) {
            window.clearInterval(autoTimer);
            autoTimer = null;
        }
    }

    function startAuto() {
        stopAuto();

        if (reduce || hovering || !inView || document.hidden || total < 2) {
            return;
        }

        autoTimer = window.setInterval(function () {
            go(currentIndex() + 1);
        }, 7000);
    }

    function restartAuto() {
        startAuto();
    }

    root.addEventListener('pointerenter', function () {
        hovering = true;
        stopAuto();
    });

    root.addEventListener('pointerleave', function () {
        hovering = false;
        startAuto();
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopAuto();
        } else {
            startAuto();
        }
    });

    /* -------------------- scroll depth -------------------- */

    function onScroll() {
        if (reduce) {
            tiltTgt = 0;
            shiftTgt = 0;
            start();
            return;
        }

        var rect = root.getBoundingClientRect();
        var vh = window.innerHeight || 800;
        var span = (vh + rect.height) / 2;

        var progress = (rect.top + rect.height / 2 - vh / 2) / span;

        progress = Math.max(-1, Math.min(1, progress));

        tiltTgt = progress * 5.5;
        shiftTgt = progress * 16;

        start();
    }

    window.addEventListener('scroll', onScroll, { passive: true });

    window.addEventListener('resize', function () {
        measure();
        paint();
        onScroll();
        start();
    });

    /* subtle pointer parallax for extra depth */
    root.addEventListener('mousemove', function (event) {
        if (reduce || dragging) {
            return;
        }

        var rect = root.getBoundingClientRect();
        var ratio = ((event.clientX - rect.left) / (rect.width || 1)) - 0.5;

        panTgt = ratio * 3.5;
        start();
    });

    root.addEventListener('mouseleave', function () {
        panTgt = 0;
        start();
    });

    /* -------------------- boot -------------------- */

    measure();
    root.classList.add('is-enabled');

    paint();
    syncActive();
    onScroll();
    start();

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                inView = entry.isIntersecting;

                if (inView) {
                    measure();
                    paint();
                    root.classList.add('is-live');
                    start();
                }

                startAuto();
            });
        }, { threshold: 0.15 }).observe(root);
    } else {
        inView = true;
        root.classList.add('is-live');
        startAuto();
    }

    /* never leave the carousel invisible if the observer is slow */
    window.setTimeout(function () {
        root.classList.add('is-live');
    }, 1200);

})();

</script>



<!-- ==========================================
     SMOOTH POP-UP MODAL (progressive enhancement)
     Adds a fade + ease-up entrance and a matching
     exit to the room details pop-up. It only ever
     decorates the existing pop-up, never replaces
     the site's own open/close logic.
=========================================== -->

<script>

(function () {

    "use strict";

    if (window.__bvSmoothModal) {
        return;
    }

    window.__bvSmoothModal = true;

    var CANDIDATE = [
        '[role="dialog"]',
        'dialog',
        '.modal',
        '.modal-wrapper',
        '.modal-overlay',
        '.modal-backdrop',
        '.modal-container',
        '.room-modal',
        '.popup',
        '.lightbox',
        '[data-modal]',
        '[data-popup]',
        '[class*="modal"]',
        '[class*="popup"]'
    ].join(',');

    var BOX = [
        '.modal-box',
        '.modal-dialog',
        '.modal-content',
        '.modal-card',
        '.popup-box',
        '.popup-content',
        '[role="dialog"]'
    ].join(',');

    var CLOSERS = [
        '[data-modal-close]',
        '[data-close]',
        '[data-dismiss]',
        '.modal-close',
        '.modal__close',
        '.modal-x',
        '.popup-close',
        '.close',
        '.close-btn',
        '[class*="-close"]',
        '[class*="_close"]'
    ].join(',');

    /* class names that are buttons/triggers, not the pop-up */
    var NOT_A_MODAL = /(open|show|trigger|btn|button|toggle|link|title|-close|_close|close-btn)/i;

    var reduce = false;

    try {
        reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) {
        reduce = false;
    }

    var DURATION = reduce ? 0 : 260;

    function visible(el) {

        if (!el || el.nodeType !== 1) {
            return false;
        }

        if (el.hasAttribute && el.hasAttribute('hidden')) {
            return false;
        }

        if (!el.getClientRects || el.getClientRects().length === 0) {
            return false;
        }

        var s = window.getComputedStyle(el);

        return s.display !== 'none'
            && s.visibility !== 'hidden'
            && s.opacity !== '0';
    }

    function sync(el) {

        if (!el || !el.classList || !el.classList.contains('bv-modal')) {
            return;
        }

        if (el.__bvClosing) {
            return;
        }

        var open = el.classList.contains('bv-modal--open');
        var shown = visible(el);

        if (shown && !open) {

            if (el.__bvPending) {
                return;
            }

            el.__bvPending = true;

            window.requestAnimationFrame(function () {

                window.requestAnimationFrame(function () {

                    el.__bvPending = false;

                    if (!el.__bvClosing && visible(el)) {
                        el.classList.add('bv-modal--open');
                    }

                });

            });

            return;
        }

        if (!shown && open) {
            el.classList.remove('bv-modal--open');
        }
    }

    function tag(el) {

        if (!el || el.nodeType !== 1 || !el.classList) {
            return;
        }

        if (el.classList.contains('bv-modal')) {
            sync(el);
            return;
        }

        /* children of a known pop-up are handled by the parent */
        if (el.parentElement
            && el.parentElement.closest
            && el.parentElement.closest('.bv-modal')) {
            return;
        }

        var cls = typeof el.className === 'string' ? el.className : '';

        if (cls && NOT_A_MODAL.test(cls)) {
            return;
        }

        var isDialog = el.tagName === 'DIALOG'
            || el.getAttribute('role') === 'dialog';

        var cs;

        try {
            cs = window.getComputedStyle(el);
        } catch (e) {
            return;
        }

        var fixed = cs.position === 'fixed';

        var byName = /(modal|popup|lightbox|dialog)/i.test(cls);

        if (!fixed && !isDialog && !byName) {
            return;
        }

        /* a floating pop-up card, not a small inline widget */
        if (!fixed && !isDialog && !el.querySelector('button, a, img, h1, h2, h3, h4')) {
            return;
        }

        el.classList.add('bv-modal');

        var box = null;

        if (fixed) {
            try {
                box = el.querySelector(BOX);
            } catch (e) {
                box = null;
            }
        }

        if (box
            && box !== el
            && box.classList
            && !box.classList.contains('bv-modal')) {

            box.classList.add('bv-modal-box');

        } else {

            /* the wrapper is the card itself */
            el.classList.add('bv-modal-box');

        }

        sync(el);
    }

    var queued = false;

    function schedule() {

        if (queued) {
            return;
        }

        queued = true;

        window.requestAnimationFrame(function () {

            queued = false;

            scan(document);

        });
    }

    function scan(root) {

        var list;

        try {
            list = (root || document).querySelectorAll(CANDIDATE);
        } catch (e) {
            return;
        }

        for (var i = 0; i < list.length; i++) {
            tag(list[i]);
        }
    }

    try {

        new MutationObserver(function (records) {

            var rescan = false;

            for (var i = 0; i < records.length; i++) {

                var record = records[i];
                var target = record.target;

                if (record.type === 'childList') {
                    rescan = true;
                    continue;
                }

                if (!target || target.nodeType !== 1) {
                    continue;
                }

                if (target.classList && target.classList.contains('bv-modal')) {
                    sync(target);
                    continue;
                }

                try {
                    if (target.matches(CANDIDATE)) {
                        rescan = true;
                    }
                } catch (e) {}

            }

            if (rescan) {
                schedule();
            }

        }).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class', 'style', 'hidden'],
            childList: true,
            subtree: true
        });

    } catch (e) {}

    /* safety net: keeps the pop-up's state in sync even if the
       site changes it somewhere we can't observe */
    window.setInterval(function () {

        var els;

        try {
            els = document.querySelectorAll('.bv-modal');
        } catch (e) {
            return;
        }

        for (var i = 0; i < els.length; i++) {
            sync(els[i]);
        }

    }, 600);

    function currentModal() {

        var els;

        try {
            els = document.querySelectorAll('.bv-modal.bv-modal--open');
        } catch (e) {
            return null;
        }

        for (var i = els.length - 1; i >= 0; i--) {
            if (visible(els[i])) {
                return els[i];
            }
        }

        return null;
    }

    function replayClick(target) {

        var ev;

        try {
            ev = new MouseEvent('click', {
                bubbles: true,
                cancelable: true,
                view: window
            });
        } catch (e) {
            return;
        }

        ev.__bvReplay = true;

        try {
            target.dispatchEvent(ev);
        } catch (e) {}
    }

    /* let the pop-up fade out before the site's own close
       handler runs, then hand control straight back to it */
    document.addEventListener('click', function (event) {

        if (event.__bvReplay) {
            return;
        }

        var modal = currentModal();

        if (!modal) {
            return;
        }

        var closer = null;
        var onBackdrop = event.target === modal;

        try {
            closer = event.target.closest ? event.target.closest(CLOSERS) : null;
        } catch (e) {
            closer = null;
        }

        if (closer && !modal.contains(closer)) {
            return;
        }

        if (!closer && !onBackdrop) {
            return;
        }

        var action = closer || modal;

        event.preventDefault();
        event.stopPropagation();

        if (event.stopImmediatePropagation) {
            event.stopImmediatePropagation();
        }

        modal.__bvClosing = true;
        modal.classList.add('bv-modal--closing');
        modal.classList.remove('bv-modal--open');

        window.setTimeout(function () {

            modal.classList.remove('bv-modal--closing');
            modal.__bvClosing = false;

            /* already closed by the site? then leave it be */
            if (!visible(modal)) {
                return;
            }

            replayClick(action);

        }, DURATION);

    }, true);

    document.addEventListener('keydown', function (event) {

        if (event.__bvReplay) {
            return;
        }

        if (event.key !== 'Escape' && event.key !== 'Esc') {
            return;
        }

        var modal = currentModal();

        if (!modal) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        if (event.stopImmediatePropagation) {
            event.stopImmediatePropagation();
        }

        modal.__bvClosing = true;
        modal.classList.add('bv-modal--closing');
        modal.classList.remove('bv-modal--open');

        window.setTimeout(function () {

            modal.classList.remove('bv-modal--closing');
            modal.__bvClosing = false;

            if (!visible(modal)) {
                return;
            }

            var ev;

            try {
                ev = new KeyboardEvent('keydown', {
                    key: 'Escape',
                    code: 'Escape',
                    keyCode: 27,
                    which: 27,
                    bubbles: true,
                    cancelable: true
                });
            } catch (e) {
                return;
            }

            ev.__bvReplay = true;

            try {
                (document.activeElement || document).dispatchEvent(ev);
            } catch (e) {}

        }, DURATION);

    }, true);

    function boot() {
        scan(document);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.addEventListener('load', boot);

})();

</script>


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
