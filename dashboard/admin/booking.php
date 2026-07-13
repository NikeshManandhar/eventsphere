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

/* Update Status */
if (isset($_GET['status']) && isset($_GET['id'])) {

    $status = $_GET['status'];
    $id = (int)$_GET['id'];

    if (in_array($status, ['Pending', 'Confirmed', 'Cancelled'])) {

        $stmt = $conn->prepare("
            UPDATE bookings
            SET status=?
            WHERE id=?
        ");

        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: bookings.php");
    exit();
}

/* Delete Booking */

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM bookings WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: bookings.php");
    exit();
}

/* Fetch Bookings */

$result = $conn->query("
SELECT
b.id,
b.booking_date,
b.status,

u.firstname,
u.lastname,
u.email,

e.title,
e.venue,
e.event_datetime,
e.price

FROM bookings b

INNER JOIN users u
ON b.user_id=u.id

INNER JOIN events e
ON b.event_id=e.id

ORDER BY b.booking_date DESC
");

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Manage Bookings</h1>

<table class="dashboard-table">

<thead>

<tr>

<th>#</th>
<th>User</th>
<th>Email</th>
<th>Event</th>
<th>Date</th>
<th>Venue</th>
<th>Price</th>
<th>Status</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php

$count = 1;

while($row = $result->fetch_assoc()):

?>

<tr>

<td><?= $count++ ?></td>

<td>

<?= htmlspecialchars($row['firstname']) ?>

<?= htmlspecialchars($row['lastname']) ?>

</td>

<td>

<?= htmlspecialchars($row['email']) ?>

</td>

<td>

<?= htmlspecialchars($row['title']) ?>

</td>

<td>

<?= date("d M Y",strtotime($row['event_datetime'])) ?>

</td>

<td>

<?= htmlspecialchars($row['venue']) ?>

</td>

<td>

Rs. <?= number_format($row['price']) ?>

</td>

<td>

<?php

$status = strtolower($row['status']);

if($status=="confirmed"){

echo "<span class='badge success'>Confirmed</span>";

}elseif($status=="pending"){

echo "<span class='badge warning'>Pending</span>";

}else{

echo "<span class='badge danger'>Cancelled</span>";

}

?>

</td>

<td>

<a
class="btn btn-success"
href="?id=<?= $row['id'] ?>&status=Confirmed">

Confirm

</a>

<a
class="btn btn-warning"
href="?id=<?= $row['id'] ?>&status=Pending">

Pending

</a>

<a
class="btn btn-danger"
href="?id=<?= $row['id'] ?>&status=Cancelled">

Cancel

</a>

<br><br>

<a
class="btn btn-danger"
href="?delete=<?= $row['id'] ?>"
onclick="return confirm('Delete booking?')">

Delete

</a>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</section>

<?php include '../../includes/footer.php'; ?>