<?php
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

$products = mysqli_query($conn, "SELECT * FROM products ORDER BY quantity ASC");

$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM products"))['total'] ?? 0;
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity <= minimum_level AND quantity > 0"))['total'] ?? 0;
$out_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity = 0"))['total'] ?? 0;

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
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f4f6f9;
        margin: 0;
        padding: 0;
    }

    .card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        width: 100%;          
        max-width: 100%;      
        overflow-x: auto;
        padding-bottom: 20px;
    }

    .table-title {
        background: #f4f6f9;
        font-size: 20px;
        font-weight: 700;
        color: #b91c1c;
        padding: 20px;
        border-bottom: 1px solid #ddd;
        text-align: center;
    }

    /* ================= BAR ================= */
    .summary-bar {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    /* ================= CARD ================= */
    .summary-card {
        flex: 1;
        min-width: 180px;
        height: 130px;

        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 14px;

        padding: 20px;

        position: relative;

        display: flex;
        flex-direction: column;
        justify-content: space-between;

        transition: 0.25s ease;
    }

    /* ================= TITLE (TOP LEFT) ================= */
    .title {
        font-size: 15px;
        color: #6b7280;
        margin-top: 6px;
    }

    /* ================= VALUE (BOTTOM LEFT BIG NUMBER) ================= */
    .value {
        font-size: 26px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 6px;
    }

    /* ================= ICON (TOP RIGHT) ================= */
    .icon {
        position: absolute;
        top: 12px;
        right: 12px;

        font-size: 22px;
        margin-top: 6px;
        margin-right: 2px;
    }

    /* ===== TABLE ===== */
    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 700px;
    }

    thead {
        background: #b91c1c;
        color: white;
        position: sticky;
        top: 0;
        z-index: 2;
    }

    thead tr th {
        padding: 16px;
        text-transform: uppercase;
        font-weight: 600;
        text-align: left;
    }

    
    tbody tr:nth-child(even) { background: #f9f9f9; }
    tbody tr:nth-child(odd) { background: #fff; }

    tbody tr:hover { background: #e5e7eb; transform: scale(1.01); transition: all 0.2s ease-in-out; }
    tbody tr td { padding: 14px 16px; font-size: 14px; }

    /* ===== STOCK BADGES ===== */
    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
        text-align: center;
        min-width: 90px;
    }

    .badge.normal { background: #28a745; color: #fff; }
    .badge.low { background: #ffc107; color: #212529; }
    .badge.critical { background: #b91c1c; color: #fff; }

    /* ===== BUTTON ===== */
    .btn {
        padding: 6px 14px;
        border-radius: 8px;
        border: 1ps solid #e5e7eb;
        background: transparent;
        color: black;
        cursor: pointer;
        font-weight: 500;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .btn:hover {
        background: gray;
        color: white;
        transform: scale(1.05);
    }

    /* Prevent horizontal overflow issues */
    * {
        box-sizing: border-box;
    }

    /* Make table fully flexible */
    table {
        width: 100%;
        border-collapse: collapse;
    }

    /* ===== MODAL ===== */
    .modal {
        display: none; 
        position: fixed; 
        z-index: 999; 
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.45);
        backdrop-filter: blur(1px);
        transition: opacity 0.3s ease;
    }

    /* MODAL CONTENT */
    .modal-content {
        background: white;
        margin: 10% auto;
        padding: 30px 25px;
        border-radius: 16px;
        width: 400px;
        max-width: 90%;
        box-shadow: 0 20px 40px rgba(0,0,0,0.25);
        position: relative;
        text-align: center;
        transform: translateY(-50px);
        opacity: 0;
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    /* Animate modal in */
    .modal.show .modal-content {
        transform: translateY(0);
        opacity: 1;
    }

    /* CLOSE BUTTON */
    .close-btn {
        color: #555;
        position: absolute;
        top: 15px;
        right: 20px;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: color 0.2s ease;
    }

    .close-btn:hover {
        color: #000;
    }

    .modal-content h2 {
        margin-bottom: 15px;
        font-size: 24px;
        color: #111827;
    }

    /* PRODUCT INFO */
    .product-name {
        font-size: 18px;
        margin-bottom: 5px;
        color: #333;
    }
    .current-stock {
        font-size: 16px;
        margin-bottom: 20px;
        color: #555;
    }

    /* INPUT FIELD */
    .input-field {
        width: 100%;
        padding: 12px 15px;
        margin-bottom: 20px;
        border: 1px solid #ccc;
        border-radius: 10px;
        font-size: 16px;
        outline: none;
        transition: border 0.2s ease, box-shadow 0.2s ease;
    }
    .input-field:focus {
        border-color: #b91c1c;
        box-shadow: 0 0 8px rgba(185,28,28,0.3);
    }

    /* CONFIRM BUTTON */
    .confirm-btn {
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 12px;
        background: blue;
        color: #fff;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        text-align: center;
        justify-content: center;
    }
    .confirm-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 18px rgba(185,28,28,0.5);
    }

    /* Small screen table scroll */
    @media (max-width: 768px) {
        .card {
            padding: 0 10px 15px 10px;
        }

        table {
            min-width: 600px;   
        }

        .summary-bar {
            flex-direction: column;
            align-items: stretch;   
        }

        .summary-card {
            width: 100%;
        }
    }

    /* ===== TOP TOOLBAR ===== */
    .top-toolbar {
        display: flex;
        gap: 10px;
        align-items: center;
        padding: 15px 20px;
        
        background: white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border-radius: 10px;
        
        margin-bottom: 15px;
        flex-wrap: wrap;
    }

    /* ===== SEARCH INPUT ===== */
    .top-toolbar input[type="text"] {
        flex: 1;
        min-width: 220px;
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        outline: none;
        font-size: 14px;
        transition: 0.2s ease;
        background: #f9fafb;
    }

    .top-toolbar input[type="text"]:focus {
        border-color: #b91c1c;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.15);
    }

    /* ===== BUTTON BASE ===== */
    .btn {
        padding: 10px 14px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* Export PDF Button */
    .btn-export {
        background: linear-gradient(135deg, #b91c1c, #ef4444);
        color: #fff;
    }

    .btn-export:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(185,28,28,0.3);
        background: red;
    }

    /* Import Button */
    .btn-import {
        background: #2563eb;
        color: #fff;
    }

    .btn-import:hover {
        background: #050E70;
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(37,99,235,0.3);
    }

    /* File Input Styling */
    .top-toolbar input[type="file"] {
        padding: 8px;
        border-radius: 10px;
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        font-size: 13px;
    }

    /* Form inline fix */
    .top-toolbar form {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .top-toolbar {
            flex-direction: column;
            align-items: stretch;
        }

        .top-toolbar form {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 1024px) {
        table { font-size: 13px; }
        .btn { padding: 5px 12px; font-size: 13px; }
        .table-title { font-size: 22px; padding: 16px; }
    }

    @media (max-width: 768px) {
        table { font-size: 12px; }
        thead tr th, tbody tr td { padding: 10px; }
        .badge { min-width: 70px; font-size: 12px; }
        .table-title { font-size: 18px; padding: 12px; }
        .summary-bar { flex-direction: column; align-items: center; }
    }
</style>

    <!-- Summary Bar -->
   <div class="summary-bar" style="margin-bottom: 20px;">

        <div class="summary-card">
            <div class="title">Total Products</div>
            <div class="value"><?php echo $total_products; ?></div>
            <div class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-box-seam" viewBox="0 0 16 16">
                    <path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5l2.404.961L10.404 2zm3.564 1.426L5.596 5 8 5.961 14.154 3.5zm3.25 1.7-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923zM7.443.184a1.5 1.5 0 0 1 1.114 0l7.129 2.852A.5.5 0 0 1 16 3.5v8.662a1 1 0 0 1-.629.928l-7.185 2.874a.5.5 0 0 1-.372 0L.63 13.09a1 1 0 0 1-.63-.928V3.5a.5.5 0 0 1 .314-.464z"/>
                </svg>
            </div>
        </div>

        <div class="summary-card">
            <div class="title">Low Stock</div>
            <div class="value"><?php echo $low_stock; ?></div>
            <div class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-exclamation-circle" viewBox="0 0 16 16">
                    <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                    <path d="M7.002 11a1 1 0 1 1 2 0 1 1 0 0 1-2 0M7.1 4.995a.905.905 0 1 1 1.8 0l-.35 3.507a.552.552 0 0 1-1.1 0z"/>
                </svg>
            </div>
        </div>

        <div class="summary-card">
            <div class="title">Out of Stock</div>
            <div class="value"><?php echo $out_stock; ?></div>
            <div class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-x-octagon" viewBox="0 0 16 16">
                    <path d="M4.54.146A.5.5 0 0 1 4.893 0h6.214a.5.5 0 0 1 .353.146l4.394 4.394a.5.5 0 0 1 .146.353v6.214a.5.5 0 0 1-.146.353l-4.394 4.394a.5.5 0 0 1-.353.146H4.893a.5.5 0 0 1-.353-.146L.146 11.46A.5.5 0 0 1 0 11.107V4.893a.5.5 0 0 1 .146-.353zM5.1 1 1 5.1v5.8L5.1 15h5.8l4.1-4.1V5.1L10.9 1z"/>
                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708"/>
                </svg>
            </div>
        </div>

    </div>

    <div class="top-toolbar">

        <input type="text" id="searchInput" placeholder="Search product or stock...">

        <a href="export_pdf.php" class="btn btn-export">📄 Export PDF</a>

        <form action="import_csv.php" method="POST" enctype="multipart/form-data">
            <input type="file" name="csv_file" accept=".csv" required>
            <button type="submit" class="btn btn-import">📥 Import CSV</button>
        </form>

    </div>

    

    <!-- Products Table -->
     <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Product Name</th>
                <th>Barcode</th>
                <th>Category</th>
                <th>Stock</th>
                <th>Minimum Level</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($products)):
                $status = "Normal";
                $class = "normal";

                if($row['quantity'] <= $row['minimum_level'] && $row['quantity'] > 0){
                    $status = "Low Stock";
                    $class = "low";
                }
                if($row['quantity'] == 0){
                    $status = "Out of Stock";
                    $class = "critical";
                }
            ?>
            <tr class="<?php echo $class; ?>">
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['product_name']; ?></td>
                <td><?php echo $row['barcode']; ?></td>
                <td><?php echo $row['category']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo $row['minimum_level']; ?></td>
                <td><span class="badge <?php echo $class; ?>"><?php echo $status; ?></span></td>
                <td>
                    <button class="btn restock-btn">Restock</button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    </div>

    <!-- Restock Modal -->
    <div class="modal" id="restockModal">
        <div class="modal-content animate-modal">
            <span class="close-btn" id="closeRestockModal">&times;</span>
            <h2>Restock Product</h2>
            <p class="product-name"><strong id="restockProductName"></strong></p>
            <p class="current-stock">Current Stock: <span id="restockCurrentStock"></span></p>

            <form id="restockForm">
                <input type="hidden" name="product_id" id="restockProductId">
                <input type="number" name="add_quantity" placeholder="Add Quantity" required min="1" class="input-field">
                <button type="submit" class="confirm-btn">Confirm Restock</button>
            </form>
        </div>
    </div>


<script>
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('keyup', function() {
        const filter = searchInput.value.toLowerCase();
        const table = document.querySelector('table tbody');
        const rows = table.getElementsByTagName('tr');

        for (let i = 0; i < rows.length; i++) {
            const productName = rows[i].getElementsByTagName('td')[1].innerText.toLowerCase(); 
            const stock = rows[i].getElementsByTagName('td')[2].innerText.toLowerCase();       

            // Only filter based on Product Name or Stock
            if(productName.includes(filter) || stock.includes(filter)) {
                rows[i].style.display = '';
            } else {
                rows[i].style.display = 'none';
            }
        }
    });
</script>

<script>
    // ===== RESTOCK MODAL =====
    const restockModal = document.getElementById('restockModal');
    const closeRestockModal = document.getElementById('closeRestockModal');
    const restockProductName = document.getElementById('restockProductName');
    const restockCurrentStock = document.getElementById('restockCurrentStock');
    const restockProductId = document.getElementById('restockProductId');
    const restockForm = document.getElementById('restockForm');

    // Open modal
    document.querySelectorAll('.btn.restock-btn').forEach(button => {
        button.addEventListener('click', function() {
            const row = this.closest('tr');
            const id = row.cells[0].innerText;
            const name = row.cells[1].innerText;
            const stock = row.cells[4].innerText;

            document.getElementById('restockProductName').innerText = name;
            document.getElementById('restockCurrentStock').innerText = stock;
            document.getElementById('restockProductId').value = id;

            const modal = document.getElementById('restockModal');
            modal.style.display = 'block';
            modal.classList.add('show');
        });
    });

    // Close modal
    document.getElementById('closeRestockModal').onclick = () => {
        const modal = document.getElementById('restockModal');
        modal.classList.remove('show');
        setTimeout(() => modal.style.display = 'none', 300); 
    };

    window.onclick = (event) => {
        const modal = document.getElementById('restockModal');
        if (event.target == modal) {
            modal.classList.remove('show');
            setTimeout(() => modal.style.display = 'none', 300);
        }
    };
    // AJAX form submission
    restockForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const productId = restockProductId.value;
        const addQuantity = this.add_quantity.value;

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'restock_ajax.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    // Update table stock instantly
                    const rows = document.querySelectorAll('table tbody tr');
                    rows.forEach(row => {
                        if (row.cells[0].innerText == productId) {
                            row.cells[2].innerText = response.new_stock;
                            // Update status badge
                            const badge = row.querySelector('.badge');
                            if(response.new_stock == 0){
                                badge.innerText = 'Out of Stock';
                                badge.className = 'badge critical';
                                row.className = 'critical';
                            } else if(response.new_stock <= row.cells[3].innerText){
                                badge.innerText = 'Low Stock';
                                badge.className = 'badge low';
                                row.className = 'low';
                            } else {
                                badge.innerText = 'Normal';
                                badge.className = 'badge normal';
                                row.className = 'normal';
                            }
                            // Update modal current stock
                            restockCurrentStock.innerText = response.new_stock;
                        }
                    });
                    restockModal.style.display = 'none';
                } else {
                    alert('Error restocking product.');
                }
            }
        };
        xhr.send('product_id=' + productId + '&add_quantity=' + addQuantity);
    });
</script>
