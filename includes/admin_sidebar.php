<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<button class="admin-mobile-toggle" type="button" aria-label="Open admin menu" onclick="document.querySelector('.admin-sidebar').classList.toggle('open')"><i class="fas fa-bars"></i></button>
<aside class="app-sidebar admin-sidebar" aria-label="Admin sidebar">
    <a class="sidebar-brand" href="dashboard.php">
        <i class="fas fa-calendar-check"></i>
        <div>
            <strong>EventSphere</strong>
            <small>Admin Panel</small>
        </div>
    </a>

    <nav class="sidebar-menu">
        <a href="dashboard.php" class="<?= $currentPage==='dashboard.php'?'active':'' ?>"><i class="fas fa-home"></i><span>Dashboard</span></a>
        <a href="venues.php" class="<?= $currentPage==='venues.php'?'active':'' ?>"><i class="fas fa-building"></i><span>Venues</span></a>
        <a href="events.php" class="<?= in_array($currentPage,['events.php','create-event.php','edit-event.php'])?'active':'' ?>"><i class="fas fa-calendar-alt"></i><span>Events</span></a>
        <a href="bookings.php" class="<?= $currentPage==='bookings.php'?'active':'' ?>"><i class="fas fa-calendar-check"></i><span>Bookings</span></a>
        <a href="payments.php" class="<?= $currentPage==='payments.php'?'active':'' ?>"><i class="fas fa-credit-card"></i><span>Payments</span></a>
        <a href="users.php" class="<?= $currentPage==='users.php'?'active':'' ?>"><i class="fas fa-users"></i><span>Users</span></a>
        <a href="food-items.php" class="<?= $currentPage==='food-items.php'?'active':'' ?>"><i class="fas fa-utensils"></i><span>Food &amp; Menu</span></a>
        <a href="services.php" class="<?= $currentPage==='services.php'?'active':'' ?>"><i class="fas fa-wand-magic-sparkles"></i><span>Services</span></a>
        <a href="feedback.php" class="<?= $currentPage==='feedback.php'?'active':'' ?>"><i class="fas fa-star"></i><span>Feedback</span></a>
        <a href="messages.php" class="<?= $currentPage==='messages.php'?'active':'' ?>"><i class="fas fa-envelope"></i><span>Messages</span></a>
        <a href="reports.php" class="<?= $currentPage==='reports.php'?'active':'' ?>"><i class="fas fa-chart-line"></i><span>Reports</span></a>
        <a href="settings.php" class="<?= $currentPage==='settings.php'?'active':'' ?>"><i class="fas fa-cog"></i><span>Settings</span></a>
        <a href="profile.php" class="<?= $currentPage==='profile.php'?'active':'' ?>"><i class="fas fa-user"></i><span>Profile</span></a>
    </nav>

    <div class="sidebar-bottom">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
</aside>
<script>document.body.classList.add('admin-layout');</script>
