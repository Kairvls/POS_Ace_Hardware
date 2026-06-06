<?php
include '/../../config/database.php';
/** @var mysqli $conn */

$query = mysqli_query($conn, "
    SELECT barcode 
    FROM products 
    WHERE barcode IS NOT NULL 
    ORDER BY id DESC 
    LIMIT 1
");

if(mysqli_num_rows($query) > 0){
    $row = mysqli_fetch_assoc($query);
    $lastBarcode = $row['barcode'];
    $number = (int) substr($lastBarcode, 1);
    echo 'P' . ($number + 1);
} else {
    echo 'P1001';
}
?>