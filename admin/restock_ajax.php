<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    echo json_encode(['success' => false]);
    exit();
}

if(isset($_POST['product_id'], $_POST['add_quantity'])){
    $id = $_POST['product_id'];
    $add_quantity = $_POST['add_quantity'];

    mysqli_query($conn, "UPDATE products SET quantity = quantity + '$add_quantity' WHERE id='$id'");
    $new_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT quantity FROM products WHERE id='$id'"))['quantity'];

    echo json_encode(['success' => true, 'new_stock' => $new_stock]);
} else {
    echo json_encode(['success' => false]);
}