<?php
session_start();
include("php/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['cart']) || count($_SESSION['cart']) == 0) {
    die("Your cart is empty.");
}

$total = 0;

foreach ($_SESSION['cart'] as $product_id => $qty) {

    $product_id = (int)$product_id;
    $qty = (int)$qty;

    $query = mysqli_query($conn, "SELECT * FROM products WHERE id='$product_id'");

    if (mysqli_num_rows($query) > 0) {

        $row = mysqli_fetch_assoc($query);

        $total += ($row['price'] * $qty);
    }
}
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Checkout</title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Arial,sans-serif;
}

body{
background:#f4f4f4;
}

.box{

width:450px;

margin:60px auto;

background:#fff;

padding:30px;

border-radius:10px;

box-shadow:0 0 15px rgba(0,0,0,.2);

}

h2{

text-align:center;

margin-bottom:25px;

}

.total{

font-size:30px;

font-weight:bold;

color:green;

text-align:center;

margin:30px 0;

}

.payment{

margin:20px 0;

padding:15px;

background:#f8f8f8;

border-radius:8px;

}

.payment h3{

margin-bottom:10px;

}

button{

width:100%;

padding:15px;

border:none;

background:#28a745;

color:white;

font-size:18px;

cursor:pointer;

border-radius:6px;

}

button:hover{

background:#218838;

}

.back{

display:block;

margin-top:20px;

text-align:center;

text-decoration:none;

color:#555;

}

</style>

</head>

<body>

<div class="box">

<h2>Checkout</h2>

<div class="total">

₹<?php echo number_format($total,2); ?>

</div>

<div class="payment">

<h3>Payment Method</h3>

<p>📱 UroPay Secure UPI Payment</p>

</div>

<form action="create_order.php" method="POST">

<input
type="hidden"
name="amount"
value="<?php echo $total; ?>">

<button type="submit">

Proceed To UroPay

</button>

</form>

<a href="cart.php" class="back">

← Back To Cart

</a>

</div>

</body>

</html>