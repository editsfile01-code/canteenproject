<?php

session_start();

?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<meta http-equiv="refresh" content="3;url=index.php">

<title>Payment Successful</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f5f7f9;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}

.box {
    width: 480px;
    background: white;
    padding: 40px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.success {
    color: #20b45a;
    font-size: 30px;
    font-weight: bold;
    margin-bottom: 15px;
}

.message {
    font-size: 18px;
    color: #333;
}

.loading {
    margin-top: 25px;
    color: #777;
    font-size: 14px;
}

</style>

</head>

<body>

<div class="box">

    <div class="success">
        ✓ Payment Successful
    </div>

    <div class="message">
        Your order has been confirmed.
    </div>

    <div class="loading">
        Redirecting to home page...
    </div>

</div>

</body>

</html>