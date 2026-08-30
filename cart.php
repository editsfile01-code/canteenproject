<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("php/db.php");

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Add Product
if (isset($_POST['add_cart'])) {

    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];

    if ($quantity < 1) {
        $quantity = 1;
    }

    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }

    header("Location: cart.php");
    exit();
}

// Update Quantity
if (isset($_POST['update'])) {

    foreach ($_POST['qty'] as $id => $qty) {

        $qty = (int)$qty;

        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
    }

    header("Location: cart.php");
    exit();
}

// Remove Item
if (isset($_GET['remove'])) {

    $id = (int)$_GET['remove'];

    unset($_SESSION['cart'][$id]);

    header("Location: cart.php");
    exit();
}

$total = 0;
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Shopping Cart</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>

<h2>🛒 Shopping Cart</h2>

<div>
<nav>

<a href="index.php">Home</a>

<a href="menu.php">Menu</a>

<a href="cart.php">Cart</a>

<a href="my_orders.php">My Orders</a>

<a href="contact.php">Contact</a>

<a href="logout.php">Logout</a>

</nav>
</div>

</header>

<div class="container">

<?php

if (count($_SESSION['cart']) == 0) {

echo "<div class='empty'>Your cart is empty.</div>";

} else {

?>

<form method="POST">

<table>

<tr>

<th>Image</th>

<th>Food</th>

<th>Price</th>

<th>Quantity</th>

<th>Subtotal</th>

<th>Action</th>

</tr>

<?php

foreach ($_SESSION['cart'] as $id => $qty) {

$product = mysqli_query($conn,"SELECT * FROM products WHERE id='$id'");

if(mysqli_num_rows($product)==0){
continue;
}

$row = mysqli_fetch_assoc($product);

$sub = $row['price'] * $qty;

$total += $sub;

?>

<tr>

<td>

<img src="uploads/<?php echo $row['image']; ?>"
width="80">

</td>

<td>

<?php echo htmlspecialchars($row['product_name']); ?>

</td>

<td>

₹<?php echo $row['price']; ?>

</td>

<td>

<input
type="number"
name="qty[<?php echo $id; ?>]"
value="<?php echo $qty; ?>"
min="1">

</td>

<td>

₹<?php echo $sub; ?>

</td>

<td>

<a class="remove"
href="cart.php?remove=<?php echo $id; ?>"
onclick="return confirm('Remove this item?')">

Remove

</a>

</td>

</tr>

<?php

}

?>

</table>

<br>

<button
name="update">

Update Cart

</button>

</form>

<div class="total">

Total : ₹<?php echo $total; ?>

</div>

<div class="checkout">

<a href="checkout.php">

Proceed to Checkout →

</a>

</div>

<?php

}

?>

</div>

</body>

</html>