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

            <a href="index.php"
               class="navbar-item <?= $currentPage == 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>

            <a href="create-event.php"
               class="navbar-item <?= $currentPage == 'create-event.php' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i>
                <span>Create Event</span>
            </a>

            <a href="../../pages/events.php"
               class="navbar-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Manage Events</span>
            </a>

            <a href="bookings.php"
               class="navbar-item <?= $currentPage == 'bookings.php' ? 'active' : '' ?>">
                <i class="fas fa-ticket-alt"></i>
                <span>Bookings</span>
            </a>

            <a href="payments.php"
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

            <a href="food-menu-manager.php"
               class="navbar-item <?= $currentPage == 'food-menu-manager.php' ? 'active' : '' ?>">
                <i class="fas fa-utensils"></i>
                <span>Food Menu</span>
            </a>

            <a href="reports.php"
               class="navbar-item <?= $currentPage == 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Reports</span>
            </a>

            <a href="../../pages/logout.php"
               class="navbar-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>

        </div>

    </div>
</nav>