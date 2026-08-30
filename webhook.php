<?php

/* =========================================================
   UROPAY WEBHOOK
   ========================================================= */

include("php/db.php");
include("config_uropay.php");


/* =========================================================
   READ RAW JSON
   ========================================================= */

$rawBody = file_get_contents("php://input");


if (!$rawBody) {

    http_response_code(400);

    echo "EMPTY";

    exit();
}


/* =========================================================
   LOG WEBHOOK
   ========================================================= */

$logFile = __DIR__ . "/webhook_log.txt";

file_put_contents(
    $logFile,
    "\n\n=============================\n" .
    date("Y-m-d H:i:s") .
    "\nRAW WEBHOOK:\n" .
    $rawBody .
    "\n=============================\n",
    FILE_APPEND
);


/* =========================================================
   DECODE JSON
   ========================================================= */

$data = json_decode(
    $rawBody,
    true
);


if (!is_array($data)) {

    http_response_code(400);

    file_put_contents(
        $logFile,
        "INVALID JSON\n",
        FILE_APPEND
    );

    echo "INVALID JSON";

    exit();
}


/* =========================================================
   LOG DECODED DATA
   ========================================================= */

file_put_contents(
    $logFile,
    "DECODED DATA:\n" .
    print_r($data, true) .
    "\n",
    FILE_APPEND
);


/* =========================================================
   GET WEBHOOK DATA
   ========================================================= */

/*
   Supports both:

   {
       "merchantOrderId": "...",
       "uroPayOrderId": "...",
       "orderStatus": "COMPLETED"
   }

   and:

   {
       "data": {
           "merchantOrderId": "...",
           "uroPayOrderId": "...",
           "orderStatus": "COMPLETED"
       }
   }
*/

$webhookData = $data;

if (
    isset($data['data']) &&
    is_array($data['data'])
) {

    $webhookData = $data['data'];
}


/* =========================================================
   GET MERCHANT ORDER ID
   ========================================================= */

$merchantOrderId =
    $webhookData['merchantOrderId']
    ?? $webhookData['merchant_order_id']
    ?? null;


/* =========================================================
   GET UROPAY ORDER ID
   ========================================================= */

$uroPayOrderId =
    $webhookData['uroPayOrderId']
    ?? $webhookData['uropayOrderId']
    ?? $webhookData['orderId']
    ?? null;


/* =========================================================
   GET PAYMENT STATUS
   ========================================================= */

$orderStatus =
    $webhookData['orderStatus']
    ?? $webhookData['status']
    ?? null;


/* =========================================================
   CHECK MERCHANT ORDER ID
   ========================================================= */

if (!$merchantOrderId) {

    file_put_contents(
        $logFile,
        "ERROR: merchantOrderId missing\n",
        FILE_APPEND
    );

    http_response_code(400);

    echo "MERCHANT ORDER ID MISSING";

    exit();
}


/* =========================================================
   CHECK STATUS
   ========================================================= */

if (!$orderStatus) {

    file_put_contents(
        $logFile,
        "ERROR: orderStatus missing\n",
        FILE_APPEND
    );

    http_response_code(400);

    echo "ORDER STATUS MISSING";

    exit();
}


/* =========================================================
   NORMALIZE STATUS
   ========================================================= */

$orderStatus = strtoupper(
    trim((string)$orderStatus)
);


/* =========================================================
   LOG IMPORTANT VALUES
   ========================================================= */

file_put_contents(
    $logFile,
    "Merchant Order ID: " .
    $merchantOrderId .
    "\nUroPay Order ID: " .
    ($uroPayOrderId ?? '-') .
    "\nOrder Status: " .
    $orderStatus .
    "\n",
    FILE_APPEND
);


/* =========================================================
   CONVERT UROPAY STATUS TO LOCAL STATUS
   ========================================================= */

if (
    $orderStatus === "COMPLETED" ||
    $orderStatus === "SUCCESS" ||
    $orderStatus === "PAID"
) {

    $localStatus = "Completed";

}

elseif (
    $orderStatus === "CANCELLED" ||
    $orderStatus === "CANCELED" ||
    $orderStatus === "FAILED"
) {

    $localStatus = "Cancelled";

}

else {

    $localStatus = "Pending";
}


/* =========================================================
   UPDATE ORDER
   ========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE orders
     SET
        status = ?,
        payment_id = COALESCE(NULLIF(?, ''), payment_id)
     WHERE merchant_order_id = ?
     LIMIT 1"
);


if (!$stmt) {

    file_put_contents(
        $logFile,
        "DATABASE PREPARE ERROR: " .
        mysqli_error($conn) .
        "\n",
        FILE_APPEND
    );

    http_response_code(500);

    echo "DATABASE ERROR";

    exit();
}


/* =========================================================
   PAYMENT ID
   ========================================================= */

$paymentId =
    $uroPayOrderId
    ? (string)$uroPayOrderId
    : "";


/* =========================================================
   BIND PARAMETERS
   ========================================================= */

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $localStatus,
    $paymentId,
    $merchantOrderId
);


/* =========================================================
   EXECUTE UPDATE
   ========================================================= */

if (!mysqli_stmt_execute($stmt)) {

    file_put_contents(
        $logFile,
        "DATABASE UPDATE ERROR: " .
        mysqli_stmt_error($stmt) .
        "\n",
        FILE_APPEND
    );

    mysqli_stmt_close($stmt);

    http_response_code(500);

    echo "UPDATE FAILED";

    exit();
}


/* =========================================================
   CHECK WHETHER ORDER WAS FOUND
   ========================================================= */

$affectedRows =
    mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);


/* =========================================================
   LOG RESULT
   ========================================================= */

file_put_contents(
    $logFile,
    "Local Status: " .
    $localStatus .
    "\nAffected Rows: " .
    $affectedRows .
    "\n",
    FILE_APPEND
);


/* =========================================================
   RESPONSE
   ========================================================= */

http_response_code(200);

echo "OK";

exit();

?>