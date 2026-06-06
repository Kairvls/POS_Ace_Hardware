<?php
session_start();
require_once "../../config/database.php";
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../../login.php");
    exit();
}

// Get product ID from URL
$id = $_GET['id'] ?? null;
if(!$id) {
    header("Location: index.php");
    exit();
}

// Fetch current product
$result = mysqli_query($conn, "SELECT * FROM products WHERE id=$id");
$product = mysqli_fetch_assoc($result);

if(isset($_POST['update'])){
    $name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $minimum = $_POST['minimum_level'];

    mysqli_query($conn, "UPDATE products SET
        product_name='$name',
        category='$category',
        price='$price',
        quantity='$quantity',
        minimum_level='$minimum'
        WHERE id=$id
    ");

    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>
    <style>
        body { font-family: Arial; background:#f4f6f9; }
        .form-box { width:400px; background:white; padding:20px; margin:50px auto; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); }
        input { width:100%; padding:8px; margin:8px 0; }
        button { padding:10px; background:#27ae60; color:white; border:none; width:100%; }
    </style>
</head>
<body>
<div class="form-box">
    <h2>Edit Product</h2>
    <form method="POST">
        <input type="text" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
        <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>" required>
        <input type="number" step="0.01" name="price" value="<?= $product['price'] ?>" required>
        <input type="number" name="quantity" value="<?= $product['quantity'] ?>" required>
        <input type="number" name="minimum_level" value="<?= $product['minimum_level'] ?>" required>
        <button type="submit" name="update">Update Product</button>
    </form>
    <br>
    <a href="index.php">← Back</a>
</div>
</body>
</html>
