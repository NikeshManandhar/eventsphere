<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<header class="header">

    <div class="container">

        <nav class="navbar" aria-label="Primary navigation">

            <!-- Logo -->

            <a href="<?= SITE_URL ?>index.php" class="logo">

                <span class="logo-icon"></span>

                <span class="logo-text">
                    <?= SITE_NAME ?>
                </span>

            </a>

            <!-- Mobile Menu Button -->

            <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false">

                ☰

            </button>

            <!-- Navigation -->

            <ul class="nav-links" id="navLinks">

                <li>

                    <a href="<?= SITE_URL ?>index.php"
                       class="<?= $currentPage == 'index.php' ? 'active' : '' ?>">

                        Home

                    </a>

                </li>

                <li>

                    <a href="<?= SITE_URL ?>pages/events.php"
                       class="<?= $currentPage == 'events.php' ? 'active' : '' ?>">

                        Events

                    </a>

                </li>

                
                <li>

                    <a href="<?= SITE_URL ?>pages/about.php"
                       class="<?= $currentPage == 'about.php' ? 'active' : '' ?>">

                        About

                    </a>
                </li>
                <li>
                    <a href="<?= SITE_URL ?>pages/contact.php"
            class="<?= $currentPage == 'contact.php' ? 'active' : '' ?>">
        Contact
    </a>
</li>

</ul>
            <!-- Authentication -->

            <div class="nav-buttons">

                <?php if (isLoggedIn()) : ?>

                    <?php if (isAdmin()) : ?>

                        <a href="<?= SITE_URL ?>dashboard/admin/index.php"
                           class="btn btn-primary">

                            Admin

                        </a>

                    <?php else : ?>

                        <a href="<?= SITE_URL ?>dashboard/user/index.php"
                           class="btn btn-primary">

                            Dashboard

                        </a>

                    <?php endif; ?>

                    <a href="<?= SITE_URL ?>pages/logout.php" class="btn btn-outline">
                        Logout
                    </a>
                <?php else : ?>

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