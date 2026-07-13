<?php
require_once 'config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';

// Fetch latest 3 events
$events = [];

$query = "SELECT * FROM events ORDER BY id DESC LIMIT 3";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

include 'includes/header.php';
?>

<!-- ================= WELCOME ================= -->

<section class="welcome">

    <div class="container">

        <h1>Welcome to EventSphere</h1>

        <p>
            Discover, Book and Manage Amazing Events
        </p>

        <div class="welcome-buttons">

            <?php if (!isLoggedIn()) : ?>

                <a href="pages/register.php" class="btn btn-primary">
                    Get Started
                </a>

                <a href="pages/events.php" class="btn btn-outline">
                    Browse Events
                </a>

            <?php else : ?>

                <a href="dashboard/user/index.php" class="btn btn-primary">
                    Dashboard
                </a>

                <a href="pages/events.php" class="btn btn-outline">
                    Browse Events
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- ================= FEATURED EVENTS ================= -->

<section>

    <div class="container">

        <div class="section-header">

            <h2>Featured Events</h2>

            <a href="pages/events.php">
                View All
            </a>

        </div>

        <div class="event-grid">

            <?php if (empty($events)) : ?>

                <p>No events available.</p>

            <?php else : ?>

                <?php foreach ($events as $event) : ?>

                    <div class="event-card">

                        <img
                        src="uploads/event-images/<?=
                        !empty($event['image'])
                        ? htmlspecialchars($event['image'])
                        : 'default.jpg';
                        ?>"
                        alt="Event Image">

                        <div class="event-content">

                            <h3>

                                <?= htmlspecialchars($event['title']) ?>

                            </h3>

                            <p>

                                <?= htmlspecialchars(substr($event['description'], 0, 80)) ?>...

                            </p>

                            <?php if (!empty($event['venue'])) : ?>

                                <p>

                                    <strong>Venue:</strong>

                                    <?= htmlspecialchars($event['venue']) ?>

                                </p>

                            <?php endif; ?>

                            <?php if (!empty($event['event_datetime'])) : ?>

                                <p>

                                    <strong>Date:</strong>

                                    <?= date("d M Y", strtotime($event['event_datetime'])) ?>

                                </p>

                            <?php endif; ?>

                            <?php if (isset($event['price'])) : ?>

                                <h4>

                                    Rs.
                                    <?= number_format($event['price']) ?>

                                </h4>

                            <?php endif; ?>

                            <a
                            href="pages/event-details.php?id=<?= $event['id'] ?>"
                            class="btn btn-primary"
                            title="View event details">

                                Book Now

                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- ================= WHY CHOOSE US ================= -->

<section class="features">

    <div class="container">

        <div class="section-header">

            <h2>Why Choose EventSphere?</h2>

        </div>

        <div class="feature-grid">

            <div class="feature">

                <h3><i class="fas fa-calendar-check"></i> Easy Booking</h3>

                <p>
                    Book your favorite events in just a few clicks.
                </p>

            </div>

            <div class="feature">

                <h3><i class="fas fa-utensils"></i> Food Customization</h3>

                <p>
                    Personalize food menus according to your event.
                </p>

            </div>

            <div class="feature">

                <h3><i class="fas fa-lock"></i> Secure Payment</h3>

                <p>
                    Safe and reliable online payment system.
                </p>

            </div>

            <div class="feature">

                <h3><i class="fas fa-history"></i> Booking History</h3>

                <p>
                    Track and manage all your bookings easily.
                </p>

            </div>

        </div>

    </div>

</section>

<!-- ================= STATISTICS ================= -->

<section class="statistics">

    <div class="container">

        <div class="stats-grid">

            <div class="stat-box">

                <h2>500+</h2>

                <p>Events</p>

            </div>

            <div class="stat-box">

                <h2>2000+</h2>

                <p>Bookings</p>

            </div>

            <div class="stat-box">

                <h2>150+</h2>

                <p>Venues</p>

            </div>

            <div class="stat-box">

                <h2>98%</h2>

                <p>Happy Clients</p>

            </div>

        </div>

    </div>

</section>

<!-- ================= CALL TO ACTION ================= -->

<section class="welcome">

    <div class="container">

        <h2>Ready to Plan Your Next Event?</h2>

        <p>

            Join EventSphere today and make your celebrations unforgettable.

        </p>

        <?php if (!isLoggedIn()) : ?>

            <a href="pages/register.php" class="btn btn-primary">

                Create Free Account

            </a>

        <?php else : ?>

            <a href="pages/events.php" class="btn btn-primary">

                Explore Events

            </a>

        <?php endif; ?>

    </div>

</section>

<?php include 'includes/footer.php'; ?>