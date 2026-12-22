<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('events.php');

// Fetch event details
$stmt = $conn->prepare("
    SELECT e.*, c.name AS category_name, v.name AS venue_name, v.location AS venue_location, v.capacity AS venue_capacity, v.price AS venue_price
    FROM events e
    LEFT JOIN event_categories c ON c.id = e.category_id
    LEFT JOIN venues v ON v.id = e.venue_id
    WHERE e.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h2>Event Not Found</h2><p>The event you requested could not be found or has been removed.</p><a href="events.php">Back to Events</a></div>');
}

// Fetch food menu items
$foodStmt = $conn->prepare("
    SELECT id, category, item_name, description, price, image, is_available
    FROM food_items
    WHERE event_id = ? AND is_available = 1
    ORDER BY category, item_name
");
$foodStmt->bind_param('i', $id);
$foodStmt->execute();
$foodItems = $foodStmt->get_result();

// Event-specific services: users see only services assigned to this event.
$serviceStmt = $conn->prepare("SELECT id, service_type, service_name, description, price, pricing_unit, icon FROM event_services WHERE event_id=? AND is_available=1 ORDER BY FIELD(service_type,'Decoration','Music & Sound','Photography'), price ASC");
$serviceStmt->bind_param('i', $id);
$serviceStmt->execute();
$eventServices = $serviceStmt->get_result();

$servicesByType = ['Decoration'=>[], 'Music & Sound'=>[], 'Photography'=>[]];
while ($service = $eventServices->fetch_assoc()) {
    if (isset($servicesByType[$service['service_type']])) $servicesByType[$service['service_type']][] = $service;
}

// Ratings & Reviews
$ratings = get_event_ratings($conn, $id);
$reviewStmt = $conn->prepare("
    SELECT f.*, u.firstname, u.lastname, u.profile_image
    FROM feedback f
    INNER JOIN users u ON u.id = f.user_id
    WHERE f.event_id = ?
    ORDER BY f.created_at DESC
");
$reviewStmt->bind_param('i', $id);
$reviewStmt->execute();
$reviews = $reviewStmt->get_result();

// Check if logged-in user can submit feedback (has booked event)
$hasBooked = false;
$userFeedback = null;
if (isLoggedIn()) {
    $userId = (int)$_SESSION['user_id'];
    $bkCheck = $conn->prepare("SELECT id FROM bookings WHERE user_id = ? AND event_id = ? AND booking_status <> 'Cancelled' LIMIT 1");
    $bkCheck->bind_param('ii', $userId, $id);
    $bkCheck->execute();
    if ($bkCheck->get_result()->num_rows > 0) {
        $hasBooked = true;
    }
    $bkCheck->close();

    $fbCheck = $conn->prepare("SELECT * FROM feedback WHERE user_id = ? AND event_id = ? LIMIT 1");
    $fbCheck->bind_param('ii', $userId, $id);
    $fbCheck->execute();
    $userFeedback = $fbCheck->get_result()->fetch_assoc();
    $fbCheck->close();
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid form token. Please try again.');
    } else {
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $comment = trim($_POST['comment'] ?? '');
        $userId = (int)$_SESSION['user_id'];

        $fbSave = $conn->prepare("
            INSERT INTO feedback (user_id, event_id, rating, comment)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)
        ");
        $fbSave->bind_param('iiis', $userId, $id, $rating, $comment);
        if ($fbSave->execute()) {
            set_flash('success', 'Thank you! Your review has been submitted.');
        } else {
            set_flash('danger', 'Unable to submit review. Please try again.');
        }
        $fbSave->close();
        redirect("event-details.php?id={$id}");
    }
}

$eventImage = 'assets/images/hero.png';
if (!empty($event['image']) && is_file('uploads/event-images/' . $event['image'])) {
    $eventImage = 'uploads/event-images/' . $event['image'];
}


include __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container">
        <a href="index.php">Home</a> &gt; <a href="events.php">Events</a> &gt; <span><?= e($event['title']) ?></span>
    </div>
</div>

<section class="section event-details-section">
    <div class="container">
        <div class="event-details-layout">
            <!-- Left Column: Image & Details -->
            <div class="event-main-details">
                <div class="event-summary-grid">
                <div class="event-detail-banner">
                    <img src="<?= e($eventImage) ?>" alt="<?= e($event['title']) ?>">
                    <span class="event-category-badge"><?= e($event['category_name'] ?? 'General Event') ?></span>
                </div>

                <div class="event-info-box">
                    <h1><?= e($event['title']) ?></h1>

                    <div class="rating-overview">
                        <div class="stars">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="<?= $s <= round($ratings['avg']) ? 'fas' : 'far' ?> fa-star" style="color: #f59e0b;"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-score"><strong><?= $ratings['avg'] ?></strong> / 5.0</span>
                        <span class="rating-count">(<?= $ratings['total'] ?> customer review<?= $ratings['total'] === 1 ? '' : 's' ?>)</span>
                    </div>

                    <div class="event-highlights-grid">
                        <div class="highlight-item">
                            <i class="fas fa-calendar-alt"></i>
                            <div>
                                <small>Date</small>
                                <strong><?= date('l, d M Y', strtotime($event['event_date'])) ?></strong>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <i class="fas fa-clock"></i>
                            <div>
                                <small>Time</small>
                                <strong><?= !empty($event['event_time']) ? date('h:i A', strtotime($event['event_time'])) : 'TBA' ?></strong>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <small>Venue &amp; City</small>
                                <strong><?= e($event['venue']) ?><?= !empty($event['location']) ? ', ' . e($event['location']) : '' ?></strong>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <i class="fas fa-chair"></i>
                            <div>
                                <small>Guest Capacity</small>
                                <strong><?= !empty($event['venue_capacity']) ? number_format((int)$event['venue_capacity']) . ' guests maximum' : 'Capacity not specified' ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="event-description-box">
                        <h2>About This Event</h2>
                        <div class="description-content">
                            <?= nl2br(e($event['description'])) ?>
                        </div>
                    </div>

                    <?php if (!empty($event['venue'])): ?>
                        <div class="venue-directions-card">
                            <i class="fas fa-location-dot"></i>
                            <div>
                                <h3>Location: <?= e($event['venue']) ?></h3>
                                <p><?= e($event['location']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                </div>

                <!-- Food Menu Preview Section -->
                <div class="event-food-preview-section">
                    <div class="section-title-compact">
                        <h2>🍽 Event Food Menu Preview</h2>
                        <p>Available catering options that can be customized with your event booking.</p>
                    </div>

                    <div class="food-menu-grid">
                        <?php 
                        if ($foodItems && $foodItems->num_rows > 0):
                            while ($food = $foodItems->fetch_assoc()):
                                $foodImg = 'assets/images/hero.png';
                                if (!empty($food['image']) && is_file('uploads/food-images/' . $food['image'])) {
                                    $foodImg = 'uploads/food-images/' . $food['image'];
                                }
                        ?>
                            <div class="food-card">
                                <div class="food-image">
                                    <img src="<?= e($foodImg) ?>" alt="<?= e($food['item_name']) ?>">
                                </div>
                                <div class="food-content">
                                    <span class="food-category"><?= e($food['category']) ?></span>
                                    <h3><?= e($food['item_name']) ?></h3>
                                    <?php if (!empty($food['description'])): ?>
                                        <p><?= e($food['description']) ?></p>
                                    <?php endif; ?>
                                    <div class="food-footer">
                                        <span class="food-price">Rs. <?= number_format((float)$food['price'], 2) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <div class="no-food-menu" style="grid-column: 1 / -1; padding: 25px; background: #f8fafc; border-radius: 12px; text-align: center;">
                                <p style="margin: 0; color: #64748b;">No food catering attached to this event yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Event-specific services -->
                <div class="event-services-section">
                    <div class="section-title-compact">
                        <h2>Event Services &amp; Options</h2>
                        <p>Only decoration, music and photography options assigned to this specific event are shown below.</p>
                    </div>

                    <?php foreach (['Decoration'=>'Decoration','Music & Sound'=>'Music & Sound','Photography'=>'Photography'] as $type => $label): ?>
                        <?php if (!empty($servicesByType[$type])): ?>
                            <div class="event-service-group">
                                <h3><?= e($label) ?></h3>
                                <div class="event-service-grid">
                                    <?php foreach ($servicesByType[$type] as $service): ?>
                                        <article class="event-service-card">
                                            <i class="<?= e($service['icon'] ?: 'fas fa-star') ?>"></i>
                                            <div class="event-service-content">
                                                <h4><?= e($service['service_name']) ?></h4>
                                                <?php if (!empty($service['description'])): ?><p><?= e($service['description']) ?></p><?php endif; ?>
                                                <strong>Rs. <?= number_format((float)$service['price'], 2) ?></strong>
                                                <small><?= e($service['pricing_unit']) ?></small>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if (empty($servicesByType['Decoration']) && empty($servicesByType['Music & Sound']) && empty($servicesByType['Photography'])): ?>
                        <div class="no-event-services">No additional services have been assigned to this event yet.</div>
                    <?php endif; ?>
                </div>

                <!-- Reviews & Feedback Section -->
                <div class="event-reviews-section">
                    <div class="section-title-compact">
                        <h2>Customer Reviews &amp; Feedback</h2>
                        <p>Real ratings and reviews from attendees of EventSphere experiences.</p>
                    </div>

                    <?php if ($hasBooked): ?>
                        <div class="review-form-card">
                            <h3><?= $userFeedback ? 'Update Your Review' : 'Leave a Review' ?></h3>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="submit_review">
                                
                                <div class="form-group">
                                    <label>Your Rating</label>
                                    <select name="rating" required style="max-width: 200px;">
                                        <option value="5" <?= ($userFeedback['rating'] ?? 5) == 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ (5 - Excellent)</option>
                                        <option value="4" <?= ($userFeedback['rating'] ?? 5) == 4 ? 'selected' : '' ?>>⭐⭐⭐⭐ (4 - Good)</option>
                                        <option value="3" <?= ($userFeedback['rating'] ?? 5) == 3 ? 'selected' : '' ?>>⭐⭐⭐ (3 - Average)</option>
                                        <option value="2" <?= ($userFeedback['rating'] ?? 5) == 2 ? 'selected' : '' ?>>⭐⭐ (2 - Poor)</option>
                                        <option value="1" <?= ($userFeedback['rating'] ?? 5) == 1 ? 'selected' : '' ?>>⭐ (1 - Terrible)</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Your Comment</label>
                                    <textarea name="comment" rows="3" placeholder="Share your experience with this event..." required><?= e($userFeedback['comment'] ?? '') ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary">Submit Review</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <div class="reviews-list">
                        <?php 
                        if ($reviews && $reviews->num_rows > 0):
                            while ($rev = $reviews->fetch_assoc()):
                                $avatar = 'assets/images/logo1.png';
                                if (!empty($rev['profile_image']) && is_file('uploads/profile-images/' . $rev['profile_image'])) {
                                    $avatar = 'uploads/profile-images/' . $rev['profile_image'];
                                }
                        ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <img src="<?= e($avatar) ?>" alt="<?= e($rev['firstname']) ?>" class="reviewer-avatar">
                                    <div>
                                        <strong><?= e($rev['firstname'] . ' ' . $rev['lastname']) ?></strong>
                                        <div class="stars">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="<?= $s <= (int)$rev['rating'] ? 'fas' : 'far' ?> fa-star" style="color: #f59e0b; font-size: 13px;"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <span class="review-date"><?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                                </div>
                                <p class="review-text"><?= nl2br(e($rev['comment'])) ?></p>
                            </div>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <div class="empty-reviews" style="padding: 20px; background: #f8fafc; border-radius: 10px; color: #64748b; text-align: center;">
                                No reviews yet. <?= $hasBooked ? 'Be the first to share your experience!' : 'Book this event to share your review!' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Booking Sticky Card -->
            <?php
            $eventBookingPrice = (float)($event['price'] ?? 0);
            if ($eventBookingPrice <= 0) $eventBookingPrice = (float)($event['venue_price'] ?? 0);
            $venueCapacity = (int)($event['venue_capacity'] ?? 0);
            $venueIdForBooking = (int)($event['venue_id'] ?? 0);
            ?>
            <aside class="event-booking-sidebar">
                <div class="booking-sticky-card">
                    <div class="booking-pricing-header">
                        <span class="booking-kicker">Venue Booking Price</span>
                        <div class="booking-price-display">
                            Rs. <?= number_format($eventBookingPrice, 2) ?>
                            <small>/ event</small>
                        </div>
                    </div>

                    <div class="widget-status-text" style="margin:16px 0;color:#64748b;">
                        <i class="fas fa-users"></i>
                        <?= $venueCapacity > 0 ? number_format($venueCapacity) . ' guests maximum capacity' : 'Venue capacity not specified' ?>
                    </div>

                    <div class="booking-sidebar-actions">
                        <?php if ($event['status'] === 'Active' && $venueIdForBooking > 0): ?>
                            <a href="booking.php?venue_id=<?= $venueIdForBooking ?>" class="btn btn-primary btn-block btn-lg" style="display:block;text-align:center;">
                                <i class="fas fa-calendar-check"></i> Customize &amp; Book Venue
                            </a>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-block btn-lg" disabled style="width:100%;">
                                Booking Currently Unavailable
                            </button>
                        <?php endif; ?>
                    </div>

                    <ul class="booking-perks-list">
                        <li><i class="fas fa-check-circle"></i> Venue booking request</li>
                        <li><i class="fas fa-utensils"></i> Customizable food menu</li>
                        <li><i class="fas fa-wand-magic-sparkles"></i> Decoration, music &amp; photography</li>
                        <li><i class="fas fa-credit-card"></i> eSewa or Cash / Pay at Venue payment</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php 
$foodStmt->close();
$serviceStmt->close();
$reviewStmt->close();
include __DIR__ . '/includes/footer.php'; 
?>

