<?php
require_once "../config/database.php";
/** @var mysqli $conn */

if(isset($_FILES['csv_file']['name'])){

    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, "r");

    // Skip first row (header)
    fgetcsv($handle);

    while(($row = fgetcsv($handle, 1000, ",")) !== false){

        $product_name = $row[0];
        $barcode = $row[1];
        $category = $row[2];
        $quantity = $row[3];
        $min_level = $row[4];

        mysqli_query($conn, "INSERT INTO products 
        (product_name, barcode, category, quantity, minimum_level)
        VALUES 
        ('$product_name', '$barcode', '$category', '$quantity', '$min_level')");
    }

    fclose($handle);

    echo "<script>alert('CSV Imported Successfully'); window.location='your_page.php';</script>";
}
?>