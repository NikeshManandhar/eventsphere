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

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard/user/my-bookings.php");
    exit();
}

$userId = $_SESSION['user_id'];

$bookingId = (int)$_POST['booking_id'];
$paymentMethod = trim($_POST['payment_method']);

$allowedMethods = ['Cash', 'eSewa', 'Khalti'];

if (!in_array($paymentMethod, $allowedMethods)) {
    die("Invalid payment method.");
}

if ($paymentMethod === 'Khalti') {
    $error = urlencode('Please use the Khalti payment button on the payment page.');
    header("Location: payment.php?id={$bookingId}&message={$error}");
    exit();
}

// Check booking
$stmt = $conn->prepare("
SELECT id, payment_status
FROM bookings
WHERE id=? AND user_id=?
");

$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Booking not found.");
}

$booking = $result->fetch_assoc();

if ($booking['payment_status'] == 'Paid') {
    header("Location: ../dashboard/user/my-bookings.php?msg=already_paid");
    exit();
}

// Generate transaction id
$transactionId = "TXN" . time() . rand(100,999);

// Update booking
$update = $conn->prepare("
UPDATE bookings
SET
payment_method=?,
payment_status='Paid',
transaction_id=?,
booking_status='Confirmed'
WHERE id=?
");

$update->bind_param(
    "ssi",
    $paymentMethod,
    $transactionId,
    $bookingId
);

if($update->execute()){

    header("Location: ../dashboard/user/my-bookings.php?msg=payment_success");

}else{

    header("Location: payment.php?id=".$bookingId."&msg=payment_failed");

}

exit();