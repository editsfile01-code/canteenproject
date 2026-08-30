<?php

session_start();

include("php/db.php");
include("config_uropay.php");

header("Content-Type: application/json");

/*
|--------------------------------------------------------------------------
| CHECK SESSION
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['uropay_order_id']) ||
    !isset($_SESSION['local_order_id'])
) {
    echo json_encode([
        "success" => false,
        "message" => "Payment session not found."
    ]);
    exit();
}


/*
|--------------------------------------------------------------------------
| GET UROPAY ORDER ID
|--------------------------------------------------------------------------
*/

$uroPayOrderId = $_SESSION['uropay_order_id'];

if (
    isset($_GET['order_id']) &&
    $_GET['order_id'] !== $uroPayOrderId
) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid order."
    ]);
    exit();
}


/*
|--------------------------------------------------------------------------
| LOCAL ORDER ID
|--------------------------------------------------------------------------
*/

$localOrderId = (int)$_SESSION['local_order_id'];


/*
|--------------------------------------------------------------------------
| UROPAY STATUS API
|--------------------------------------------------------------------------
*/

$url =
    UROPAY_API_URL .
    "/order/status/" .
    rawurlencode($uroPayOrderId);


$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $url);

curl_setopt(
    $ch,
    CURLOPT_RETURNTRANSFER,
    true
);

curl_setopt(
    $ch,
    CURLOPT_TIMEOUT,
    15
);

curl_setopt(
    $ch,
    CURLOPT_HTTPHEADER,
    [
        "Accept: application/json",
        "Content-Type: application/json",
        "X-API-KEY: " . UROPAY_API_KEY
    ]
);


$response = curl_exec($ch);

$curlError = curl_error($ch);

$httpCode = curl_getinfo(
    $ch,
    CURLINFO_HTTP_CODE
);

curl_close($ch);


/*
|--------------------------------------------------------------------------
| CURL ERROR
|--------------------------------------------------------------------------
*/

if ($response === false || $curlError) {

    echo json_encode([
        "success" => false,
        "status" => "UNKNOWN",
        "message" => "Unable to contact UroPay.",
        "error" => $curlError
    ]);

    exit();
}


/*
|--------------------------------------------------------------------------
| DECODE UROPAY RESPONSE
|--------------------------------------------------------------------------
*/

$result = json_decode(
    $response,
    true
);


if (!is_array($result)) {

    echo json_encode([
        "success" => false,
        "status" => "UNKNOWN",
        "message" => "Invalid response from UroPay.",
        "http_code" => $httpCode
    ]);

    exit();
}


/*
|--------------------------------------------------------------------------
| GET UROPAY STATUS
|--------------------------------------------------------------------------
*/

$uroStatus = "";


/*
| Most likely location
*/

if (
    isset($result['data']) &&
    is_array($result['data']) &&
    isset($result['data']['orderStatus'])
) {

    $uroStatus = $result['data']['orderStatus'];

}


/*
| Alternative locations
*/

elseif (
    isset($result['data']) &&
    is_array($result['data']) &&
    isset($result['data']['status'])
) {

    $uroStatus = $result['data']['status'];

}

elseif (isset($result['orderStatus'])) {

    $uroStatus = $result['orderStatus'];

}

elseif (isset($result['status'])) {

    $uroStatus = $result['status'];

}


/*
|--------------------------------------------------------------------------
| NORMALIZE STATUS
|--------------------------------------------------------------------------
*/

$uroStatus = strtoupper(
    trim(
        (string)$uroStatus
    )
);


/*
|--------------------------------------------------------------------------
| DETERMINE LOCAL STATUS
|--------------------------------------------------------------------------
*/

$localStatus = "Pending";


/*
|--------------------------------------------------------------------------
| SUCCESS PAYMENT
|--------------------------------------------------------------------------
*/

if (
    in_array(
        $uroStatus,
        [
            "COMPLETED",
            "SUCCESS",
            "SUCCESSFUL",
            "PAID",
            "PAYMENT_SUCCESS",
            "PAYMENT_COMPLETED",
            "TRANSACTION_SUCCESS",
            "TRANSACTION_COMPLETED",
            "CAPTURED"
        ],
        true
    )
) {

    $localStatus = "Completed";

}


/*
|--------------------------------------------------------------------------
| FAILED PAYMENT
|--------------------------------------------------------------------------
*/

elseif (
    in_array(
        $uroStatus,
        [
            "FAILED",
            "FAILURE",
            "PAYMENT_FAILED",
            "TRANSACTION_FAILED",
            "CANCELLED",
            "CANCELED",
            "PAYMENT_CANCELLED",
            "PAYMENT_CANCELED",
            "EXPIRED",
            "REJECTED"
        ],
        true
    )
) {

    $localStatus = "Cancelled";

}


/*
|--------------------------------------------------------------------------
| PENDING PAYMENT
|--------------------------------------------------------------------------
*/

else {

    $localStatus = "Pending";

}


/*
|--------------------------------------------------------------------------
| PAYMENT ID
|--------------------------------------------------------------------------
|
| Keep UroPay order ID as fallback.
| If UroPay gives transaction/reference ID,
| save that instead.
|
*/

$paymentId = $uroPayOrderId;


if (
    isset($result['data']) &&
    is_array($result['data'])
) {

    if (!empty($result['data']['referenceNumber'])) {

        $paymentId =
            $result['data']['referenceNumber'];

    }

    elseif (!empty($result['data']['transactionId'])) {

        $paymentId =
            $result['data']['transactionId'];

    }

    elseif (!empty($result['data']['utr'])) {

        $paymentId =
            $result['data']['utr'];

    }

}


/*
|--------------------------------------------------------------------------
| UPDATE DATABASE
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "UPDATE orders
     SET
        status = ?,
        payment_id = ?
     WHERE id = ?
     LIMIT 1"
);


if (!$stmt) {

    echo json_encode([
        "success" => false,
        "status" => $uroStatus,
        "message" => "Database prepare error.",
        "error" => mysqli_error($conn)
    ]);

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "ssi",
    $localStatus,
    $paymentId,
    $localOrderId
);


if (!mysqli_stmt_execute($stmt)) {

    $error =
        mysqli_stmt_error($stmt);

    mysqli_stmt_close($stmt);

    echo json_encode([
        "success" => false,
        "status" => $uroStatus,
        "message" => "Database update failed.",
        "error" => $error
    ]);

    exit();

}


mysqli_stmt_close($stmt);


/*
|--------------------------------------------------------------------------
| RETURN RESULT TO JAVASCRIPT
|--------------------------------------------------------------------------
*/

echo json_encode([

    "success" => true,

    "uropay_status" => $uroStatus,

    "status" => $localStatus,

    "local_order_id" => $localOrderId,

    "uropay_order_id" => $uroPayOrderId,

    "payment_id" => $paymentId

]);

exit();

?>