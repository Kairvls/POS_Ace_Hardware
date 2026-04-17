<?php
session_start();
require_once "config/database.php";

$error = ""; 

if(isset($_POST['login'])) {

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    $user = mysqli_fetch_assoc($query);

    if($user && password_verify($password, $user['password'])) {

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['username'] = $user['username']; // ✅ ADD THIS

        if($user['role'] == 'admin') {
            header("Location: admin/index.php");
        } else {
            header("Location: cashier/dashboard.php");
        }
        exit();

    } else {
        $error = "Invalid Credentials"; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ace Hardware Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        body, html {
            height: 100%;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            overflow: hidden;
            position: relative;
            background-image: url(assets/images/login-bg.png);
            background-position: fixed;
            background-repeat: no-repeat;
            background-size: cover;
        }

        /* Wrapper */
        .login-wrapper {
            display: flex;
            width: 900px;
            max-width: 95%;
            min-height: 550px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            border-radius: 20px;
            overflow: hidden;
            background: #fff;
            transform: scale(0.95);
            animation: zoomIn 0.6s forwards;
        }

        @keyframes zoomIn {
            to { transform: scale(1); }
        }

        /* Left - Form */
        .login-left {
            flex: 1;
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            background: #fff;
        }

        .login-left img {
            width: 50%;
            margin-bottom: -25px;
            animation: fadeIn 1s ease forwards;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px);}
            to { opacity: 1; transform: translateY(0);}
        }

        .login-left h2 {
            color: #d71920;
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
            animation: slideIn 0.8s ease forwards;
            opacity: 0;
        }

        @keyframes slideIn {
            0% { transform: translateX(-50px); opacity: 0; }
            100% { transform: translateX(0); opacity: 1; }
        }

        .login-left p {
            margin-bottom: 30px;
            color: #555;
            font-size: 14px;
        }

        /* Floating Input */
        .login-left form {
            display: flex;
            flex-direction: column;
        }

        .login-left input {
            width: 100%;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            border: 1px solid #ccc;
            font-size: 16px;
            transition: all 0.3s;
            background: #f9f9f9;
        }

        .login-left input:focus {
            border-color: #d71920;
            box-shadow: 0 0 10px rgba(215,25,32,0.3);
            outline: none;
            background: #fff;
        }

        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper input {
            width: 100%;
            padding: 12px 45px 12px 12px; /* extra right space */
            box-sizing: border-box;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 40%;
            transform: translateY(-50%);
            cursor: pointer;
            user-select: none;
            font-size: 18px;
        }

        /* Button */
        .login-left button {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #d71920, #a30014);
            color: #fff;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .login-left button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(215,25,32,0.3);
        }

        /* Links */
        .login-left .links {
            margin-top: 15px;
            font-size: 14px;
            text-align: center;
        }

        .login-left .links a {
            color: #d71920;
            text-decoration: none;
            transition: color 0.3s;
        }

        .login-left .links a:hover {
            color: #a30014;
        }

        /* Right side - info panel */
        .login-right {
            flex: 1;
            background: linear-gradient(135deg, #d71920, #a30014);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .login-right::before {
            content: "";
            position: absolute;
            top: -100px;   
            right: -100px; 
            width: 350px;  
            height: 350px;
            background: rgba(255, 255, 255, 0.15); 
            border-radius: 50%; 
            z-index: 1; 
        }

        .login-right img {
            width: 100%;
            margin-bottom: 30px;
            border-radius: 10px;
            background: #fff;
            margin-top: 50px;
            animation: fadeRight 1s ease forwards;
            opacity: 0;
        }

        @keyframes fadeRight {
            from { opacity: 0; transform: translateX(50px);}
            to { opacity: 1; transform: translateX(0);}
        }

        .login-right h1 {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 25px;
            margin-bottom: 15px;
        }

        .login-right p {
            font-size: 12px;
            line-height: 1.5;
            max-width: 300px;
            text-align: center;
            margin-bottom: 30px;
            opacity: 70%;
        }

        .login-right .button {
            padding: 12px 30px;
            background: #fff;
            color: #d71920;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .login-right .button:hover {
            background: #f5f5f5;
        }

        .error-message {
            color: #d71920; 
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 500;
            text-align: left;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-wrapper {
                flex-direction: column;
                min-height: auto;
            }
            .login-left, .login-right {
                flex: unset;
                width: 100%;
                border-radius: 0;
            }
            .login-right {
                padding: 30px;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-left">
            <img src="assets/images/Ace-Hardware-logo.png" alt="Ace Hardware Logo">
            
            <p>Sign in to your account</p>
            <form method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password" placeholder="Password" required>
                    <span class="toggle-password" onclick="togglePassword()">
                        <i class="bi bi-eye-fill"></i>
                    </span>
                </div>
                <?php if($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                <button type="submit" name="login">Sign In</button>
            </form>
            <div class="links">
                <p><a href="#">Forgot Password?</a></p>
                <p>Don't have an account? <a href="#">Sign Up</a></p>
            </div>
        </div>
        <div class="login-right">
            <img src="assets/images/right-logo.png" alt="Ace Hardware Logo">
            <h1>Your Workspace Awaits!</h1>
            <p>Greetings! Access all the tools, insights, and resources you need to get things done quickly and stay on top of your daily tasks.</p>
        </div>
    </div>

<script>
    function togglePassword() {
        const password = document.getElementById("password");
        const icon = document.querySelector(".toggle-password i");

        if (password.type === "password") {
            password.type = "text";
            icon.classList.remove("bi-eye-fill");
            icon.classList.add("bi-eye-slash-fill");
        } else {
            password.type = "password";
            icon.classList.remove("bi-eye-slash-fill");
            icon.classList.add("bi-eye-fill");
        }
    }
</script>
</body>
</html>

