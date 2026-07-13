<footer>

    <div class="container">

        <div class="footer-grid">

            <div>

                <h3>EventSphere</h3>

                <p>
                    Your complete event booking and management platform.
                </p>

            </div>

            <div>

                <h3>Quick Links</h3>

                <a href="<?= SITE_URL ?>index.php">Home</a>
                <a href="<?= SITE_URL ?>pages/events.php">Events</a>
                <a href="<?= SITE_URL ?>pages/about.php">About</a>
                <a href="<?= SITE_URL ?>pages/contact.php">Contact</a>

            </div>

            <div>

                <h3>Contact</h3>

                <p>📍 Kathmandu, Nepal</p>
                <p>📧 info@eventsphere.com</p>
                <p>📞 +977-98XXXXXXXX</p>

            </div>

        </div>

        <div class="footer-bottom">

            <p>
                © <?= date('Y') ?> EventSphere. All Rights Reserved.
            </p>

        </div>

    </div>

</footer>

<?php 
// Check if we're in dashboard
$isDashboard = strpos($_SERVER['REQUEST_URI'], 'dashboard') !== false;
?>

<script src="<?= SITE_URL ?>assets/js/main.js"></script>

<?php if($isDashboard): ?>
<script src="<?= SITE_URL ?>assets/js/dashboard.js"></script>
<?php endif; ?>

</body>
</html>