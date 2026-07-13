<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

$search = "";

// Base query
$sql = "SELECT * FROM events WHERE status = 'active'";

// Search
if (isset($_GET['search']) && trim($_GET['search']) != "") {
    $search = trim($_GET['search']);

    $sql .= " AND (
        title LIKE ?
        OR venue LIKE ?
        OR description LIKE ?
    )";
}

// Order by event date
$sql .= " ORDER BY event_date ASC";

$stmt = $conn->prepare($sql);

if ($search != "") {
    $keyword = "%{$search}%";
    $stmt->bind_param("sss", $keyword, $keyword, $keyword);
}

$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>Events</h1>
        <p>Browse and book upcoming events.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <form class="search-form" method="GET">
            <input
                type="text"
                name="search"
                placeholder="Search events..."
                value="<?= htmlspecialchars($search); ?>">

            <button type="submit" class="btn btn-primary">
                Search
            </button>
        </form>

        <div class="event-grid">

            <?php if ($result->num_rows > 0): ?>

                <?php while ($event = $result->fetch_assoc()): ?>

                    <div class="event-card">

                        <img
                            src="../uploads/event-images/<?=
                                !empty($event['image'])
                                    ? htmlspecialchars($event['image'])
                                    : 'default.jpg';
                            ?>"
                            alt="<?= htmlspecialchars($event['title']); ?>">

                        <div class="event-content">

                            <h3><?= htmlspecialchars($event['title']); ?></h3>

                            <p>
                                <?= htmlspecialchars(substr($event['description'], 0, 90)); ?>...
                            </p>

                            <p>
                                <strong>📍 Venue:</strong>
                                <?= htmlspecialchars($event['venue']); ?>
                            </p>

                            <?php if (!empty($event['event_date'])): ?>
                                <p>
                                    <strong>📅 Date:</strong>
                                    <?= date("d M Y", strtotime($event['event_date'])); ?>

                                    <?php if (!empty($event['event_time'])): ?>
                                        at <?= date("h:i A", strtotime($event['event_time'])); ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>

                            <?php if (isset($event['price'])): ?>
                                <p>
                                    <strong>💰 Price:</strong>
                                    Rs. <?= number_format($event['price'], 2); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (isset($event['available_seats'])): ?>
                                <p>
                                    <strong>🎟 Available Seats:</strong>
                                    <?= (int)$event['available_seats']; ?>
                                </p>
                            <?php endif; ?>

                            <a href="event-details.php?id=<?= $event['id']; ?>" class="btn btn-primary">
                                Book Now
                            </a>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No events found.</p>

            <?php endif; ?>

        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>