<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

// Require login
if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

// Prevent admin booking
if (isAdmin()) {
    header("Location: ../admin/index.php");
    exit();
}

// Check event id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../../pages/events.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$event_id = (int)$_GET['id'];

// Check event exists
$stmt = $conn->prepare("
SELECT id, title, price
FROM events
WHERE id=?
");

$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    die("Event not found.");
}

// Check duplicate booking
$stmt = $conn->prepare("
SELECT id
FROM bookings
WHERE user_id=? AND event_id=?
");

$stmt->bind_param("ii", $user_id, $event_id);
$stmt->execute();

if ($stmt->get_result()->num_rows > 0) {

    echo "<script>
    alert('You have already booked this event.');
    window.location='../../pages/events.php';
    </script>";

    exit();
}

$stmt->close();
// Create booking
$quantity = 1;
$total_amount = $event['price'];

$booking_reference = "BK" . time() . rand(100,999);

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

$payment_method = NULL;
$payment_status = "Pending";
$booking_status = "Pending";

$stmt->bind_param(
    "siiidsss",
    $booking_reference,
    $user_id,
    $event_id,
    $quantity,
    $total_amount,
    $payment_method,
    $payment_status,
    $booking_status
);

if (!$stmt->execute()) {
    die("Booking Error: " . $stmt->error);
}

$booking_id = $conn->insert_id;

$stmt->close();

header("Location: ../../pages/payment.php?id=" . $booking_id);
exit();