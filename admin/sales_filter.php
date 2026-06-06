<?php
require_once "../config/database.php";
/** @var mysqli $conn */

$date_filter = "";
if(isset($_GET['date']) && !empty($_GET['date'])){
    $date = $_GET['date'];
    $date_filter = "WHERE DATE(s.created_at) = '$date'";
}

$sales_query = mysqli_query($conn, "
    SELECT s.*, u.fullname
    FROM sales s
    LEFT JOIN users u ON s.cashier_id = u.id
    $date_filter
    ORDER BY s.id DESC
");

if(mysqli_num_rows($sales_query) > 0){
    while($row = mysqli_fetch_assoc($sales_query)){
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>".($row['fullname'] ?? 'N/A')."</td>";
        echo "<td>₱ ".number_format($row['total_amount'],2)."</td>";
        echo "<td>".date('Y-m-d H:i', strtotime($row['created_at']))."</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='4' style='text-align:center;'>No sales found for selected date.</td></tr>";
}