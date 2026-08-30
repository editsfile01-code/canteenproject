<?php

session_start();

include("php/db.php");
include("config_uropay.php");


/* ==============================
   CHECK LOGIN
   ============================== */

if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];


/* ==============================
   CHECK CART
   ============================== */

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {

    die("Your cart is empty.");
}


/* ==============================
   CALCULATE CART TOTAL
   ============================== */

$total = 0.00;

foreach ($_SESSION['cart'] as $id => $qty) {

    $id  = (int)$id;
    $qty = (int)$qty;

    if ($id <= 0 || $qty <= 0) {
        continue;
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT price
         FROM products
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {

        die(
            "Database error: " .
            htmlspecialchars(mysqli_error($conn))
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (
        $result &&
        mysqli_num_rows($result) > 0
    ) {

        $product =
            mysqli_fetch_assoc($result);

        $price =
            (float)$product['price'];

        $total +=
            $price * $qty;
    }

    mysqli_stmt_close($stmt);
}


/* ==============================
   GST
   ============================== */

$gst =
    round(
        $total * 0.05,
        2
    );


/* ==============================
   GRAND TOTAL
   ============================== */

$grandTotal =
    round(
        $total + $gst,
        2
    );


if ($grandTotal <= 0) {

    die("Invalid order amount.");
}


/* ==============================
   CUSTOMER INFORMATION
   ============================== */

$customerName =
    $_SESSION['user_name']
    ?? "Customer";

$customerEmail =
    $_SESSION['user_email']
    ?? "";


/* ==============================
   CREATE UNIQUE MERCHANT ORDER ID
   ============================== */

$merchantOrderId =
    "CANTEEN" .
    date("YmdHis") .
    rand(1000, 9999);


/* ==============================
   UROPAY AMOUNT
   ============================== */

$amount =
    (float)$grandTotal;


/* ==============================
   SECRET HASH
   ============================== */

$secretHash =
    hash(
        "sha512",
        UROPAY_SECRET
    );


/* ==============================
   REQUEST DATA
   ============================== */

$data = [

    "amount" =>
        $amount,

    "merchantOrderId" =>
        (string)$merchantOrderId,

    "customerName" =>
        (string)$customerName,

    "customerEmail" =>
        (string)$customerEmail,

    "transactionNote" =>
        "College Canteen Order " .
        $merchantOrderId,

    "notes" => [

        "user_id" =>
            (string)$user_id,

        "gst" =>
            (string)$gst,

        "total" =>
            (string)$total
    ]
];


/* ==============================
   JSON
   ============================== */

$json =
    json_encode(
        $data,
        JSON_UNESCAPED_SLASHES |
        JSON_UNESCAPED_UNICODE |
        JSON_PRESERVE_ZERO_FRACTION
    );


if ($json === false) {

    die(
        "JSON Error: " .
        htmlspecialchars(
            json_last_error_msg()
        )
    );
}


/* ==============================
   CURL
   ============================== */

$ch = curl_init();

curl_setopt_array(
    $ch,
    [

        CURLOPT_URL =>
            UROPAY_API_URL .
            "/order/generate",

        CURLOPT_RETURNTRANSFER =>
            true,

        CURLOPT_POST =>
            true,

        CURLOPT_POSTFIELDS =>
            $json,

        CURLOPT_HTTPHEADER => [

            "Content-Type: application/json",

            "Accept: application/json",

            "X-API-KEY: " .
                UROPAY_API_KEY,

            "Authorization: Bearer " .
                $secretHash
        ],

        CURLOPT_CONNECTTIMEOUT =>
            15,

        CURLOPT_TIMEOUT =>
            60
    ]
);


/* ==============================
   EXECUTE
   ============================== */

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


/* ==============================
   CURL ERROR
   ============================== */

if ($curlError) {

    die(
        "<h2>Connection Error</h2>" .
        "<pre>" .
        htmlspecialchars($curlError) .
        "</pre>"
    );
}


/* ==============================
   DECODE RESPONSE
   ============================== */

$result =
    json_decode(
        $response,
        true
    );


/* ==============================
   API ERROR
   ============================== */

if (
    $httpCode < 200 ||
    $httpCode >= 300 ||
    !is_array($result)
) {

    echo "<h2>UroPay API Error</h2>";

    echo "<h3>HTTP Status: " .
        htmlspecialchars(
            (string)$httpCode
        ) .
        "</h3>";

    echo "<h3>Request Sent</h3>";

    echo "<pre>";
    echo htmlspecialchars($json);
    echo "</pre>";

    echo "<h3>API Response</h3>";

    echo "<pre>";
    echo htmlspecialchars($response);
    echo "</pre>";

    exit();
}


/* ==============================
   CHECK API ERROR RESPONSE
   ============================== */

if (
    isset($result['code']) &&
    (int)$result['code'] !== 200 &&
    !isset($result['data'])
) {

    echo "<h2>UroPay API Error</h2>";

    echo "<pre>";

    echo htmlspecialchars(
        json_encode(
            $result,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_SLASHES
        )
    );

    echo "</pre>";

    exit();
}


/* ==============================
   GET UROPAY DATA
   ============================== */

$uroPayData =
    $result['data']
    ?? [];


$uroPayOrderId =
    $uroPayData['uroPayOrderId']
    ?? $uroPayData['orderId']
    ?? null;


$qrCode =
    $uroPayData['qrCode']
    ?? null;


$orderStatus =
    $uroPayData['orderStatus']
    ?? "CREATED";


/* ==============================
   CHECK UROPAY ORDER ID
   ============================== */

if (!$uroPayOrderId) {

    echo "<h2>UroPay Error</h2>";

    echo "<p>
        UroPay order ID was not returned.
    </p>";

    echo "<pre>";

    echo htmlspecialchars(
        json_encode(
            $result,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_SLASHES
        )
    );

    echo "</pre>";

    exit();
}


/* ==============================
   SAVE PAYMENT INFORMATION
   ============================== */

$_SESSION['merchant_order_id'] =
    $merchantOrderId;

$_SESSION['uropay_order_id'] =
    $uroPayOrderId;

$_SESSION['order_amount'] =
    $grandTotal;

$_SESSION['uropay_qr'] =
    $qrCode;


/* ==============================
   SAVE COMPLETE UROPAY SESSION
   ============================== */

$_SESSION['uropay_order'] = [

    "uroPayOrderId" =>
        $uroPayOrderId,

    "merchantOrderId" =>
        $merchantOrderId,

    "amount" =>
        $grandTotal,

    "orderStatus" =>
        $orderStatus,

    "qrCode" =>
        $qrCode
];


/* ==============================
   INSERT LOCAL ORDER
   ============================== */

$paymentMethod =
    "UroPay";


$paymentId =
    (string)$uroPayOrderId;


$status =
    "Pending";


$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO orders
    (
        user_id,
        total_amount,
        payment_id,
        merchant_order_id,
        payment_method,
        status,
        order_date
    )
    VALUES (?, ?, ?, ?, ?, ?, NOW())"
);

if (!$stmt) {
    die(
        "Database Prepare Error: " .
        htmlspecialchars(mysqli_error($conn))
    );
}

mysqli_stmt_bind_param(
    $stmt,
    "idssss",
    $user_id,
    $grandTotal,
    $paymentId,
    $merchantOrderId,
    $paymentMethod,
    $status
);

if (!mysqli_stmt_execute($stmt)) {
    die(
        "Database Insert Error: " .
        htmlspecialchars(mysqli_stmt_error($stmt))
    );
}

$localOrderId = mysqli_insert_id($conn);

mysqli_stmt_close($stmt);


/* ==============================
   IMPORTANT SESSION IDs
   ============================== */

/*
   This is YOUR MySQL orders.id
*/

$_SESSION['local_order_id'] =
    $localOrderId;


/*
   This is UroPay's order ID
*/

$_SESSION['uropay_order_id'] =
    $uroPayOrderId;


/*
   Keep merchant order ID too
*/

$_SESSION['merchant_order_id'] =
    $merchantOrderId;


/* ==============================
   REDIRECT TO PAYMENT PAGE
   ============================== */

header(
    "Location: uropay_payment.php"
);

exit();

?>