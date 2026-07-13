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

// Prevent admin access
if (isAdmin()) {
    header("Location: ../admin/index.php");
    exit();
}

$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("
SELECT
    b.id,
    b.booking_date,
    b.status,
    e.title,
    e.venue,
    e.event_datetime,
    e.price
FROM bookings b
INNER JOIN events e
ON b.event_id = e.id
WHERE b.user_id = ?
ORDER BY b.booking_date DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

include '../../includes/header.php';
?>

<?php include 'navbar.php'; ?>

<div class="dashboard-wrapper">

<section class="dashboard">

<div class="container">

<div class="dashboard-header">
<h1>My Bookings</h1>
<p>View all your booked events.</p>
</div>

<?php if($result->num_rows > 0): ?>

<table class="dashboard-table">

<thead>

<tr>

<th>#</th>
<th>Event</th>
<th>Venue</th>
<th>Date</th>
<th>Price</th>
<th>Status</th>
<th>Booked On</th>

</tr>

</thead>

<tbody>

<?php
$count = 1;

while($row = $result->fetch_assoc()):
?>

<tr>

<td><?= $count++ ?></td>

<td><?= htmlspecialchars($row['title']) ?></td>

<td><?= htmlspecialchars($row['venue']) ?></td>

<td>

<?= date("d M Y", strtotime($row['event_datetime'])) ?>

</td>

<td>

Rs. <?= number_format($row['price']) ?>

</td>

<td>

<?php

$status = strtolower($row['status']);

if($status == "confirmed"){

    echo "<span class='badge success'>Confirmed</span>";

}elseif($status == "pending"){

    echo "<span class='badge warning'>Pending</span>";

}else{

    echo "<span class='badge danger'>Cancelled</span>";

}

?>

</td>

<td>

<?= date("d M Y", strtotime($row['booking_date'])) ?>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

<?php else: ?>

<div class="empty-box">

<h3>No Bookings Found</h3>

<p>

You haven't booked any events yet.

</p>

<a
href="../../pages/events.php"
class="btn btn-primary">

Browse Events

</a>

</div>

<?php endif; ?>

</div>

</section>

</div>

<?php include '../../includes/footer.php'; ?>