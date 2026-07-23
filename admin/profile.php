<?php

session_start();
require_once "../config/database.php";

/** @var mysqli $conn */

/* =========================================
   SESSION CHECK
========================================= */

if(

    !isset($_SESSION['username'])

    ||

    !isset($_SESSION['role'])

){

    header("Location: ../login.php");

    exit();

}

$username = $_SESSION['username'];

/* =========================================
   GET USER
========================================= */

$stmt = $conn->prepare("

    SELECT *

    FROM users

    WHERE username = ?

    LIMIT 1

");

$stmt->bind_param("s", $username);

$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

if(!$user){

    die("User not found.");

}

/* =========================================
   IMAGE
========================================= */

$img = !empty($user['profile_image'])

    ? $user['profile_image']

    : "https://ui-avatars.com/api/?name=" .

        urlencode($user['fullname']) .

        "&background=7c2d12&color=fff";

?>

<!DOCTYPE html>

<html>

<head>

    <title>Profile</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        *{

            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Segoe UI', sans-serif;

        }

        body{

            min-height:100vh;

            background:
                linear-gradient(
                    135deg,
                    #fff7ed,
                    #fef2f2
                );

            display:flex;

            align-items:center;

            justify-content:center;

            padding:30px;

        }

        .profile-card{

            width:100%;
            max-width:460px;

            background:white;

            border-radius:28px;

            overflow:hidden;

            box-shadow:
                0 20px 50px rgba(0,0,0,0.08);

            animation:fadeIn .4s ease;

        }

        @keyframes fadeIn{

            from{

                opacity:0;
                transform:translateY(20px);

            }

            to{

                opacity:1;
                transform:translateY(0);

            }

        }

        .top-banner{

            height:140px;

            background:
                linear-gradient(
                    135deg,
                    #7c2d12,
                    #b91c1c
                );

            position:relative;

        }

        .back-btn{

            position:absolute;

            top:18px;
            left:18px;

            width:42px;
            height:42px;

            border:none;

            border-radius:12px;

            background:rgba(255,255,255,0.15);

            color:white;

            cursor:pointer;

            font-size:18px;

            transition:.2s;

        }

        .back-btn:hover{

            background:rgba(255,255,255,0.25);

        }

        .profile-image{

            width:130px;
            height:130px;

            border-radius:50%;

            object-fit:cover;

            border:6px solid white;

            position:absolute;

            bottom:-65px;
            left:50%;

            transform:translateX(-50%);

            background:white;

        }

        .content{

            padding:
                85px
                35px
                35px;

            text-align:center;

        }

        .content h2{

            font-size:28px;

            color:#111827;

            margin-bottom:6px;

        }

        .role-badge{

            display:inline-block;

            background:#7c2d12;

            color:white;

            padding:8px 18px;

            border-radius:999px;

            font-size:12px;

            letter-spacing:1px;

            font-weight:600;

            margin-top:10px;

        }

        .info-box{

            margin-top:28px;

            display:flex;

            flex-direction:column;

            gap:14px;

        }

        .info-item{

            background:#fff7ed;

            border:1px solid #fed7aa;

            border-radius:16px;

            padding:16px;

            text-align:left;

        }

        .info-label{

            font-size:12px;

            color:#92400e;

            margin-bottom:6px;

            text-transform:uppercase;

            letter-spacing:.8px;

        }

        .info-value{

            color:#111827;

            font-weight:600;

            font-size:15px;

        }

        .edit-btn{

            margin-top:28px;

            width:100%;

            border:none;

            padding:16px;

            border-radius:16px;

            background:
                linear-gradient(
                    135deg,
                    #7c2d12,
                    #b91c1c
                );

            color:white;

            font-size:15px;

            font-weight:600;

            cursor:pointer;

            transition:.25s;

        }

        .edit-btn:hover{

            transform:translateY(-2px);

            box-shadow:
                0 12px 30px rgba(185,28,28,0.25);

        }

    </style>

</head>

<body>

<div class="profile-card">

    <div class="top-banner">

        <button
            class="back-btn"
            onclick="window.history.back()"
        >

            ←

        </button>

        <img
            src="<?= $img ?>"
            class="profile-image"
        >

    </div>

    <div class="content">

        <h2>

            <?= htmlspecialchars($user['fullname']) ?>

        </h2>

        <div class="role-badge">

            <?= strtoupper($user['role']) ?>

        </div>

        <div class="info-box">

            <div class="info-item">

                <div class="info-label">
                    Username
                </div>

                <div class="info-value">

                    <?= htmlspecialchars($user['username']) ?>

                </div>

            </div>

            <div class="info-item">

                <div class="info-label">
                    Member Since
                </div>

                <div class="info-value">

                    <?= date(
                        "F d, Y",
                        strtotime($user['created_at'])
                    ) ?>

                </div>

            </div>

        </div>

        <button
            class="edit-btn"
            onclick="window.location='settings.php'"
        >

            Edit Profile

        </button>

    </div>

</div>

</body>

</html>

