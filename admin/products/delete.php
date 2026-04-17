<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    http_response_code(403);
    echo "Unauthorized";
    exit();
}

$id = $_GET['id'] ?? null;

if($id){
    $result = mysqli_query($conn, "DELETE FROM products WHERE id=$id");

    if($result){
        echo "Deleted";
    } else {
        echo "Error: " . mysqli_error($conn); // 👈 THIS WILL SHOW THE PROBLEM
    }

} else {
    echo "No ID provided";
}
?>