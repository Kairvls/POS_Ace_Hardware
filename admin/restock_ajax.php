<?php
session_start();
require_once "../config/database.php";

header('Content-Type: application/json');

// Check admin
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Validate input
if(!isset($_POST['product_id'], $_POST['add_quantity'])){
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit();
}

$id = intval($_POST['product_id']);
$add_quantity = intval($_POST['add_quantity']);

// ❗ Prevent invalid input
if($add_quantity <= 0){
    echo json_encode(['success' => false, 'error' => 'Invalid quantity']);
    exit();
}

// Check if product exists
$check = mysqli_query($conn, "SELECT quantity FROM products WHERE id = $id");
if(mysqli_num_rows($check) == 0){
    echo json_encode(['success' => false, 'error' => 'Product not found']);
    exit();
}

// Update stock safely
mysqli_query($conn, "
    UPDATE products 
    SET quantity = quantity + $add_quantity 
    WHERE id = $id
");

// Get updated stock
$result = mysqli_query($conn, "SELECT quantity FROM products WHERE id = $id");
$row = mysqli_fetch_assoc($result);

echo json_encode([
    'success' => true,
    'new_stock' => $row['quantity']
]);