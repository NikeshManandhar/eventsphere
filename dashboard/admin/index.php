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

// Dashboard Statistics
$totalUsers = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];

$totalEvents = $conn->query("SELECT COUNT(*) AS total FROM events")->fetch_assoc()['total'];

$totalBookings = $conn->query("SELECT COUNT(*) AS total FROM bookings")->fetch_assoc()['total'];

$totalRevenue = $conn->query("
SELECT SUM(events.price) AS revenue
FROM bookings
JOIN events ON bookings.event_id = events.id
WHERE bookings.booking_status = 'Confirmed'
")->fetch_assoc()['revenue'];

include '../../includes/header.php';
?>

<section class="dashboard">

<div class="container">

<h1>Admin Dashboard</h1>

<div class="dashboard-grid">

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

<h2 style="margin-top:40px;">Recent Bookings</h2>

<table class="dashboard-table">

<thead>
<tr>
<th>User</th>
<th>Event</th>
<th>Status</th>
</tr>
</thead>

<tbody>
<div class="dashboard-grid">

    <a href="events.php" class="dashboard-card">
        <i class="fas fa-calendar-alt fa-2x"></i>
        <h3>Manage Events</h3>
        <p>Create • Edit • Delete</p>
    </a>

    <a href="users.php" class="dashboard-card">
        <i class="fas fa-users fa-2x"></i>
        <h3>Manage Users</h3>
        <p>View • Delete</p>
    </a>

    <a href="bookings.php" class="dashboard-card">
        <i class="fas fa-ticket-alt fa-2x"></i>
        <h3>Manage Bookings</h3>
        <p>Approve • Cancel</p>
    </a>

    <a href="packages.php" class="dashboard-card">
        <i class="fas fa-box fa-2x"></i>
        <h3>Packages</h3>
        <p>CRUD Operations</p>
    </a>

    <a href="food-menu-manager.php" class="dashboard-card">
        <i class="fas fa-utensils fa-2x"></i>
        <h3>Food Menu</h3>
        <p>CRUD Operations</p>
    </a>

</div>
<?php

$result = $conn->query("
SELECT
CONCAT(u.firstname,' ',u.lastname) AS user_name,
e.title,
b.booking_status
FROM bookings b
JOIN users u ON b.user_id = u.id
JOIN events e ON b.event_id = e.id
ORDER BY b.id DESC
LIMIT 5
");

while($row = $result->fetch_assoc()):
?>

<tr>

<td><?= htmlspecialchars($row['user_name']) ?></td>

<td><?= htmlspecialchars($row['title']) ?></td>

<td><?= htmlspecialchars($row['booking_status']) ?></td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</section>

<?php include '../../includes/footer.php'; ?>