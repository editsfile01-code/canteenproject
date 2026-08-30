<?php
session_start();
include("php/db.php");

$message = "";

if(isset($_POST['register'])){

    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $regno = mysqli_real_escape_string($conn, trim($_POST['regno']));
    $department = mysqli_real_escape_string($conn, trim($_POST['department']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    if($name=="" || $regno=="" || $department=="" || $email=="" || $password==""){

        $message = "<p style='color:red;'>All fields are required.</p>";

    }else{

        $check = mysqli_query($conn,"SELECT * FROM users WHERE email='$email' OR regno='$regno'");

        if(mysqli_num_rows($check)>0){

            $message = "<p style='color:red;'>Email or Register Number already exists.</p>";

        }else{

            $sql = "INSERT INTO users(name,regno,department,email,password)
                    VALUES('$name','$regno','$department','$email','$password')";

            if(mysqli_query($conn,$sql)){

                $message = "<p style='color:green;'>Registration Successful. <a href='login.php'>Login Here</a></p>";

            }else{

                $message = "<p style='color:red;'>Registration Failed.</p>";

            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Registration</title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Arial,Helvetica,sans-serif;
}

body{
background:#f4f6f9;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}

.container{
width:420px;
background:#fff;
padding:30px;
border-radius:10px;
box-shadow:0 0 10px rgba(0,0,0,.2);
}

h2{
text-align:center;
margin-bottom:20px;
color:#2c3e50;
}

.form-group{
margin-bottom:15px;
}

label{
display:block;
margin-bottom:5px;
font-weight:bold;
}

input{
width:100%;
padding:10px;
border:1px solid #ccc;
border-radius:5px;
}

button{
width:100%;
padding:12px;
background:#27ae60;
color:white;
border:none;
border-radius:5px;
font-size:16px;
cursor:pointer;
}

button:hover{
background:#219150;
}

.login-link{
text-align:center;
margin-top:15px;
}

</style>

</head>

<body>

<div class="container">

<h2>Student Registration</h2>

<?php echo $message; ?>

<form method="POST">

<div class="form-group">
<label>Student Name</label>
<input type="text" name="name" required>
</div>

<div class="form-group">
<label>Register Number</label>
<input type="text" name="regno" required>
</div>

<div class="form-group">
    <label>Department</label>

    <select name="department" required>
        <option value="">-- Select Department --</option>
        <option value="BCA">BCA</option>
        <option value="B.Com">B.Com</option>
        <option value="B.Com A&F">B.Com A&F</option>
        <option value="B.Com CA">B.Com CA</option>
        <option value="B.Sc Computer Science">B.Sc Computer Science</option>
        <option value="B.Sc Information Technology">B.Sc Information Technology</option>
        <option value="BBA">BBA</option>
        <option value="BA English">BA English</option>
        <option value="BA Tamil">BA Tamil</option>
        <option value="MCA">MCA</option>
        <option value="M.Com">M.Com</option>
        <option value="MBA">MBA</option>
    </select>
</div>
<div class="form-group">
<label>Email</label>
<input type="email" name="email" required>
</div>

<div class="form-group">
<label>Password</label>
<input type="password" name="password" required>
</div>

<button type="submit" name="register">Register</button>

</form>

<div class="login-link">
Already have an account?
<a href="login.php">Login</a>
</div>

</div>

</body>
</html>