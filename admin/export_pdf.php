<?php
require_once "../config/database.php";
require_once "../vendor/autoload.php";
/** @var mysqli $conn */

use Dompdf\Dompdf;

$dompdf = new Dompdf();

$query = mysqli_query($conn, "SELECT * FROM products");
date_default_timezone_set('Asia/Manila'); // important for PH time
$currentDateTime = date("F d, Y h:i A");

$html = "
<h2>Product Inventory Report</h2>
<p style='text-align:right; font-size:12px;'>
    Generated on: <strong>$currentDateTime</strong>
</p>
<table border='1' width='100%' cellspacing='0' cellpadding='5'>
<tr>
<th>ID</th>
<th>Name</th>
<th>Barcode</th>
<th>Category</th>
<th>Stock</th>
<th>Min Level</th>
</tr>
";

while($row = mysqli_fetch_assoc($query)){
    $html .= "
    <tr>
        <td>{$row['id']}</td>
        <td>{$row['product_name']}</td>
        <td>{$row['barcode']}</td>
        <td>{$row['category']}</td>
        <td>{$row['quantity']}</td>
        <td>{$row['minimum_level']}</td>
    </tr>";
}

$html .= "</table>";

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("products.pdf", ["Attachment" => 1]);