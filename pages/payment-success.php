<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['booking_id']) || !is_numeric($_GET['booking_id'])) {
    die('Invalid booking.');
}

$bookingId = (int)$_GET['booking_id'];
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT b.id, b.transaction_id, e.title, e.event_date, e.event_time, e.venue, b.total_amount
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    WHERE b.id = ? AND b.user_id = ? AND b.payment_status = 'Paid'"
);

$stmt->bind_param('ii', $bookingId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Booking not found or payment not completed.');
}

$booking = $result->fetch_assoc();

include '../includes/header.php';
?>

<section class="section">

<div class="container" style="max-width:700px;margin:50px auto;">

<div class="form-card" style="text-align:center;padding:30px;">

<div style="font-size:70px;color:#28a745;">
✅
</div>

<h1>Payment Successful</h1>

<p style="margin:20px 0;">
Your booking for <strong><?= htmlspecialchars($booking['title']) ?></strong> has been confirmed.
</p>

<p>
<strong>Date:</strong> <?= date('d M Y', strtotime($booking['event_date'])) ?><br>
<strong>Time:</strong> <?= htmlspecialchars($booking['event_time']) ?><br>
<strong>Venue:</strong> <?= htmlspecialchars($booking['venue']) ?><br>
<strong>Total Paid:</strong> Rs. <?= number_format($booking['total_amount'], 2) ?><br>
<strong>Transaction ID:</strong> <?= htmlspecialchars($booking['transaction_id']) ?>
</p>

<a href="../dashboard/user/my-bookings.php" class="btn btn-primary" style="margin-top:25px;">
View My Bookings
</a>

</div>

</div>

</section>

<?php include '../includes/footer.php'; ?>