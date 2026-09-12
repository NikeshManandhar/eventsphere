<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<nav class="dashboard-navbar">
    <div class="navbar-container">

        <!-- Logo -->
        <div class="navbar-brand">
            <h2>
                <i class="fas fa-calendar-check"></i>
                EventSphere Admin
            </h2>
        </div>

        <!-- Mobile Menu Button -->
        <button class="navbar-toggle" id="navbarToggle">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Navigation -->
        <div class="navbar-menu" id="navbarMenu">

            <a href="dashboard.php"
               class="navbar-item <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>

            <a href="create-event.php"
               class="navbar-item <?= $currentPage == 'create-event.php' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i>
                <span>Create Event</span>
            </a>

            <a href="events.php"
               class="navbar-item <?= $currentPage == 'events.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Manage Events</span>
            </a>

            <a href="bookings.php"
               class="navbar-item <?= $currentPage == 'bookings.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
            </a>

            <a href="reports.php"
               class="navbar-item <?= $currentPage == 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-credit-card"></i>
                <span>Payments</span>
            </a>

            <a href="users.php"
               class="navbar-item <?= $currentPage == 'users.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>

            <a href="orders.php"
               class="navbar-item <?= $currentPage == 'orders.php' ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Food Orders</span>
            </a>

            <a href="food-items.php"
               class="navbar-item <?= $currentPage == 'food-items.php' ? 'active' : '' ?>">
                <i class="fas fa-utensils"></i>
                <span>Food Menu</span>
            </a>

            <a href="services.php"
               class="navbar-item <?= $currentPage == 'services.php' ? 'active' : '' ?>">
                <i class="fas fa-wand-magic-sparkles"></i>
                <span>Event Services</span>
            </a>

            <a href="reports.php"
               class="navbar-item <?= $currentPage == 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Reports</span>
            </a>

            <a href="venues.php" class="navbar-item <?= $currentPage == 'venues.php' ? 'active' : '' ?>"><i class="fas fa-building"></i><span>Venues</span></a>
            <a href="settings.php" class="navbar-item <?= $currentPage == 'settings.php' ? 'active' : '' ?>"><i class="fas fa-cog"></i><span>Settings</span></a>
            <a href="../logout.php"
               class="navbar-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>

        </div>

    </div>
</nav>