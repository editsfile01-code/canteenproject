<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include("../php/db.php");

if(isset($_GET['id'])){

    $id = $_GET['id'];

    // Get image name
    $result = mysqli_query($conn, "SELECT image FROM products WHERE id='$id'");

    if(mysqli_num_rows($result) > 0){

        $row = mysqli_fetch_assoc($result);

        $image = "../uploads/" . $row['image'];

        // Delete image file
        if(file_exists($image)){
            unlink($image);
        }

        // Delete product
        mysqli_query($conn, "DELETE FROM products WHERE id='$id'");
    }

}

header("Location: products.php");
exit();
?>