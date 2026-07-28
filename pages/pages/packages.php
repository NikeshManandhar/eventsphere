<?php include '../../includes/header.php'; ?>
<?php
require_once '../../config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../includes/db_connect.php';
$sql = "SELECT * FROM packages
        WHERE status='Active'
        ORDER BY price ASC";

$result = $conn->query($sql);
?>

<!-- ==========================================
            EVENT PACKAGES
========================================== -->

<section class="section">

    <div class="container">

        <div class="section-title">
            <h2>Event Packages</h2>
            <p>Choose the package that best suits your event.</p>
        </div>

        <div class="packages-grid">

            <?php
            $count = 1;

            while($package = $result->fetch_assoc()):
            ?>

            <div class="package-card <?= ($count == 2) ? 'popular' : ''; ?>">

                <?php if($count == 2): ?>
                    <span class="tag">Most Popular</span>
                <?php endif; ?>

                <h3><?= htmlspecialchars($package['package_name']); ?></h3>

                <div class="package-price">
                    Rs. <?= number_format($package['price']); ?>
                </div>

                <ul>

                    <li><strong>Guests:</strong> <?= $package['guests']; ?></li>

                    <?php
                    $features = explode(",", $package['features']);

                    foreach($features as $feature):
                    ?>

                        <li><?= htmlspecialchars(trim($feature)); ?></li>

                    <?php endforeach; ?>

                </ul>

                <a href="pages/events.php" class="btn <?= ($count == 2) ? 'btn-primary' : 'btn-outline'; ?>">
                    Choose Plan
                </a>

            </div>

            <?php
            $count++;
            endwhile;
            ?>

        </div>

    </div>

</section>
<?php include '../includes/footer.php'; ?>