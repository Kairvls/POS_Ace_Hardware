<?php
ob_start();
require_once "../vendor/autoload.php";
/** @var mysqli $conn */
    use Dompdf\Dompdf;

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

if(isset($_POST['export_sales_pdf'])){

    $dompdf = new Dompdf();

    date_default_timezone_set('Asia/Manila');
    $currentDateTime = date("F d, Y h:i A");

    // Optional filter
    $where = "";
    if(!empty($_POST['filter_date'])){
        $date = mysqli_real_escape_string($conn, $_POST['filter_date']);
        $where = "WHERE DATE(s.created_at) = '$date'";
    }

    $query = mysqli_query($conn, "
        SELECT s.*, u.fullname
        FROM sales s
        LEFT JOIN users u ON s.cashier_id = u.id
        $where
        ORDER BY s.id DESC
    ");

    $total_query = mysqli_query($conn, "
        SELECT SUM(total_amount) as total FROM sales s $where
    ");
    $total_sales = mysqli_fetch_assoc($total_query)['total'] ?? 0;

    $html = "
    <h2 style='text-align:center;'>Sales Report</h2>
    <hr>
    <p style='text-align:right;font-size:12px;'>Generated: <strong>$currentDateTime</strong></p>

    <table border='1' width='100%' cellspacing='0' cellpadding='6'>
        <tr>
            <th>Sale ID</th>
            <th>Cashier</th>
            <th>Total</th>
            <th>Date</th>
        </tr>
    ";

    while($row = mysqli_fetch_assoc($query)){
        $date = date('Y-m-d H:i', strtotime($row['created_at']));
        $amount = number_format($row['total_amount'],2);

        $html .= "
        <tr>
            <td>{$row['id']}</td>
            <td>".($row['fullname'] ?? 'N/A')."</td>
            <td>P $amount</td>
            <td>$date</td>
        </tr>";
    }

    $html .= "
    </table>

    <h3 style='text-align:right;margin-top:20px;'>
        Total Sales: P ".number_format($total_sales,2)."
    </h3>
    ";

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream("sales_report.pdf", ["Attachment" => 1]);
    exit();
}

// Fetch all sales initially
$sales_query = mysqli_query($conn, "
    SELECT s.*, u.fullname
    FROM sales s
    LEFT JOIN users u ON s.cashier_id = u.id
    ORDER BY s.id DESC
");

// Total sales for all data initially
$total_query = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM sales");
$total_sales = mysqli_fetch_assoc($total_query)['total'] ?? 0;

/* =========================
   FETCH PRODUCTS (WITH SEARCH)
========================= */
$search = $_GET['search'] ?? '';
$search = mysqli_real_escape_string($conn, $search);

if($search){
    $products = mysqli_query($conn, "
        SELECT * FROM products 
        WHERE product_name LIKE '%$search%' 
        OR barcode LIKE '%$search%'
        ORDER BY id DESC
    ");
} else {
    $products = mysqli_query($conn, "
        SELECT * FROM products 
        ORDER BY id DESC
    ");
}
?>

<style>
    .btn-export {
        background: linear-gradient(135deg, #b91c1c, #ef4444);
        color: #fff;
    }

    .btn-export:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(185,28,28,0.3);
        background: red;
    }
</style>

<!-- Filter Form -->
<form method="POST" class="card" style="display:flex; gap:10px; flex-wrap:wrap;">
    
    <input type="date" name="filter_date" id="filterDate"
        style="padding:8px;border-radius:6px;border:1px solid #ccc;flex:1;">

    <button id="filterBtn" class="btn btn-add" type="button">Filter</button>

    <button type="submit" name="export_sales_pdf" class="btn btn-export">
        📄 Export PDF
    </button>

</form>

<!-- Total Sales -->
<div class="card" style="background:#d4edda; border:1px solid #c3e6cb; color:#155724; font-weight:bold; font-size:18px;">
    Total Sales: ₱ <span id="totalSales"><?php echo number_format($total_sales,2); ?></span>
</div>

<!-- Sales Table -->
<div class="card table-container">
    <table>
        <thead>
            <tr>
                <th>Sale ID</th>
                <th>Cashier</th>
                <th>Total Amount</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody id="salesTableBody">
            <?php while($row = mysqli_fetch_assoc($sales_query)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['fullname'] ?? 'N/A'; ?></td>
                <td>₱ <?php echo number_format($row['total_amount'],2); ?></td>
                <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>

<script>
    const filterBtn = document.getElementById('filterBtn');
    const filterDate = document.getElementById('filterDate');
    const salesTableBody = document.getElementById('salesTableBody');
    const totalSalesSpan = document.getElementById('totalSales');

    filterBtn.addEventListener('click', function(e){
        e.preventDefault();

        const date = filterDate.value;

        // AJAX request
        const xhr = new XMLHttpRequest();
        let url = 'sales_ajax.php';
        if(date) url += '?date=' + date;

        xhr.open('GET', url, true);
        xhr.onload = function(){
            if(xhr.status === 200){
                const response = JSON.parse(xhr.responseText);

                // Update table
                salesTableBody.innerHTML = '';
                if(response.sales.length > 0){
                    response.sales.forEach(sale => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${sale.id}</td>
                            <td>${sale.fullname || 'N/A'}</td>
                            <td>₱ ${Number(sale.total_amount).toFixed(2)}</td>
                            <td>${sale.created_at}</td>
                        `;
                        salesTableBody.appendChild(tr);
                    });
                } else {
                    salesTableBody.innerHTML = `<tr><td colspan="4" style="text-align:center;">No sales found.</td></tr>`;
                }

                // Update total sales
                totalSalesSpan.innerText = Number(response.total_sales).toFixed(2);
            }
        };
        xhr.send();
    });
</script>


