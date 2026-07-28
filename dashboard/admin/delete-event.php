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

// Admin only
if (!isAdmin()) {
    header("Location: ../user/index.php");
    exit();
}

// Check event ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: events.php");
    exit();
}

$eventId = (int)$_GET['id'];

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

    $imagePath = "../../uploads/event-images/" . $event['image'];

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