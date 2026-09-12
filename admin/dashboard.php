<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

require_admin('login.php', '../index.php');

$totalUsers = (int) $conn->query("SELECT COUNT(*) total FROM users WHERE role='user'")->fetch_assoc()['total'];
$totalEvents = (int) $conn->query('SELECT COUNT(*) total FROM events')->fetch_assoc()['total'];
$totalBookings = (int) $conn->query('SELECT COUNT(*) total FROM bookings')->fetch_assoc()['total'];
$totalRevenue = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) revenue FROM bookings WHERE payment_status='Paid' AND booking_status<>'Cancelled'")->fetch_assoc()['revenue'];
$upcoming = (int) $conn->query("SELECT COUNT(*) total FROM events WHERE status='Active' AND event_date>=CURDATE()")->fetch_assoc()['total'];
$recent = $conn->query("SELECT b.booking_reference,b.quantity,b.total_amount,b.payment_status,b.booking_status,b.booking_date,CONCAT(u.firstname,' ',u.lastname) user_name,e.title FROM bookings b JOIN users u ON u.id=b.user_id JOIN events e ON e.id=b.event_id ORDER BY b.booking_date DESC LIMIT 8");

include '../includes/header.php';
include 'navbar.php';
?>
<div class="dashboard-wrapper">
	<section class="dashboard">
		<div class="container">
			<div class="dashboard-header">
				<h1>Admin Dashboard</h1>
				<p>Manage events, users, bookings, food and payments.</p>
			</div>
			<div class="stats-grid">
				<div class="stat-box"><h2><?= $totalUsers ?></h2><p>Total Users</p></div>
				<div class="stat-box"><h2><?= $totalEvents ?></h2><p>Total Events</p></div>
				<div class="stat-box"><h2><?= $upcoming ?></h2><p>Upcoming Active Events</p></div>
				<div class="stat-box"><h2><?= $totalBookings ?></h2><p>Total Bookings</p></div>
				<div class="stat-box"><h2>Rs. <?= number_format($totalRevenue, 2) ?></h2><p>Paid Revenue</p></div>
			</div>
			<div class="feature-grid">
				<div class="feature"><h3>Manage Events</h3><p>Create, edit and publish events.</p><a class="btn btn-primary" href="events.php">Open Events</a></div>
				<div class="feature"><h3>Manage Food</h3><p>Update menus and food items.</p><a class="btn btn-primary" href="food-items.php">Open Food Menu</a></div>
				<div class="feature"><h3>Manage Bookings</h3><p>Review and confirm customer bookings.</p><a class="btn btn-primary" href="bookings.php">Open Bookings</a></div>
				<div class="feature"><h3>Venues</h3><p>Manage venue details and images.</p><a class="btn btn-primary" href="venues.php">Open Venues</a></div><div class="feature"><h3>Reports</h3><p>View payment and booking summaries.</p><a class="btn btn-primary" href="reports.php">Open Reports</a></div><div class="feature"><h3>Settings</h3><p>View EventSphere configuration.</p><a class="btn btn-primary" href="settings.php">Open Settings</a></div>
			</div>
			<h2>Recent Bookings</h2>
			<table class="dashboard-table">
				<thead><tr><th>Reference</th><th>User</th><th>Event</th><th>Qty</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
				<tbody>
				<?php while ($row = $recent->fetch_assoc()): ?>
					<tr><td><?= e($row['booking_reference']) ?></td><td><?= e($row['user_name']) ?></td><td><?= e($row['title']) ?></td><td><?= e($row['quantity']) ?></td><td>Rs. <?= number_format((float) $row['total_amount'], 2) ?></td><td><?= e($row['payment_status']) ?></td><td><?= e($row['booking_status']) ?></td><td><?= date('d M Y H:i', strtotime($row['booking_date'])) ?></td></tr>
				<?php endwhile; ?>
				</tbody>
			</table>
		</div>
	</section>
</div>
<?php include '../includes/footer.php'; ?>
