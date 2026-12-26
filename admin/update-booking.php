<?php

require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';


/* =====================================================
   ADMIN SECURITY
===================================================== */

if (!isLoggedIn() || !isAdmin()) {

    header("Location: login.php");
    exit();

}


/* =====================================================
   CHECK BOOKING ID
===================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null) || !isset($_POST['id']) || !is_numeric($_POST['id'])) {

    header("Location: bookings.php?msg=error");
    exit();

}

$id = (int)$_POST['id'];


/* =====================================================
   CHECK STATUS
===================================================== */

$status = isset($_POST['status'])
    ? trim($_POST['status'])
    : '';


$allowed = [
    'Confirmed',
    'Cancelled'
];


if (!in_array($status, $allowed, true)) {

    header("Location: bookings.php?msg=error");
    exit();

}


/* =====================================================
   GET BOOKING
===================================================== */

$stmt = $conn->prepare("

    SELECT

        id,
        payment_method,
        payment_status,
        booking_status

    FROM bookings

    WHERE id = ?

    LIMIT 1

");

$stmt->bind_param("i", $id);

$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows === 0) {

    $stmt->close();

    header("Location: bookings.php?msg=error");
    exit();

}


$booking = $result->fetch_assoc();

$stmt->close();


$paymentMethod = strtolower(
    trim(
        $booking['payment_method'] ?? ''
    )
);

$paymentStatus = strtolower(
    trim(
        $booking['payment_status'] ?? 'pending'
    )
);

$bookingStatus = strtolower(
    trim(
        $booking['booking_status'] ?? 'pending'
    )
);


/* =====================================================
   CANCEL BOOKING
===================================================== */

if ($status === 'Cancelled') {

    /*
     * Don't cancel an already cancelled booking.
     */

    if ($bookingStatus === 'cancelled') {

        header(
            "Location: bookings.php?msg=error"
        );

        exit();

    }


    $conn->begin_transaction();
    try {
        $get = $conn->prepare("SELECT event_id, quantity FROM bookings WHERE id = ? FOR UPDATE");
        $get->bind_param("i", $id);
        $get->execute();
        $details = $get->get_result()->fetch_assoc();
        $get->close();

        $upd = $conn->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE id = ?");
        $upd->bind_param("i", $id);
        $upd->execute();
        $upd->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        header("Location: bookings.php?msg=error");
        exit();
    }

    header("Location: bookings.php?msg=cancelled");
    exit();
}


/* =====================================================
   CONFIRM BOOKING
===================================================== */

/*
|--------------------------------------------------------------------------
| IMPORTANT PAYMENT RULE
|--------------------------------------------------------------------------
|
| An admin cannot manually confirm an unpaid booking.
|
| eSewa:
|   Payment callback must verify payment first.
|
| Cash:
|   Admin must use Confirm Cash.
|
*/

if ($status === 'Confirmed') {


    /* -----------------------------------------------
       ALREADY CONFIRMED
    ------------------------------------------------ */

    if ($bookingStatus === 'confirmed') {

        header(
            "Location: bookings.php?msg=confirmed"
        );

        exit();

    }


    /* -----------------------------------------------
       PAYMENT MUST BE PAID
    ------------------------------------------------ */

    if ($paymentStatus !== 'paid') {

        header(
            "Location: bookings.php?msg=error"
        );

        exit();

    }


    /* -----------------------------------------------
       CONFIRM PAID BOOKING
    ------------------------------------------------ */

    $stmt = $conn->prepare("

        UPDATE bookings

        SET booking_status = 'Confirmed'

        WHERE id = ?

        AND payment_status = 'Paid'

        AND booking_status IN ('Pending','Payment Required')

    ");

    $stmt->bind_param(
        "i",
        $id
    );

    $stmt->execute();
    $wasConfirmed = ($stmt->affected_rows === 1);
    $stmt->close();

    if ($wasConfirmed) {
        $noticeStmt = $conn->prepare("
            SELECT b.user_id, b.booking_reference, COALESCE(NULLIF(b.event_name, ''), e.title) AS event_name
            FROM bookings b
            LEFT JOIN events e ON e.id = b.event_id
            WHERE b.id = ?
            LIMIT 1
        ");
        $noticeStmt->bind_param('i', $id);
        $noticeStmt->execute();
        $notice = $noticeStmt->get_result()->fetch_assoc();
        $noticeStmt->close();

        if ($notice) {
            create_user_notification(
                $conn,
                (int)$notice['user_id'],
                $id,
                'Booking Confirmed',
                'Your booking ' . $notice['booking_reference'] . ' for ' . $notice['event_name'] . ' has been confirmed by the administrator.',
                'booking'
            );
        }
    }

    header(
        "Location: bookings.php?msg=confirmed"
    );

    exit();

}

?>