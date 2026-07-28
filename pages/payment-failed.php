<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Require login
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$message = "Your payment could not be completed.";

if (isset($_GET['message']) && !empty($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}

include '../includes/header.php';
?>

<section class="section">

<div class="container">

<div class="form-card" style="max-width:600px;margin:50px auto;text-align:center;">

<div style="font-size:70px;color:#dc3545;">
❌
</div>

<h1 style="color:#dc3545;">
Payment Failed
</h1>

<p style="margin:20px 0;">
<?= $message ?>
</p>

<p>
Your booking has <strong>not</strong> been confirmed because the payment was unsuccessful.
</p>

<div style="margin-top:30px;display:flex;justify-content:center;gap:15px;flex-wrap:wrap;">

<a href="events.php" class="btn btn-primary">
Browse Events
</a>

<a href="javascript:history.back()" class="btn btn-outline">
Try Again
</a>

</div>

</div>

</div>

</section>

<?php include '../includes/footer.php'; ?>