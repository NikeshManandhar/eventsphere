<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

$venueId = (int)($_GET['id'] ?? $_GET['venue_id'] ?? 0);
$venueName = trim($_GET['venue'] ?? $_GET['name'] ?? '');

if ($venueId > 0) {
    $stmt = $conn->prepare("SELECT id, name, location, description, price, image, status FROM venues WHERE id = ? AND status = 'Active' LIMIT 1");
    if (!$stmt) {
        die('Venue query error: ' . e($conn->error));
    }
    $stmt->bind_param('i', $venueId);
} elseif ($venueName !== '') {
    $stmt = $conn->prepare("SELECT id, name, location, description, price, image, status FROM venues WHERE name = ? AND status = 'Active' LIMIT 1");
    if (!$stmt) {
        die('Venue query error: ' . e($conn->error));
    }
    $stmt->bind_param('s', $venueName);
} else {
    redirect('venue.php');
}

if (!$stmt->execute()) {
    die('Venue query error: ' . e($stmt->error));
}
$venue = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$venue) {
    redirect('venue.php');
}

$venueId = (int)$venue['id'];
$venueName = $venue['name'];

// Venue-specific menu. food_items.venue_id is the authoritative relationship.
$foodItems = [];
$foodStmt = $conn->prepare("SELECT id, item_name, category, description, price, image
    FROM food_items
    WHERE venue_id = ? AND is_available = 1
    ORDER BY FIELD(category, 'Starter', 'Main Course', 'Side Dish', 'Dessert', 'Beverage'), item_name");
if ($foodStmt) {
    $foodStmt->bind_param('i', $venueId);
    if ($foodStmt->execute()) {
        $res = $foodStmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $foodItems[] = $row;
        }
    }
    $foodStmt->close();
}

// Venue services are also scoped directly through the venue's service template event.
$services = [];
$serviceStmt = $conn->prepare("SELECT DISTINCT es.id, es.service_type, es.service_name, es.description, es.price, es.pricing_unit, es.icon
    FROM event_services es
    INNER JOIN events e ON e.id = es.event_id
    WHERE e.venue_id = ? AND es.is_available = 1
    ORDER BY FIELD(es.service_type, 'Decoration', 'Photography', 'Music & Sound'), es.service_name");
if ($serviceStmt) {
    $serviceStmt->bind_param('i', $venueId);
    if ($serviceStmt->execute()) {
        $res = $serviceStmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $services[] = $row;
        }
    }
    $serviceStmt->close();
}
// =========================================================
// VENUE IMAGE
// Only load the image belonging to the currently selected venue
// =========================================================

$gallery = [];

$storedImage = trim((string)($venue['image'] ?? ''));

if ($storedImage !== '') {

    // If the database already stores a full/relative path
    if (
        str_starts_with($storedImage, 'uploads/')
        || str_starts_with($storedImage, 'assets/')
    ) {

        if (is_file(__DIR__ . '/' . $storedImage)) {
            $gallery[] = $storedImage;
        }

    } else {

        // Try the normal venue image folder
        $candidate = 'uploads/venue-images/' . basename($storedImage);

        if (is_file(__DIR__ . '/' . $candidate)) {
            $gallery[] = $candidate;
        }

        // Backward compatibility for old folder spelling
        if (!$gallery) {

            $candidate = 'uploads/venue-imges/' . basename($storedImage);

            if (is_file(__DIR__ . '/' . $candidate)) {
                $gallery[] = $candidate;
            }
        }
    }
}


// Fallback image
if (empty($gallery)) {
    $gallery[] = 'assets/images/hero.png';
}

$features = [
    ['icon' => 'fa-building', 'label' => 'Spacious & Elegant Hall'],
    ['icon' => 'fa-volume-high', 'label' => 'High Quality Sound System'],
    ['icon' => 'fa-lightbulb', 'label' => 'Modern Lighting System'],
    ['icon' => 'fa-utensils', 'label' => 'Catering Service'],
    ['icon' => 'fa-snowflake', 'label' => 'Air Conditioned'],
    ['icon' => 'fa-person-dress', 'label' => 'Bridal / Changing Room'],
    ['icon' => 'fa-square-parking', 'label' => 'Parking Available'],
    ['icon' => 'fa-shield-halved', 'label' => 'Event Support & Security'],
];

$included = ['Tables & Chairs', 'Basic Decoration', 'Changing Room', 'Power Backup'];
$foodPreview = array_slice($foodItems, 0, 4);
$servicesCount = count($services);
$foodCount = count($foodItems);

include __DIR__ . '/includes/header.php';
?>

<section class="reference-venue-page">
    <div class="container reference-venue-container">
        <a href="venue.php" class="reference-back"><i class="fas fa-arrow-left"></i> Back to Venues</a>

        <div class="reference-venue-grid">
            <div class="reference-gallery-card">
                <div class="reference-main-image-wrap">
                    <img id="referenceMainImage" src="<?= e($gallery[0]) ?>" alt="<?= e($venueName) ?>" class="reference-main-image" onerror="this.onerror=null;this.src='assets/images/hero.png';">
                    <span class="reference-photo-badge"><i class="fas fa-images"></i> View Photos</span>
                </div>
                <div class="reference-thumbnails">
                    <?php foreach ($gallery as $index => $image): ?>
                        <button type="button" class="reference-thumb <?= $index === 0 ? 'active' : '' ?>" onclick="changeVenueImage(this, '<?= e($image) ?>')">
                            <img src="<?= e($image) ?>" alt="Venue photo <?= $index + 1 ?>" loading="lazy" onerror="this.src='assets/images/hero.png';">
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="reference-info-card">
                <h1><?= e($venueName) ?></h1>
                <div class="reference-location"><i class="fas fa-location-dot"></i> <?= e($venue['location']) ?></div>
                <?php if (!empty($venue['description'])): ?>
                    <p class="reference-description"><?= e($venue['description']) ?></p>
                <?php else: ?>
                    <p class="reference-description">A comfortable and elegant venue for weddings, receptions, parties, corporate events, and special celebrations.</p>
                <?php endif; ?>

                <div class="reference-divider"></div>
                <h2>Venue Features</h2>
                <div class="reference-features">
                    <?php foreach ($features as $feature): ?>
                        <div class="reference-feature"><i class="fas <?= e($feature['icon']) ?>"></i><span><?= e($feature['label']) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="reference-book-card">
            <div class="reference-book-icon"><i class="fas fa-calendar-check"></i></div>
            <div>
                <h3>Ready to plan your event?</h3>
                <p>Customize your guest count, food, decoration, photography, music and other options, then see the live estimate before logging in.</p>
            </div>
            <a href="booking.php?venue_id=<?= $venueId ?>" class="btn btn-primary">Customize &amp; Estimate <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="reference-lower-grid">
                <div class="reference-section-card">
                    <h2>About This Venue</h2>
                    <div class="reference-heading-line"></div>
                    <p><?= e($venue['description'] ?: ('A beautiful and versatile venue in ' . $venue['location'] . ' for celebrations and professional events.')) ?></p>
                    <div class="reference-mini-stats">
                        <span><strong><?= $foodCount ?></strong> food choices</span>
                        <span><strong><?= $servicesCount ?></strong> service options</span>
                    </div>
                </div>

                <div class="reference-section-card">
                    <h2>What's Included</h2>
                    <div class="reference-heading-line"></div>
                    <div class="reference-included-grid">
                        <?php foreach ($included as $item): ?>
                            <div><i class="fas fa-check-circle"></i> <?= e($item) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <div class="reference-section-card reference-location-card">
                <h2>Location</h2>
                <div class="reference-heading-line"></div>
                <p class="reference-map-label"><i class="fas fa-location-dot"></i> <?= e($venue['location']) ?></p>
                <div class="reference-map-wrap">
                    <iframe
                        title="Google Maps location for <?= e($venueName) ?>"
                        src="https://www.google.com/maps?q=<?= rawurlencode($venue['location']) ?>&output=embed"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen></iframe>
                </div>
            </div>
        </div>

        <div class="reference-confidence"><i class="fas fa-shield-halved"></i> Book with confidence. Your event is in safe hands with us.</div>
    </div>
</section>

<script>
function changeVenueImage(button, src) {
    const main = document.getElementById('referenceMainImage');
    if (main) main.src = src;
    document.querySelectorAll('.reference-thumb').forEach(function (el) { el.classList.remove('active'); });
    button.classList.add('active');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
