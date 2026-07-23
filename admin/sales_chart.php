<?php
require_once "../config/database.php";
/** @var mysqli $conn */

$data = mysqli_query($conn,"
    SELECT DATE(created_at) as date, SUM(total_amount) as total
    FROM sales
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at) DESC
    LIMIT 7
");

$labels = [];
$values = [];

while($row = mysqli_fetch_assoc($data)){
    $labels[] = $row['date'];
    $values[] = $row['total'];
}

echo json_encode([
    "labels" => array_reverse($labels),
    "values" => array_reverse($values)
]);
