<?php
/**
 * Bella Vista | shared room UI
 *
 * One include that gives every page:
 *   1. bv_room_info_html() - the clear room-information block
 *      (chips, features, inclusions, rates, good to know);
 *   2. the styles for that block;
 *   3. the smooth "View More" pop-up, so a room or an event hall
 *      opens in place instead of leaving the page.
 *
 * Root pages include it as:   include __DIR__ . '/bv_room_ui.php';
 * Guest pages include it as:  include __DIR__ . '/../bv_room_ui.php';
 *
 * Nothing here changes an existing page until it is called.
 */

if (!defined('BV_ROOM_UI_LOADED')) {

    define('BV_ROOM_UI_LOADED', 1);

    if (!function_exists('bv_room_info_split')) {

        /**
         * Split the comma-separated inclusions column into two tidy
         * groups: the room's own features, and what comes with the stay.
         */
        function bv_room_info_split($raw)
        {
            $raw   = trim((string) $raw);
            $items = array();

            if ($raw !== '' && function_exists('bv_amenities')) {
                $parsed = bv_amenities($raw);
                if (is_array($parsed)) {
                    $items = $parsed;
                }
            }

            if (!$items && $raw !== '') {
                $items = explode(',', $raw);
            }

            $unique = array();
            $seen   = array();

            foreach ($items as $item) {
                $item = trim((string) $item);

                if ($item === '') {
                    continue;
                }

                $key = function_exists('mb_strtolower') ? mb_strtolower($item) : strtolower($item);

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $unique[]   = $item;
            }

            $featureWords = array(
                'bed', 'aircon', 'air condition', 'air-condition', 'tv', 'television',
                'wi-fi', 'wifi', 'internet', 'shower', 'bath', 'balcony', 'desk',
                'sofa', 'kitchen', 'window', 'linen', 'towel', 'refrigerator',
                'fridge', 'microwave', 'sink', 'closet', 'wardrobe', 'curtain',
                'mountain view', 'garden view', 'city view',
            );

            $features = array();
            $includes = array();

            foreach ($unique as $item) {
                $low       = function_exists('mb_strtolower') ? mb_strtolower($item) : strtolower($item);
                $isFeature = false;

                foreach ($featureWords as $word) {
                    if (strpos($low, $word) !== false) {
                        $isFeature = true;
                        break;
                    }
                }

                if ($isFeature) {
                    $features[] = $item;
                } else {
                    $includes[] = $item;
                }
            }

            return array($features, $includes);
        }
    }

    if (!function_exists('bv_room_info_html')) {

        /**
         * The room-information block: what the room has, what comes
         * with it, what it costs, and what to know before booking.
         *
         * @param array $room Row from the rooms table.
         * @param array $opt  is_venue, check_in, check_out, terms, status_chip.
         */
        function bv_room_info_html(array $room, array $opt = array())
        {
            $isVenue    = !empty($opt['is_venue']);
            $checkIn    = isset($opt['check_in']) ? (string) $opt['check_in'] : '';
            $checkOut   = isset($opt['check_out']) ? (string) $opt['check_out'] : '';
            $terms      = isset($opt['terms']) ? (string) $opt['terms'] : 'terms.php';
            $statusChip = isset($opt['status_chip']) ? (string) $opt['status_chip'] : '';

            $escape = function ($value) {
                return function_exists('bv_e')
                    ? bv_e($value)
                    : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            };

            $money = function ($value) {
                if (function_exists('bv_money')) {
                    return bv_money($value);
                }

                return '&#8369;' . number_format((float) $value, 2);
            };

            $raw = isset($room['inclusions']) ? (string) $room['inclusions'] : '';
            list($features, $includes) = bv_room_info_split($raw);

            $basePax = isset($room['base_pax']) ? (int) $room['base_pax'] : 0;
            $maxPax  = isset($room['pax']) ? (int) $room['pax'] : $basePax;
            $extra   = isset($room['extra_person_fee']) ? (float) $room['extra_person_fee'] : 0;
            $price   = isset($room['price']) ? (float) $room['price'] : 0;

            $joined   = implode(' ', array_merge($features, $includes));
            $haystack = function_exists('mb_strtolower') ? mb_strtolower($joined) : strtolower($joined);

            /* ---- chips ------------------------------------------- */
            $chips = array();

            if ($statusChip !== '') {
                $chips[] = $statusChip;
            }

            if ($maxPax > 0) {
                $people = ($basePax > 0 && $basePax !== $maxPax)
                    ? $basePax . '&ndash;' . $maxPax
                    : (string) max($basePax, $maxPax);

                $chips[] = '<span class="bv-rd__chip"><i class="fa-solid fa-user-group"></i> '
                    . $people . ' guests</span>';
            }

            if (strpos($haystack, 'wi-fi') !== false
                || strpos($haystack, 'wifi') !== false
                || strpos($haystack, 'internet') !== false) {
                $chips[] = '<span class="bv-rd__chip"><i class="fa-solid fa-wifi"></i> Free Wi-Fi</span>';
            }

            if (strpos($haystack, 'air') !== false) {
                $chips[] = '<span class="bv-rd__chip"><i class="fa-solid fa-snowflake"></i> Air-conditioned</span>';
            }

            if (strpos($haystack, 'bath') !== false) {
                $chips[] = '<span class="bv-rd__chip"><i class="fa-solid fa-bath"></i> Private bathroom</span>';
            }

            /* ---- lists ------------------------------------------- */
            $list = function (array $items) use ($escape) {
                if (!$items) {
                    return '';
                }

                $html = '<ul class="bv-rd__list">';

                foreach ($items as $item) {
                    $html .= '<li><i class="fa-solid fa-check"></i><span>'
                        . $escape($item) . '</span></li>';
                }

                return $html . '</ul>';
            };

            /* ---- rates ------------------------------------------- */
            $rateNote = array();

            if ($basePax > 0) {
                $rateNote[] = 'Good for ' . $basePax . ($basePax === 1 ? ' guest' : ' guests');
            }

            if ($extra > 0) {
                $next   = $basePax + 1;
                $mod100 = $next % 100;
                $mod10  = $next % 10;

                if ($mod10 === 1 && $mod100 !== 11) {
                    $suffix = 'st';
                } elseif ($mod10 === 2 && $mod100 !== 12) {
                    $suffix = 'nd';
                } elseif ($mod10 === 3 && $mod100 !== 13) {
                    $suffix = 'rd';
                } else {
                    $suffix = 'th';
                }

                $rateNote[] = '+' . $money($extra) . ' for a ' . $next . $suffix . ' guest';
            }

            /* ---- good to know ------------------------------------ */
            $know = array();

            if ($checkIn !== '' || $checkOut !== '') {
                $times = array();

                if ($checkIn !== '') {
                    $times[] = 'Check-in from ' . $escape($checkIn);
                }

                if ($checkOut !== '') {
                    $times[] = 'check-out by ' . $escape($checkOut);
                }

                $know[] = implode(' &middot; ', $times) . '.';
            }

            if ($maxPax > 0) {
                $know[] = 'Fits up to ' . $maxPax . ' guests'
                    . ($basePax > 0 && $basePax < $maxPax ? ' (' . $basePax . ' included in the rate)' : '')
                    . '.';
            }

            if ($extra > 0) {
                $know[] = 'Each extra guest is ' . $money($extra) . ' per night.';
            }

            $know[] = 'Your ' . ($isVenue ? 'hall' : 'room')
                . ' number is confirmed with your booking.';

            if ($terms !== '') {
                $know[] = 'See <a href="' . $escape($terms) . '">Policies &amp; Terms</a>'
                    . ' for cancellation and downpayment details.';
            }

            /* ---- html -------------------------------------------- */
            $html  = '<div class="bv-rd">';
            $html .= '<div class="bv-rd__chips">' . implode('', $chips) . '</div>';
            $html .= '<div class="bv-rd__grid">';

            $html .= '<div class="bv-rd__col">';

            if ($features) {
                $html .= '<h4 class="bv-rd__h">'
                    . ($isVenue ? 'Venue features' : 'Room features') . '</h4>';
                $html .= $list($features);
            }

            if ($includes) {
                $html .= '<h4 class="bv-rd__h">'
                    . ($isVenue ? 'What is included' : 'Inclusions') . '</h4>';
                $html .= $list($includes);
            }

            if (!$features && !$includes) {
                $html .= '<h4 class="bv-rd__h">'
                    . ($isVenue ? 'What is included' : 'Inclusions') . '</h4>';
                $html .= '<p class="bv-rd__empty">The full list for this '
                    . ($isVenue ? 'venue' : 'room')
                    . ' is available at the front desk.</p>';
            }

            $html .= '</div>';

            $html .= '<div class="bv-rd__col bv-rd__col--side">';
            $html .= '<h4 class="bv-rd__h">Rates</h4>';
            $html .= '<div class="bv-rd__rate">';
            $html .= '<div class="bv-rd__amount"><strong>' . $money($price)
                . '</strong><span>/ night</span></div>';

            if ($rateNote) {
                $html .= '<p class="bv-rd__rate-note">'
                    . implode(' &middot; ', $rateNote) . '</p>';
            }

            $html .= '</div>';

            if ($know) {
                $html .= '<h4 class="bv-rd__h">Good to know</h4>';
                $html .= '<ul class="bv-rd__list bv-rd__list--single">';

                foreach ($know as $line) {
                    $html .= '<li><i class="fa-solid fa-check"></i><span>' . $line . '</span></li>';
                }

                $html .= '</ul>';
            }

            $html .= '</div>';
            $html .= '</div></div>';

            return $html;
        }
    }
}

if (!empty($bv_room_ui_silent)) {
    return;
}
?>

<style>
/* ==========================================================
   BELLA VISTA | room information block
   Pink display headings, larger body text and clearly
   visible ticks, in two tidy columns.
========================================================== */

.bv-rd {
    --bv-rd-pink: #b3406e;
    --bv-rd-ink: #2f2c28;
    --bv-rd-body: #3d3934;
    --bv-rd-soft: #57524c;

    margin: 0;
}

.bv-rd-wrap {
    margin-top: 30px;
    padding-top: 24px;
    border-top: 1px solid rgba(24, 22, 20, .10);
}

.bv-rd__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.bv-rd__chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 15px;
    border-radius: 999px;
    background: rgba(179, 64, 110, .08);
    border: 1px solid rgba(179, 64, 110, .18);
    color: var(--bv-rd-ink);
    font-size: 13.5px;
    font-weight: 500;
    line-height: 1;
    white-space: nowrap;
}

.bv-rd__chip i {
    font-size: 12px;
    color: var(--bv-rd-pink);
}

.bv-rd__chip--good {
    background: rgba(79, 122, 82, .10);
    border-color: rgba(79, 122, 82, .20);
}

.bv-rd__chip--good i { color: #3f6b43; }

.bv-rd__chip--busy {
    background: rgba(179, 64, 110, .14);
    border-color: rgba(179, 64, 110, .26);
}

.bv-rd__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(0, .85fr);
    gap: 6px 52px;
    margin-top: 22px;
    align-items: start;
}

.bv-rd__grid > * {
    min-width: 0;
}

/* the four labels the hotel wants to stand out */
.bv-rd__h {
    margin: 22px 0 13px;
    padding-bottom: 9px;
    border-bottom: 1px solid rgba(179, 64, 110, .26);
    font-family: var(--font-display, "Playfair Display", Georgia, "Times New Roman", serif);
    font-size: 17.5px;
    font-weight: 700;
    letter-spacing: .01em;
    line-height: 1.2;
    color: var(--bv-rd-pink);
}

.bv-rd__col > .bv-rd__h:first-child {
    margin-top: 0;
}

.bv-rd__list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 11px 28px;
}

.bv-rd__list--single {
    grid-template-columns: minmax(0, 1fr);
}

.bv-rd__list li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    min-width: 0;
    font-size: 14px;
    line-height: 1.5;
    color: var(--bv-rd-body);
}

.bv-rd__list li i {
    flex: 0 0 auto;
    margin-top: 2px;
    font-size: 12px;
    color: var(--bv-rd-pink);
}

.bv-rd__list li span {
    min-width: 0;
}

.bv-rd__list li a {
    color: var(--bv-rd-pink);
    font-weight: 500;
    text-decoration: underline;
    text-underline-offset: 2px;
}

.bv-rd__empty {
    margin: 0;
    font-size: 14px;
    line-height: 1.55;
    color: var(--bv-rd-body);
}

.bv-rd__rate {
    padding: 16px 18px;
    border-radius: 14px;
    background: rgba(179, 64, 110, .07);
    border: 1px solid rgba(179, 64, 110, .18);
    min-width: 0;
}

.bv-rd__amount {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 7px;
}

.bv-rd__amount strong {
    font-size: 23px;
    line-height: 1.15;
    letter-spacing: -.01em;
    white-space: nowrap;
    color: var(--bv-rd-ink);
}

.bv-rd__amount span {
    font-size: 13px;
    white-space: nowrap;
    color: var(--bv-rd-soft);
}

.bv-rd__rate-note {
    margin: 8px 0 0;
    font-size: 13.5px;
    line-height: 1.5;
    color: var(--bv-rd-body);
}

@media (max-width: 900px) {

    .bv-rd__grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
    }

}

/* ==========================================================
   BELLA VISTA | "View More" pop-up
========================================================== */

.bv-qv {
    position: fixed;
    inset: 0;
    z-index: 99990;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: clamp(12px, 3vw, 40px);
    background: rgba(24, 22, 20, .46);
    -webkit-backdrop-filter: blur(5px) saturate(1.04);
    backdrop-filter: blur(5px) saturate(1.04);
    opacity: 0;
    transition: opacity .34s cubic-bezier(.22, .61, .36, 1);
}

.bv-qv.is-open {
    opacity: 1;
}

.bv-qv__card {
    position: relative;
    display: flex;
    flex-direction: column;
    width: min(1120px, 100%);
    max-height: min(88vh, 920px);
    overflow: hidden;
    border-radius: 20px;
    background: var(--paper, #faf9f4);
    color: var(--ink, #181614);
    box-shadow: 0 30px 80px -24px rgba(24, 22, 20, .5), 0 2px 10px rgba(24, 22, 20, .10);
    scale: .945;
    translate: 0 20px;
    transition:
        scale .42s cubic-bezier(.22, .61, .36, 1),
        translate .42s cubic-bezier(.22, .61, .36, 1);
}

.bv-qv.is-open .bv-qv__card {
    scale: 1;
    translate: 0 0;
}

.bv-qv__scroll {
    overflow: auto;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
    padding: clamp(16px, 2.1vw, 26px);
}

.bv-qv__close {
    position: absolute;
    top: 12px;
    right: 14px;
    z-index: 4;
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    padding: 0;
    border-radius: 999px;
    border: 1px solid rgba(24, 22, 20, .12);
    background: rgba(250, 249, 244, .94);
    color: var(--ink, #181614);
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    transition: background .2s ease, scale .2s ease;
}

.bv-qv__close:hover,
.bv-qv__close:focus-visible {
    background: #fff;
    scale: 1.06;
    outline: none;
}

.bv-qv__loader {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    min-height: 240px;
    font-size: 13px;
    color: var(--muted, #6b6b66);
}

.bv-qv__spin {
    width: 22px;
    height: 22px;
    border-radius: 999px;
    border: 2px solid rgba(24, 22, 20, .14);
    border-top-color: var(--rose, #915c6e);
    animation: bvQvSpin .8s linear infinite;
}

@keyframes bvQvSpin {
    to { transform: rotate(360deg); }
}

.bv-qv__payload {
    animation: bvQvIn .4s cubic-bezier(.22, .61, .36, 1) both;
}

@keyframes bvQvIn {
    from { opacity: 0; translate: 0 10px; }
    to   { opacity: 1; translate: 0 0; }
}

.bv-qv .bv-quick-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid rgba(24, 22, 20, .10);
}

.bv-qv .bv-quick-cta .welcome-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

@media (prefers-reduced-motion: reduce) {
    .bv-qv,
    .bv-qv__card {
        transition-duration: 1ms;
    }
    .bv-qv__payload {
        animation-duration: 1ms;
    }
}

/* keep the popped details tight and even */
.bv-qv .detail {
    margin-bottom: 0 !important;
}

.bv-qv .detail-body {
    margin-top: 0 !important;
}

.bv-qv .price-tag {
    margin-top: 10px;
}

.bv-qv .gallery-main {
    margin-bottom: 0 !important;
}

.bv-qv .building-panel {
    padding: 0 !important;
    margin: 0 !important;
    border: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
}

.bv-qv .section {
    padding: 0 !important;
}


/* ==========================================================
   Keep the popped details inside the card: nothing clipped
   on the right, no sideways overflow from the page's own
   grid or bootstrap columns.
========================================================== */

.bv-qv__scroll {
    overflow-x: hidden;
}

.bv-qv__payload,
.bv-qv .detail,
.bv-qv .detail > div,
.bv-qv .row,
.bv-qv .row > [class*="col"],
.bv-qv .bv-rd,
.bv-qv .bv-rd-wrap {
    max-width: 100% !important;
    min-width: 0 !important;
}

.bv-qv .row {
    margin-left: 0 !important;
    margin-right: 0 !important;
}

/* photo on the left, room title and price beside it, as before */
.bv-qv .detail {
    display: grid !important;
    grid-template-columns: minmax(0, 1.02fr) minmax(0, .98fr) !important;
    gap: clamp(20px, 2.4vw, 36px) !important;
    align-items: start !important;
}

.bv-qv .detail > div {
    min-width: 0 !important;
}

.bv-qv .detail-body {
    margin-top: 0 !important;
    padding-top: 2px !important;
    padding-right: clamp(0px, 1vw, 14px) !important;
}

.bv-qv .gallery-main {
    width: 100% !important;
    max-width: none !important;
    height: clamp(250px, 32vh, 370px) !important;
    border-radius: 16px !important;
    overflow: hidden !important;
}

.bv-qv .gallery-main img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
}

.bv-qv .thumbs {
    margin-top: 10px !important;
}

/* stay stacked only when the card itself is narrow */
@media (max-width: 820px) {

    .bv-qv .detail {
        grid-template-columns: minmax(0, 1fr) !important;
        gap: 18px !important;
    }

    .bv-qv .gallery-main {
        height: clamp(200px, 30vh, 300px) !important;
    }

}

.bv-qv .thumbs {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
    max-width: 100% !important;
}

.bv-qv .bv-rd-wrap {
    margin-top: 28px !important;
}

.bv-qv .bv-quick-cta {
    margin-top: 26px;
    padding-bottom: 4px;
}

</style>

<script>
/* ==========================================================
   BELLA VISTA | "View More" pop-up
   Clicking View More on a room or an event hall opens the
   same details in a smooth pop-up instead of leaving the page.
   If anything goes wrong the link simply carries on to the
   normal detail page.
========================================================== */

(function () {
    "use strict";

    if (window.__bvRoomQuickView) {
        return;
    }

    window.__bvRoomQuickView = true;

    var OPEN = 'is-open';
    var current = null;

    function detailUrl(href) {
        try {
            var url = new URL(href, window.location.href);

            if (!/(^|\/)(room|guest_room)\.php$/i.test(url.pathname)) {
                return null;
            }

            if (!url.searchParams.get('id')) {
                return null;
            }

            url.searchParams.set('quick', '1');

            return url;
        } catch (error) {
            return null;
        }
    }

    function lockScroll(on) {
        var root = document.documentElement;

        if (on) {
            root.__bvPrevOverflow = root.style.overflow;
            root.style.overflow = 'hidden';
        } else {
            root.style.overflow = root.__bvPrevOverflow || '';
        }
    }

    function shell() {
        var box = document.createElement('div');

        box.className = 'bv-qv';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.setAttribute('aria-label', 'Room details');

        box.innerHTML =
            '<div class="bv-qv__card">' +
                '<button type="button" class="bv-qv__close" aria-label="Close details">&times;</button>' +
                '<div class="bv-qv__scroll">' +
                    '<div class="bv-qv__loader"><span class="bv-qv__spin"></span><span>Loading details\u2026</span></div>' +
                '</div>' +
            '</div>';

        document.body.appendChild(box);

        return box;
    }

    function close(box, instant) {
        if (!box) {
            return;
        }

        box.classList.remove(OPEN);
        lockScroll(false);

        var restore = box.__bvFocus;

        var finish = function () {
            if (box.parentNode) {
                box.parentNode.removeChild(box);
            }

            if (restore && restore.focus) {
                try { restore.focus({ preventScroll: true }); } catch (error) {}
            }
        };

        if (instant) {
            finish();
            return;
        }

        window.setTimeout(finish, 360);
    }

    function wirePayload(box, payload) {
        var main = payload.querySelector('[id="bvMainPhoto"]');
        var thumbs = payload.querySelectorAll('[data-photo]');

        if (!main || !thumbs.length) {
            return;
        }

        Array.prototype.forEach.call(thumbs, function (button) {
            button.addEventListener('click', function () {
                main.src = button.getAttribute('data-photo');

                var caption = button.getAttribute('data-caption');

                if (caption) {
                    main.alt = caption;
                }

                Array.prototype.forEach.call(thumbs, function (other) {
                    other.classList.remove('is-active');
                });

                button.classList.add('is-active');
            });
        });
    }

    function open(url) {
        if (current) {
            close(current, true);
            current = null;
        }

        var box = shell();
        current = box;
        box.__bvFocus = document.activeElement;

        var scroll = box.querySelector('.bv-qv__scroll');
        var closeButton = box.querySelector('.bv-qv__close');

        lockScroll(true);

        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                box.classList.add(OPEN);
            });
        });

        closeButton.addEventListener('click', function () {
            close(box);
            current = null;
        });

        box.addEventListener('click', function (event) {
            if (event.target === box) {
                close(box);
                current = null;
            }
        });

        try {
            closeButton.focus({ preventScroll: true });
        } catch (error) {}

        fetch(url.toString(), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'bv-quick-view' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.text();
        }).then(function (html) {
            var parsed = new DOMParser().parseFromString(html, 'text/html');
            var payload = parsed.querySelector('.bv-quick-payload');

            if (!payload) {
                throw new Error('No details found');
            }

            scroll.innerHTML = '<div class="bv-qv__payload">' + payload.innerHTML + '</div>';
            wirePayload(scroll, scroll.firstChild);
        }).catch(function () {
            var fallback = new URL(url.toString());
            fallback.searchParams.delete('quick');

            close(box, true);
            current = null;

            window.location.href = fallback.toString();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (!current) {
            return;
        }

        if (event.key === 'Escape' || event.key === 'Esc') {
            event.preventDefault();
            close(current);
            current = null;
            return;
        }

        if (event.key === 'Tab') {
            var focusables = current.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])');

            if (!focusables.length) {
                return;
            }

            var first = focusables[0];
            var last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }, true);

    document.addEventListener('click', function (event) {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        var link = event.target.closest ? event.target.closest('a[href]') : null;

        if (!link) {
            return;
        }

        /* links inside the pop-up keep working normally */
        if (link.closest('.bv-qv')) {
            return;
        }

        if (link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        var url = detailUrl(link.getAttribute('href'));

        if (!url) {
            return;
        }

        event.preventDefault();
        open(url);
    }, false);
})();
</script>
