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

// Prevent admins from accessing user dashboard
if (isAdmin()) {
    header("Location: ../admin/index.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Get user details
$user = array('firstname' => 'User', 'lastname' => '', 'email' => '');
if ($conn) {
    $stmt = $conn->prepare("SELECT firstname, lastname, email FROM users WHERE id=?");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

// Dashboard statistics
$totalBookings = 0;
$upcomingEvents = 0;

if ($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM bookings WHERE user_id=?");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $bookResult = $stmt->get_result();
        if ($bookResult) {
            $bookData = $bookResult->fetch_assoc();
            $totalBookings = $bookData['total'] ?? 0;
        }
        $stmt->close();
    }
}

if ($conn) {
    $result = $conn->query("
    SELECT COUNT(*) AS total
    FROM events
    WHERE status='Active'
");
    if ($result && $result->num_rows > 0) {
        $upcomingEvents = $result->fetch_assoc()['total'];
    }
}

include '../../includes/header.php';
?>

<?php include 'navbar.php'; ?>

<div class="dashboard-wrapper">

<section class="dashboard">

<div class="container">

<div class="dashboard-header">
<h1>User Dashboard</h1>
<p>Welcome back, <strong><?= htmlspecialchars($user['firstname']." ".$user['lastname']) ?></strong></p>
</div>

<!-- Statistics -->

<div class="stats-grid">

<div class="stat-box">

<h2><?= $totalBookings ?></h2>

<p>My Bookings</p>

</div>

<div class="stat-box">

<h2><?= $upcomingEvents ?></h2>

<p>Available Events</p>

</div>

</div>

<!-- Quick Actions -->

<h2 style="margin:40px 0 20px;">
Quick Actions
</h2>

<div class="feature-grid">

<div class="feature">
<h3>Browse Events</h3>
<p>Explore upcoming events.</p>
<a href="../../pages/events.php" class="btn btn-primary">View Events</a>
</div>

<div class="feature">
<h3>📖 My Bookings</h3>
<p>View your booked events.</p>
<a href="my-bookings.php" class="btn btn-primary">Bookings</a>
</div>
<div class="feature">

<h3>💳 Payment</h3>

<p>Complete payment for pending bookings.</p>

<a href="my-bookings.php" class="btn btn-primary">

Pay Now

</a>

</div>
<div class="feature">
<h3>👤 My Profile</h3>
<p>Update your personal details.</p>
<a href="profile.php" class="btn btn-primary">Profile</a>
</div>

<div class="feature">
<h3>⚙ Settings</h3>
<p>Manage your account.</p>
<a href="profile.php" class="btn btn-primary">Settings</a>
</div>

</div>

<!-- Recent Bookings -->

<h2 style="margin-top:50px;">

Recent Bookings

</h2>

<table class="dashboard-table">

<tr>
    <th>Event</th>
    <th>Date</th>
    <th>Booking</th>
    <th>Payment</th>
    <th>Action</th>
</tr>
<?php
$stmt = $conn->prepare("
SELECT
b.id AS booking_id,
e.title,
e.event_date,
b.booking_status,
b.payment_status
FROM bookings b
JOIN events e
ON b.event_id = e.id
WHERE b.user_id = ?
ORDER BY b.id DESC
LIMIT 5
");
$stmt->bind_param("i",$userId);
$stmt->execute();
$bookings = $stmt->get_result();

if($bookings->num_rows>0){

while($row=$bookings->fetch_assoc()){

?>

<tr>

<td><?= htmlspecialchars($row['title']) ?></td>

<td><?= date("d M Y",strtotime($row['event_date'])) ?></td>

<td><?= htmlspecialchars($row['booking_status']) ?></td>
<td>
<?php if($row['payment_status'] == "Paid"){ ?>
    <span style="color:green;font-weight:bold;">Paid</span>
<?php } else { ?>
    <span style="color:red;font-weight:bold;">Pending</span>
<?php } ?>
</td>

<td>
<?php if($row['payment_status'] == "Pending"){ ?>

<a href="../../pages/payment.php?id=<?= $row['booking_id']; ?>" class="btn btn-success">
    Pay Now
</a>

<?php } else { ?>

<span style="color:green;">Completed</span>

<?php } ?>
</td>
</tr>

<?php

}

}else{

?>

<tr>

<td colspan="5">

No bookings found.

</td>

</tr>

<?php

}

$stmt->close();

?>

</table>

</div>

</section>

</div>

<?php include '../../includes/footer.php'; ?>