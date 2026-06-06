<?php
require_once "../config/database.php";
/** @var mysqli $conn */

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';
$q = mysqli_real_escape_string($conn, $q);

$response = [
    "products" => [],
    "inventory" => [],
    "sales" => []
];

if(strlen($q) >= 2){

    /* PRODUCTS */
    $products = mysqli_query($conn, "
        SELECT product_name, barcode 
        FROM products
        WHERE product_name LIKE '%$q%' 
        OR barcode LIKE '%$q%'
        LIMIT 5
    ");

    while($row = mysqli_fetch_assoc($products)){
        $response['products'][] = $row;
    }

    /* INVENTORY */
    $inventory = mysqli_query($conn, "
        SELECT product_name, quantity 
        FROM products
        WHERE product_name LIKE '%$q%'
        LIMIT 5
    ");

    while($row = mysqli_fetch_assoc($inventory)){
        $response['inventory'][] = $row;
    }

    /* SALES */
    $sales = mysqli_query($conn, "
        SELECT product_name, SUM(quantity) as qty
        FROM sales
        WHERE product_name LIKE '%$q%'
        GROUP BY product_name
        LIMIT 5
    ");

    while($row = mysqli_fetch_assoc($sales)){
        $response['sales'][] = $row;
    }
}

echo json_encode($response);