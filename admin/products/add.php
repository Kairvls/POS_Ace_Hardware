<?php
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../../login.php");
    exit();
}

if(isset($_POST['save'])){

    $name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $minimum = $_POST['minimum_level'];

    mysqli_query($conn, "INSERT INTO products 
        (product_name, category, price, quantity, minimum_level)
        VALUES ('$name', '$category', '$price', '$quantity', '$minimum')
    ");

    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Product</title>
    <style>
        body { font-family: Arial; background:#f4f6f9; }
        .form-box {
            width:400px;
            background:white;
            padding:20px;
            margin:50px auto;
            border-radius:8px;
            box-shadow:0 2px 5px rgba(0,0,0,0.1);
        }
        input {
            width:100%;
            padding:8px;
            margin:8px 0;
        }
        button {
            padding:10px;
            background:#2c3e50;
            color:white;
            border:none;
            width:100%;
        }
    </style>
</head>
<body>

<div class="form-box">
    <h2>Add New Product</h2>

    <form method="POST">
        <input type="text" name="product_name" placeholder="Product Name" required>
        <input type="text" name="category" placeholder="Category (e.g Nails, Tools)" required>
        <input type="number" step="0.01" name="price" placeholder="Price" required>
        <input type="number" name="quantity" placeholder="Stock Quantity" required>
        <input type="number" name="minimum_level" placeholder="Minimum Stock Level (Low Alert)" value="10" required>

        <button type="submit" name="save">Save Product</button>
    </form>

    <br>
    <a href="index.php">← Back</a>
</div>

</body>
</html>
