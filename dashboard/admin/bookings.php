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

include '../../includes/header.php';
include 'navbar.php';
?>

<div class="dashboard-wrapper">

<section class="dashboard">

<div class="container">

<h1>Manage Bookings</h1>

<table class="dashboard-table">

<thead>

<tr>

<th>Reference</th>
<th>User</th>
<th>Event</th>
<th>Qty</th>
<th>Total</th>
<th>Payment</th>
<th>Status</th>
<th>Date</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php

$sql = "
SELECT
b.id,
b.booking_reference,
b.quantity,
b.total_amount,
b.payment_method,
b.payment_status,
b.booking_status,
b.booking_date,

u.firstname,
u.lastname,

e.title

FROM bookings b

JOIN users u
ON b.user_id = u.id

JOIN events e
ON b.event_id = e.id

ORDER BY b.booking_date DESC
";

$result = $conn->query($sql);

if($result && $result->num_rows>0):

while($row = $result->fetch_assoc()):
?>

<tr>

<td><?= htmlspecialchars($row['booking_reference']) ?></td>

<td>
<?= htmlspecialchars($row['firstname']." ".$row['lastname']) ?>
</td>

<td><?= htmlspecialchars($row['title']) ?></td>

<td><?= $row['quantity'] ?></td>

<td>
Rs. <?= number_format($row['total_amount'],2) ?>
</td>

<td>

<?= htmlspecialchars($row['payment_method']) ?>

<br>

<?php if($row['payment_status']=="Paid"){ ?>

<span style="color:green;font-weight:bold;">
Paid
</span>

<?php }else{ ?>

<span style="color:red;font-weight:bold;">
Pending
</span>

<?php } ?>

</td>

<td>

<?php

if($row['booking_status']=="Confirmed"){

echo "<span style='color:green;font-weight:bold;'>Confirmed</span>";

}elseif($row['booking_status']=="Cancelled"){

echo "<span style='color:red;font-weight:bold;'>Cancelled</span>";

}else{

echo "<span style='color:orange;font-weight:bold;'>Pending</span>";

}

?>

</td>

<td>

<?= date("d M Y",strtotime($row['booking_date'])) ?>

</td>

<td>

<?php if($row['booking_status']=="Pending"){ ?>

<a href="update-booking.php?id=<?= $row['id'] ?>&status=Confirmed"
class="btn btn-success">

Confirm

</a>

<a href="update-booking.php?id=<?= $row['id'] ?>&status=Cancelled"
class="btn btn-danger">

Cancel

</a>

<?php }else{ ?>

-

<?php } ?>

</td>

</tr>

<?php

endwhile;

else:

?>

<tr>

<td colspan="9">

No bookings found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</section>

</div>

<?php include '../../includes/footer.php'; ?>