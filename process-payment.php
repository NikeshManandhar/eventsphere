<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/config/payment-config.php';


/* =====================================================
   LOGIN
===================================================== */

if (!isLoggedIn()) {

    header("Location: login.php");
    exit();

}


$userId = (int)$_SESSION['user_id'];


/* =====================================================
   POST
===================================================== */

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
) {

    header("Location: events.php");
    exit();

}


$bookingId =
    isset($_POST['booking_id'])
    ? (int)$_POST['booking_id']
    : 0;


$paymentMethod =
    isset($_POST['payment_method'])
    ? strtolower(
        trim($_POST['payment_method'])
    )
    : '';


$allowedMethods = [
    'cash',
    'khalti',
    'esewa'
];


if (
    $bookingId <= 0 ||
    !in_array(
        $paymentMethod,
        $allowedMethods,
        true
    )
) {

    die("Invalid payment request.");

}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    die("Invalid request token.");
}


/* =====================================================
   GET BOOKING
===================================================== */

$stmt = $conn->prepare("

    SELECT

        b.*,

        e.title

    FROM bookings b

    INNER JOIN events e
        ON e.id = b.event_id

    WHERE b.id = ?
      AND b.user_id = ?

    LIMIT 1

");


$stmt->bind_param(
    "ii",
    $bookingId,
    $userId
);


$stmt->execute();

$result =
    $stmt->get_result();


if ($result->num_rows === 0) {

    die("Booking not found.");

}


$booking =
    $result->fetch_assoc();


$stmt->close();


/* =====================================================
   PAID CHECK
===================================================== */

if (strtolower((string)$booking['booking_status']) === 'cancelled') {
    die('Cancelled bookings cannot be paid.');
}

if (strtolower((string)$booking['booking_status']) !== 'payment required' || $booking['final_amount'] === null) {
    die('Payment is available only after admin review and final amount approval.');
}

if (
    strtolower(
        $booking['payment_status']
    ) === 'paid'
) {

    header(
        "Location: payment-success.php?booking_id=" . $bookingId
    );

    exit();

}


/* =====================================================
   CALCULATE REAL TOTAL
===================================================== */

$amount = (float)$booking['final_amount'];

upsert_payment_record($conn, $bookingId, $userId, $amount, $paymentMethod, 'Pending');

/* =====================================================
   SAVE PAYMENT METHOD
===================================================== */

$stmt = $conn->prepare("

    UPDATE bookings

    SET
        payment_method = ?,
        payment_status = 'Pending'

    WHERE id = ?
      AND user_id = ?

");


$stmt->bind_param(
    "sii",
    $paymentMethod,
    $bookingId,
    $userId
);


$stmt->execute();

$stmt->close();


/* =====================================================
   CASH
===================================================== */

if ($paymentMethod === 'cash') {


    /*
     * Cash is NOT marked Paid.
     *
     * Admin should confirm cash manually.
     */


    $transactionId =
        'CASH-' .
        $booking['booking_reference'];


    $stmt = $conn->prepare("

        UPDATE bookings

        SET

            payment_method = 'cash',

            payment_status = 'Pending',

            booking_status = 'Pending',

            transaction_id = ?

        WHERE id = ?

          AND user_id = ?

    ");


    $stmt->bind_param(
        "sii",
        $transactionId,
        $bookingId,
        $userId
    );


    $stmt->execute();

    $stmt->close();


    header(
        "Location: payment-success.php?booking_id=" .
        $bookingId .
        "&cash=1"
    );

    exit();

}


/* =====================================================
   KHALTI
===================================================== */

if ($paymentMethod === 'khalti') {


    /*
     * Khalti requires paisa.
     */

    $amountPaisa =
        (int)round(
            $amount * 100
        );


    $purchaseOrderId =
        $booking['booking_reference'];


    $payload = [

        'return_url' =>
            PAYMENT_BASE_URL .
            '/khalti-callback.php',

        'website_url' =>
            PAYMENT_BASE_URL,

        'amount' =>
            $amountPaisa,

        'purchase_order_id' =>
            $purchaseOrderId,

        'purchase_order_name' =>
            $booking['title'],

    ];


    $ch =
        curl_init(
            KHALTI_API_URL .
            '/epayment/initiate/'
        );


    curl_setopt_array(
        $ch,
        [

            CURLOPT_RETURNTRANSFER => true,

            CURLOPT_POST => true,

            CURLOPT_POSTFIELDS =>
                json_encode(
                    $payload
                ),

            CURLOPT_HTTPHEADER => [

                'Authorization: Key ' .
                KHALTI_SECRET_KEY,

                'Content-Type: application/json',

            ],

            CURLOPT_TIMEOUT => 30,

        ]
    );


    $response =
        curl_exec($ch);


    $httpCode =
        curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );


    $curlError =
        curl_error($ch);


    curl_close($ch);


    if (
        $response === false ||
        !empty($curlError)
    ) {

        die(
            "Khalti connection failed."
        );

    }


    $data =
        json_decode(
            $response,
            true
        );


    if (
        $httpCode >= 400 ||
        empty($data['pidx']) ||
        empty($data['payment_url'])
    ) {

        die(
            "Khalti payment initiation failed.<br><pre>" .
            htmlspecialchars($response) .
            "</pre>"
        );

    }


    /*
     * Store pidx as transaction ID temporarily.
     */

    $pidx =
        $data['pidx'];


    $stmt = $conn->prepare("

        UPDATE bookings

        SET

            transaction_id = ?,

            payment_status = 'Pending'

        WHERE id = ?

          AND user_id = ?

    ");


    $stmt->bind_param(
        "sii",
        $pidx,
        $bookingId,
        $userId
    );


    $stmt->execute();

    $stmt->close();


    header(
        "Location: " .
        $data['payment_url']
    );

    exit();

}


/* =====================================================
   eSEWA
===================================================== */

if ($paymentMethod === 'esewa') {


    /*
     * eSewa requires a unique transaction UUID.
     */

    // eSewa accepts alphanumeric characters and hyphens in transaction_uuid.
    $transactionUuid = preg_replace(
        '/[^A-Za-z0-9-]/',
        '',
        (string)$booking['booking_reference']
    ) . '-' . time();


    $stmt = $conn->prepare("

        UPDATE bookings

        SET

            transaction_id = ?,

            payment_status = 'Pending'

        WHERE id = ?

          AND user_id = ?

    ");


    $stmt->bind_param(
        "sii",
        $transactionUuid,
        $bookingId,
        $userId
    );


    $stmt->execute();

    $stmt->close();


    /*
     * eSewa signature:
     *
     * total_amount,
     * transaction_uuid,
     * product_code
     */

    $signedFieldNames =
        'total_amount,transaction_uuid,product_code';


    $signatureString =
        'total_amount=' .
        number_format(
            $amount,
            2,
            '.',
            ''
        ) .

        ',transaction_uuid=' .
        $transactionUuid .

        ',product_code=' .
        ESEWA_MERCHANT_CODE;


    $signature =
        base64_encode(
            hash_hmac(
                'sha256',
                $signatureString,
                ESEWA_SECRET_KEY,
                true
            )
        );


    ?>


    <!DOCTYPE html>

    <html>

    <head>

        <title>
            Redirecting to eSewa...
        </title>

    </head>

    <body>

        <p>
            Redirecting to eSewa...
        </p>


        <form
            id="esewaForm"
            action="<?= htmlspecialchars(ESEWA_PAYMENT_URL) ?>"
            method="POST"
        >


        <input
            type="hidden"
            name="amount"
            value="<?= number_format($amount, 2, '.', '') ?>"
        >


        <input
            type="hidden"
            name="tax_amount"
            value="0"
        >


        <input
            type="hidden"
            name="total_amount"
            value="<?= number_format($amount, 2, '.', '') ?>"
        >


        <input
            type="hidden"
            name="transaction_uuid"
            value="<?= htmlspecialchars($transactionUuid) ?>"
        >


        <input
            type="hidden"
            name="product_code"
            value="<?= htmlspecialchars(ESEWA_MERCHANT_CODE) ?>"
        >


        <input
            type="hidden"
            name="product_service_charge"
            value="0"
        >


        <input
            type="hidden"
            name="product_delivery_charge"
            value="0"
        >


        <input
            type="hidden"
            name="success_url"
            value="<?= PAYMENT_BASE_URL ?>/esewa-success.php"
        >


        <input
            type="hidden"
            name="failure_url"
            value="<?= PAYMENT_BASE_URL ?>/payment-failed.php?method=esewa&booking_id=<?= $bookingId ?>"
        >


        <input
            type="hidden"
            name="signed_field_names"
            value="<?= $signedFieldNames ?>"
        >


        <input
            type="hidden"
            name="signature"
            value="<?= htmlspecialchars($signature) ?>"
        >


        </form>


        <script>

            document
                .getElementById('esewaForm')
                .submit();

        </script>


    </body>

    </html>


    <?php

    exit();

}

?>