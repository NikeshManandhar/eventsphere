<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

if (!isLoggedIn()) {
    exit();
}

if (!isset($_GET['pidx'])) {
    die("Invalid payment.");
}

$pidx = $_GET['pidx'];

$payload = json_encode([
    "pidx" => $pidx
]);

$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => KHALTI_LOOKUP_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => [
        "Authorization: Key " . KHALTI_SECRET_KEY,
        "Content-Type: application/json"
    ]
]);

$response = curl_exec($curl);
curl_close($curl);

$result = json_decode($response, true);

if ($result['status'] !== "Completed") {

    header("Location: payment-failed.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$event_id = $_SESSION['payment_event_id'];

$booking_reference = "BK" . time() . rand(100,999);

$stmt = $conn->prepare("
INSERT INTO bookings
(
booking_reference,
user_id,
event_id,
quantity,
total_amount,
booking_status,
payment_method,
payment_status,
transaction_id
)
VALUES
(
?, ?, ?, 1, ?, 'Confirmed',
'Khalti',
'Paid',
?
)
");

$total_amount = $result['total_amount'] / 100;
$transaction_id = $pidx;

$stmt->bind_param(
"siiis",
$booking_reference,
$user_id,
$event_id,
$total_amount,
$transaction_id
);

$stmt->execute();

unset($_SESSION['payment_event_id']);

include '../includes/header.php';
?>

<div class="container">

<h1>Payment Successful</h1>

<p>Your booking has been confirmed.</p>

<a href="../dashboard/user/my-bookings.php"
class="btn btn-primary">

View My Bookings

</a>

</div>

<?php include '../includes/footer.php'; ?>