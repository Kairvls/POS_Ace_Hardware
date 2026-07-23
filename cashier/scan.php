<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

if(!isset($_GET['query']) || empty($_GET['query'])){
    header("Location: pos.php");
    exit();
}

$query = mysqli_real_escape_string($conn, $_GET['query']); // sanitize input

// Search by barcode OR product_name
$product = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT * FROM products 
    WHERE barcode='$query' OR product_name LIKE '%$query%'
    LIMIT 1
"));

if($product){
    array_unshift($_SESSION['cart'], [
        'id' => $product['id'],
        'name' => $product['product_name'],
        'price' => $product['price'],
        'quantity' => 1
    ]);
}

header("Location: pos.php");
exit();