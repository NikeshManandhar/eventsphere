<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$stmt = $conn->prepare("
    SELECT 
        b.*,
        e.title,
        e.venue,
        e.location,
        e.event_date,
        e.event_time,
        e.price AS booking_price,
        u.firstname,
        u.lastname,
        u.email,
        u.phone
    FROM bookings b
    INNER JOIN events e ON e.id = b.event_id
    INNER JOIN users u ON u.id = b.user_id
    WHERE b.id = ? AND b.user_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('<div style="text-align:center; padding:50px;"><h2>Booking Not Found</h2><p>Unable to locate your booking receipt.</p><a href="events.php">Browse Events</a></div>');
}

$booking = $result->fetch_assoc();
$stmt->close();

// Fetch booked food items
$foodItems = [];
$foodStmt = $conn->prepare("
    SELECT bf.*, f.item_name, f.category
    FROM booking_food_items bf
    INNER JOIN food_items f ON f.id = bf.food_item_id
    WHERE bf.booking_id = ?
");
$foodStmt->bind_param("i", $bookingId);
$foodStmt->execute();
$foodRes = $foodStmt->get_result();
while ($fRow = $foodRes->fetch_assoc()) {
    $foodItems[] = $fRow;
}
$foodStmt->close();

// Fetch booked event services
$serviceItems = [];
$serviceStmt = $conn->prepare("SELECT bes.*, es.service_type, es.service_name FROM booking_event_services bes INNER JOIN event_services es ON es.id=bes.event_service_id WHERE bes.booking_id=? ORDER BY es.service_type, es.service_name");
$serviceStmt->bind_param("i", $bookingId);
$serviceStmt->execute();
$serviceRes = $serviceStmt->get_result();
while ($sRow = $serviceRes->fetch_assoc()) $serviceItems[] = $sRow;
$serviceStmt->close();

$method = strtolower(trim((string)($booking['payment_method'] ?? '')));
$isCash = in_array($method, ['cash', 'cash / pay at venue'], true);
$isConfirmed = ($booking['booking_status'] === 'Confirmed' && $booking['payment_status'] === 'Paid');

include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width: 750px;">
        <!-- Success Banner -->
        <div class="payment-feedback-banner <?= $isCash ? 'cash-banner' : 'paid-banner' ?>" style="text-align:center; margin-bottom: 25px;">
            <?php if ($isConfirmed): ?>
                <div class="feedback-icon" style="font-size: 48px; color: #10b981;"><i class="fas fa-check-circle"></i></div>
                <h1 style="margin: 10px 0 5px;">Booking Confirmed!</h1>
                <p style="color: #64748b; margin: 0;">Your payment has been verified and your booking is confirmed. You can print this confirmation for your records.</p>
            <?php elseif ($isCash): ?>
                <div class="feedback-icon" style="font-size: 48px; color: #f59e0b;"><i class="fas fa-hand-holding-usd"></i></div>
                <h1 style="margin: 10px 0 5px;">Cash Payment Pending</h1>
                <p style="color: #64748b; margin: 0;">Your cash payment choice has been recorded. Please pay at the venue. The booking remains pending until an administrator verifies the cash payment. Refresh this page after admin verification to see your confirmation.</p>
            <?php else: ?>
                <div class="feedback-icon" style="font-size: 48px; color: #f59e0b;"><i class="fas fa-clock"></i></div>
                <h1 style="margin: 10px 0 5px;">Booking Awaiting Confirmation</h1>
                <p style="color: #64748b; margin: 0;">Your booking is not yet confirmed. Check your booking status for the latest update.</p>
            <?php endif; ?>
        </div>

        <!-- Event Booking Confirmation Card -->
        <div class="booking-confirmation-card" id="printableBooking">
            <div class="booking-header-band">
                <div class="booking-brand">
                    <i class="fas fa-calendar-check"></i> <?= SITE_NAME ?> Event Pass
                </div>
                <div class="booking-status-pill">
                    <?= get_status_badge($booking['booking_status']) ?>
                </div>
            </div>

            <div class="booking-body">
                <div class="booking-main-info">
                    <span class="booking-label">Event Name</span>
                    <h2 class="booking-event-title"><?= e($booking['title']) ?></h2>

                    <div class="booking-grid-details">
                        <div>
                            <span class="booking-label">Date &amp; Time</span>
                            <strong><?= date('D, d M Y', strtotime($booking['event_date'])) ?> <?= !empty($booking['event_time']) ? '· ' . date('h:i A', strtotime($booking['event_time'])) : '' ?></strong>
                        </div>
                        <div>
                            <span class="booking-label">Venue</span>
                            <strong><?= e($booking['venue']) ?><?= !empty($booking['location']) ? ', ' . e($booking['location']) : '' ?></strong>
                        </div>
                        <div>
                            <span class="booking-label">Attendee Name</span>
                            <strong><?= e($booking['firstname'] . ' ' . $booking['lastname']) ?></strong>
                        </div>
                        <div>
                            <span class="booking-label">Guests / Quantity</span>
                            <strong><?= (int)$booking['quantity'] ?> Person(s)</strong>
                        </div>
                    </div>

                    <!-- Food items summary if any -->
                    <?php if (!empty($foodItems)): ?>
                        <div class="booking-food-summary">
                            <span class="booking-label">Catering / Food Add-ons:</span>
                            <ul>
                                <?php foreach ($foodItems as $fi): ?>
                                    <li><?= e($fi['item_name']) ?> (Rs. <?= number_format((float)$fi['unit_price'], 2) ?>)</li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="booking-total-band">
                        <span>Total Amount:</span>
                        <strong>Rs. <?= number_format((float)$booking['total_amount'], 2) ?></strong>
                    </div>
                </div>

                <!-- QR Code Box -->
                <div class="booking-reference-section">
                    <div id="bookingReference" class="qr-canvas-holder"></div>
                    <span class="booking-ref-text"><?= e($booking['booking_reference']) ?></span>
                    <small><?= $isConfirmed ? 'Confirmed booking pass' : 'Booking reference — not valid for entry until confirmed' ?></small>
                </div>
            </div>

            <div class="booking-footer-strip">
                <span>Ref: <strong><?= e($booking['booking_reference']) ?></strong></span>
                <span>Payment: <strong><?= ucfirst(e($booking['payment_method'] ?? 'cash')) ?></strong></span>
                <span>Issued: <strong><?= date('d M Y, H:i', strtotime($booking['booking_date'])) ?></strong></span>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="booking-action-buttons" style="margin-top: 25px; display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <button type="button" class="btn btn-primary" onclick="window.print();">
                <i class="fas fa-print"></i> Print / Save Booking Confirmation
            </button>
            <a href="my-bookings.php" class="btn btn-outline">
                <i class="fas fa-bookmark"></i> My Bookings
            </a>
            <a href="events.php" class="btn btn-outline">
                <i class="fas fa-calendar"></i> Browse More Events
            </a>
        </div>
    </div>
</section>

<!-- QR Code Script -->
<script src="assets/js/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const qrHolder = document.getElementById('bookingReference');
    if (qrHolder && typeof QRCode !== 'undefined') {
        const qrData = JSON.stringify({
            ref: "<?= e($booking['booking_reference']) ?>",
            event: "<?= e($booking['title']) ?>",
            qty: <?= (int)$booking['quantity'] ?>,
            status: "<?= e($booking['payment_status']) ?>"
        });
}
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>