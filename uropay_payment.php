<?php

session_start();

if (
    !isset($_SESSION['uropay_order_id']) ||
    !isset($_SESSION['order_amount']) ||
    !isset($_SESSION['local_order_id'])
) {

    die("Payment session not found.");

}


$uroPayOrderId =
    $_SESSION['uropay_order_id'];

$amount =
    $_SESSION['order_amount'];

$qrCode =
    $_SESSION['uropay_qr'] ?? "";

$localOrderId =
    (int)$_SESSION['local_order_id'];

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>UroPay Payment</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        sans-serif;

    background:
        linear-gradient(
            135deg,
            #f5f7fa,
            #e8f5e9
        );

    display: flex;

    justify-content: center;

    align-items: center;

    min-height: 100vh;

}

.box {

    width: 420px;

    max-width: 92%;

    background: white;

    padding: 35px;

    border-radius: 18px;

    text-align: center;

    box-shadow:
        0 10px 35px
        rgba(0,0,0,.15);

    animation:
        fadeIn .6s ease;

}

@keyframes fadeIn {

    from {

        opacity: 0;

        transform:
            translateY(20px);

    }

    to {

        opacity: 1;

        transform:
            translateY(0);

    }

}

h1 {

    margin-bottom: 20px;

}

.qr {

    width: 280px;

    max-width: 100%;

    display: block;

    margin: 20px auto;

    border-radius: 10px;

}

.amount {

    font-size: 24px;

    font-weight: bold;

    color: #27ae60;

    margin: 15px;

}

.order {

    color: #555;

    margin: 15px;

}

.status-box {

    margin-top: 20px;

    padding: 15px;

    border-radius: 10px;

    background: #fff8e1;

    color: #856404;

    font-weight: bold;

}

.status-box.success {

    background: #d4edda;

    color: #155724;

}

.status-box.failed {

    background: #f8d7da;

    color: #721c24;

}

.loader {

    width: 25px;

    height: 25px;

    margin: 10px auto;

    border: 4px solid #ddd;

    border-top:
        4px solid #27ae60;

    border-radius: 50%;

    animation:
        spin 1s linear infinite;

}

@keyframes spin {

    100% {

        transform:
            rotate(360deg);

    }

}

.cancel {

    display: block;

    margin-top: 20px;

    color: #e74c3c;

    text-decoration: none;

    font-weight: bold;

}

</style>

</head>

<body>

<div class="box">

<h1>
📱 Scan & Pay
</h1>


<?php if (!empty($qrCode)) { ?>

<img
    src="<?php echo htmlspecialchars($qrCode); ?>"
    class="qr"
    alt="UroPay QR Code"
>

<?php } else { ?>

<p>
QR Code was not returned by UroPay.
</p>

<?php } ?>


<div class="amount">

₹<?php
echo number_format(
    (float)$amount,
    2
);
?>

</div>


<div class="order">

Order ID:

<strong>

<?php
echo htmlspecialchars(
    $uroPayOrderId
);
?>

</strong>

</div>


<p>

Scan the QR code using
your UPI application.

</p>


<div
    id="statusBox"
    class="status-box"
>

<div class="loader"></div>

Waiting for payment...

<br>

Checking automatically.

</div>


<a
    href="payment_failed.php"
    class="cancel"
>

Cancel Payment

</a>

</div>


<script>

/*
|--------------------------------------------------------------------------
| AUTOMATIC PAYMENT CHECK
|--------------------------------------------------------------------------
*/

const orderId =
    <?php echo json_encode($uroPayOrderId); ?>;


let checking = false;


async function checkPayment() {

    if (checking) {
        return;
    }

    checking = true;

    try {

        const response =
            await fetch(
                "check_uropay_status.php?order_id="
                + encodeURIComponent(orderId)
                + "&t="
                + Date.now(),
                {
                    method: "GET",
                    cache: "no-store"
                }
            );


        const data =
            await response.json();


        console.log(
            "UroPay status:",
            data
        );


        if (
            data.success &&
            data.status === "Completed"
        ) {

            const box =
                document.getElementById(
                    "statusBox"
                );


            box.className =
                "status-box success";


            box.innerHTML =
                "✅ Payment Completed!<br>" +
                "Redirecting...";


            /*
            | Give database a moment to save
            */

            setTimeout(
                function() {

                    window.location.href =
                        "payment_success.php";

                },
                1000
            );


            return;

        }


        if (
            data.success &&
            data.status === "Cancelled"
        ) {

            const box =
                document.getElementById(
                    "statusBox"
                );


            box.className =
                "status-box failed";


            box.innerHTML =
                "❌ Payment Failed or Cancelled.";


            setTimeout(
                function() {

                    window.location.href =
                        "payment_failed.php";

                },
                1500
            );


            return;

        }


    }

    catch (error) {

        console.error(
            "Payment check error:",
            error
        );

    }

    finally {

        checking = false;

    }

}


/*
|--------------------------------------------------------------------------
| CHECK IMMEDIATELY
|--------------------------------------------------------------------------
*/

checkPayment();


/*
|--------------------------------------------------------------------------
| CHECK EVERY 3 SECONDS
|--------------------------------------------------------------------------
*/

setInterval(
    checkPayment,
    3000
);

</script>

</body>

</html>