<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

// User must be logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$bookingId = (int)($_POST['booking_id'] ?? $_GET['id'] ?? 0);

if ($bookingId <= 0) {
    set_flash('danger', 'Invalid booking request.');
    redirect('my-bookings.php');
}

// Verify CSRF token if sent via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Invalid security token.');
    redirect('my-bookings.php');
}

try {
    $conn->begin_transaction();

    // Check booking belongs to user and is pending
    $sql = "SELECT id, event_id, quantity, booking_status, payment_status
            FROM bookings
            WHERE id = ? AND user_id = ?
            FOR UPDATE";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $bookingId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $booking = $result->fetch_assoc();
    $stmt->close();

    if (!$booking) {
        throw new RuntimeException('Booking not found or not owned by you.');
    }

    if (strtolower($booking['payment_status']) === 'paid') {
        throw new RuntimeException('Paid bookings cannot be deleted directly. Please contact support.');
    }

    // Cancel booking
    $upd = $conn->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE id = ? AND user_id = ?");
    $upd->bind_param("ii", $bookingId, $userId);
    $upd->execute();
    $upd->close();

    $conn->commit();
    set_flash('success', 'Booking cancelled successfully. The venue slot is available for other requests.');
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('danger', $e->getMessage());
}

redirect('my-bookings.php');