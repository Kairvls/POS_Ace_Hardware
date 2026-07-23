<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'];

$product_query = mysqli_query($conn, "SELECT * FROM products WHERE id='$id'");
$product = mysqli_fetch_assoc($product_query);

if(isset($_POST['restock'])){

    $add_quantity = $_POST['add_quantity'];

    mysqli_query($conn, "
        UPDATE products 
        SET quantity = quantity + '$add_quantity'
        WHERE id='$id'
    ");

    header("Location: inventory.php");
    exit();
}
?>

<h2>Restock Product</h2>

<p><strong><?php echo $product['product_name']; ?></strong></p>
<p>Current Stock: <?php echo $product['quantity']; ?></p>

<form method="POST">
    <input type="number" name="add_quantity" placeholder="Add Quantity" required>
    <button type="submit" name="restock">Confirm Restock</button>
</form>

<br>
<a href="inventory.php">← Back</a>
