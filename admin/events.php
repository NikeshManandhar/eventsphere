<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
/** @var mysqli $conn */
require_admin('login.php', '../index.php');

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        e.id,
        e.title,
        e.category_id,
        e.venue_id,
        e.venue,
        e.location,
        e.event_date,
        e.event_time,
        e.price,
        e.image,
        e.status,
        c.name AS category_name,
        v.name AS venue_name,
        v.capacity AS venue_capacity,
        v.price AS venue_price
    FROM events e
    LEFT JOIN event_categories c ON c.id = e.category_id
    LEFT JOIN venues v ON v.id = e.venue_id
";

if ($search !== '') {
    $sql .= " WHERE e.title LIKE ? OR e.venue LIKE ? OR e.location LIKE ? OR v.name LIKE ? ";
}

$sql .= " ORDER BY e.event_date DESC, e.event_time DESC, e.id DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Unable to load events: ' . e($conn->error));
}

if ($search !== '') {
    $like = "%{$search}%";
    $stmt->bind_param('ssss', $like, $like, $like, $like);
}

$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
?>

<section class="dashboard">
    <div class="container">
        <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;">
            <div>
                <h1>Manage Events</h1>
                <p>Create and manage venue-based event listings.</p>
            </div>
            <a href="create-event.php" class="btn btn-primary">Create Event</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="success">Event action completed successfully.</div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="error"><?= e($_GET['error']) ?></div>
        <?php endif; ?>

        <form method="GET" class="search-form" style="display:flex;gap:12px;align-items:center;margin:20px 0;">
            <input name="search" placeholder="Search title, venue or location" value="<?= e($search) ?>" style="flex:1;min-width:220px;">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?><a href="events.php" class="btn btn-outline">Clear</a><?php endif; ?>
        </form>

        <div class="dashboard-table-container" style="overflow-x:auto;width:100%;">
            <table class="dashboard-table" style="min-width:1050px;">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Venue</th>
                        <th>Date</th>
                        <th>Booking Price</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($event = $result->fetch_assoc()): ?>
                    <?php
                    $image = '../assets/images/hero.png';
                    $storedImage = basename((string)($event['image'] ?? ''));
                    if ($storedImage !== '' && is_file(__DIR__ . '/../uploads/event-images/' . $storedImage)) {
                        $image = '../uploads/event-images/' . rawurlencode($storedImage);
                    }

                    // Existing events may have price=0. Fall back to the venue's configured price.
                    $bookingPrice = (float)$event['price'];
                    if ($bookingPrice <= 0 && isset($event['venue_price'])) {
                        $bookingPrice = (float)$event['venue_price'];
                    }
                    $capacity = (int)($event['venue_capacity'] ?? 0);
                    ?>
                    <tr>
                        <td>
                            <img src="<?= e($image) ?>" alt="<?= e($event['title']) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:8px">
                        </td>
                        <td><strong><?= e($event['title']) ?></strong></td>
                        <td><?= e($event['category_name'] ?? 'General') ?></td>
                        <td><?= e($event['venue_name'] ?: $event['venue']) ?><br><small><?= e($event['location']) ?></small></td>
                        <td><?= !empty($event['event_date']) ? e(date('d M Y', strtotime($event['event_date']))) : 'TBA' ?></td>
                        <td>Rs. <?= number_format($bookingPrice, 2) ?> <small>/ event</small></td>
                        <td><?= $capacity > 0 ? number_format($capacity) . ' guests' : 'Not set' ?></td>
                        <td><?= e($event['status']) ?></td>
                        <td style="white-space:nowrap;">
                            <a href="edit-event.php?id=<?= (int)$event['id'] ?>" class="btn btn-primary">Edit</a>
                            <form method="POST" action="delete-event.php" style="display:inline" onsubmit="return confirm('Delete this event and its food/services?')">
                                <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>

                <?php if ($result->num_rows === 0): ?>
                    <tr><td colspan="9" style="text-align:center;padding:30px;">No events found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php
$stmt->close();
include '../includes/footer.php';
?>
