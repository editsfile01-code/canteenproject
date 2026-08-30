<?php

session_start();

/* =========================================================
   ADMIN LOGIN
   ========================================================= */

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include("../php/db.php");


/* =========================================================
   UPDATE FOOD STATUS
   IMPORTANT:
   This does NOT change payment status.
   ========================================================= */

if (isset($_POST['update'])) {

    $id = (int)($_POST['id'] ?? 0);

    $foodStatus = trim(
        $_POST['food_status'] ?? 'Preparing'
    );

    $allowedFoodStatus = [
        'Preparing',
        'Ready',
        'Delivered'
    ];

    if (
        $id > 0 &&
        in_array($foodStatus, $allowedFoodStatus, true)
    ) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE orders
             SET food_status = ?
             WHERE id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $foodStatus,
                $id
            );

            mysqli_stmt_execute($stmt);

            mysqli_stmt_close($stmt);
        }
    }

    header("Location: orders.php");
    exit();
}


/* =========================================================
   GET ORDERS
   ========================================================= */

$result = mysqli_query(
    $conn,
    "SELECT
        orders.id,
        users.name AS customer_name,
        orders.total_amount,
        orders.payment_method,
        orders.payment_id,
        orders.status,
        orders.food_status,
        orders.order_date
     FROM orders
     LEFT JOIN users
        ON orders.user_id = users.id
     ORDER BY orders.id DESC"
);

if (!$result) {

    die(
        "Database Error: " .
        htmlspecialchars(mysqli_error($conn))
    );
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Manage Orders - College Canteen Admin</title>


<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f5f6fa;
    color: #222;
}


/* ==============================
   HEADER
   ============================== */

.header {
    width: 100%;
    min-height: 70px;

    background: linear-gradient(
        90deg,
        #6a11cb,
        #2575fc
    );

    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 0 35px;

    color: white;

    box-shadow:
        0 3px 12px rgba(0, 0, 0, 0.15);
}

.logo {
    font-size: 25px;
    font-weight: bold;
    white-space: nowrap;
}

.nav {
    display: flex;
    align-items: center;
    gap: 28px;
}

.nav a {
    color: white;
    text-decoration: none;
    font-weight: bold;
    font-size: 15px;
}

.nav a:hover {
    color: #ffeb3b;
}


/* ==============================
   MAIN
   ============================== */

.container {
    width: 95%;
    max-width: 1400px;

    margin: 35px auto;
}

.page-title {
    font-size: 28px;
    margin-bottom: 25px;
    color: #222;
}


/* ==============================
   TABLE
   ============================== */

.table-container {
    width: 100%;
    overflow-x: auto;

    background: white;

    border-radius: 15px;

    box-shadow:
        0 5px 20px rgba(0, 0, 0, 0.10);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1150px;
}

thead {
    background: linear-gradient(
        90deg,
        #ff4938,
        #df2370
    );

    color: white;
}

th {
    padding: 17px 14px;
    text-align: center;
    font-size: 15px;
}

td {
    padding: 15px 14px;
    text-align: center;
    border-bottom: 1px solid #eeeeee;
    font-size: 14px;
}

tbody tr:hover {
    background: #f8f9ff;
}


/* ==============================
   PAYMENT STATUS
   ============================== */

.status {
    display: inline-block;

    min-width: 105px;

    padding: 8px 14px;

    border-radius: 20px;

    font-weight: bold;

    text-transform: capitalize;
}

.status-completed {
    background: #d4edda;
    color: #16803c;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-cancelled {
    background: #f8d7da;
    color: #b02a37;
}

.status-failed {
    background: #f8d7da;
    color: #b02a37;
}

.status-processing {
    background: #cff4fc;
    color: #055160;
}


/* ==============================
   FOOD STATUS
   ============================== */

.food-status {
    display: inline-block;

    min-width: 100px;

    padding: 7px 12px;

    border-radius: 20px;

    font-weight: bold;
}

.food-preparing {
    background: #fff3cd;
    color: #856404;
}

.food-ready {
    background: #d4edda;
    color: #16803c;
}

.food-delivered {
    background: #cfe2ff;
    color: #084298;
}


/* ==============================
   UPDATE FORM
   ============================== */

.update-form {
    display: flex;

    align-items: center;

    justify-content: center;

    gap: 7px;

    flex-wrap: wrap;
}

.update-form select {
    padding: 8px 10px;

    border: 1px solid #ccc;

    border-radius: 6px;

    background: white;

    font-size: 13px;

    outline: none;

    cursor: pointer;
}

.update-form select:focus {
    border-color: #6a11cb;
}

.update-btn {
    padding: 8px 12px;

    border: none;

    border-radius: 6px;

    background: linear-gradient(
        90deg,
        #6a11cb,
        #2575fc
    );

    color: white;

    font-weight: bold;

    cursor: pointer;

    transition: .3s;
}

.update-btn:hover {
    transform: translateY(-2px);

    box-shadow:
        0 4px 10px rgba(0,0,0,.2);
}


/* ==============================
   EMPTY
   ============================== */

.empty {
    text-align: center;

    padding: 50px;

    color: #777;

    font-size: 18px;
}


/* ==============================
   RESPONSIVE
   ============================== */

@media (max-width: 900px) {

    .header {
        flex-direction: column;

        gap: 15px;

        padding: 20px;
    }

    .nav {
        flex-wrap: wrap;

        justify-content: center;

        gap: 15px;
    }

    .container {
        width: 94%;
    }

}

</style>

</head>


<body>


<!-- ==============================
     HEADER
     ============================== -->

<header class="header">

    <div class="logo">
        🍴 College Canteen Admin
    </div>

    <nav class="nav">

        <a href="dashboard.php">
            Dashboard
        </a>

        <a href="products.php">
            Products
        </a>

        <a href="customers.php">
            Customers
        </a>

        <a href="orders.php">
            Orders
        </a>

        <a href="reports.php">
            Reports
        </a>

        <a href="messages.php">
            Messages
        </a>

        <a href="logout.php">
            Logout
        </a>

    </nav>

</header>


<!-- ==============================
     MAIN CONTENT
     ============================== -->

<main class="container">

    <h1 class="page-title">
        Latest Orders
    </h1>


    <div class="table-container">

        <?php if (mysqli_num_rows($result) > 0): ?>

            <table>

                <thead>

                    <tr>

                        <th>
                            Order ID
                        </th>

                        <th>
                            Customer
                        </th>

                        <th>
                            Total Amount
                        </th>

                        <th>
                            Payment
                        </th>

                        <th>
                            Payment ID
                        </th>

                        <th>
                            Payment Status
                        </th>

                        <th>
                            Food Status
                        </th>

                        <th>
                            Date
                        </th>

                        <th>
                            Update
                        </th>

                    </tr>

                </thead>


                <tbody>

                <?php while ($order = mysqli_fetch_assoc($result)): ?>

                    <?php

                    /* ==============================
                       PAYMENT STATUS
                       ============================== */

                    $status = trim(
                        $order['status'] ?? 'Pending'
                    );

                    $statusClass = strtolower(
                        preg_replace(
                            '/[^a-zA-Z0-9]+/',
                            '-',
                            $status
                        )
                    );


                    /* ==============================
                       FOOD STATUS
                       ============================== */

                    $foodStatus = trim(
                        $order['food_status']
                        ?? 'Preparing'
                    );

                    $foodStatusClass = strtolower(
                        preg_replace(
                            '/[^a-zA-Z0-9]+/',
                            '-',
                            $foodStatus
                        )
                    );

                    ?>


                    <tr>


                        <!-- ORDER ID -->

                        <td>

                            <?php

                            echo (int)$order['id'];

                            ?>

                        </td>


                        <!-- CUSTOMER -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $order['customer_name']
                                ?? 'Unknown'
                            );

                            ?>

                        </td>


                        <!-- TOTAL -->

                        <td>

                            ₹<?php

                            echo number_format(
                                (float)$order['total_amount'],
                                2
                            );

                            ?>

                        </td>


                        <!-- PAYMENT METHOD -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $order['payment_method']
                                ?? '-'
                            );

                            ?>

                        </td>


                        <!-- PAYMENT ID -->

                        <td>

                            <?php

                            $paymentId =
                                $order['payment_id']
                                ?? '-';

                            echo htmlspecialchars(
                                $paymentId
                            );

                            ?>

                        </td>


                        <!-- PAYMENT STATUS -->

                        <td>

                            <span
                                class="status status-<?php

                                echo htmlspecialchars(
                                    $statusClass
                                );

                                ?>"
                            >

                                <?php

                                echo htmlspecialchars(
                                    $status
                                );

                                ?>

                            </span>

                        </td>


                        <!-- FOOD STATUS -->

                        <td>

                            <span
                                class="food-status food-<?php

                                echo htmlspecialchars(
                                    $foodStatusClass
                                );

                                ?>"
                            >

                                <?php

                                echo htmlspecialchars(
                                    $foodStatus
                                );

                                ?>

                            </span>

                        </td>


                        <!-- DATE -->

                        <td>

                            <?php

                            if (
                                !empty(
                                    $order['order_date']
                                )
                            ) {

                                echo htmlspecialchars(
                                    date(
                                        "Y-m-d H:i:s",
                                        strtotime(
                                            $order['order_date']
                                        )
                                    )
                                );

                            } else {

                                echo "-";

                            }

                            ?>

                        </td>


                        <!-- UPDATE FOOD STATUS -->

                        <td>

                            <form
                                method="POST"
                                class="update-form"
                            >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php

                                    echo (int)$order['id'];

                                    ?>"
                                >


                                <select
                                    name="food_status"
                                >

                                    <option
                                        value="Preparing"

                                        <?php

                                        echo $foodStatus === 'Preparing'
                                            ? 'selected'
                                            : '';

                                        ?>
                                    >
                                        Preparing
                                    </option>


                                    <option
                                        value="Ready"

                                        <?php

                                        echo $foodStatus === 'Ready'
                                            ? 'selected'
                                            : '';

                                        ?>
                                    >
                                        Ready
                                    </option>


                                    <option
                                        value="Delivered"

                                        <?php

                                        echo $foodStatus === 'Delivered'
                                            ? 'selected'
                                            : '';

                                        ?>
                                    >
                                        Delivered
                                    </option>

                                </select>


                                <button
                                    type="submit"
                                    name="update"
                                    class="update-btn"
                                >
                                    Update
                                </button>

                            </form>

                        </td>


                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                No orders found.
            </div>

        <?php endif; ?>

    </div>

</main>


</body>

</html>