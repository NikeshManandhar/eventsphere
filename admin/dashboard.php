<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_admin('login.php', '../index.php');

function admin_count(mysqli $conn, string $sql): int {
    $r = $conn->query($sql);
    return $r ? (int)($r->fetch_assoc()['total'] ?? 0) : 0;
}
function admin_money(mysqli $conn, string $sql): float {
    $r = $conn->query($sql);
    return $r ? (float)($r->fetch_assoc()['amount'] ?? 0) : 0.0;
}

$totalUsers = admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='user'");
$totalVenues = admin_count($conn, "SELECT COUNT(*) total FROM venues WHERE status='Active'");
$totalEvents = admin_count($conn, "SELECT COUNT(*) total FROM events");
$pendingBookings = admin_count($conn, "SELECT COUNT(*) total FROM bookings WHERE booking_status='Pending'");
$paymentPending = admin_count($conn, "SELECT COUNT(*) total FROM bookings WHERE booking_status='Payment Required' OR payment_status='Pending'");
$confirmed = admin_count($conn, "SELECT COUNT(*) total FROM bookings WHERE booking_status='Confirmed'");
$paidRevenue = admin_money($conn, "SELECT COALESCE(SUM(total_amount),0) amount FROM bookings WHERE payment_status='Paid' AND booking_status<>'Cancelled'");

$recent = $conn->query("SELECT b.id,b.booking_reference,b.estimated_amount,b.final_amount,b.total_amount,b.payment_status,b.booking_status,b.booking_date, CONCAT(u.firstname,' ',u.lastname) customer, COALESCE(v.name,'Venue') venue FROM bookings b JOIN users u ON u.id=b.user_id LEFT JOIN venues v ON v.id=b.venue_id ORDER BY b.booking_date DESC LIMIT 8");

include '../includes/header.php';
?>
<section class="dashboard">
<div class="container">
  <div class="dashboard-header">
    <div><h1>Admin Dashboard</h1><p>Monitor venues, bookings, final pricing and payments from one place.</p></div>
  </div>

  <div class="stats-grid">
    <div class="stat-box"><h2><?= $totalUsers ?></h2><p>Customers</p></div>
    <div class="stat-box"><h2><?= $totalVenues ?></h2><p>Active Venues</p></div>
    <div class="stat-box"><h2><?= $totalEvents ?></h2><p>Events</p></div>
    <div class="stat-box"><h2><?= $pendingBookings ?></h2><p>Pending Review</p></div>
    <div class="stat-box"><h2>Rs. <?= number_format($paidRevenue,2) ?></h2><p>Paid Revenue</p></div>
  </div>

  <div class="feature-grid">
    <div class="feature"><h3><i class="fas fa-calendar-check"></i> Booking Review</h3><p><?= $pendingBookings ?> booking(s) waiting for admin review.</p><a class="btn btn-primary" href="bookings.php">Review Bookings</a></div>
    <div class="feature"><h3><i class="fas fa-money-check-dollar"></i> Payment</h3><p><?= $paymentPending ?> booking(s) have payment pending or require payment.</p><a class="btn btn-primary" href="payments.php">View Payments</a></div>
    <div class="feature"><h3><i class="fas fa-building"></i> Venues</h3><p>Manage venue information, images and venue pricing.</p><a class="btn btn-primary" href="venues.php">Manage Venues</a></div>
    <div class="feature"><h3><i class="fas fa-utensils"></i> Food & Menu</h3><p>Manage venue-specific food and per-guest prices.</p><a class="btn btn-primary" href="food-items.php">Manage Food</a></div>
    <div class="feature"><h3><i class="fas fa-sliders"></i> Services</h3><p>Manage decoration, music, photography and other options.</p><a class="btn btn-primary" href="services.php">Manage Services</a></div>
    <div class="feature"><h3><i class="fas fa-users"></i> Users</h3><p>View and manage customer accounts.</p><a class="btn btn-primary" href="users.php">Manage Users</a></div>
  </div>

  <div style="display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:14px;flex-wrap:wrap;">
    <h2 style="margin:0;">Recent Bookings</h2><a class="btn btn-primary" href="bookings.php">View All</a>
  </div>
  <div style="overflow-x:auto;">
  <table class="dashboard-table" style="min-width:900px;">
    <thead><tr><th>Reference</th><th>Customer</th><th>Venue</th><th>Estimated</th><th>Final</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    <?php if ($recent && $recent->num_rows): while($b=$recent->fetch_assoc()): ?>
      <tr><td><strong><?= e($b['booking_reference']) ?></strong></td><td><?= e($b['customer']) ?></td><td><?= e($b['venue']) ?></td><td>Rs. <?= number_format((float)$b['estimated_amount'],2) ?></td><td><?= $b['final_amount'] !== null ? 'Rs. '.number_format((float)$b['final_amount'],2) : '—' ?></td><td><?= e($b['payment_status']) ?></td><td><?= e($b['booking_status']) ?></td><td><?= e(date('d M Y',strtotime($b['booking_date']))) ?></td></tr>
    <?php endwhile; else: ?><tr><td colspan="8" style="text-align:center;padding:30px;">No bookings yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
