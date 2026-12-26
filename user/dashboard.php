<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_login('../login.php');

$userId=(int)$_SESSION['user_id'];
$stats=['bookings'=>0,'upcoming'=>0,'spent'=>0];
$stmt=$conn->prepare("SELECT COUNT(*) bookings, COALESCE(SUM(total_amount),0) spent, COALESCE(SUM(event_date>=CURDATE()),0) upcoming FROM (SELECT b.id,b.total_amount,e.event_date FROM bookings b INNER JOIN events e ON e.id=b.event_id WHERE b.user_id=? AND b.booking_status<>'Cancelled') x");
if($stmt){$stmt->bind_param('i',$userId);$stmt->execute();$stats=array_merge($stats,$stmt->get_result()->fetch_assoc()?:[]);$stmt->close();}
include __DIR__ . '/../includes/header.php';
?>
<section class="section"><div class="container">
<div class="section-top"><div><span class="eyebrow">My EventSphere</span><h1>Welcome, <?=e($_SESSION['user_name']??'User')?>!</h1><p class="section-subtitle">Manage your events, bookings and customizations from one place.</p></div></div>
<div class="stats-grid" style="margin-bottom:30px"><div class="stat-box"><h2><?=number_format((int)$stats['bookings'])?></h2><p>Total Bookings</p></div><div class="stat-box"><h2><?=number_format((int)$stats['upcoming'])?></h2><p>Upcoming Events</p></div><div class="stat-box"><h2>Rs. <?=number_format((float)$stats['spent'],2)?></h2><p>Total Booking Value</p></div></div>
<div class="feature-grid">
<div class="feature"><h3>Browse Events</h3><p>Find upcoming events and reserve your place.</p><a class="btn btn-primary" href="events.php">Explore Events</a></div>
<div class="feature"><h3>My Bookings</h3><p>Review bookings, payments and event details.</p><a class="btn btn-primary" href="bookings.php">View Bookings</a></div>
<div class="feature"><h3>My Profile</h3><p>Update your account and contact information.</p><a class="btn btn-primary" href="profile.php">Open Profile</a></div>
<div class="feature"><h3>Notifications</h3><p>See booking confirmations and account updates.</p><a class="btn btn-primary" href="notifications.php">View Notifications</a></div>
</div></div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
