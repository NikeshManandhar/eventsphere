<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/config/payment-config.php';


if (!isLoggedIn()) {

    header("Location: login.php");
    exit();

}


$userId =
    (int)$_SESSION['user_id'];


/* =====================================================
   eSEWA RESPONSE
===================================================== */

$encodedData =
    isset($_GET['data'])
    ? $_GET['data']
    : '';


if ($encodedData === '') {

    header(
        "Location: payment-failed.php"
    );

    exit();

}


/* =====================================================
   DECODE BASE64 JSON
===================================================== */

$json =
    base64_decode(
        $encodedData,
        true
    );


if ($json === false) {

    header(
        "Location: payment-failed.php"
    );

    exit();

}


$response =
    json_decode(
        $json,
        true
    );


if (
    !is_array($response)
) {

    header(
        "Location: payment-failed.php"
    );

    exit();

}


/* =====================================================
   RESPONSE VALUES
===================================================== */

$transactionCode =
    $response['transaction_code'] ?? '';


$status =
    $response['status'] ?? '';


$totalAmount =
    (float)(
        $response['total_amount'] ?? 0
    );


$transactionUuid =
    $response['transaction_uuid'] ?? '';


$productCode =
    $response['product_code'] ?? '';


$signedFieldNames =
    $response['signed_field_names'] ?? '';


$receivedSignature =
    $response['signature'] ?? '';


/* =====================================================
   VERIFY PRODUCT
===================================================== */

if (
    $productCode !==
    ESEWA_MERCHANT_CODE
) {

    die(
        "Invalid eSewa merchant code."
    );

}


/* =====================================================
   VERIFY SIGNATURE
===================================================== */

$fields =
    explode(
        ',',
        $signedFieldNames
    );


$values = [];


foreach ($fields as $field) {

    if (
        !array_key_exists(
            $field,
            $response
        )
    ) {

        die(
            "Invalid eSewa response."
        );

    }

    $values[] =
        $field .
        '=' .
        $response[$field];

}


$signatureMessage =
    implode(
        ',',
        $values
    );


$expectedSignature =
    base64_encode(
        hash_hmac(
            'sha256',
            $signatureMessage,
            ESEWA_SECRET_KEY,
            true
        )
    );


if (
    !hash_equals(
        $expectedSignature,
        $receivedSignature
    )
) {

    die(
        "Invalid eSewa signature."
    );

}


/* =====================================================
   STATUS
===================================================== */

if (
    strtoupper($status) !== 'COMPLETE'
) {

    header(
        "Location: payment-failed.php"
    );

    exit();

}


/* =====================================================
   FIND BOOKING
===================================================== */

$stmt = $conn->prepare("

    SELECT

        id,
        total_amount

    FROM bookings

    WHERE transaction_id = ?

      AND user_id = ?

            AND booking_status = 'Payment Required'

            AND payment_status <> 'Paid'

    LIMIT 1

");


$stmt->bind_param(
    "si",
    $transactionUuid,
    $userId
);


$stmt->execute();

$result =
    $stmt->get_result();


if ($result->num_rows === 0) {

    die(
        "Booking not found."
    );

}


$booking =
    $result->fetch_assoc();


$stmt->close();


$bookingId =
    (int)$booking['id'];


/* =====================================================
   VERIFY AMOUNT
===================================================== */

$expectedAmount =
    (float)$booking['total_amount'];


if (
    abs(
        $expectedAmount -
        $totalAmount
    ) > 0.01
) {

    die(
        "Payment amount mismatch."
    );

}


/* =====================================================
   STATUS VERIFICATION API
===================================================== */

$verifyUrl =
    ESEWA_STATUS_URL .
    '?product_code=' .
    urlencode(
        ESEWA_MERCHANT_CODE
    ) .
    '&total_amount=' .
    urlencode(
        number_format(
            $totalAmount,
            2,
            '.',
            ''
        )
    ) .
    '&transaction_uuid=' .
    urlencode(
        $transactionUuid
    );


$ch =
    curl_init(
        $verifyUrl
    );


curl_setopt_array(
    $ch,
    [

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_HTTPGET => true,

        CURLOPT_TIMEOUT => 30,

    ]
);


$verificationResponse =
    curl_exec($ch);


$httpCode =
    curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );


curl_close($ch);


$verification =
    json_decode(
        $verificationResponse,
        true
    );


if (

    $httpCode >= 400 ||

    !is_array($verification) ||

    strtoupper(
        $verification['status'] ?? ''
    ) !== 'COMPLETE'

) {

    header(
        "Location: payment-failed.php?booking_id=" .
        $bookingId .
        "&method=esewa"
    );

    exit();

}


/* =====================================================
   MARK PAID
===================================================== */

$stmt = $conn->prepare("

    UPDATE bookings

    SET

        payment_method = 'esewa',

        payment_status = 'Paid',

        booking_status = 'Confirmed',

        transaction_id = ?

    WHERE id = ?

      AND user_id = ?

");


$stmt->bind_param(
    "sii",
    $transactionCode,
    $bookingId,
    $userId
);


$stmt->execute();
$stmt->close();

upsert_payment_record(
    $conn,
    $bookingId,
    $userId,
    $expectedAmount,
    'esewa',
    'Paid',
    $transactionCode,
    json_encode($verification, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);

header(
    "Location: payment-success.php?booking_id=" .
    $bookingId
);

exit();

?>