<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<aside class="app-sidebar user-sidebar" aria-label="User sidebar">
    <a class="sidebar-brand" href="dashboard.php">
        <i class="fas fa-calendar-check"></i>
        <div>
            <strong>EventSphere</strong>
            <small>My Account</small>
        </div>
    </a>

    <nav class="sidebar-menu">
        <a href="dashboard.php" class="<?= $currentPage==='dashboard.php'?'active':'' ?>"><i class="fas fa-home"></i><span>Dashboard</span></a>
        <a href="events.php" class="<?= $currentPage==='events.php'?'active':'' ?>"><i class="fas fa-calendar-alt"></i><span>Explore Events</span></a>
        <a href="bookings.php" class="<?= $currentPage==='bookings.php'?'active':'' ?>"><i class="fas fa-calendar-check"></i><span>My Bookings</span></a>
        <a href="customize-event.php" class="<?= $currentPage==='customize-event.php'?'active':'' ?>"><i class="fas fa-sliders-h"></i><span>Customize Event</span></a>
        <a href="profile.php" class="<?= $currentPage==='profile.php'?'active':'' ?>"><i class="fas fa-user"></i><span>Profile</span></a>
    </nav>

    <div class="sidebar-bottom">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
</aside>
<script>document.body.classList.add('user-layout');</script>
