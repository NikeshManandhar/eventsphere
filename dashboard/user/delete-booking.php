<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

// User must be logged in
if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Validate booking ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my-bookings.php?msg=error");
    exit();
}

$bookingId = (int) $_GET['id'];

// Check booking belongs to user and is pending
$sql = "SELECT booking_status, payment_status
        FROM bookings
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: my-bookings.php?msg=error");
    exit();
}

$booking = $result->fetch_assoc();

if (
    strtolower($booking['booking_status']) != 'pending' ||
    strtolower($booking['payment_status']) != 'pending'
) {
    header("Location: my-bookings.php?msg=not_allowed");
    exit();
}

// Delete booking
$delete = $conn->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
$delete->bind_param("ii", $bookingId, $userId);

if ($delete->execute()) {
    header("Location: my-bookings.php?msg=deleted");
} else {
    header("Location: my-bookings.php?msg=error");
}

$delete->close();
$stmt->close();
$conn->close();
exit();