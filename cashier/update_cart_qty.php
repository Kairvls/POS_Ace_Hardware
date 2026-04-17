<?php
session_start();
require_once "../config/database.php";

$index = $_POST['index'];
$change = $_POST['change'];

$product = $_SESSION['cart'][$index];
$product_id = $product['id'];

// GET REAL STOCK FROM DB
$result = mysqli_query($conn, "SELECT quantity FROM products WHERE id='$product_id'");
$row = mysqli_fetch_assoc($result);

$stock = $row['quantity'];

$currentQty = $_SESSION['cart'][$index]['quantity'];
$newQty = $currentQty + $change;

// ❌ PREVENT EXCEED STOCK
if ($newQty > $stock) {
    echo json_encode([
        "success" => false,
        "message" => "Not enough stock"
    ]);
    exit;
}

// ❌ REMOVE IF 0
if ($newQty <= 0 || $change == -999) {
    unset($_SESSION['cart'][$index]);
} else {
    $_SESSION['cart'][$index]['quantity'] = $newQty;
}

echo json_encode(["success" => true]);