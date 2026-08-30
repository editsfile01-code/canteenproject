<?php
session_start();

if (!isset($_SESSION['uropay_order'])) {
    die("No payment data found.");
}

$order = $_SESSION['uropay_order'];

$isMobile = preg_match('/Android|iPhone|iPad|iPod/i', $_SERVER['HTTP_USER_AGENT']);
?>

<!DOCTYPE html>
<html>
<head>

<title>UPI Payment</title>

<style>

body{
    font-family:Arial;
    background:#f2f2f2;
}

.box{
    width:420px;
    margin:40px auto;
    background:#fff;
    padding:25px;
    border-radius:12px;
    box-shadow:0 0 15px #ccc;
    text-align:center;
}

img{
    width:250px;
}

.pay-btn{

    display:inline-block;
    margin-top:20px;
    padding:15px 35px;
    background:#28a745;
    color:#fff;
    text-decoration:none;
    border-radius:8px;
    font-size:18px;
    font-weight:bold;

}

.pay-btn:hover{

    background:#218838;

}

.refresh{

    display:inline-block;
    margin-top:15px;
    color:#007bff;

}

</style>

</head>

<body>

<div class="box">

<h2>Scan QR Code</h2>

<img src="<?php echo $order['qrCode']; ?>">

<h3>
Amount : ₹<?php echo $order['amountInRupees']; ?>
</h3>

<p>
Status :
<b><?php echo $order['orderStatus']; ?></b>
</p>

<p>
Order ID :
<b><?php echo $order['uroPayOrderId']; ?></b>
</p>

<?php if($isMobile && !empty($order['upiString'])){ ?>

<a href="<?php echo htmlspecialchars($order['upiString']); ?>" class="pay-btn">
Pay using Google Pay / PhonePe / Paytm
</a>

<?php } ?>

<br>

<a href="check_payment.php" class="refresh">
Refresh Payment Status
</a>

</div>

</body>
</html>