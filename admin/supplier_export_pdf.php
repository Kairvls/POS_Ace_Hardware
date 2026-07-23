```php
<?php
require_once '../config/database.php';
/** @var mysqli $conn */
/* =========================================
SEARCH + FILTER
========================================= */

$search = $_GET['search'] ?? '';
$search = mysqli_real_escape_string($conn, $search);

$filter_supplier = $_GET['filter_supplier'] ?? '';

/* =========================================
QUERY
========================================= */

$query = "

    SELECT

        suppliers.supplier_name,

        products.product_name,
        products.barcode,
        products.brand,
        products.final_price,
        products.size,
        products.unit,
        products.shelf_location,

        inventory_restock.quantity

    FROM products

    LEFT JOIN suppliers
    ON products.supplier_id = suppliers.id

    LEFT JOIN inventory_restock
    ON products.id = inventory_restock.product_id

    WHERE 1=1

";

/* =========================================
SEARCH FILTER
========================================= */

if($search){

    $query .= "

        AND (

            suppliers.supplier_name LIKE '%$search%'
            OR products.product_name LIKE '%$search%'
            OR products.barcode LIKE '%$search%'
            OR products.brand LIKE '%$search%'

        )

    ";

}

/* =========================================
SUPPLIER FILTER
========================================= */

if($filter_supplier != ''){

    $query .= "

        AND suppliers.id = '$filter_supplier'

    ";

}

/* =========================================
ORDERING
========================================= */

$query .= "

    ORDER BY

        suppliers.supplier_name ASC,
        products.product_name ASC

";

$result = mysqli_query($conn, $query);

/* =========================================
PDF HTML
========================================= */

$html = '

<!DOCTYPE html>

<html>

<head>

    <title>Supplier Report</title>

    <style>

        body{

            font-family:Arial,sans-serif;
            padding:20px;
            color:#111827;

        }

        h1{

            text-align:center;
            margin-bottom:5px;

        }

        p{

            text-align:center;
            color:#6b7280;
            margin-bottom:30px;

        }

        table{

            width:100%;
            border-collapse:collapse;

        }

        th{

            background:#111827;
            color:white;
            padding:12px;
            border:1px solid #d1d5db;
            font-size:13px;

        }

        td{

            border:1px solid #d1d5db;
            padding:10px;
            font-size:12px;

        }

        .supplier{

            font-weight:bold;
            color:#9C0707;

        }

    </style>

</head>

<body>

    <h1>Supplier Products Report</h1>

    <p>ACE Hardware POS System</p>

    <table>

        <thead>

            <tr>

                <th>Supplier</th>
                <th>Product</th>
                <th>Barcode</th>
                <th>Brand</th>
                <th>Size</th>
                <th>Unit</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Shelf Location</th>

            </tr>

        </thead>

        <tbody>

';

/* =========================================
TABLE ROWS
========================================= */

while($row = mysqli_fetch_assoc($result)){

    $html .= '

        <tr>

            <td class="supplier">
                '.$row['supplier_name'].'
            </td>

            <td>
                '.$row['product_name'].'
            </td>

            <td>
                '.$row['barcode'].'
            </td>

            <td>
                '.$row['brand'].'
            </td>

            <td>
                '.$row['size'].'
            </td>

            <td>
                '.$row['unit'].'
            </td>

            <td>
                ₱ '.number_format($row['final_price'],2).'
            </td>

            <td>
                '.$row['quantity'].'
            </td>

            <td>
                '.$row['shelf_location'].'
            </td>

        </tr>

    ';

}

$html .= '

        </tbody>

    </table>

</body>

</html>

';

/* =========================================
DOWNLOAD PDF
========================================= */

header("Content-Type: application/vnd.ms-word");
header("Content-Disposition: attachment; filename=supplier_report.doc");

echo $html;

exit;
?>
```
