<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';


/* ===============================
   LOGIN CHECK
================================ */

if (!isLoggedIn()) {

    header("Location: login.php");
    exit();

}


$userId = (int)$_SESSION['user_id'];


/* ===============================
   ONLY POST
================================ */

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    die('Invalid security token.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: events.php");
    exit();

}


$bookingId =
    isset($_POST['booking_id'])
    ? (int)$_POST['booking_id']
    : 0;


$foodItemId =
    isset($_POST['food_item_id'])
    ? (int)$_POST['food_item_id']
    : 0;


$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

// Food is priced per guest. A selected food item is charged for every guest.
$quantity = $quantity > 0 ? $quantity : 0;


if (
    $bookingId <= 0 ||
    $foodItemId <= 0 ||
    $quantity < 0
) {

    die("Invalid request.");

}


/* ===============================
   LIMIT QUANTITY
================================ */

if ($quantity > 50) {

    $quantity = 50;

}


/* ===============================
   VERIFY BOOKING OWNER
================================ */

$stmt = $conn->prepare("
    SELECT

        id,
        event_id,
        quantity AS guest_count,
        payment_status,
        booking_status

    FROM bookings

    WHERE id = ?
      AND user_id = ?

    LIMIT 1
");


$stmt->bind_param(
    "ii",
    $bookingId,
    $userId
);


$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows === 0) {

    http_response_code(403);

    die(
        "You are not allowed to modify this booking."
    );

}


$booking = $result->fetch_assoc();

$stmt->close();


/* ===============================
   LOCK PAID/CANCELLED BOOKING
================================ */

if (
    $booking['payment_status'] === 'Paid' ||
    $booking['booking_status'] === 'Cancelled'
) {

    die(
        "Food selection is locked for this booking."
    );

}


/* ===============================
   VERIFY FOOD BELONGS TO EVENT
================================ */

$stmt = $conn->prepare("
    SELECT

        id,
        price

    FROM food_items

    WHERE id = ?
      AND event_id = ?
      AND is_available = 1

    LIMIT 1
");


$stmt->bind_param(
    "ii",
    $foodItemId,
    $booking['event_id']
);


$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows === 0) {

    die(
        "This food item is not available for this event."
    );

}


$food = $result->fetch_assoc();

$stmt->close();


$unitPrice = (float)$food['price'];
$guestCount = max(1, (int)($booking['guest_count'] ?? 1));
if ($quantity > 0) { $quantity = $guestCount; }


/* ===============================
   DATABASE TRANSACTION
================================ */

$conn->begin_transaction();


try {


    /* ===========================
       REMOVE FOOD
    ============================ */

    if ($quantity === 0) {


        $stmt = $conn->prepare("
            DELETE FROM booking_food_items

            WHERE booking_id = ?
              AND food_item_id = ?
        ");


        $stmt->bind_param(
            "ii",
            $bookingId,
            $foodItemId
        );


        $stmt->execute();

        $stmt->close();


    }

    /* ===========================
       ADD / UPDATE FOOD
    ============================ */

    else {


        $stmt = $conn->prepare("
            INSERT INTO booking_food_items
            (
                booking_id,
                food_item_id,
                quantity,
                unit_price
            )

            VALUES
            (?, ?, ?, ?)

            ON DUPLICATE KEY UPDATE

                quantity = VALUES(quantity),

                unit_price = VALUES(unit_price)
        ");


        $stmt->bind_param(
            "iiid",
            $bookingId,
            $foodItemId,
            $quantity,
            $unitPrice
        );


        $stmt->execute();

        $stmt->close();

    }


    /* ===========================
       RECALCULATE TOTAL
    ============================ */

    $stmt = $conn->prepare("
        SELECT

            COALESCE(SUM(bf.unit_price * bf.quantity),0) AS food_total

        FROM bookings b

        INNER JOIN events e
            ON e.id = b.event_id

        LEFT JOIN booking_food_items bf
            ON bf.booking_id = b.id

        WHERE b.id = ?

        GROUP BY b.id
    ");


    $stmt->bind_param(
        "i",
        $bookingId
    );


    $stmt->execute();

    $totals =
        $stmt->get_result()->fetch_assoc();


    $newTotal = (float)$totals['food_total'];


    $stmt->close();


    /* ===========================
       UPDATE BOOKING TOTAL
    ============================ */

    $stmt = $conn->prepare("
        UPDATE bookings

        SET total_amount = ?

        WHERE id = ?
          AND user_id = ?
    ");


    $stmt->bind_param(
        "dii",
        $newTotal,
        $bookingId,
        $userId
    );


    $stmt->execute();

    $stmt->close();


    $conn->commit();


    /* ===========================
       RETURN
    ============================ */

    header(
        "Location: booking-food.php?booking_id=" .
        $bookingId
    );

    exit();


} catch (Throwable $e) {


    $conn->rollback();


    die(
        "Unable to update food selection."
    );

}

?>