<?php
$current = basename($_SERVER['PHP_SELF']);
?>

<header class="header">

    <div class="container">

        <nav class="navbar">

            <!-- Logo -->
         <a href="<?= SITE_URL ?>index.php" class="logo">
    <img
        src="<?= SITE_URL ?>assets/images/logo1.png"
        class="logo-img"
        alt="EventSphere">
     </a>
   <!-- Mobile Menu -->
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Navigation -->
            <ul class="nav-links" id="navLinks">

                <li>
                    <a href="<?= SITE_URL ?>index.php"
                       class="<?= ($current == 'index.php') ? 'active' : '' ?>">
                        Home
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>pages/events.php"
                       class="<?= ($current == 'events.php') ? 'active' : '' ?>">
                        Events
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>pages/menu.php"
                       class="<?= ($current == 'menu.php') ? 'active' : '' ?>">
                        Menu
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>pages/packages.php"
                       class="<?= ($current == 'packages.php') ? 'active' : '' ?>">
                        Packages
                    </a>
                </li>

                <li>

                    <a href="<?= SITE_URL ?>pages/contact.php"
                       class="<?= ($current == 'contact.php') ? 'active' : '' ?>">
                        Contact
                    </a>
                </li>

            </ul>

            <!-- Right Buttons -->
            <div class="nav-buttons">

                <?php if (isLoggedIn()): ?>

                    <?php if (isAdmin()): ?>

                        <a href="<?= SITE_URL ?>dashboard/admin/index.php"
                           class="btn btn-outline">
                            Dashboard
                        </a>

                    <?php else: ?>

                        <a href="<?= SITE_URL ?>dashboard/user/index.php"
                           class="btn btn-outline">
                            Dashboard
                        </a>

                    <?php endif; ?>

                    <a href="<?= SITE_URL ?>pages/logout.php"
                       class="btn btn-primary">
                        Logout
                    </a>

                <?php else: ?>

                    <a href="<?= SITE_URL ?>pages/login.php"
                       class="btn btn-outline">
                        Login
                    </a>

                    <a href="<?= SITE_URL ?>pages/register.php"
                       class="btn btn-primary">
                        Register
                    </a>

                <?php endif; ?>

            </div>

        </nav>

    </div>

</header>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const navLinks = document.getElementById("navLinks");

    if (menuToggle && navLinks) {
        menuToggle.addEventListener("click", function () {
            navLinks.classList.toggle("show");
        });
    }

});
</script>