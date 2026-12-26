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

$isCash = strtolower(trim((string)($booking['payment_method'] ?? ''))) === 'cash / pay at venue';
$isPaid = (($booking['payment_status'] ?? '') === 'Paid' && ($booking['booking_status'] ?? '') === 'Confirmed');

include __DIR__ . '/includes/header.php';
?>
<style>
/* EventSphere invoice presentation only. All booking and price calculations remain in PHP unchanged. */
.invoice-page { max-width: 820px; margin: 0 auto; }
.invoice-card { background:#fff; color:#172033; border:1px solid #e5eaf1; border-radius:18px; overflow:hidden; box-shadow:0 16px 45px rgba(15,23,42,.09); }
.invoice-top { display:flex; justify-content:space-between; align-items:center; gap:20px; padding:28px 32px; background:linear-gradient(135deg,#10233f,#1e426b); color:#fff; }
.invoice-brand { font-size:24px; font-weight:800; letter-spacing:.2px; }
.invoice-brand small { display:block; margin-top:5px; font-size:10px; font-weight:500; letter-spacing:2px; opacity:.75; }
.invoice-heading { text-align:right; }
.invoice-heading strong { display:block; font-size:24px; letter-spacing:1.5px; }
.invoice-heading span { font-size:11px; opacity:.75; }
.invoice-content { padding:28px 32px; }
.invoice-meta { display:grid; grid-template-columns:1.2fr 1fr; gap:24px; padding-bottom:22px; border-bottom:1px solid #e8edf3; }
.invoice-kicker { display:block; color:#718096; font-size:10px; font-weight:800; letter-spacing:1.2px; text-transform:uppercase; margin-bottom:8px; }
.invoice-customer-name { font-size:18px; font-weight:750; margin-bottom:5px; }
.invoice-muted { color:#64748b; font-size:12px; line-height:1.7; overflow-wrap:anywhere; }
.invoice-ref { font-size:13px; font-weight:750; color:#172033; }
.invoice-status { display:inline-flex; margin-top:8px; padding:5px 11px; border-radius:30px; background:#fff7e6; color:#9a6700; font-size:11px; font-weight:800; }
.invoice-status.is-paid { background:#e8f8ef; color:#137547; }
.invoice-section-title { margin:23px 0 12px; color:#172033; font-size:13px; font-weight:800; letter-spacing:.5px; }
.invoice-event-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
.invoice-detail { padding:12px 14px; border:1px solid #e8edf3; border-radius:10px; background:#f8fafc; min-width:0; }
.invoice-detail span { display:block; color:#718096; font-size:10px; text-transform:uppercase; letter-spacing:.7px; margin-bottom:5px; }
.invoice-detail strong { display:block; color:#1e293b; font-size:12px; overflow-wrap:anywhere; }
.invoice-table-wrap { overflow-x:auto; }
.invoice-table { width:100%; border-collapse:collapse; margin-top:8px; font-size:12px; }
.invoice-table thead th { padding:11px 10px; background:#f0f4f8; color:#526174; font-size:10px; letter-spacing:.6px; text-align:left; text-transform:uppercase; }
.invoice-table td { padding:12px 10px; border-bottom:1px solid #edf1f5; color:#263449; }
.invoice-table th:last-child,.invoice-table td:last-child,.invoice-number { text-align:right; }
.invoice-number { white-space:nowrap; }
.invoice-empty { padding:14px 10px; color:#718096!important; text-align:center; }
.invoice-total-wrap { display:flex; justify-content:flex-end; margin-top:20px; }
.invoice-total { width:min(100%,340px); padding:17px 19px; border-radius:12px; background:#f1f6fb; }
.invoice-total-line { display:flex; align-items:center; justify-content:space-between; gap:15px; color:#526174; font-size:12px; }
.invoice-grand-total { margin-top:11px; padding-top:12px; border-top:1px solid #dbe4ee; color:#10233f; font-size:13px; font-weight:800; }
.invoice-grand-total strong { color:#126b50; font-size:23px; white-space:nowrap; }
.invoice-payment { display:flex; flex-wrap:wrap; gap:12px 28px; margin-top:22px; padding:14px 16px; border:1px solid #e8edf3; border-radius:10px; font-size:11px; }
.invoice-payment span { color:#718096; }
.invoice-payment strong { color:#263449; }
.invoice-qr-area { display:flex; align-items:center; gap:12px; margin-top:18px; }
.invoice-qr-area .qr-canvas-holder { width:76px; height:76px; padding:5px; border:1px solid #e5eaf1; border-radius:8px; }
.invoice-qr-area .qr-canvas-holder canvas,.invoice-qr-area .qr-canvas-holder img { max-width:100%; max-height:100%; }
.invoice-footer { display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px 18px; padding:15px 32px; background:#f8fafc; border-top:1px solid #e8edf3; color:#64748b; font-size:10px; }
.invoice-thanks { text-align:center; margin-top:22px; color:#526174; font-size:12px; }
.invoice-thanks strong { display:block; color:#172033; font-size:13px; margin-bottom:4px; }
@media(max-width:600px) { .invoice-top,.invoice-content { padding:20px; } .invoice-meta { grid-template-columns:1fr; gap:15px; } .invoice-event-grid { grid-template-columns:1fr 1fr; } .invoice-brand { font-size:19px; } .invoice-heading strong { font-size:19px; } .invoice-footer { padding:14px 20px; } }
@media print {
 @page { size:A4 portrait; margin:10mm; }
 html,body { background:#fff!important; color:#172033!important; font-size:10pt!important; }
 header,footer,nav,.site-header,.site-footer,.payment-feedback-banner,.booking-action-buttons,.btn,button,.no-print { display:none!important; }
 .section { padding:0!important; margin:0!important; }
 .container,.invoice-page { max-width:100%!important; width:100%!important; padding:0!important; margin:0!important; }
 .invoice-card { box-shadow:none!important; border:1px solid #d9e0e8!important; border-radius:0!important; }
 .invoice-top { print-color-adjust:exact; -webkit-print-color-adjust:exact; }
 .invoice-detail,.invoice-total,.invoice-footer,.invoice-table thead th { print-color-adjust:exact; -webkit-print-color-adjust:exact; }
 .invoice-content { padding:18px 22px!important; }
 .invoice-table tr,.invoice-detail,.invoice-total,.invoice-payment { break-inside:avoid; page-break-inside:avoid; }
}
</style>

<section class="section">
    <div class="container invoice-page">
        <div class="payment-feedback-banner <?= $isCash ? 'cash-banner' : 'paid-banner' ?>" style="text-align:center; margin-bottom:22px;">
            <?php if (!$isPaid): ?>
                <div class="feedback-icon" style="font-size:42px; color:#f59e0b;"><i class="fas fa-hand-holding-usd"></i></div>
                <h1 style="margin:8px 0 5px;"><?= $isCash ? 'Payment Pending' : 'Booking Awaiting Confirmation' ?></h1>
                <p style="color:#64748b; margin:0;"><?= $isCash ? 'Your cash payment request has been recorded. Please pay at the venue. Your booking will be confirmed after an administrator verifies the cash payment.' : 'Your booking is not yet marked as paid and confirmed. Please wait for payment verification before treating this as a confirmed booking.' ?></p>
            <?php else: ?>
                <div class="feedback-icon" style="font-size:42px; color:#10b981;"><i class="fas fa-check-circle"></i></div>
                <h1 style="margin:8px 0 5px;">Payment Successful!</h1>
                <p style="color:#64748b; margin:0;">Thank you! Your transaction is verified and your booking is confirmed.</p>
            <?php endif; ?>
        </div>

        <div class="invoice-card" id="printableBooking">
            <div class="invoice-top">
                <div class="invoice-brand"><i class="fas fa-calendar-check"></i> <?= e(SITE_NAME) ?><small>EVENT MANAGEMENT &amp; BOOKING</small></div>
                <div class="invoice-heading"><strong>INVOICE</strong><span>BOOKING BILL</span></div>
            </div>

            <div class="invoice-content">
                <div class="invoice-meta">
                    <div>
                        <span class="invoice-kicker">Bill to</span>
                        <div class="invoice-customer-name"><?= e($booking['firstname'] . ' ' . $booking['lastname']) ?></div>
                        <div class="invoice-muted"><?= e($booking['email'] ?? '') ?></div>
                        <?php if (!empty($booking['phone'])): ?><div class="invoice-muted"><?= e($booking['phone']) ?></div><?php endif; ?>
                    </div>
                    <div>
                        <span class="invoice-kicker">Invoice details</span>
                        <div class="invoice-ref"># <?= e($booking['booking_reference']) ?></div>
                        <div class="invoice-muted">Issued: <?= !empty($booking['booking_date']) ? date('d M Y, h:i A', strtotime($booking['booking_date'])) : date('d M Y') ?></div>
                        <span class="invoice-status <?= $isPaid ? 'is-paid' : '' ?>"><?= e($booking['payment_status'] ?? 'Pending') ?> · <?= e($booking['booking_status'] ?? 'Pending') ?></span>
                    </div>
                </div>

                <div class="invoice-section-title">EVENT DETAILS</div>
                <div class="invoice-event-grid">
                    <div class="invoice-detail"><span>Event</span><strong><?= e($booking['title'] ?: ($booking['event_name'] ?? 'Event')) ?></strong></div>
                    <div class="invoice-detail"><span>Venue</span><strong><?= e($booking['venue']) ?><?= !empty($booking['location']) ? ', ' . e($booking['location']) : '' ?></strong></div>
                    <div class="invoice-detail"><span>Event date &amp; time</span><strong><?= !empty($booking['event_date']) ? date('D, d M Y', strtotime($booking['event_date'])) : '—' ?> <?= !empty($booking['event_time']) ? '· ' . date('h:i A', strtotime($booking['event_time'])) : '' ?></strong></div>
                    <div class="invoice-detail"><span>Guests</span><strong><?= (int)($booking['guest_count'] ?? $booking['quantity']) ?> Person(s)</strong></div>
                </div>

                <div class="invoice-section-title">SELECTED FOOD &amp; SERVICE ADD-ONS</div>
                <div class="invoice-table-wrap">
                    <table class="invoice-table">
                        <thead><tr><th>Description</th><th class="invoice-number">Qty</th><th class="invoice-number">Unit price</th><th class="invoice-number">Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($foodItems as $fi): ?>
                                <?php $foodQty = max(1, (int)$fi['quantity']); $foodUnit = (float)$fi['unit_price']; $foodLineTotal = $foodUnit * $foodQty; ?>
                                <tr><td><?= e($fi['item_name']) ?><?php if (!empty($fi['category'])): ?><div class="invoice-muted"><?= e($fi['category']) ?></div><?php endif; ?></td><td class="invoice-number"><?= $foodQty ?></td><td class="invoice-number">Rs. <?= number_format($foodUnit, 2) ?></td><td class="invoice-number">Rs. <?= number_format($foodLineTotal, 2) ?></td></tr>
                            <?php endforeach; ?>
                            <?php foreach ($serviceItems as $si): ?>
                                <tr><td><?= e($si['service_name']) ?><div class="invoice-muted"><?= e($si['service_type']) ?></div></td><td class="invoice-number">1</td><td class="invoice-number">Rs. <?= number_format((float)$si['unit_price'], 2) ?></td><td class="invoice-number">Rs. <?= number_format((float)$si['unit_price'], 2) ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($foodItems) && empty($serviceItems)): ?>
                                <tr><td colspan="4" class="invoice-empty">No additional items selected</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="invoice-total-wrap">
                    <div class="invoice-total">
                        <div class="invoice-total-line invoice-grand-total"><span>TOTAL BOOKING AMOUNT</span><strong>Rs. <?= number_format((float)$booking['total_amount'], 2) ?></strong></div>
                    </div>
                </div>

                <div class="invoice-payment">
                    <div><span>Payment method&nbsp;&nbsp;</span><strong><?= e($booking['payment_method'] ?? 'Not selected') ?></strong></div>
                    <div><span>Payment status&nbsp;&nbsp;</span><strong><?= e($booking['payment_status'] ?? 'Pending') ?></strong></div>
                </div>

                <div class="invoice-qr-area">
                    <div id="bookingReference" class="qr-canvas-holder"></div>
                    <div><span class="invoice-kicker">Booking reference</span><strong class="invoice-ref"><?= e($booking['booking_reference']) ?></strong><div class="invoice-muted">Keep this reference for booking enquiries.</div></div>
                </div>
                <div class="invoice-thanks"><strong>Thank you for choosing <?= e(SITE_NAME) ?>!</strong>We look forward to making your event special.</div>
            </div>
            <div class="invoice-footer"><span><?= e(SITE_NAME) ?> · Event Management &amp; Booking</span><span>Booking reference: <?= e($booking['booking_reference']) ?></span><span>Generated <?= date('d M Y') ?></span></div>
        </div>

        <div class="booking-action-buttons" style="margin-top:22px; display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary" onclick="window.print();"><i class="fas fa-print"></i> Print / Save Booking Bill</button>
            <a href="my-bookings.php" class="btn btn-outline"><i class="fas fa-bookmark"></i> My Bookings</a>
            <a href="events.php" class="btn btn-outline"><i class="fas fa-calendar"></i> Browse More Events</a>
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