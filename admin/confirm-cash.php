<?php

require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';


/* =====================================================
   ADMIN SECURITY
===================================================== */

if (!isLoggedIn() || !isAdmin()) {

    header(
        "Location: login.php"
    );

    exit();

}


$bookingId =
    isset($_POST['id'])
    ? (int)$_POST['id']
    : 0;


if ($bookingId <= 0 || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    header('Location: bookings.php?msg=invalid_request');
    exit();
}


/* =====================================================
   CONFIRM CASH
===================================================== */

$stmt = $conn->prepare("

    UPDATE bookings

    SET

        payment_status = 'Paid',

        booking_status = 'Confirmed',

        payment_method = 'Cash / Pay at Venue',

        transaction_id =
            CONCAT(
                'CASH-CONFIRMED-',
                booking_reference
            )

    WHERE id = ?

      AND payment_method = 'Cash / Pay at Venue'

      AND booking_status = 'Payment Required'

      AND payment_status = 'Pending'

");


$stmt->bind_param(
    "i",
    $bookingId
);


$stmt->execute();
$confirmed = $stmt->affected_rows === 1;
$stmt->close();

if (!$confirmed) {
    header('Location: bookings.php?msg=error');
    exit();
}

$detailsStmt = $conn->prepare("SELECT user_id, total_amount, booking_reference FROM bookings WHERE id = ? LIMIT 1");
$detailsStmt->bind_param('i', $bookingId);
$detailsStmt->execute();
$details = $detailsStmt->get_result()->fetch_assoc();
$detailsStmt->close();
if ($details) {
    upsert_payment_record($conn, $bookingId, (int)$details['user_id'], (float)$details['total_amount'], 'Cash / Pay at Venue', 'Paid', 'CASH-CONFIRMED-' . $details['booking_reference']);
}

header(
    "Location: bookings.php?msg=cash_confirmed"
);

exit();

?>