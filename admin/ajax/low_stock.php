<?php
require_once "/../../config/database.php";

$query = mysqli_query($conn, "
    SELECT * FROM products 
    WHERE quantity <= minimum_level
");

$data = [];
$html = "";
$count = 0;

while($row = mysqli_fetch_assoc($query)){
    $count++;
    $html .= "
        <li class='notif-item'>
            ⚠️ {$row['product_name']}
            <small>({$row['quantity']} left)</small>
        </li>
    ";
}

echo json_encode([
    "count" => $count,
    "html" => $html,
    "new_alert" => ($count > 0)
]);
?>