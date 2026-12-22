<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/config/payment-config.php';


/* =====================================================
   LOGIN
===================================================== */

if (!isLoggedIn()) {

    header("Location: login.php");
    exit();

}


if (isAdmin()) {

    header("Location: admin/dashboard.php");
    exit();

}


$userId = (int)$_SESSION['user_id'];


/* =====================================================
   BOOKING ID
===================================================== */

$bookingId =
    isset($_GET['booking_id'])
    ? (int)$_GET['booking_id']
    : 0;


if ($bookingId <= 0) {

    header("Location: events.php");
    exit();

}


/* =====================================================
   GET USER BOOKING
===================================================== */

$stmt = $conn->prepare("

    SELECT

        b.id,
        b.booking_reference,
        b.user_id,
        b.event_id,
        b.quantity,
        b.total_amount,
        b.estimated_amount,
        b.final_amount,
        b.payment_method,
        b.payment_status,
        b.transaction_id,
        b.booking_status,

        e.title,
        e.price

    FROM bookings b

    INNER JOIN events e
        ON e.id = b.event_id

    WHERE b.id = ?
      AND b.user_id = ?

    LIMIT 1

");


$stmt->bind_param(
    "ii",
    $bookingId,
    $userId
);


$stmt->execute();

$result =
    $stmt->get_result();


if ($result->num_rows === 0) {

    die("Booking not found.");

}


$booking =
    $result->fetch_assoc();


$stmt->close();


/* =====================================================
   ALREADY PAID
===================================================== */

if (
    strtolower($booking['payment_status']) === 'paid'
) {

    header(
        "Location: payment-success.php?booking_id=" . $bookingId
    );

    exit();

}

if (strtolower((string)$booking['booking_status']) !== 'payment required' || $booking['final_amount'] === null) {
    die('Payment will be available after an administrator reviews and finalizes your booking.');
}


/* =====================================================
   RECALCULATE BOOKING TOTAL
   DO NOT TRUST OLD TOTAL
===================================================== */

$totals = calculate_booking_total($conn, $bookingId, $userId);
$bookingBaseTotal = $totals['booking_base_total'];
$foodTotal = $totals['food_total'];
$serviceTotal = $totals['service_total'];
$grandTotal = (float)$booking['final_amount'];

/* Keep the booking snapshot synchronized with the selected options. */
$stmt = $conn->prepare("UPDATE bookings SET total_amount=? WHERE id=? AND user_id=?");
$stmt->bind_param('dii', $grandTotal, $bookingId, $userId);
$stmt->execute();
$stmt->close();

/* =====================================================
   DISPLAY
===================================================== */

include __DIR__ . '/includes/header.php';

?>


<style>

.payment-page {
    padding: 60px 0;
}

.payment-container {
    max-width: 850px;
    margin: auto;
}

.payment-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 10px 35px rgba(0,0,0,.08);
}

.payment-header {
    text-align: center;
    margin-bottom: 30px;
}

.payment-summary {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.payment-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
}

.payment-total {
    border-top: 2px solid #ddd;
    padding-top: 15px;
    margin-top: 10px;
    font-size: 22px;
    font-weight: 700;
}

.payment-methods {
    display: grid;
    gap: 15px;
}

.payment-method {
    border: 1px solid #ddd;
    border-radius: 12px;
    padding: 20px;
    cursor: pointer;
}

.payment-method:hover {
    border-color: #777;
}

.payment-method input {
    margin-right: 10px;
}

.payment-method strong {
    font-size: 17px;
}

.payment-method p {
    margin: 5px 0 0 28px;
    color: #666;
    font-size: 14px;
}

.payment-actions {
    margin-top: 25px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

</style>


<section class="payment-page">

<div class="container payment-container">


<div class="payment-card">


<div class="payment-header">

<h1>💳 Payment</h1>

<p>

<?= htmlspecialchars(
    $booking['title']
) ?>

</p>

</div>


<!-- =================================================
     SUMMARY
================================================= -->

<div class="payment-summary">


<div class="payment-row">

<span>
Booking Reference
</span>

<strong>

<?= htmlspecialchars(
    $booking['booking_reference']
) ?>

</strong>

</div>


<div class="payment-row">

<span>
Guests
</span>

<strong>

<?= (int)$booking['quantity'] ?>

× Rs.
<?= number_format(
    (float)$totals['booking_price'],
    2
) ?>

</strong>

</div>


<div class="payment-row">

<span>
Food
</span>

<strong>

Rs.
<?= number_format(
    $foodTotal,
    2
) ?>

</strong>

</div>

<div class="payment-row">
<span>Services</span>
<strong>Rs. <?= number_format($serviceTotal, 2) ?></strong>
</div>


<div class="payment-row payment-total">

<span>
Total
</span>

<strong>

Rs.
<?= number_format(
    $grandTotal,
    2
) ?>

</strong>

</div>


</div>


<!-- =================================================
     PAYMENT METHODS
================================================= -->

<form
    method="POST"
    action="process-payment.php"
>


<input
    type="hidden"
    name="booking_id"
    value="<?= $bookingId ?>"
>

<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">


<div class="payment-methods">


<label class="payment-method">

<input
    type="radio"
    name="payment_method"
    value="esewa"
required
>

<strong>
🟢 eSewa Online Payment
</strong>

<p>
Pay securely through the official eSewa payment gateway.
</p>

</label>

<label class="payment-method">

<input
    type="radio"
    name="payment_method"
    value="cash"
>

<strong>
💵 Cash / Pay at Venue
</strong>

<p>
Choose this option to pay in cash at the venue. Your booking will remain pending until an administrator verifies the payment.
</p>

</label>

</div>


<div class="payment-actions">


<button
    type="submit"
    class="btn btn-primary"
>

Continue Payment

</button>


<a
    href="booking-food.php?booking_id=<?= $bookingId ?>"
    class="btn btn-outline"
>

← Back to Food

</a>


</div>


</form>


</div>

</div>

</section>


<?php include __DIR__ . '/includes/footer.php'; ?>