<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db_connect.php';

$isLoggedIn = isLoggedIn();

$search = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

/* ---------------------------------------------------------
   DETECT OPTIONAL CATEGORY SCHEMA
   Older EventSphere databases may not yet contain
   event_categories or events.category_id. The event listing
   must still work in that case.
--------------------------------------------------------- */
$hasCategoryTable = false;
$hasCategoryColumn = false;

$tableCheck = $conn->query("SHOW TABLES LIKE 'event_categories'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $hasCategoryTable = true;
}
if ($tableCheck instanceof mysqli_result) {
    $tableCheck->free();
}

$columnCheck = $conn->query("SHOW COLUMNS FROM events LIKE 'category_id'");
if ($columnCheck && $columnCheck->num_rows > 0) {
    $hasCategoryColumn = true;
}
if ($columnCheck instanceof mysqli_result) {
    $columnCheck->free();
}

$categorySupport = $hasCategoryTable && $hasCategoryColumn;

/* ---------------------------------------------------------
   FETCH CATEGORIES
--------------------------------------------------------- */
$categories = [];
if ($categorySupport) {
    $categoryQuery = $conn->query("SELECT id, name FROM event_categories ORDER BY name ASC");
    if ($categoryQuery) {
        while ($category = $categoryQuery->fetch_assoc()) {
            $categories[] = $category;
        }
        $categoryQuery->free();
    }
}

/* ---------------------------------------------------------
   BUILD EVENT QUERY
--------------------------------------------------------- */
$where = [
    "e.status = 'Active'",
    "e.event_date >= CURDATE()"
];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(
        e.title LIKE ?
        OR e.venue LIKE ?
        OR e.location LIKE ?
        OR e.description LIKE ?
    )";

    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

if ($categorySupport && $categoryId > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $categoryId;
    $types .= 'i';
}

$whereSql = implode(' AND ', $where);

/* Guests see a preview; authenticated users see all upcoming events. */
$limitClause = $isLoggedIn ? '' : 'LIMIT 6';
$categorySelect = $categorySupport ? 'c.name AS category_name' : "'' AS category_name";
$categoryJoin = $categorySupport
    ? 'LEFT JOIN event_categories c ON c.id = e.category_id'
    : '';

$sql = "
    SELECT
        e.id,
        " . ($hasCategoryColumn ? 'e.category_id' : 'NULL AS category_id') . ",
        e.title,
        e.description,
        e.venue,
        e.location,
        e.event_date,
        e.event_time,
        e.price,
        e.image,
        e.status,
        e.venue_id,
        v.capacity AS venue_capacity,
        COALESCE(NULLIF(e.price,0), v.price, 0) AS booking_price,
        {$categorySelect}
    FROM events e
    {$categoryJoin}
    LEFT JOIN venues v ON v.id = e.venue_id
    WHERE {$whereSql}
    ORDER BY e.event_date ASC, e.event_time ASC, e.id ASC
    {$limitClause}
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log('EventSphere events query prepare failed: ' . $conn->error);
    die('Unable to load events. Please check the database configuration.');
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    die('Unable to load events. Please try again.');
}

$result = $stmt->get_result();

$events = [];
while ($event = $result->fetch_assoc()) {
    $events[] = $event;
}

$stmt->close();

include __DIR__ . '/../includes/header.php';
?>

<section class="section event-section" id="event-directory">
    <div class="container">
        <div class="section-top">
            <div>
                <span class="eyebrow">Upcoming experiences</span>
                <h1>Explore Events</h1>
                <p class="section-subtitle">
                    Discover upcoming celebrations, conferences, parties and other experiences available through EventSphere.
                </p>
            </div>
        </div>

        <form class="hub-search" method="GET" action="events.php" role="search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input
                type="search"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search events, venues or locations"
                aria-label="Search events"
                maxlength="100"
            >

            <?php if (!empty($categories)): ?>
                <select name="category" aria-label="Filter by category">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['id'] ?>" <?= $categoryId === (int)$category['id'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button class="btn btn-primary" type="submit">
                Search
            </button>

            <?php if ($search !== '' || $categoryId > 0): ?>
                <a class="btn btn-outline" href="events.php">Clear</a>
            <?php endif; ?>
        </form>

        <?php if (!$isLoggedIn): ?>
            <div class="empty-box" style="margin-bottom:30px;">
                <h3>Preview upcoming events</h3>
                <p>You're viewing a preview. Login or register to browse the complete event list and make a booking.</p>
                <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px;">
                    <a href="../login.php" class="btn btn-primary">Login to Book</a>
                    <a href="../register.php" class="btn btn-outline">Create Account</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($events)): ?>
            <div class="empty-box">
                <h3>No upcoming events found</h3>
                <p>
                    <?php if ($search !== '' || $categoryId > 0): ?>
                        Try changing your search or category filter.
                    <?php else: ?>
                        New events will appear here when the administrator publishes them.
                    <?php endif; ?>
                </p>
                <?php if ($search !== '' || $categoryId > 0): ?>
                    <a href="events.php" class="btn btn-primary" style="margin-top:18px;">View All Events</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="events-grid hub-events">
                <?php foreach ($events as $event): ?>
                    <?php
                    $eventImage = 'assets/images/hero.png';
                    $imageName = basename((string)($event['image'] ?? ''));

                    if ($imageName !== '' && is_file('uploads/event-images/' . $imageName)) {
                        $eventImage = 'uploads/event-images/' . $imageName;
                    }

                    $eventDate = !empty($event['event_date'])
                        ? date('M d, Y', strtotime($event['event_date']))
                        : 'Date TBA';

                    $eventTime = !empty($event['event_time'])
                        ? date('g:i A', strtotime($event['event_time']))
                        : 'Time TBA';

                    $description = trim(strip_tags((string)($event['description'] ?? '')));
                    if (strlen($description) > 125) {
                        $description = substr($description, 0, 125) . '...';
                    }
                    ?>

                    <article class="event-card fade-up">
                        <div class="event-image">
                            <img
                                src="<?= e($eventImage) ?>"
                                alt="<?= e($event['title']) ?>"
                                loading="lazy"
                                onerror="this.onerror=null;this.src='uploads/event-images/';"
                            >
                            <span class="event-badge">
                                <?= e($event['category_name'] ?: 'Event') ?>
                            </span>
                            <?php if ((float)$event['booking_price'] > 0): ?>
                                <span class="event-price">
                                    Rs. <?= number_format((float)$event['booking_price'], 2) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="event-content">
                            <span class="event-category">
                                <i class="fas fa-calendar-check"></i> Available Event
                            </span>

                            <h3><?= e($event['title']) ?></h3>

                            <p><?= e($description) ?></p>

                            <div class="event-meta">
                                <span>
                                    <i class="fas fa-calendar"></i>
                                    <?= e($eventDate) ?>
                                </span>
                                <span>
                                    <i class="fas fa-clock"></i>
                                    <?= e($eventTime) ?>
                                </span>
                                <span>
                                    <i class="fas fa-location-dot"></i>
                                    <?= e($event['venue']) ?>
                                </span>
                                <span>
                                    <i class="fas fa-users"></i>
                                    <?= (int)$event['venue_capacity'] > 0 ? number_format((int)$event['venue_capacity']) . ' guest capacity' : 'Capacity not set' ?>
                                </span>
                            </div>

                            <a href="../event-details.php?id=<?= (int)$event['id'] ?>" class="btn btn-primary">
                                Explore Event <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
