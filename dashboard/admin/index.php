<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';

if (!isLoggedIn()) {
    header("Location: ../../pages/login.php");
    exit();
}

if (!isAdmin()) {
    header("Location: ../user/index.php");
    exit();
}

$totalUsers = $conn->query("SELECT COUNT(*) total FROM users")->fetch_assoc()['total'];

$totalEvents = $conn->query("SELECT COUNT(*) total FROM events")->fetch_assoc()['total'];

$totalBookings = $conn->query("SELECT COUNT(*) total FROM bookings")->fetch_assoc()['total'];

$totalRevenue = $conn->query("
SELECT SUM(price) revenue
FROM bookings
JOIN events
ON bookings.event_id = events.id
WHERE bookings.status='Confirmed'
")->fetch_assoc()['revenue'];

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Admin Dashboard</h1>

<div class="dashboard-cards">

<div class="dashboard-card">
<h2><?= $totalUsers ?></h2>
<p>Total Users</p>
</div>

<div class="dashboard-card">
<h2><?= $totalEvents ?></h2>
<p>Total Events</p>
</div>

<div class="dashboard-card">
<h2><?= $totalBookings ?></h2>
<p>Total Bookings</p>
</div>

<div class="dashboard-card">
<h2>Rs. <?= number_format($totalRevenue ?? 0) ?></h2>
<p>Total Revenue</p>
</div>

</div>

<h2>Recent Bookings</h2>

<table class="dashboard-table">

<thead>

<tr>

<th>User</th>
<th>Event</th>
<th>Status</th>

</tr>

</thead>

<tbody>

<?php

$result = $conn->query("
SELECT
CONCAT(u.firstname,' ',u.lastname) user_name,
e.title,
b.status
FROM bookings b
JOIN users u ON b.user_id=u.id
JOIN events e ON b.event_id=e.id
ORDER BY b.id DESC
LIMIT 5
");

while($row=$result->fetch_assoc()):

?>

<tr>

<td><?= htmlspecialchars($row['user_name']) ?></td>

<td><?= htmlspecialchars($row['title']) ?></td>

<td><?= htmlspecialchars($row['status']) ?></td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</section>

<?php include '../../includes/footer.php'; ?>