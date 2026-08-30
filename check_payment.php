<?php

session_start();

include("php/db.php");

/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];


/* =========================================================
   CHECK LOCAL ORDER ID
   ========================================================= */

if (!isset($_SESSION['local_order_id'])) {
    die("No local order found.");
}

$localOrderId = (int)$_SESSION['local_order_id'];


/* =========================================================
   GET LOCAL ORDER
   ========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        user_id,
        status,
        payment_id,
        total_amount,
        payment_method
     FROM orders
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    die(
        "Database Prepare Error: " .
        htmlspecialchars(mysqli_error($conn))
    );
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $localOrderId
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   ORDER NOT FOUND
   ========================================================= */

if (!$order) {
    die("Order not found.");
}


/* =========================================================
   SECURITY CHECK
   ========================================================= */

if (
    (int)$order['user_id'] !==
    (int)$_SESSION['user_id']
) {
    die("Unauthorized order access.");
}


/* =========================================================
   GET LOCAL PAYMENT STATUS
   ========================================================= */

$status = strtoupper(
    trim(
        $order['status'] ?? 'PENDING'
    )
);


/* =========================================================
   PAYMENT COMPLETED
   ========================================================= */

if (
    $status === "COMPLETED" ||
    $status === "SUCCESS" ||
    $status === "SUCCESSFUL" ||
    $status === "PAID"
) {

    header(
        "Location: payment_success.php"
    );

    exit();
}


/* =========================================================
   PAYMENT FAILED / CANCELLED
   ========================================================= */

if (
    $status === "CANCELLED" ||
    $status === "CANCELED" ||
    $status === "FAILED"
) {

    header(
        "Location: payment_failed.php"
    );

    exit();
}


/* =========================================================
   PENDING / CREATED / OTHER STATUS
   ========================================================= */

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Checking Payment</title>

<!--
    Refresh every 5 seconds.

    Each refresh checks the LOCAL orders.status
    again. When webhook.php changes it to Completed,
    this page automatically redirects.
-->

<meta
    http-equiv="refresh"
    content="5"
>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family: Arial, Helvetica, sans-serif;

    background:
        linear-gradient(
            135deg,
            #f5f7fa,
            #e8f5e9
        );

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

}

.box {

    width: 450px;

    max-width: 92%;

    background: #ffffff;

    padding: 40px 30px;

    border-radius: 18px;

    text-align: center;

    box-shadow:
        0 15px 40px
        rgba(0, 0, 0, 0.12);

}

.icon {

    width: 70px;

    height: 70px;

    margin: 0 auto 20px;

    border-radius: 50%;

    background: #e8f5e9;

    display: flex;

    justify-content: center;

    align-items: center;

    font-size: 35px;

    animation: pulse 1.5s infinite;

}

h2 {

    margin: 10px 0;

    color: #222;

}

.status {

    margin: 20px 0;

    padding: 14px;

    border-radius: 10px;

    background: #fff8dc;

    color: #856404;

}

.status b {

    color: #d68910;

}

.spinner {

    width: 35px;

    height: 35px;

    margin: 20px auto;

    border: 4px solid #eeeeee;

    border-top: 4px solid #27ae60;

    border-radius: 50%;

    animation: spin 1s linear infinite;

}

.small {

    color: #777;

    font-size: 14px;

    line-height: 1.6;

}

@keyframes spin {

    100% {
        transform: rotate(360deg);
    }

}

@keyframes pulse {

    0%, 100% {
        transform: scale(1);
    }

    50% {
        transform: scale(1.08);
    }

}

</style>

</head>


<body>


<div class="box">


    <div class="icon">
        💳
    </div>


    <h2>
        Checking Payment
    </h2>


    <div class="status">

        Current Status:

        <b>
            <?php
            echo htmlspecialchars($status);
            ?>
        </b>

    </div>


    <div class="spinner"></div>


    <p class="small">

        We are checking your payment confirmation.

        <br>

        Please wait...

    </p>


    <p class="small">

        Order ID:

        <strong>
            #<?php echo $localOrderId; ?>
        </strong>

    </p>


</div>


</body>

</html>