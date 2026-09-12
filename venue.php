<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

$isLoggedIn = isLoggedIn();
$search = trim($_GET['search'] ?? '');
$stats = ['events' => 0, 'venues' => 0, 'menu_items' => 0];

$statsResult = $conn->query("SELECT
    (SELECT COUNT(*) FROM events WHERE status = 'Active' AND event_date >= CURDATE()) AS events,
    (SELECT COUNT(*) FROM venues WHERE status = 'Active') AS venues,
    (SELECT COUNT(*) FROM food_items WHERE is_available = 1) AS menu_items");
if ($statsResult) $stats = $statsResult->fetch_assoc() ?: $stats;

$venueSql = "
    SELECT
        v.id,
        v.name AS venue,
        v.location,
        v.image,
        COUNT(DISTINCT e.id) AS event_count,
        MIN(e.event_date) AS next_event
    FROM venues v

    LEFT JOIN events e
        ON e.venue_id = v.id
        AND e.status = 'Active'
        AND e.event_date >= CURDATE()

    WHERE v.status = 'Active'
";

$params = [];
$types = "";

if ($search !== '') {
    $venueSql .= "
        AND (
            v.name LIKE ?
            OR v.location LIKE ?
        )
    ";

    $like = "%{$search}%";

    $params[] = $like;
    $params[] = $like;

    $types = "ss";
}

$venueSql .= "
    GROUP BY
        v.id,
        v.name,
        v.location,
        v.image

    ORDER BY
        CASE
            WHEN MIN(e.event_date) IS NULL THEN 1
            ELSE 0
        END ASC,

        MIN(e.event_date) ASC,

        v.name ASC
";

$venueStatement = $conn->prepare($venueSql);

if (!$venueStatement) {
    die("Venue query error: " . e($conn->error));
}

if (!empty($params)) {
    $venueStatement->bind_param($types, ...$params);
}

if (!$venueStatement->execute()) {
    die("Venue query error: " . e($venueStatement->error));
}

$venues = $venueStatement->get_result();
include __DIR__ . '/includes/header.php';
?>

<section class="venue-hero">
    <div class="container venue-hero-layout">
        <div class="venue-hero-copy">
            <span class="eyebrow"><i class="fas fa-sparkles"></i> One place for every detail</span>
            <h1>Build an event people will remember.</h1>
            <p>Explore venues, review their details and available services, then choose a venue and build your booking around your event needs.</p>
            <div class="hero-buttons">
                <a href="#venue-directory" class="btn btn-primary">Explore Venues <i class="fas fa-arrow-down"></i></a>
                <a href="<?= $isLoggedIn ? 'venue.php#venue-directory' : 'register.php' ?>" class="btn btn-light"><?= $isLoggedIn ? 'Explore Venues' : 'Start Planning' ?></a>
            </div>
        </div>
        <div class="venue-hero-panel">
            <span class="panel-kicker">Event planner snapshot</span>
            <strong><?= number_format((int)$stats['events']) ?></strong>
            <p>upcoming experiences ready to explore</p>
            <div class="snapshot-row"><span><i class="fas fa-location-dot"></i> Venue options</span><b><?= number_format((int)$stats['venues']) ?></b></div>
            <div class="snapshot-row"><span><i class="fas fa-utensils"></i> Food choices</span><b><?= number_format((int)$stats['menu_items']) ?></b></div>
        </div>
    </div>
</section>

<section class="section event-section" id="venue-directory">
    <div class="container">
        <div class="section-heading-row"><div><span class="eyebrow">Live from your venue database</span><h2>Find your venue</h2></div></div>
        <form class="hub-search" method="GET"><i class="fas fa-search"></i><input name="search" value="<?= e($search) ?>" placeholder="Search venues or locations"><button class="btn btn-primary" type="submit">Search</button></form>
        <div class="venue-directory-grid">
            <?php while ($venue = $venues->fetch_assoc()): ?>
                <?php
                $venueImage = 'assets/images/hero.png';
                if (!empty($venue['image']) && is_file('uploads/venue-images/' . basename($venue['image']))) {
                    $venueImage = 'uploads/venue-images/' . basename($venue['image']);
                }
                ?>
                <article class="venue-directory-card">
                    <div class="venue-directory-image">
                        <img src="<?= e($venueImage) ?>" alt="<?= e($venue['venue']) ?>" loading="lazy">
                    </div>
                    <div class="venue-directory-content">
                        <span class="event-category"><i class="fas fa-location-dot"></i> Venue</span>
                        <h3><?= e($venue['venue']) ?></h3>
                        <p><i class="fas fa-map-marker-alt"></i> <?= e($venue['location']) ?></p>
                        <div class="venue-directory-meta">
                            <span><i class="fas fa-calendar-check"></i> <?= (int)$venue['event_count'] ?> upcoming</span>
                        </div>
                        <a href="venue-details.php?id=<?= (int)$venue['id'] ?>" class="btn btn-primary">Explore Venue <i class="fas fa-arrow-right"></i></a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <?php if ($venues->num_rows === 0): ?><div class="empty-box"><h3>No matching venues</h3><p>Try another search or check back when new venues are published.</p></div><?php endif; ?>
    </div>
</section>

<?php $venueStatement->close(); include __DIR__ . '/includes/footer.php'; ?>
