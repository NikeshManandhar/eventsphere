<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';


if (!isLoggedIn()) {

    header("Location: login.php");
    exit();

}


$bookingId =
    isset($_GET['booking_id'])
    ? (int)$_GET['booking_id']
    : 0;


include __DIR__ . '/includes/header.php';

?>


<section class="section">

<div class="container">

<div class="event-info"
     style="
        max-width:650px;
        margin:50px auto;
        text-align:center;
        padding:40px;
     ">


<h1>
❌ Payment Failed
</h1>


<p>

Your payment could not be completed.

</p>


<p>

No successful payment has been recorded.

</p>


<br>


<?php if ($bookingId > 0): ?>

<a
    href="payment.php?booking_id=<?= $bookingId ?>"
    class="btn btn-primary"
>

Try Again

</a>

<?php endif; ?>


<a
    href="events.php"
    class="btn btn-outline"
>

Browse Events

</a>


</div>

</div>

</section>


<?php include __DIR__ . '/includes/footer.php'; ?>