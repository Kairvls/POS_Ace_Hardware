<?php
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

/* =========================================
   SEARCH
========================================= */
$search = $_GET['search'] ?? '';
$search = mysqli_real_escape_string($conn, $search);

/* =========================================
   FETCH INVENTORY DATA
========================================= */
if($search){

    $products = mysqli_query($conn, "

        SELECT

            inventory_restock.id AS inventory_id,

            inventory_restock.barcode,
            inventory_restock.size,
            inventory_restock.unit,
            inventory_restock.quantity,

            products.id AS product_id,
            products.product_name,
            
            inventory_restock.reorder_level,
            

            categories.category_name

        FROM inventory_restock

        INNER JOIN products
        ON inventory_restock.product_id = products.id

        LEFT JOIN categories 
        ON inventory_restock.category_id = categories.id

        WHERE
            products.product_name LIKE '%$search%'
            OR inventory_restock.barcode LIKE '%$search%'

        ORDER BY inventory_restock.quantity ASC

    ");

} else {

    $products = mysqli_query($conn, "

        SELECT

            inventory_restock.id AS inventory_id,

            inventory_restock.barcode,
            inventory_restock.size,
            inventory_restock.unit,
            inventory_restock.quantity,

            
            products.id AS product_id,
            products.product_name,

            inventory_restock.price,
            inventory_restock.reorder_level,
            inventory_restock.image,



            categories.category_name

        FROM inventory_restock

        INNER JOIN products
        ON inventory_restock.product_id = products.id

        LEFT JOIN categories 
        ON inventory_restock.category_id = categories.id

        ORDER BY inventory_restock.quantity ASC

    ");
}

/* =========================================
   TOTAL PRODUCTS
========================================= */
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT COUNT(*) AS total
    FROM products

"))['total'] ?? 0;

/* =========================================
   LOW STOCK
========================================= */
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT COUNT(*) AS total

    FROM (

        SELECT

            products.id,

            SUM(inventory_restock.quantity) AS total_stock,

            MAX(inventory_restock.reorder_level) AS reorder_level

        FROM inventory_restock

        INNER JOIN products
        ON inventory_restock.product_id = products.id

        GROUP BY products.id

        HAVING
            total_stock <= reorder_level
            AND total_stock > 0

    ) AS low_stock_table

"))['total'] ?? 0;


/* =========================================
   OUT OF STOCK
========================================= */
$out_stock = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT COUNT(*) AS total

    FROM (

        SELECT
            products.id,
            SUM(inventory_restock.quantity) AS total_stock

        FROM products

        INNER JOIN inventory_restock
        ON products.id = inventory_restock.product_id

        GROUP BY products.id

        HAVING total_stock <= 0

    ) AS out_stock_table

"))['total'] ?? 0;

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

    .badge.normal {

        background: #16a34a;
        color: #ffffff;

    }

    .badge.low {

        background: #eab308;
        color: #111827;

    }

    .badge.critical {

        background: #dc2626;
        color: #ffffff;

    }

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
        background: red;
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

        <input type="text" id="searchInput" placeholder="Search product name or barcode...">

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
                <th>Size</th> 
                <th>Unit</th>
                <th>Category</th>
                <th>Stock</th>
                <th>Reorder Level</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($products)):
                $status = "Normal";
                $class = "normal";

                if(

                    $row['quantity'] <= ($row['reorder_level'] + 3)
                    &&
                    $row['quantity'] > 0

                ) {

                    $status = "Low Stock";

                    $class = "low";

                }
                if($row['quantity'] == 0){
                    $status = "Out of Stock";
                    $class = "critical";
                }
            ?>
            <tr class="<?php echo $class; ?>">
                <td><?php echo $row['product_id']; ?></td>
                <td><?php echo $row['product_name']; ?></td>
                <td><?php echo $row['barcode']; ?></td>
                <td><?php echo $row['size']; ?></td> 
                <td><?php echo $row['unit']; ?></td>
                <td><?php echo $row['category_name']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo $row['reorder_level']; ?></td>
                <td><span class="badge <?php echo $class; ?>"><?php echo $status; ?></span></td>
                <td>
                    <button class="btn restock-btn">Update</button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    </div>

    <!-- Restock Modal -->

   
    <!-- =========================================
        UPDATE INVENTORY MODAL
    ========================================= -->

    <div class="modal" id="restockModal">

        <div class="modal-content modern-modal">

            <!-- CLOSE -->
            <span
                class="close-btn"
                id="closeRestockModal"
            >
                &times;
            </span>

            <!-- HEADER -->
            <div class="modal-header">

                <h2>
                    Update Inventory
                </h2>

                <p id="restockProductName"></p>

            </div>

            <!-- STOCK CARD -->
            <div class="stock-card">

                <span>Current Stock</span>

                <h1 id="restockCurrentStock">0</h1>

            </div>

            <!-- FORM -->
            <form id="restockForm">

                <!-- HIDDEN -->
                <input
                    type="hidden"
                    name="inventory_id"
                    id="restockProductId"
                >

                <!-- GRID -->
                <div class="form-grid">

                    <!-- SIZE -->
                    <div class="form-group">

                        <label>Size</label>

                        <input
                            type="text"
                            name="size"
                            id="restockSize"
                            class="input-field"
                            placeholder="Enter Size"
                        >

                    </div>

                    <!-- UNIT -->
                    <div class="form-group">

                        <label>Unit</label>

                        <select
                            name="unit"
                            id="restockUnit"
                            class="input-field"
                        >

                            <option value="">Select Unit</option>

                            <option value="pc/s">pc/s</option>
                            <option value="kg">kg</option>
                            <option value="L">L</option>
                            <option value="M">M</option>
                            <option value="box/s">box/s</option>
                            <option value="pack/s">pack/s</option>
                            <option value="size">size</option>
                            <option value="inch/s">inch/s</option>
                            <option value="W">W</option>

                        </select>

                    </div>

                    <!-- ADD -->
                    <div class="form-group">

                        <label>Add Quantity</label>

                        <input type="number" name="add_quantity" id="addQuantity" class="input-field" placeholder="e.g. (5)" min="1" >

                    </div>

                    <div class="form-group">

                        <label>Reorder Level</label>

                        <input
                            type="number"
                            name="reorder_level"
                            id="restockReorderLevel"
                            class="input-field"
                            placeholder="Enter Reorder Level"
                            min="0"
                        >

                    </div>

                </div>

                <!-- BUTTON -->
                <button
                    type="submit"
                    class="confirm-btn modern-btn"
                    style="background: transparent; border: 1px solid gray; color: black;"
                >

                    Confirm Update

                </button>

            </form>

        </div>

    </div>

<!-- SWEET ALERT -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>

/* =========================
   MODAL BACKDROP
========================= */

.modal {

    display: none;
    position: fixed;
    z-index: 9999;

    left: 0;
    top: 0;

    width: 100%;
    height: 100%;

    background: rgba(15,23,42,0.55);

    backdrop-filter: blur(6px);

    justify-content: center;
    align-items: center;

}

/* =========================
   MODAL BOX
========================= */

.modern-modal {

    width: 100%;
    max-width: 650px;

    border-radius: 28px;

    padding: 35px;

    background: rgba(255,255,255,0.92);

    box-shadow:
        0 25px 50px rgba(0,0,0,0.18);

    animation: modalPop .25s ease;

}

/* =========================
   ANIMATION
========================= */

@keyframes modalPop {

    from {
        opacity: 0;
        transform: scale(.95);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }

}

/* =========================
   CLOSE BUTTON
========================= */

.close-btn {

    position: absolute;

    top: 20px;
    right: 25px;

    font-size: 30px;

    cursor: pointer;

    color: #64748b;

    transition: .2s;

}

.close-btn:hover {

    color: #111827;
    transform: rotate(90deg);

}

/* =========================
   HEADER
========================= */

.modal-header {

    margin-bottom: 25px;

}

.modal-header h2 {

    margin: 0;

    font-size: 30px;
    font-weight: 700;

    color: #0f172a;

}

.modal-header p {

    margin-top: 8px;

    color: #64748b;

    font-size: 15px;

}

/* =========================
   STOCK CARD
========================= */

.stock-card {

    color: white;

    border-radius: 20px;

    padding: 22px;

    margin-bottom: 28px;

    transition: .25s ease;

}

/* NORMAL */

.stock-card.normal-stock{

    background: #e2fee4;

    color: green;

    border: 1px solid green;

}

/* LOW STOCK */

.stock-card.low-stock{

    background: #fefae2;

    color: black;

    border: 1px solid yellow;

}

/* OUT OF STOCK */

.stock-card.out-stock{

    background: #fee2e2;

    color: red;

    border: 1px solid red;

}

.stock-card span {

    font-size: 14px;
    opacity: .9;

}

.stock-card h1 {

    margin: 10px 0 0;

    font-size: 42px;

}

/* =========================
   GRID
========================= */

.form-grid {

    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(220px,1fr));

    gap: 20px;

}

/* =========================
   GROUP
========================= */

.form-group {

    display: flex;
    flex-direction: column;

}

/* =========================
   LABEL
========================= */

.form-group label {

    margin-bottom: 8px;

    font-size: 14px;
    font-weight: 600;

    color: #334155;

}

/* =========================
   INPUTS
========================= */

.input-field {

    width: 100%;

    padding: 14px 16px;

    border-radius: 14px;

    border: 1px solid #dbe2ea;

    background: #f8fafc;

    font-size: 15px;

    transition: .2s;

}

.input-field:focus {

    outline: none;

    border-color: #2563eb;

    box-shadow:
        0 0 0 4px rgba(37,99,235,0.15);

    background: white;

}

/* =========================
   READONLY
========================= */

.readonly-field {

    background: #e2e8f0;

    font-weight: 700;

    color: #0f172a;

}

/* =========================
   BUTTON
========================= */

.modern-btn {

    width: 100%;

    margin-top: 30px;

    border: none;

    padding: 16px;

    border-radius: 18px;

    background: red;

    color: white;

    font-size: 16px;
    font-weight: 700;

    cursor: pointer;

    transition: .25s;

}

.modern-btn:hover {

    transform: translateY(-2px);

    

}

/* =========================
   MOBILE
========================= */

@media(max-width:768px){

    .modern-modal {

        padding: 25px;

        border-radius: 22px;

    }

    .stock-card h1 {

        font-size: 32px;

    }

}

</style>








<script>

/* =========================================
   SEARCH FILTER
========================================= */

const searchInput = document.getElementById('searchInput');

searchInput.addEventListener('keyup', function() {

    const filter = searchInput.value.toLowerCase();

    const table = document.querySelector('table tbody');

    const rows = table.getElementsByTagName('tr');

    for(let i = 0; i < rows.length; i++){

        const productName = rows[i]
            .getElementsByTagName('td')[1]
            .innerText
            .toLowerCase();

        const barcode = rows[i]
            .getElementsByTagName('td')[2]
            .innerText
            .toLowerCase();

        if(
            productName.includes(filter) ||
            barcode.includes(filter)
        ){

            rows[i].style.display = '';

        } else {

            rows[i].style.display = 'none';

        }
    }

});

/* =========================================
   MODAL ELEMENTS
========================================= */

const restockModal = document.getElementById('restockModal');

const closeRestockModal = document.getElementById('closeRestockModal');

const restockProductName = document.getElementById('restockProductName');

const restockCurrentStock = document.getElementById('restockCurrentStock');

const restockProductId = document.getElementById('restockProductId');

const restockSize = document.getElementById('restockSize');

const restockUnit = document.getElementById('restockUnit');

const readonlyQuantity = document.getElementById('readonlyQuantity');

const addQuantity = document.getElementById('addQuantity');

const restockReorderLevel = document.getElementById('restockReorderLevel');

const restockForm = document.getElementById('restockForm');

const stockCard = document.querySelector('.stock-card');

let currentRow = null;

/* =========================================
   OPEN MODAL
========================================= */

document.querySelectorAll('.restock-btn').forEach(button => {

    button.addEventListener('click', function(){

        const row = this.closest('tr');

        currentRow = row;

        /* =========================
           TABLE INDEXES
        ========================= */

        const inventoryId = row.cells[0].innerText;

        const productName = row.cells[1].innerText;

        const barcode = row.cells[2].innerText;

        const size = row.cells[3].innerText;

        const unit = row.cells[4].innerText;

        const stock = row.cells[6].innerText;

        const reorderLevel = row.cells[7].innerText;

        /* =========================
           SET MODAL DATA
        ========================= */

        restockProductName.innerText =
            `${productName} (${barcode})`;

        restockCurrentStock.innerText = stock;

        /* =========================
        STOCK CARD COLORS
        ========================= */

        stockCard.classList.remove(
            'normal-stock',
            'low-stock',
            'out-stock'
        );

        const stockNumber =
            parseInt(stock);

        const reorderNumber =
            parseInt(reorderLevel);

        if(stockNumber <= 0){

            stockCard.classList.add(
                'out-stock'
            );

        }

        else if(stockNumber <= reorderNumber + 3){

            stockCard.classList.add(
                'low-stock'
            );

        }

        else{

            stockCard.classList.add(
                'normal-stock'
            );

        }

        

        restockReorderLevel.value = reorderLevel;

        restockSize.value = size;

        restockUnit.value = unit;

        restockProductId.value = inventoryId;

        addQuantity.value = '';

        /* =========================
           SHOW MODAL
        ========================= */

        restockModal.style.display = 'flex';

        setTimeout(() => {

            restockModal.classList.add('show');

        }, 10);

    });

});

/* =========================================
   CLOSE MODAL
========================================= */

function closeModal(){

    restockModal.classList.remove('show');

    setTimeout(() => {

        restockModal.style.display = 'none';

    }, 250);

    restockForm.reset();

}

closeRestockModal.onclick = closeModal;

window.onclick = function(event){

    if(event.target === restockModal){

        closeModal();

    }

};

/* =========================================
   AJAX UPDATE
========================================= */


restockForm.addEventListener('submit', function(e){

    e.preventDefault();

    const inventoryId = restockProductId.value;

    const quantityToAdd =
        parseInt(addQuantity.value) || 0;

    const size = restockSize.value.trim();

    const unit = restockUnit.value;

    /* =========================
       CURRENT VALUES
    ========================= */

    const currentSize =
        currentRow.cells[3].innerText.trim();

    const currentUnit =
        currentRow.cells[4].innerText.trim();

    const currentStock =
        parseInt(currentRow.cells[6].innerText);
    
    const currentReorderLevel =
        parseInt(currentRow.cells[7].innerText);

    /* =========================
       CHECK CHANGES
    ========================= */

    const hasSizeChanged =
        size !== currentSize;

    const hasUnitChanged =
        unit !== currentUnit;

    const hasQuantityAdded =
        quantityToAdd > 0;

    const hasReorderChanged =

    parseInt(restockReorderLevel.value)
    !== currentReorderLevel;

    /* =========================
       NO CHANGES
    ========================= */

    if(

        !hasSizeChanged &&
        !hasUnitChanged &&
        !hasQuantityAdded &&
        !hasReorderChanged

    ){

        
        closeModal();

        Swal.fire({

            icon: 'info',

            title: 'No Changes Made',

            text: 'Nothing was updated.',

            timer: 1800,

            showConfirmButton: false,

            confirmButtonColor: '#2563eb',

            background: '#ffffff'

        });

        return;



        return;

    }

    /* =========================
       AJAX
    ========================= */

    const xhr = new XMLHttpRequest();

    xhr.open('POST', 'restock_ajax.php', true);

    xhr.setRequestHeader(
        'Content-Type',
        'application/x-www-form-urlencoded'
    );

    xhr.onload = function(){

        if(xhr.status === 200){

            const response = JSON.parse(xhr.responseText);

            if(response.success){

                /* =========================
                   UPDATE TABLE
                ========================= */

                currentRow.cells[3].innerText = size;

                currentRow.cells[4].innerText = unit;

                currentRow.cells[6].innerText =
                    response.new_stock;

                currentRow.cells[7].innerText =
                    restockReorderLevel.value;

                /* =========================
                   UPDATE STATUS
                ========================= */

                const minLevel = parseInt(
                    currentRow.cells[7].innerText
                );

                const newStock = parseInt(
                    response.new_stock
                );

                const badge = currentRow
                    .querySelector('.badge');

                if(newStock <= 0){

                    badge.innerText = 'Out of Stock';

                    badge.className =
                        'badge critical';

                    currentRow.className =
                        'critical';

                }

                else if(newStock <= minLevel){

                    badge.innerText = 'Low Stock';

                    badge.className =
                        'badge low';

                    currentRow.className =
                        'low';

                }

                else {

                    badge.innerText = 'Normal';

                    badge.className =
                        'badge normal';

                    currentRow.className =
                        'normal';

                }

                /* =========================
                   UPDATE MODAL
                ========================= */

                restockCurrentStock.innerText =
                    response.new_stock;

                

                /* =========================
                   CLOSE MODAL
                ========================= */

                closeModal();

                /* =========================
                   SUCCESS ALERT
                ========================= */

                Swal.fire({

                    icon: 'success',

                    title: 'Inventory Updated',

                    text: hasQuantityAdded
                        ? 'Stock updated successfully.'
                        : 'Size / unit updated successfully.',

                    timer: 1800,

                    showConfirmButton: false,

                    background: '#ffffff'

                });

            }

            else {

                Swal.fire({

                    icon: 'error',

                    title: 'Update Failed',

                    text:
                        response.error ||
                        'Something went wrong.',

                    confirmButtonColor: '#dc2626'

                });

            }

        }

    };

    xhr.send(

        `inventory_id=${inventoryId}` +
        `&add_quantity=${quantityToAdd}` +
        `&size=${encodeURIComponent(size)}` +
        `&unit=${encodeURIComponent(unit)}` +
        `&reorder_level=${encodeURIComponent(
        restockReorderLevel.value
    )}`

    );

});



</script>


