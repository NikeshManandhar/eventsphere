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

// Admin cannot book
if (isAdmin()) {
    header("Location: ../dashboard/admin/index.php");
    exit();
}

// Check event id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: events.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$event_id = (int)$_GET['id'];

// Get event
$stmt = $conn->prepare("
SELECT *
FROM events
WHERE id=?
LIMIT 1
");

$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Event not found.");
}

$event = $result->fetch_assoc();
$stmt->close();

// Check duplicate booking
$stmt = $conn->prepare("
SELECT id
FROM bookings
WHERE user_id=? AND event_id=?
LIMIT 1
");

$stmt->bind_param("ii", $user_id, $event_id);
$stmt->execute();
$check = $stmt->get_result();

if ($check->num_rows > 0) {

    $booking = $check->fetch_assoc();
    $booking_id = $booking['id'];

} else {

    $quantity = 1;
    $total = $event['price'];

    $reference = "BK" . date("YmdHis") . rand(100,999);

    $stmt = $conn->prepare("
    INSERT INTO bookings
    (
        booking_reference,
        user_id,
        event_id,
        quantity,
        total_amount,
        payment_method,
        payment_status,
        booking_status
    )
    VALUES
    (?,?,?,?,?,?,?,?)
    ");

    $payment_method = "";
    $payment_status = "Pending";
    $booking_status = "Pending";

    $stmt->bind_param(
        "siiidsss",
        $reference,
        $user_id,
        $event_id,
        $quantity,
        $total,
        $payment_method,
        $payment_status,
        $booking_status
    );

    if (!$stmt->execute()) {
        die($stmt->error);
    }

    $booking_id = $conn->insert_id;
}

include '../includes/header.php';
?>

<div class="container" style="max-width:700px;margin:40px auto;">

<div class="card" style="padding:30px;border:1px solid #ddd;border-radius:10px;">

<h2>Booking Successful</h2>

<hr>

<p><strong>Event:</strong> <?= htmlspecialchars($event['title']) ?></p>

<p><strong>Date:</strong> <?= date("d M Y", strtotime($event['event_date'])) ?></p>

<p><strong>Time:</strong> <?= htmlspecialchars($event['event_time']) ?></p>

<p><strong>Venue:</strong> <?= htmlspecialchars($event['venue']) ?></p>

<p><strong>Price:</strong> Rs. <?= number_format($event['price'],2) ?></p>

<br>

<a href="payment.php?id=<?= $booking_id ?>" class="btn btn-primary">
Proceed to Payment
</a>

<a href="events.php" class="btn btn-secondary">
Back
</a>

</div>

</div>

<?php include '../includes/footer.php'; ?>