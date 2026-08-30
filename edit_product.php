<?php
session_start();

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}

include("../php/db.php");

$id = $_GET['id'];

$result = mysqli_query($conn,"SELECT * FROM products WHERE id='$id'");
$row = mysqli_fetch_assoc($result);

$message="";

if(isset($_POST['update'])){

$product_name = $_POST['product_name'];
$description = $_POST['description'];
$price = $_POST['price'];
$status = $_POST['status'];

$image = $row['image'];

if($_FILES['image']['name']!=""){

$image = $_FILES['image']['name'];

$tmp = $_FILES['image']['tmp_name'];

move_uploaded_file($tmp,"../uploads/".$image);

}

$sql="UPDATE products SET

product_name='$product_name',
description='$description',
price='$price',
image='$image',
status='$status'

WHERE id='$id'";

if(mysqli_query($conn,$sql)){

header("Location: products.php");
exit();

}else{

$message="Update Failed";

}

}
?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Product</title>

<link rel="stylesheet" href="../css/style.css">

<style>

body{
font-family:Arial;
background:#f4f4f4;
}

.container{
width:500px;
margin:40px auto;
background:white;
padding:25px;
box-shadow:0 0 10px gray;
}

input,textarea,select{
width:100%;
padding:10px;
margin:10px 0;
}

button{
width:100%;
padding:10px;
background:#007bff;
color:white;
border:none;
cursor:pointer;
}

img{
width:120px;
height:120px;
object-fit:cover;
margin-bottom:10px;
}

</style>

</head>

<body>

<div class="container">

<h2>Edit Product</h2>

<form method="POST" enctype="multipart/form-data">

<input
type="text"
name="product_name"
value="<?php echo $row['product_name'];?>"
required>

<textarea
name="description"
required><?php echo $row['description'];?></textarea>

<input
type="number"
name="price"
value="<?php echo $row['price'];?>"
required>

<select name="status">

<option
<?php if($row['status']=="Available") echo "selected";?>>

Available

</option>

<option
<?php if($row['status']=="Out of Stock") echo "selected";?>>

Out of Stock

</option>

</select>

<img src="../uploads/<?php echo $row['image'];?>">

<input
type="file"
name="image">

<button
type="submit"
name="update">

Update Product

</button>

</form>

<br>

<a href="products.php">

← Back

</a>

<p style="color:red;">

<?php echo $message; ?>

</p>

</div>

</body>

</html>