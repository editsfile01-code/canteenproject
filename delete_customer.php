<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include("../php/db.php");

if(isset($_GET['id'])){

    $id = $_GET['id'];

    // Delete customer's orders first
    mysqli_query($conn,"DELETE FROM orders WHERE user_id='$id'");

    // Delete customer
    mysqli_query($conn,"DELETE FROM users WHERE id='$id'");
}

header("Location: customers.php");
exit();
?>