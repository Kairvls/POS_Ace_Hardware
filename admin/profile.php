<?php
session_start();
require_once "../config/database.php";

// CHECK SESSION SAFELY
if(!isset($_SESSION['username']) || !isset($_SESSION['role'])){
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// GET USER FROM DB (SAFE)
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

if(!$user){
    die("User not found in database.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Segoe UI', sans-serif;
        }

        body{
            height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            background: linear-gradient(135deg, #111827, #1f2937);
        }

        /* BACK BUTTON */
        .back-btn{
            position:fixed;
            top:20px;
            right:20px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border:none;
            color:white;
            padding:10px 14px;
            border-radius:10px;
            cursor:pointer;
            font-size:16px;
            transition:0.3s;
        }

        .back-btn:hover{
            background:#b91c1c;
            transform: translateY(-2px);
        }

        /* CARD */
        .card{
            width:420px;
            padding:30px;
            border-radius:20px;

            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(20px);

            box-shadow: 0 20px 50px rgba(0,0,0,0.4);

            text-align:center;
            color:white;

            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn{
            from{opacity:0; transform: translateY(20px);}
            to{opacity:1; transform: translateY(0);}
        }

        .profile-img{
            width:120px;
            height:120px;
            border-radius:50%;
            object-fit:cover;
            border:4px solid rgba(255,255,255,0.2);
            margin-bottom:10px;
        }

        h2{
            font-size:22px;
            margin-top:5px;
        }

        .role{
            display:inline-block;
            margin-top:8px;
            padding:5px 12px;
            border-radius:20px;
            background: #b91c1c;
            font-size:12px;
            letter-spacing:1px;
        }

        .info{
            margin-top:20px;
            text-align:left;
        }

        .info p{
            padding:10px 0;
            border-bottom:1px solid rgba(255,255,255,0.1);
            font-size:14px;
        }

        .info b{
            color:#ccc;
        }

        /* BUTTON */
        .btn{
            margin-top:20px;
            display:inline-block;
            padding:12px 18px;
            border-radius:10px;
            background: linear-gradient(135deg, #b91c1c, #ef4444);
            color:white;
            text-decoration:none;
            font-weight:600;
            transition:0.3s;
        }

        .btn:hover{
            transform: translateY(-2px);
            box-shadow:0 10px 25px rgba(239,68,68,0.4);
        }

        /* RESPONSIVE */
        @media(max-width:500px){
            .card{
                width:90%;
                padding:20px;
            }
        }

    </style>
</head>
<body>

<!-- BACK BUTTON -->


<div class="card">
    <button class="back-btn" onclick="window.history.back()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-arrow-bar-left" viewBox="0 0 16 16">
            <path fill-rule="evenodd" d="M12.5 15a.5.5 0 0 1-.5-.5v-13a.5.5 0 0 1 1 0v13a.5.5 0 0 1-.5.5M10 8a.5.5 0 0 1-.5.5H3.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L3.707 7.5H9.5a.5.5 0 0 1 .5.5"/>
        </svg>
    </button>

    <?php
    $img = !empty($user['profile_image'])
        ? "../" . $user['profile_image']
        : "https://ui-avatars.com/api/?name=" . urlencode($user['fullname']) . "&background=111827&color=fff";
    ?>

    <img src="<?= $img ?>" class="profile-img">

    <h2><?= htmlspecialchars($user['fullname']) ?></h2>
    <div class="role"><?= strtoupper($user['role']) ?></div>

    <div class="info">
        <p><b>Username:</b> <?= htmlspecialchars($user['username']) ?></p>
        <p><b>Member Since:</b> <?= htmlspecialchars($user['created_at']) ?></p>
    </div>

    <a class="btn" href="settings.php">Edit Profile</a>

</div>

</body>
</html>