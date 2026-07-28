<?php
require_once '../config.php';
require_once '../khalti.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Require login
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid booking.");
}

$bookingId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

// Get booking details
$stmt = $conn->prepare("
SELECT
    b.id,
    b.quantity,
    b.total_amount,
    b.payment_status,
    e.title,
    e.event_date,
    e.event_time,
    e.venue
FROM bookings b
JOIN events e ON b.event_id = e.id
WHERE b.id = ? AND b.user_id = ?
LIMIT 1
");

$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Booking not found.");
}

$booking = $result->fetch_assoc();

include '../includes/header.php';
?>

<?php if (!empty($_GET['message'])): ?>
    <div class="error" style="margin:20px auto;max-width:700px;padding:15px;border-radius:8px;border:1px solid #dc3545;background:#fff7f7;color:#a33;">
        <?= htmlspecialchars($_GET['message']) ?>
    </div>
<?php endif; ?>

<style>
    
.payment-container{
    max-width:700px;
    margin:40px auto;
    background:#fff;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
    padding:30px;
}

.payment-container h2{
    text-align:center;
    margin-bottom:25px;
}

.payment-info p{
    margin:10px 0;
}

.payment-method{
    border:1px solid #ddd;
    border-radius:8px;
    padding:15px;
    margin-top:15px;
}

.payment-method label{
    display:block;
    margin:10px 0;
    cursor:pointer;
}

.pay-btn{
    width:100%;
    padding:12px;
    margin-top:25px;
    background:#007bff;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:16px;
}

.pay-btn:hover{
    background:#0056b3;
}
</style>

<div class="payment-container">

<h2>Payment</h2>

<div class="payment-info">

<p><strong>Event:</strong> <?= htmlspecialchars($booking['title']) ?></p>

<p><strong>Date:</strong>
<?= date("d M Y", strtotime($booking['event_date'])) ?>
</p>

<p><strong>Time:</strong>
<?= htmlspecialchars($booking['event_time']) ?>
</p>

<p><strong>Venue:</strong>
<?= htmlspecialchars($booking['venue']) ?>
</p>

<p><strong>Tickets:</strong>
<?= $booking['quantity'] ?>
</p>

<p><strong>Total Amount:</strong>
Rs. <?= number_format($booking['total_amount'],2) ?>
</p>

</div>

<?php if($booking['payment_status']=="Paid"){ ?>

<div style="color:green;font-weight:bold;font-size:18px;text-align:center;">
This booking has already been paid.
</div>

<p style="text-align:center;margin-top:20px;">
<a href="../dashboard/user/my-bookings.php" class="btn btn-primary">
Back to My Bookings
</a>
</p>

<?php } else { ?>

<form id="paymentForm" action="process-payment.php" method="POST">

<input type="hidden"
name="booking_id"
value="<?= $booking['id'] ?>">

<div class="payment-method">

<h3>Select Payment Method</h3>

<label>
<input type="radio"
name="payment_method"
value="Cash"
checked>

💵 Cash
</label>

<label>
<input type="radio"
name="payment_method"
value="eSewa">

🟢 eSewa (Demo)
</label>

<label>
<input type="radio"
name="payment_method"
value="Khalti">

🟣 Khalti
</label>

</div>

<button id="confirmPayment" type="submit" class="pay-btn">
Confirm Payment
</button>

<button id="khaltiButton" type="button" class="pay-btn" style="display:none;">
Pay with Khalti
</button>

</form>

<?php } ?>

<script src="https://khalti.com/static/khalti-checkout.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    var confirmButton = document.getElementById('confirmPayment');
    var khaltiButton = document.getElementById('khaltiButton');
    var bookingId = <?= $booking['id'] ?>;
    var amount = <?= intval(round($booking['total_amount'] * 100)) ?>;
    var khaltiPublicKey = '<?= htmlspecialchars(KHALTI_PUBLIC_KEY) ?>';

    function refreshButtons() {
        var selected = document.querySelector('input[name="payment_method"]:checked').value;

        if (selected === 'Khalti') {
            confirmButton.style.display = 'none';
            khaltiButton.style.display = 'block';
        } else {
            confirmButton.style.display = 'inline-block';
            khaltiButton.style.display = 'none';
        }
    }

    paymentRadios.forEach(function (radio) {
        radio.addEventListener('change', refreshButtons);
    });

    refreshButtons();

    var khaltiCheckout = new KhaltiCheckout({
        publicKey: khaltiPublicKey,
        productIdentity: 'booking_' + bookingId,
        productName: 'EventSphere Booking',
        productUrl: window.location.href,
        eventHandler: {
            onSuccess(payload) {
                verifyKhaltiPayment(payload);
            },
            onError(error) {
                alert('Khalti checkout error: ' + (error.message || JSON.stringify(error)));
            },
            onClose() {
                console.log('Khalti widget closed');
            }
        }
    });

    function verifyKhaltiPayment(payload) {
        if (!payload || !payload.token) {
            alert('Invalid payment response from Khalti.');
            return;
        }

        fetch('khalti-verify.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                booking_id: bookingId,
                token: payload.token,
                amount: amount
            })
        })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                window.location.href = 'payment-success.php?booking_id=' + bookingId;
            } else {
                alert(data.message || 'Payment verification failed.');
            }
        })
        .catch(function () {
            alert('Unable to verify payment. Please try again.');
        });
    }

    khaltiButton.addEventListener('click', function (event) {
        event.preventDefault();

        if (khaltiPublicKey === 'YOUR_PUBLIC_KEY') {
            alert('Khalti public key is not configured. Please set it in khalti.php.');
            return;
        }

        khaltiCheckout.show({ amount: amount });
    });
});
</script>

</div>

<?php include '../includes/footer.php'; ?>