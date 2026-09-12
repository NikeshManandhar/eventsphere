<?php
require_once 'config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';

/*
|--------------------------------------------------------------------------
| EventSphere Homepage
|--------------------------------------------------------------------------
| Flow:
| Home → Venue → Event → Food / Decoration / Music / Photography → Booking
|
| Normal users do NOT use the dashboard.
| Admin dashboard remains separate.
|--------------------------------------------------------------------------
*/

/* =========================================================
   DYNAMIC STATISTICS
   ========================================================= */

$stats = [
    'venues'   => 0,
    'events'   => 0,
    'food'     => 0
];

$statQuery = $conn->query("
    SELECT
        (SELECT COUNT(*)
         FROM venues
         WHERE status = 'Active') AS venues,

        (SELECT COUNT(*)
         FROM events
         WHERE status = 'Active'
         AND event_date >= CURDATE()) AS events,

        (SELECT COUNT(*)
         FROM food_items
         WHERE is_available = 1) AS food
");

if ($statQuery) {
    $stats = $statQuery->fetch_assoc() ?: $stats;
}


/* =========================================================
   VENUES
   =========================================================
   Important:
   - No "next_event" alias is used in ORDER BY.
   - No ASCC typo.
   - MIN(e.event_date) is used directly.
   ========================================================= */

$venues = [];

$venueSQL = "
    SELECT
        v.id,
        v.name AS venue,
        v.location,
        v.image,

        COUNT(DISTINCT e.id) AS event_count,

        COUNT(DISTINCT f.id) AS food_count,

        MIN(e.event_date) AS next_event

    FROM venues v

    LEFT JOIN events e
        ON e.venue_id = v.id
        AND e.status = 'Active'
        AND e.event_date >= CURDATE()

    LEFT JOIN food_items f
        ON f.event_id = e.id
        AND f.is_available = 1

    WHERE v.status = 'Active'

    GROUP BY
        v.id,
        v.name,
        v.location,
        v.image

    ORDER BY
        MIN(e.event_date) IS NULL ASC,
        MIN(e.event_date) ASC,
        v.name ASC

    " . (isLoggedIn() ? "" : "LIMIT 6") . "
";

$venueResult = $conn->query($venueSQL);

if ($venueResult) {
    while ($row = $venueResult->fetch_assoc()) {
        $venues[] = $row;
    }
}
/* =========================================================
   HEADER
   ========================================================= */

include 'includes/header.php';
?>


<!-- =========================================================
     HERO SECTION
========================================================= -->

<section class="hero">

    <div class="container">

        <div class="hero-wrapper">

            <div class="hero-text fade-up">

                <span class="hero-tag">
                    Welcome to <?= e(SITE_NAME) ?>
                </span>

                <h1>
                    Find the Perfect
                    <br>
                    Venue for Your Event
                </h1>

                <p>
                    Discover the perfect venue for your event.
                    Explore available events, food varieties,
                    decoration, music, photography and pricing
                    all in one place.
                </p>

                <?php if (isLoggedIn() && !isAdmin()): ?>
                    <div class="logged-in-welcome">
                        <i class="fas fa-circle-check"></i>
                        Welcome back, <?= e($_SESSION['user_name'] ?? 'Guest') ?>!
                        All available venues and upcoming events are shown below.
                    </div>
                <?php endif; ?>


                <div class="hero-buttons">

                    <a
                        href="venue.php"
                        class="btn btn-primary"
                    >
                        Explore Venues
                    </a>


                    <?php if (!isLoggedIn()): ?>

                        <a
                            href="register.php"
                            class="btn btn-outline"
                        >
                            Get Started
                        </a>

                    <?php else: ?>

                        <a
                            href="user/bookings.php"
                            class="btn btn-outline"
                        >
                            My Bookings
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
     VENUE DISCOVERY
========================================================= -->

<section
    class="section venue-home-section"
    id="venues"
>

    <div class="container">

        <div class="section-top">

            <div>

                <span class="eyebrow">
                    Start with the right place
                </span>

                <h2>
                    Explore by Venue
                </h2>

                <p class="section-subtitle">
                    Choose a venue first, then discover the
                    events, food, decoration, music and
                    photography options connected to it.
                </p>

            </div>


            <a
                href="venue.php"
                class="btn btn-outline"
            >
                View All Venues &rarr;
            </a>

        </div>


        <div class="venue-home-grid">

            <?php if (empty($venues)): ?>

                <div class="empty-box">

                    <h3>
                        No venues available yet
                    </h3>

                    <p>
                        Venues will appear here as soon as
                        the administrator adds active venues.
                    </p>

                </div>

            <?php else: ?>

                <?php foreach ($venues as $venue): ?>

                    <?php

                    /*
                     * Default venue image
                     */
                    $venueImage = 'uploads/venue-images/default.jpg';


                    /*
                     * Use uploaded venue image when available.
                     */
                    if (
                        !empty($venue['image']) &&
                        file_exists(
                            'uploads/venue-images/' .
                            $venue['image']
                        )
                    ) {
                        $venueImage =
                            'uploads/venue-images/' .
                            $venue['image'];
                    }

                    ?>

                    <article
                        class="venue-home-card fade-up"
                    >

                        <div class="venue-home-image">

                            <img
                                src="<?= e($venueImage) ?>"
                                alt="<?= e($venue['venue']) ?>"
                            >

                        </div>


                        <div class="venue-home-content">

                            <span class="event-category">

                                <i class="fas fa-location-dot"></i>

                                Venue

                            </span>


                            <h3>
                                <?= e($venue['venue']) ?>
                            </h3>


                            <p>

                                <i class="fas fa-map-marker-alt"></i>

                                <?= e($venue['location']) ?>

                            </p>


                            <div class="venue-home-meta">

                                <span>

                                    <i class="fas fa-calendar-check"></i>

                                    <?= (int)$venue['event_count'] ?>

                                    event<?=

                                        (int)$venue['event_count'] === 1
                                            ? ''
                                            : 's'

                                    ?>

                                </span>


                                <span>

                                    <i class="fas fa-utensils"></i>

                                    <?= (int)$venue['food_count'] ?>

                                    food options

                                </span>

                            </div>


                            <a
                                href="venue-details.php?id=<?= (int)$venue['id'] ?>"
                                class="btn btn-primary"
                            >

                                Explore Venue

                                <i class="fas fa-arrow-right"></i>

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- =========================================================
     VENUE SERVICES
========================================================= -->

<section class="section venue-services-section">

    <div class="container">

        <div class="section-title">

            <span class="eyebrow">
                One venue, every detail
            </span>

            <h2>
                Plan Everything Around Your Venue
            </h2>

            <p>
                Open a venue to explore its events,
                event-specific food, decoration,
                music and photography options.
            </p>

        </div>


        <div class="venue-service-grid">
        <!-- FOOD -->

            <div class="venue-service-card">

                <i class="fas fa-utensils"></i>

                <h3>
                    Food Variety
                </h3>

                <p>
                    View only the food items assigned
                    to the event you choose, including
                    prices and availability.
                </p>

            </div>


            <!-- DECORATION -->

            <div class="venue-service-card">

                <i class="fas fa-wand-magic-sparkles"></i>

                <h3>
                    Decoration
                </h3>

                <p>
                    Choose decoration options specifically
                    available for your selected event.
                </p>

            </div>


            <!-- MUSIC -->

            <div class="venue-service-card">

                <i class="fas fa-music"></i>

                <h3>
                    Music &amp; Sound
                </h3>

                <p>
                    Compare DJ, live-band, speaker,
                    microphone and sound-system options.
                </p>

            </div>


            <!-- PHOTOGRAPHY -->

            <div class="venue-service-card">

                <i class="fas fa-camera"></i>

                <h3>
                    Photography
                </h3>

                <p>
                    Select photography and cinematic
                    video services available for your event.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
     WHY CHOOSE EVENTSPHERE
========================================================= -->

<section class="features section">

    <div class="container">

        <div class="section-title">

            <h2>
                Why Choose EventSphere?
            </h2>

            <p>
                We make event booking simple,
                secure and memorable.
            </p>

        </div>


        <div class="feature-grid">


            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-calendar-check"></i>

                </div>

                <h3>
                    Easy Booking
                </h3>

                <p>
                    Reserve your event in just
                    a few clicks.
                </p>

            </div>


            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-utensils"></i>

                </div>

                <h3>
                    Food Customization
                </h3>

                <p>
                    Choose food items specifically
                    available for your selected event.
                </p>

            </div>


            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-building"></i>

                </div>

                <h3>
                    Best Venues
                </h3>

                <p>
                    Discover venues and everything
                    available at each location.
                </p>

            </div>


            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-lock"></i>

                </div>

                <h3>
                    Secure Payment
                </h3>

                <p>
                    Safe online booking with
                    trusted payment methods.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- =========================================================
     CALL TO ACTION
========================================================= -->

<section class="cta">

    <div class="container">

        <div class="cta-box">

            <h2>
                Ready to Plan Your Next Event?
            </h2>

            <p>
                Join EventSphere today and make
                your celebration unforgettable.
            </p>


            <?php if (!isLoggedIn()): ?>

                <a
                    href="register.php"
                    class="btn btn-light"
                >
                    Create Free Account
                </a>

            <?php else: ?>

                <a
                    href="venue.php"
                    class="btn btn-light"
                >
                    Explore Venues
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>


<?php
include 'includes/footer.php';
?>