<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Require login
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid booking.");
}

$bookingId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

// Get booking details
$stmt = $conn->prepare("
SELECT
    b.id,
    b.quantity,
    b.total_amount,
    b.payment_status,
    e.title,
    e.event_date,
    e.event_time,
    e.venue
FROM bookings b
JOIN events e ON b.event_id = e.id
WHERE b.id = ? AND b.user_id = ?
LIMIT 1
");

$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Booking not found.");
}

$booking = $result->fetch_assoc();

include '../includes/header.php';
?>

<style>
    
.payment-container{
    max-width:700px;
    margin:40px auto;
    background:#fff;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
    padding:30px;
}

.payment-container h2{
    text-align:center;
    margin-bottom:25px;
}

.payment-info p{
    margin:10px 0;
}

.payment-method{
    border:1px solid #ddd;
    border-radius:8px;
    padding:15px;
    margin-top:15px;
}

.payment-method label{
    display:block;
    margin:10px 0;
    cursor:pointer;
}

.pay-btn{
    width:100%;
    padding:12px;
    margin-top:25px;
    background:#007bff;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:16px;
}

.pay-btn:hover{
    background:#0056b3;
}
</style>

<div class="payment-container">

<h2>Payment</h2>

<div class="payment-info">

<p><strong>Event:</strong> <?= htmlspecialchars($booking['title']) ?></p>

<p><strong>Date:</strong>
<?= date("d M Y", strtotime($booking['event_date'])) ?>
</p>

<p><strong>Time:</strong>
<?= htmlspecialchars($booking['event_time']) ?>
</p>

<p><strong>Venue:</strong>
<?= htmlspecialchars($booking['venue']) ?>
</p>

<p><strong>Tickets:</strong>
<?= $booking['quantity'] ?>
</p>

<p><strong>Total Amount:</strong>
Rs. <?= number_format($booking['total_amount'],2) ?>
</p>

</div>

<?php if($booking['payment_status']=="Paid"){ ?>

<div style="color:green;font-weight:bold;font-size:18px;text-align:center;">
This booking has already been paid.
</div>

<p style="text-align:center;margin-top:20px;">
<a href="../dashboard/user/my-bookings.php" class="btn btn-primary">
Back to My Bookings
</a>
</p>

<?php } else { ?>

<form action="process-payment.php" method="POST">

<input type="hidden"
name="booking_id"
value="<?= $booking['id'] ?>">

<div class="payment-method">

<h3>Select Payment Method</h3>

<label>
<input type="radio"
name="payment_method"
value="Cash"
checked>

💵 Cash
</label>

<label>
<input type="radio"
name="payment_method"
value="eSewa">

🟢 eSewa (Demo)
</label>

<label>
<input type="radio"
name="payment_method"
value="Khalti">

🟣 Khalti (Demo)
</label>

</div>

<button type="submit" class="pay-btn">
Confirm Payment
</button>

</form>

<?php } ?>

</div>

<?php include '../includes/footer.php'; ?>