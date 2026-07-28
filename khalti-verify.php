<?php
require_once 'config.php';
require_once 'khalti.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

$bookingId = isset($input['booking_id']) ? (int)$input['booking_id'] : 0;
$token = trim($input['token'] ?? '');
$amount = isset($input['amount']) ? (int)$input['amount'] : 0;

if ($bookingId <= 0 || empty($token) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing payment details.']);
    exit();
}

$userId = $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT id, payment_status, event_id, total_amount FROM bookings WHERE id = ? AND user_id = ? LIMIT 1'
);
$stmt->bind_param('ii', $bookingId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Booking not found.']);
    exit();
}

$booking = $result->fetch_assoc();
$stmt->close();

if ($booking['payment_status'] === 'Paid') {
    echo json_encode(['success' => true, 'message' => 'Booking already paid.']);
    exit();
}

if ((int)round($booking['total_amount'] * 100) !== $amount) {
    echo json_encode(['success' => false, 'message' => 'Payment amount mismatch.']);
    exit();
}

$payload = json_encode(['token' => $token, 'amount' => $amount]);

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => KHALTI_INITIATE_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => [
        'Authorization: Key ' . KHALTI_SECRET_KEY,
        'Content-Type: application/json'
    ]
]);

$response = curl_exec($curl);
$curlError = curl_error($curl);
curl_close($curl);

if ($response === false) {
    echo json_encode(['success' => false, 'message' => 'Khalti verification request failed: ' . $curlError]);
    exit();
}

$result = json_decode($response, true);

if (!is_array($result) || empty($result['idx'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid response from Khalti.']);
    exit();
}

$transactionId = htmlspecialchars($result['idx']);

$update = $conn->prepare(
    'UPDATE bookings SET payment_method = ?, payment_status = ?, transaction_id = ?, booking_status = ? WHERE id = ?'
);
$statusPaid = 'Paid';
$paymentMethod = 'Khalti';
$bookingStatus = 'Confirmed';
$update->bind_param('ssssi', $paymentMethod, $statusPaid, $transactionId, $bookingStatus, $bookingId);

if ($update->execute()) {
    echo json_encode(['success' => true, 'message' => 'Payment verified.', 'transaction_id' => $transactionId]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update booking status.']);
}
exit();
