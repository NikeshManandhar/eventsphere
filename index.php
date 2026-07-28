<?php
require_once 'config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';

// Fetch latest 6 events
$events = [];

if (isDatabaseAvailable($conn)) {
    $sql = "SELECT * FROM events ORDER BY event_date DESC LIMIT 6";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }
    }
}

include 'includes/header.php';
?>

<!-- ==========================================
                HERO SECTION
========================================== -->

<section class="hero">

    <div class="container">

        <div class="hero-wrapper">

            <div class="hero-text fade-up">

            <span class="hero-tag">
    Welcome to <?= SITE_NAME ?>
</span>
                <h1>
                    Plan Your Perfect
                    <br>
                    Event With Ease
                </h1>

                <p>
                    Discover weddings, birthdays, conferences,
                    concerts and many more events.
                    Book online with secure payment and
                    personalize every detail.
                </p>

                <div class="hero-buttons">

                    <a href="pages/events.php" class="btn btn-primary">
                        Explore Events
                    </a>

                    <?php if(!isLoggedIn()): ?>

                        <a href="pages/register.php" class="btn btn-outline">
                            Get Started
                        </a>

                    <?php else: ?>

                        <a href="dashboard/user/index.php" class="btn btn-outline">
                            My Dashboard
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</section>
<!-- ==========================================
            FEATURED EVENTS
========================================== -->

<section class="section">

    <div class="container">

        <div class="section-top">

            <h2>Featured Events</h2>

            <a href="pages/events.php">
                View All →
            </a>

        </div>

        <div class="events-grid">

            <?php if(empty($events)): ?>

                <div class="empty-box">

                    <h3>No Events Available</h3>

                    <p>
                        New events will appear here soon.
                    </p>

                </div>

            <?php else: ?>

                <?php foreach($events as $event): ?>

                <div class="event-card fade-up">

                    <div class="event-image">

                        <?php

                        $image = "assets/images/default-event.jpg";

                        if(
                            !empty($event['image']) &&
                            file_exists("uploads/event-images/".$event['image'])
                        ){
                            $image = "uploads/event-images/".$event['image'];
                        }

                        ?>

                        <img
                        src="<?= $image ?>"
                        alt="<?= htmlspecialchars($event['title']) ?>">

                    </div>

                    <div class="event-content">

                        <h3>

                            <?= htmlspecialchars($event['title']) ?>

                        </h3>

                        <p>

                            <?= htmlspecialchars(substr($event['description'],0,90)) ?>...

                        </p>
                        <div class="event-meta">
                            <span class="event-location">
                                <i class="fas fa-building"></i>
                                <?= htmlspecialchars($event['venue']) ?>
                            </span>
                            <span class="event-location"><i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($event['location']) ?>
                        </span>
                        </div>
                        <p>
                            <i class="fas fa-calendar-alt">

                            </i><?= date("d M Y", strtotime($event['event_date'])) ?>
                            <?php if (!empty($event['event_time'])): ?>
                                at <?= date("h:i A", strtotime($event['event_time'])) ?>
                                <?php endif; ?></p>
                        <br>
                                          <a href="pages/event-details.php?id=<?= $event['id'] ?>" class="btn btn-primary">
    View Event
</a>
                    </div>

                </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- ==========================================
            WHY CHOOSE US
========================================== -->

<section class="features section">

    <div class="container">

        <div class="section-title">

            <h2>Why Choose EventSphere?</h2>

            <p>

                We make event booking simple, secure,
                and memorable.

            </p>

        </div>

        <div class="feature-grid">

            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-calendar-check"></i>

                </div>

                <h3>Easy Booking</h3>

                <p>

                    Reserve your event in just a few clicks.

                </p>

            </div>

            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-utensils"></i>

                </div>

                <h3>Food Customization</h3>

                <p>

                    Personalize menus according to your event.

                </p>

            </div>

            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-building"></i>

                </div>

                <h3>Best Venues</h3>

                <p>

                    Premium venues across Nepal.

                </p>

            </div>

            <div class="feature-card fade-up">

                <div class="feature-icon">

                    <i class="fas fa-lock"></i>

                </div>

                <h3>Secure Payment</h3>

                <p>

                    Safe online booking with trusted payment.

                </p>

            </div>

        </div>

    </div>

</section>

<!-- ==========================================
            STATISTICS
========================================== -->

<section class="statistics section">

    <div class="container">

        <div class="stats-grid">

            <div class="stat-card">

                <h2>500+</h2>

                <p>Events Organized</p>

            </div>

            <div class="stat-card">

                <h2>2,000+</h2>

                <p>Bookings Completed</p>

            </div>

            <div class="stat-card">

                <h2>150+</h2>

                <p>Premium Venues</p>

            </div>

            <div class="stat-card">

                <h2>98%</h2>

                <p>Happy Customers</p>

            </div>

        </div>

    </div>

</section>

<!-- ==========================================
            EVENT PACKAGES
========================================== -->

<section class="section">

    <div class="container">

        <div class="section-title">

            <h2>Event Packages</h2>

            <p>

                Choose the package that best suits your event.

            </p>

        </div>

        <div class="packages-grid">

            <div class="package-card">

                <h3>Silver</h3>

                <div class="package-price">
                    Rs. 15,000
                </div>

                <ul>

                    <li>Venue Booking</li>
                    <li>Basic Decoration</li>
                    <li>Food for 50 Guests</li>

                </ul>

                <a href="pages/events.php" class="btn btn-outline">
                    Choose Plan
                </a>

            </div>

            <div class="package-card popular">

                <span class="tag">
                    Most Popular
                </span>

                <h3>Gold</h3>

                <div class="package-price">
                    Rs. 35,000
                </div>

                <ul>

                    <li>Premium Venue</li>
                    <li>Decoration</li>
                    <li>Food for 150 Guests</li>
                    <li>Photography</li>

                </ul>

                <a href="pages/events.php" class="btn btn-primary">
                    Choose Plan
                </a>

            </div>

            <div class="package-card">

                <h3>Platinum</h3>

                <div class="package-price">
                    Rs. 60,000
                </div>

                <ul>

                    <li>Luxury Venue</li>
                    <li>VIP Decoration</li>
                    <li>Unlimited Food</li>
                    <li>Photography & DJ</li>

                </ul>

                <a href="pages/events.php" class="btn btn-outline">
                    Choose Plan
                </a>

            </div>

        </div>

    </div>

</section>

<!-- ==========================================
            CALL TO ACTION
========================================== -->

<section class="cta">

    <div class="container">

        <div class="cta-box">

            <h2>

                Ready to Plan Your Next Event?

            </h2>

            <p>

                Join EventSphere today and make your celebrations unforgettable.

            </p>

            <?php if(!isLoggedIn()): ?>

                <a href="pages/register.php" class="btn btn-light">

                    Create Free Account

                </a>

            <?php else: ?>

                <a href="pages/events.php" class="btn btn-light">

                    Explore Events

                </a>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php include 'includes/footer.php'; ?>