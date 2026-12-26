<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}

$bookingId = (int)($_POST['id'] ?? 0);
if ($bookingId <= 0 || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    header('Location: bookings.php?msg=invalid_request');
    exit();
}

/*
 * Confirm only a cash booking that is still awaiting payment.
 * Use the exact enum value from the EventSphere database.
 */
$stmt = $conn->prepare("
    UPDATE bookings
    SET payment_status = 'Paid',
        booking_status = 'Confirmed',
        payment_method = 'Cash / Pay at Venue',
        transaction_id = CONCAT('CASH-CONFIRMED-', booking_reference)
    WHERE id = ?
      AND payment_method IN ('Cash / Pay at Venue', 'cash')
      AND payment_status = 'Pending'
      AND booking_status IN ('Pending', 'Payment Required')
");
$stmt->bind_param('i', $bookingId);
$stmt->execute();
$confirmed = ($stmt->affected_rows === 1);
$stmt->close();

if ($confirmed) {
    $detailsStmt = $conn->prepare("
        SELECT user_id, total_amount, booking_reference, event_name
        FROM bookings WHERE id = ? LIMIT 1
    ");
    $detailsStmt->bind_param('i', $bookingId);
    $detailsStmt->execute();
    $details = $detailsStmt->get_result()->fetch_assoc();
    $detailsStmt->close();

    if ($details) {
        $transactionId = 'CASH-CONFIRMED-' . $details['booking_reference'];
        upsert_payment_record(
            $conn,
            $bookingId,
            (int)$details['user_id'],
            (float)$details['total_amount'],
            'Cash / Pay at Venue',
            'Paid',
            $transactionId
        );

        $eventName = trim((string)($details['event_name'] ?? 'your event'));
        if ($eventName === '') {
            $eventName = 'your event';
        }
        create_user_notification(
            $conn,
            (int)$details['user_id'],
            $bookingId,
            'Booking Confirmed',
            'Your booking ' . $details['booking_reference'] . ' for ' . $eventName . ' has been confirmed by the administrator. Your cash payment has been verified.',
            'booking'
        );
    }
}

header('Location: bookings.php?msg=' . ($confirmed ? 'cash_confirmed' : 'error'));
exit();
?>
