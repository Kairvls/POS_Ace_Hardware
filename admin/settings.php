<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['role'])){
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

$userQuery = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
$user = mysqli_fetch_assoc($userQuery);

if(isset($_POST['update'])){

    $fullname = $_POST['fullname'];
    $newUsername = $_POST['username'];
    $password = $_POST['password'];

    if(!empty($_FILES['profile_image']['name'])){
        $imgName = time() . "_" . $_FILES['profile_image']['name'];
        $path = "../uploads/profiles/" . $imgName;

        move_uploaded_file($_FILES['profile_image']['tmp_name'], $path);

        $imgPath = "uploads/profiles/" . $imgName;

        mysqli_query($conn, "UPDATE users SET 
            fullname='$fullname',
            username='$newUsername',
            password=IF('$password'!='', '" . password_hash($password, PASSWORD_DEFAULT) . "', password),
            profile_image='$imgPath'
            WHERE id=" . $user['id']);
    } else {
        mysqli_query($conn, "UPDATE users SET 
            fullname='$fullname',
            username='$newUsername',
            password=IF('$password'!='', '" . password_hash($password, PASSWORD_DEFAULT) . "', password)
            WHERE id=" . $user['id']);
    }

    $_SESSION['username'] = $newUsername;

    echo "<script>alert('Profile updated!'); window.location='profile.php';</script>";
}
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
            display:flex;
            align-items:center;
            justify-content:center;
            background: linear-gradient(135deg, #111827, #1f2937);
        }

        /* CARD */
        .box{
            position:relative;
            width:420px;
            padding:30px;
            border-radius:20px;

            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(20px);

            box-shadow: 0 20px 50px rgba(0,0,0,0.4);
            color:white;
            text-align:center;

            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn{
            from{opacity:0; transform:translateY(20px);}
            to{opacity:1; transform:translateY(0);}
        }

        /* BACK BUTTON INSIDE */
        .back-btn{
            position:absolute;
            top:15px;
            right:15px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border:none;
            color:white;
            padding:8px 12px;
            border-radius:8px;
            cursor:pointer;
            font-size:14px;
            transition:0.3s;
        }

        .back-btn:hover{
            background:#b91c1c;
        }

        .profile-img{
            width:90px;
            height:90px;
            border-radius:50%;
            object-fit:cover;
            border:3px solid rgba(255,255,255,0.2);
            margin-bottom:10px;
        }

        .upload-label{
            font-size:12px;
            color:#ccc;
            cursor:pointer;
            display:block;
            margin-top: 8px;
            margin-bottom:15px;
            background: transparent;
            border: 1px solid #e5e7eb;
            padding: 10px;
            border-radius: 10px;
        }

        input{
            width:100%;
            padding:12px;
            margin:8px 0;
            border-radius:10px;
            border:none;
            outline:none;
            background: rgba(255,255,255,0.1);
            color:white;
        }

        input::placeholder{
            color:#bbb;
        }

        input:focus{
            background: rgba(255,255,255,0.15);
            box-shadow:0 0 0 2px #b91c1c;
        }

        input[type="file"]{
            display:none;
        }

        button.update-btn{
            width:100%;
            padding:12px;
            margin-top:10px;
            border:none;
            border-radius:10px;
            background: linear-gradient(135deg, #b91c1c, #ef4444);
            color:white;
            font-weight:600;
            cursor:pointer;
            transition:0.3s;
        }

        button.update-btn:hover{
            transform: translateY(-2px);
            box-shadow:0 10px 25px rgba(239,68,68,0.4);
        }

        @media(max-width:500px){
            .box{
                width:90%;
                padding:20px;
            }
        }
    </style>
</head>
<body>

<div class="box">

    <!-- BACK BUTTON -->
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

    <img src="<?= $img ?>" id="preview" class="profile-img">

    <form method="POST" enctype="multipart/form-data">

        <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" placeholder="Fullname">
        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" placeholder="Username">
        <input type="password" name="password" placeholder="New Password (optional)">

        <label class="upload-label">
            Change Profile Image
            <input type="file" name="profile_image" id="imageInput">
        </label>

        <button name="update" class="update-btn">Update Profile</button>

    </form>

</div>

<script>
document.getElementById("imageInput").addEventListener("change", function(e){
    const file = e.target.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload = function(ev){
            document.getElementById("preview").src = ev.target.result;
        }
        reader.readAsDataURL(file);
    }
});
</script>

</body>
</html>