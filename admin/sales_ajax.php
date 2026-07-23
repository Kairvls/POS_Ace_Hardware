<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    http_response_code(403);
    exit('Forbidden');
}

$date = $_GET['date'] ?? '';

// Base queries
$where = '';
if($date){
    $where = "WHERE DATE(s.created_at) = '$date'";
}

// Fetch sales
$sales_query = mysqli_query($conn, "
    SELECT s.*, u.fullname
    FROM sales s
    LEFT JOIN users u ON s.cashier_id = u.id
    $where
    ORDER BY s.id DESC
");

$sales = [];
while($row = mysqli_fetch_assoc($sales_query)){
    $row['created_at'] = date('Y-m-d H:i', strtotime($row['created_at']));
    $sales[] = $row;
}

// Total sales
$total_query = mysqli_query($conn, "SELECT SUM(s.total_amount) as total FROM sales s $where");
$total_sales = mysqli_fetch_assoc($total_query)['total'] ?? 0;

// Return JSON
echo json_encode([
    'sales' => $sales,
    'total_sales' => $total_sales
]);