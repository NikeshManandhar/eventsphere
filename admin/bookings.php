<?php

require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';


/* =====================================================
   ADMIN SECURITY
===================================================== */

if (!isLoggedIn()) {

    header("Location: login.php");
    exit();

}

if (!isAdmin()) {

    header("Location: ../index.php");
    exit();

}


/* =====================================================
   MESSAGE
===================================================== */

$message = "";

if (isset($_GET['msg'])) {

    switch ($_GET['msg']) {

        case 'cash_confirmed':
            $message = "
                <div class='admin-message success'>
                    ✅ Cash payment confirmed successfully.
                </div>
            ";
            break;

        case 'final_set':
            $message = "<div class='admin-message success'>✅ Final amount saved. The user can now pay.</div>";
            break;

        case 'confirmed':
            $message = "
                <div class='admin-message success'>
                    ✅ Booking confirmed successfully.
                </div>
            ";
            break;

        case 'cancelled':
            $message = "
                <div class='admin-message success'>
                    ❌ Booking cancelled successfully.
                </div>
            ";
            break;

        case 'error':
            $message = "
                <div class='admin-message error'>
                    ❌ Something went wrong.
                </div>
            ";
            break;
    }

}


/* =====================================================
   FETCH BOOKINGS
===================================================== */

$sql = "

SELECT

    b.id,
    b.booking_reference,
    b.quantity,
    b.total_amount,
    b.estimated_amount,
    b.final_amount,

    b.payment_method,
    b.payment_status,
    b.transaction_id,

    b.booking_status,
    b.booking_date,

    u.firstname,
    u.lastname,
    u.email,

    e.id AS event_id,
    e.title

FROM bookings b

INNER JOIN users u
    ON b.user_id = u.id

INNER JOIN events e
    ON b.event_id = e.id

ORDER BY b.booking_date DESC

";


$result = $conn->query($sql);


include '../includes/header.php';
include 'navbar.php';

?>


<style>

/* =====================================================
   ADMIN BOOKING PAGE
===================================================== */

.admin-message {
    padding: 15px 20px;
    margin-bottom: 25px;
    border-radius: 10px;
    font-weight: 600;
}

.admin-message.success {
    background: #e8f8ee;
    color: #18733a;
}

.admin-message.error {
    background: #fdeaea;
    color: #a51d2d;
}


/* TABLE */

.booking-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.booking-table {
    width: 100%;
    min-width: 1100px;
    border-collapse: collapse;
    background: #fff;
}

.booking-table th,
.booking-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
    vertical-align: middle;
}

.booking-table th {
    background: #f7f7f7;
    font-weight: 700;
}


/* BADGES */

.payment-badge,
.status-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    margin-top: 5px;
}


/* PAYMENT */

.payment-paid {
    background: #e7f8ed;
    color: #198754;
}

.payment-pending {
    background: #fff3cd;
    color: #856404;
}

.payment-failed {
    background: #fde8e8;
    color: #b42318;
}


/* BOOKING */

.booking-confirmed {
    background: #e7f8ed;
    color: #198754;
}

.booking-pending {
    background: #fff3cd;
    color: #856404;
}

.booking-cancelled {
    background: #fde8e8;
    color: #b42318;
}


/* PAYMENT METHOD */

.method {
    font-weight: 700;
}

.method-cash {
    color: #795548;
}

.method-khalti {
    color: #5d2e91;
}

.method-esewa {
    color: #00843d;
}


/* ACTIONS */

.booking-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.btn-sm {
    padding: 7px 12px;
    font-size: 13px;
    text-decoration: none;
    border-radius: 6px;
    display: inline-block;
}

.btn-success {
    background: #198754;
    color: #fff;
}

.btn-danger {
    background: #dc3545;
    color: #fff;
}

.btn-primary {
    background: #0d6efd;
    color: #fff;
}

.btn-outline {
    border: 1px solid #aaa;
    color: #333;
    background: #fff;
}

.btn-success:hover,
.btn-danger:hover,
.btn-primary:hover {
    opacity: .9;
}


/* TRANSACTION */

.transaction-id {
    font-size: 11px;
    color: #777;
    word-break: break-all;
    max-width: 160px;
}

</style>


<div class="dashboard-wrapper">

<section class="dashboard">

<div class="container">


<!-- =====================================================
     HEADER
===================================================== -->

<div class="dashboard-header">

<div>

<h1>
📋 Manage Bookings
</h1>

<p>
View bookings, payments and booking status.
</p>

</div>

</div>


<?= $message ?>


<!-- =====================================================
     BOOKINGS
===================================================== -->

<div class="booking-table-wrapper">

<table class="booking-table">


<thead>

<tr>

<th>
Reference
</th>

<th>
User
</th>

<th>
Event
</th>

<th>
Qty
</th>

<th>
Total
</th>

<th>
Payment Method
</th>

<th>
Payment Status
</th>

<th>
Booking Status
</th>

<th>
Date
</th>

<th>
Action
</th>

</tr>

</thead>


<tbody>


<?php if (
    $result &&
    $result->num_rows > 0
): ?>


<?php while (
    $row = $result->fetch_assoc()
): ?>


<tr>


<!-- =================================================
     REFERENCE
================================================= -->

<td>

<strong>

<?= htmlspecialchars(
    $row['booking_reference']
) ?>

</strong>

</td>


<!-- =================================================
     USER
================================================= -->

<td>

<strong>

<?= htmlspecialchars(
    $row['firstname'] .
    ' ' .
    $row['lastname']
) ?>

</strong>

<br>

<small>

<?= htmlspecialchars(
    $row['email']
) ?>

</small>

</td>


<!-- =================================================
     EVENT
================================================= -->

<td>

<?= htmlspecialchars(
    $row['title']
) ?>

</td>


<!-- =================================================
     QUANTITY
================================================= -->

<td>

<?= (int)$row['quantity'] ?>

</td>


<!-- =================================================
     TOTAL
================================================= -->

<td>

<strong>

Rs.
<?= number_format(
    (float)$row['total_amount'],
    2
) ?>

</strong>

</td>


<!-- =================================================
     PAYMENT METHOD
================================================= -->

<td>

<?php

$paymentMethod =
    strtolower(
        trim(
            $row['payment_method'] ?? ''
        )
    );

?>


<?php if ($paymentMethod === 'khalti'): ?>

<span class="method method-khalti">
    🟣 Khalti
</span>

<?php elseif ($paymentMethod === 'esewa'): ?>

<span class="method method-esewa">
    🟢 eSewa
</span>

<?php elseif ($paymentMethod === 'cash'): ?>

<span class="method method-cash">
    💵 Cash
</span>

<?php else: ?>

<span>
    —
</span>

<?php endif; ?>

</td>


<!-- =================================================
     PAYMENT STATUS
================================================= -->

<td>

<?php

$paymentStatus =
    strtolower(
        trim(
            $row['payment_status'] ?? 'pending'
        )
    );

?>


<?php if ($paymentStatus === 'paid'): ?>

<span class="payment-badge payment-paid">

Paid

</span>


<?php elseif ($paymentStatus === 'failed'): ?>

<span class="payment-badge payment-failed">

Failed

</span>


<?php else: ?>

<span class="payment-badge payment-pending">

Pending

</span>

<?php endif; ?>


<?php if (
    !empty($row['transaction_id'])
): ?>

<div class="transaction-id">

<?= htmlspecialchars(
    $row['transaction_id']
) ?>

</div>

<?php endif; ?>


</td>


<!-- =================================================
     BOOKING STATUS
================================================= -->

<td>

<?php

$bookingStatus =
    strtolower(
        trim(
            $row['booking_status'] ?? 'pending'
        )
    );

?>


<?php if (
    $bookingStatus === 'confirmed'
): ?>

<span class="status-badge booking-confirmed">

Confirmed

</span>


<?php elseif ($bookingStatus === 'payment required'): ?>

<span class="status-badge booking-pending">Payment Required</span>

<?php elseif (
    $bookingStatus === 'cancelled'
): ?>

<span class="status-badge booking-cancelled">

Cancelled

</span>


<?php else: ?>

<span class="status-badge booking-pending">

Pending

</span>

<?php endif; ?>

</td>


<!-- =================================================
     DATE
================================================= -->

<td>

<?= date(
    "d M Y",
    strtotime(
        $row['booking_date']
    )
) ?>

<br>

<small>

<?= date(
    "h:i A",
    strtotime(
        $row['booking_date']
    )
) ?>

</small>

</td>


<!-- =================================================
     ACTIONS
================================================= -->

<td>

<div class="booking-actions">


<?php

/*
|--------------------------------------------------------------------------
| CASH PAYMENT
|--------------------------------------------------------------------------
|
| Cash remains Pending until admin confirms
| that money was actually received.
|
*/

if (

    $paymentMethod === 'cash'

    &&

    $paymentStatus === 'pending'

    &&

    $bookingStatus !== 'cancelled'

):

?>


<form method="POST" action="confirm-cash.php" style="display:inline;">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Confirm that cash payment has been received?');">💵 Confirm Cash</button>
</form>


<?php endif; ?>


<?php

/*
|--------------------------------------------------------------------------
| MANUAL BOOKING CONFIRMATION
|--------------------------------------------------------------------------
|
| Only allow manual confirmation when payment
| is already Paid.
|
*/

if (

    $paymentStatus === 'paid'

    &&

    $bookingStatus === 'pending'

):

?>


<form method="POST" action="update-booking.php" style="display:inline;">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<input type="hidden" name="status" value="Confirmed">
<button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Confirm this booking?');">✅ Confirm</button>
</form>


<?php endif; ?>


<?php

/*
|--------------------------------------------------------------------------
| CANCEL
|--------------------------------------------------------------------------
*/

if (in_array($bookingStatus, ['pending','payment required'], true)):

?>


<form method="POST" action="update-booking.php" style="display:inline;">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<input type="hidden" name="status" value="Cancelled">
<button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this booking?');">❌ Cancel</button>
</form>


<?php endif; ?>


<?php

/*
|--------------------------------------------------------------------------
| NO ACTION
|--------------------------------------------------------------------------
*/

if (

    $paymentMethod !== 'cash'

    &&

    !(
        $paymentStatus === 'paid'
        &&
        $bookingStatus === 'pending'
    )

    &&

    $bookingStatus !== 'pending'

):

?>

<span>
    —
</span>

<?php endif; ?>


</div>

</td>


</tr>


<?php endwhile; ?>


<?php else: ?>


<tr>

<td
colspan="10"
style="text-align:center;padding:40px;"
>

<h3>
No bookings found.
</h3>

<p>
There are currently no event bookings.
</p>

</td>

</tr>


<?php endif; ?>


</tbody>

</table>

</div>


</div>

</section>

</div>


<?php

include '../includes/footer.php';

?>