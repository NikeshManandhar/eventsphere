<?php $current=basename($_SERVER['PHP_SELF']); ?>
<header class="header">
    <div class="container">
        <nav class="navbar">
            <a href="<?=SITE_URL?>index.php" class="logo">
                <img src="<?=SITE_URL?>assets/images/logo1.png" class="logo-img" alt="EventSphere"></a>
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false">
                    <i class="fas fa-bars">

                    </i></button><ul class="nav-links" id="navLinks">
                        <li><a href="<?=SITE_URL?>index.php" class="<?=($current==='index.php')?'active':''?>">Home</a></li>
                        <!-- <li><a href="<?=SITE_URL?>user/events.php" class="<?=($current==='events.php')?'active':''?>">Events</a></li> -->
                        <li><a href="<?=SITE_URL?>venue.php" class="<?=($current==='venue.php')?'active':''?>">Venues</a></li>
                        <li><a href="<?=SITE_URL?>contact.php" class="<?=($current==='contact.php')?'active':''?>">Get in touch</a></li>
                        <li><a href="<?=SITE_URL?>about.php" class="<?=($current==='about.php')?'active':''?>">About Us</a></li>
                    </ul>
                    <div class="nav-buttons">
                        <?php if(isLoggedIn()):?>
                            <?php if(isAdmin()):?>
                                <a href="<?=SITE_URL?>admin/dashboard.php" class="btn btn-outline">Admin Dashboard</a>
                            <?php else:?>
                                <a href="<?=SITE_URL?>user/bookings.php" class="btn btn-outline">My Bookings</a>
                                <a href="<?=SITE_URL?>user/profile.php" class="btn btn-outline">My Account</a>
                            <?php endif;?>
                            <a href="<?=SITE_URL?>logout.php" class="btn btn-primary">Logout</a>
                        <?php else:?>
                            <a href="<?=SITE_URL?>login.php" class="btn btn-outline">Login</a>
                            <a href="<?=SITE_URL?>register.php" class="btn btn-primary">Register</a>
                        <?php endif;?>
                    </div>
                </nav>
            </div>
        </header>
    <nav class="mobile-bottom-nav" aria-label="Mobile quick navigation">
        <a href="<?=SITE_URL?>index.php" class="<?=($current==='index.php')?'active':''?>"><i class="fas fa-house"></i><span>Home</span></a>
        <a href="<?=SITE_URL?>venue.php" class="<?=($current==='venue.php' || $current==='venue-details.php' || $current==='booking.php')?'active':''?>"><i class="fas fa-building"></i><span>Venues</span></a>
        <?php if(isLoggedIn() && !isAdmin()): ?>
            <a href="<?=SITE_URL?>user/bookings.php"><i class="fas fa-calendar-check"></i><span>Bookings</span></a>
            <a href="<?=SITE_URL?>user/profile.php"><i class="fas fa-user"></i><span>Account</span></a>
        <?php else: ?>
            <a href="<?=SITE_URL?>contact.php" class="<?=($current==='contact.php')?'active':''?>"><i class="fas fa-headset"></i><span>Contact</span></a>
            <a href="<?=SITE_URL?>login.php"><i class="fas fa-user"></i><span>Account</span></a>
        <?php endif; ?>
    </nav>

