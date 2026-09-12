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

// Admin only
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Destructive actions must use POST + CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    header('Location: events.php?msg=invalid_request');
    exit();
}

// Check event ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: events.php");
    exit();
}

$eventId = (int)$_POST['id'];

// Do not delete an event that already has customer bookings. This avoids foreign-key errors
// and preserves booking history.
$bookingCheck = $conn->prepare("SELECT COUNT(*) AS total FROM bookings WHERE event_id=?");
$bookingCheck->bind_param('i', $eventId);
$bookingCheck->execute();
$bookingCount = (int)$bookingCheck->get_result()->fetch_assoc()['total'];
$bookingCheck->close();

if ($bookingCount > 0) {
    header('Location: events.php?error=' . urlencode('This event cannot be deleted because it has existing customer bookings. Mark it Inactive or Cancelled instead.'));
    exit();
}

// Get event image
$stmt = $conn->prepare("SELECT image FROM events WHERE id=?");
$stmt->bind_param("i", $eventId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $stmt->close();
    header("Location: events.php");
    exit();
}

$event = $result->fetch_assoc();
$stmt->close();

// Delete image
if (!empty($event['image'])) {

    $imagePath = "../uploads/event-images/" . $event['image'];

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }

}

// Delete event
$stmt = $conn->prepare("DELETE FROM events WHERE id=?");
$stmt->bind_param("i", $eventId);

if ($stmt->execute()) {

    $stmt->close();

    header("Location: events.php?success=deleted");
    exit();

} else {

    $stmt->close();

    die("Unable to delete event.");

}
?>