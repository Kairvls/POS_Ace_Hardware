<?php

session_start();
require_once "../config/database.php";

/** @var mysqli $conn */

if(!isset($_SESSION['role'])){

    header("Location: ../login.php");

    exit();

}

$username = $_SESSION['username'];

$userQuery = mysqli_query($conn, "

    SELECT *

    FROM users

    WHERE username='$username'

");

$user = mysqli_fetch_assoc($userQuery);

/* =========================================
   UPDATE PROFILE
========================================= */

if(isset($_POST['update'])){

    $fullname = mysqli_real_escape_string(
        $conn,
        $_POST['fullname']
    );

    $newUsername = mysqli_real_escape_string(
        $conn,
        $_POST['username']
    );

    $password = $_POST['password'];

    $profileSQL = "";

    /* =========================================
       IMAGE UPLOAD
    ========================================= */

    if(

        isset($_FILES['profile_image'])

        &&

        $_FILES['profile_image']['error'] == 0

    ){

        if(!is_dir("uploads")){

            mkdir("uploads", 0777, true);

        }

        $imgName =

            time() . "_" .

            preg_replace(

                "/[^A-Za-z0-9.\-_]/",

                "",

                $_FILES['profile_image']['name']

            );

        $path = "uploads/" . $imgName;

        if(

            move_uploaded_file(

                $_FILES['profile_image']['tmp_name'],

                $path

            )

        ){

            $profileSQL =
                ", profile_image='$path'";

        }

    }

    /* =========================================
       PASSWORD
    ========================================= */

    $passwordSQL = "";

    if(!empty($password)){

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $passwordSQL =
            ", password='$hashedPassword'";

    }

    /* =========================================
       UPDATE USER
    ========================================= */

    mysqli_query($conn, "

        UPDATE users

        SET

            fullname='$fullname',

            username='$newUsername'

            $passwordSQL

            $profileSQL

        WHERE id=" . $user['id']

    );

    $_SESSION['username'] = $newUsername;

    echo "

    <script>

        alert('Profile updated successfully');

        window.location='profile.php';

    </script>

    ";

}

$img = !empty($user['profile_image'])

    ? $user['profile_image']

    : "https://ui-avatars.com/api/?name=" .

        urlencode($user['fullname']) .

        "&background=7c2d12&color=fff";

?>

<!DOCTYPE html>

<html>

<head>

    <title>Settings</title>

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

        .settings-card{

            width:100%;
            max-width:500px;

            background:white;

            border-radius:28px;

            overflow:hidden;

            box-shadow:
                0 20px 50px rgba(0,0,0,0.08);

        }

        .top-section{

            background:
                linear-gradient(
                    135deg,
                    #7c2d12,
                    #b91c1c
                );

            padding:35px;

            text-align:center;

            position:relative;

        }

        .back-btn{

            position:absolute;

            top:20px;
            left:20px;

            width:42px;
            height:42px;

            border:none;

            border-radius:12px;

            background:rgba(255,255,255,0.15);

            color:white;

            cursor:pointer;

            font-size:18px;

        }

        .preview-img{

            width:120px;
            height:120px;

            border-radius:50%;

            object-fit:cover;

            border:5px solid white;

            background:white;

        }

        .top-section h2{

            color:white;

            margin-top:16px;

            font-size:26px;

        }

        .form-area{

            padding:35px;

        }

        .form-group{

            margin-bottom:18px;

        }

        .form-group label{

            display:block;

            margin-bottom:8px;

            font-size:14px;

            font-weight:600;

            color:#7c2d12;

        }

        .form-control{

            width:100%;

            padding:14px 16px;

            border-radius:14px;

            border:1px solid #e5e7eb;

            background:#fff7ed;

            outline:none;

            transition:.2s;

        }

        .form-control:focus{

            border-color:#b91c1c;

            box-shadow:
                0 0 0 4px rgba(185,28,28,0.12);

        }

        .upload-btn{

            display:block;

            width:100%;

            text-align:center;

            padding:14px;

            border-radius:14px;

            border:2px dashed #fed7aa;

            background:#fff7ed;

            color:#7c2d12;

            cursor:pointer;

            transition:.2s;

        }

        .upload-btn:hover{

            background:#ffedd5;

        }

        input[type=file]{

            display:none;

        }

        .save-btn{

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

            margin-top:10px;

        }

        .save-btn:hover{

            transform:translateY(-2px);

            box-shadow:
                0 12px 30px rgba(185,28,28,0.25);

        }

    </style>

</head>

<body>

<div class="settings-card">

    <div class="top-section">

        <button
            class="back-btn"
            onclick="window.history.back()"
        >

            ←

        </button>

        <img
            src="<?= $img ?>"
            id="preview"
            class="preview-img"
        >

        <h2>Edit Profile</h2>

    </div>

    <div class="form-area">

        <form
            method="POST"
            enctype="multipart/form-data"
        >

            <div class="form-group">

                <label>Fullname</label>

                <input
                    type="text"
                    name="fullname"
                    class="form-control"
                    value="<?= htmlspecialchars($user['fullname']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Username</label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    value="<?= htmlspecialchars($user['username']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>New Password</label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Leave blank if unchanged"
                >

            </div>

            <div class="form-group">

                <label
                    class="upload-btn"
                >

                    Change Profile Image

                    <input
                        type="file"
                        name="profile_image"
                        id="imageInput"
                    >

                </label>

            </div>

            <button
                type="submit"
                name="update"
                class="save-btn"
            >

                Save Changes

            </button>

        </form>

    </div>

</div>

<script>

document
.getElementById("imageInput")
.addEventListener(

    "change",

    function(e){

        const file =
            e.target.files[0];

        if(file){

            const reader =
                new FileReader();

            reader.onload = function(ev){

                document
                .getElementById("preview")
                .src = ev.target.result;

            }

            reader.readAsDataURL(file);

        }

    }

);

</script>

</body>


