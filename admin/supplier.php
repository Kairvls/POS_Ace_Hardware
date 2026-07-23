<?php
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

/* =========================================
   ADD SUPPLIER
========================================= */

if(isset($_POST['add_supplier'])){

    $supplier_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['supplier_name'])
    );

    $contact_person = mysqli_real_escape_string(
        $conn,
        trim($_POST['contact_person'] ?? '')
    );

    $contact_number = mysqli_real_escape_string(
        $conn,
        trim($_POST['contact_number'] ?? '')
    );

    $supplier_address = mysqli_real_escape_string(
        $conn,
        trim($_POST['supplier_address'] ?? '')
    );

    $supplier_email_address = mysqli_real_escape_string(
        $conn,
        trim($_POST['supplier_email_address'] ?? '')
    );

    if($supplier_name != ''){

        $check = mysqli_query($conn, "

            SELECT id

            FROM suppliers

            WHERE supplier_name = '$supplier_name'

            LIMIT 1

        ");

        if(mysqli_num_rows($check) == 0){

            mysqli_query($conn, "

                INSERT INTO suppliers
                (
                    supplier_name,
                    contact_person,
                    contact_number,
                    supplier_address,
                    supplier_email_address
                )

                VALUES
                (
                    '$supplier_name',
                    '$contact_person',
                    '$contact_number',
                    '$supplier_address',
                    '$supplier_email_address'
                )

            ");

            echo "

            <script>

                Swal.fire({

                    icon: 'success',

                    title: 'Supplier Added',

                    text: 'New supplier created successfully',

                    timer: 1800,

                    showConfirmButton: false

                });

            </script>

            ";

        } else {

            echo "

            <script>

                Swal.fire({

                    icon: 'warning',

                    title: 'Duplicate Supplier',

                    text: 'Supplier already exists'

                });

            </script>

            ";

        }

    }

}

/* =========================================
   UPDATE SUPPLIER
========================================= */

if(isset($_POST['edit_supplier'])){

    $supplier_id = (int)$_POST['supplier_id'];
    $supplier_name = mysqli_real_escape_string($conn, trim($_POST['supplier_name']));
    $contact_person = mysqli_real_escape_string($conn, trim($_POST['contact_person'] ?? ''));
    $contact_number = mysqli_real_escape_string($conn, trim($_POST['contact_number'] ?? ''));
    $supplier_address = mysqli_real_escape_string($conn, trim($_POST['supplier_address'] ?? ''));
    $supplier_email_address = mysqli_real_escape_string($conn, trim($_POST['supplier_email_address'] ?? ''));

    if($supplier_name != ''){

        $check = mysqli_query($conn, "
            SELECT id
            FROM suppliers
            WHERE supplier_name = '$supplier_name' AND id != $supplier_id
            LIMIT 1
        ");

        if(mysqli_num_rows($check) == 0){

            mysqli_query($conn, "
                UPDATE suppliers
                SET
                    supplier_name = '$supplier_name',
                    contact_person = '$contact_person',
                    contact_number = '$contact_number',
                    supplier_address = '$supplier_address',
                    supplier_email_address = '$supplier_email_address'
                WHERE id = $supplier_id
            ");

            echo "
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Supplier Updated',
                    text: 'Supplier details saved successfully',
                    timer: 1800,
                    showConfirmButton: false
                }).then(() => {
                    window.location='index.php?page=supplier';
                });
            </script>
            ";

        } else {

            echo "
            <script>
                Swal.fire({
                    icon: 'warning',
                    title: 'Duplicate Supplier',
                    text: 'Supplier already exists'
                });
            </script>
            ";

        }

    }

}

/* =========================================
   DELETE SUPPLIER
========================================= */

if(isset($_GET['delete'])){

    $delete_id = (int)$_GET['delete'];

    mysqli_query($conn, "

        DELETE FROM suppliers

        WHERE id = $delete_id

    ");

    echo "

    <script>

        Swal.fire({

            icon: 'success',

            title: 'Deleted',

            text: 'Supplier removed successfully',

            timer: 1500,

            showConfirmButton: false

        }).then(() => {

            window.location='index.php?page=supplier';

        });

    </script>

    ";

}

/* =========================================
   FETCH SUPPLIERS
========================================= */

$suppliers = mysqli_query($conn, "

    SELECT

        suppliers.id,

        suppliers.supplier_name,
        suppliers.contact_person,
        suppliers.contact_number,
        suppliers.supplier_address,
        suppliers.supplier_email_address,

        COUNT(products.id) AS total_products

    FROM suppliers

    LEFT JOIN products
    ON suppliers.id = products.supplier_id

    GROUP BY suppliers.id

    ORDER BY

        total_products DESC,

        suppliers.supplier_name ASC

");

/* =========================================
   SEARCH + FILTER
========================================= */

$search = $_GET['search'] ?? '';
$search = mysqli_real_escape_string($conn, $search);

$filter_supplier = $_GET['filter_supplier'] ?? '';

/* =========================================
   FETCH SUPPLIERS
========================================= */

$query = "

    SELECT

        suppliers.id,

        suppliers.supplier_name,
        suppliers.contact_person,
        suppliers.contact_number,
        suppliers.supplier_address,
        suppliers.supplier_email_address,

        COUNT(DISTINCT products.id) AS total_products

    FROM suppliers

    LEFT JOIN products
    ON suppliers.id = products.supplier_id

    WHERE 1=1

";

/* =========================================
   SEARCH
========================================= */

if($search != ''){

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
   FILTER SUPPLIER
========================================= */

if($filter_supplier != ''){

    $filter_supplier = (int)$filter_supplier;

    $query .= "

        AND suppliers.id = $filter_supplier

    ";

}

/* =========================================
   GROUP + ORDER
========================================= */

$query .= "

    GROUP BY suppliers.id

    ORDER BY

        total_products DESC,

        suppliers.supplier_name ASC

";

/* =========================================
   EXECUTE QUERY
========================================= */

$suppliers = mysqli_query($conn, $query);

?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>

*{
    box-sizing:border-box;
}

.supplier-page{
    display:flex;
    flex-direction:column;
    gap:24px;
}

.table-card{
    background:white;
    border-radius:20px;
    overflow:hidden;
    box-shadow:
        0 10px 40px rgba(15,23,42,0.06);
}

.supplier-table{
    width:100%;
    border-collapse:collapse;
}

.supplier-table th{
    background:#f8fafc;
    color:#64748b;
    text-align:left;
    padding:18px;
    font-size:13px;
    text-transform:uppercase;
}

.supplier-table td{
    padding:20px 18px;
    border-top:1px solid #f1f5f9;
    color:#111827;
}

.supplier-table tr:hover{
    background:#fafafa;
}

.action-buttons{
    display:flex;
    gap:10px;
}

.view-btn{
    border:none;
    background:#dbeafe;
    color:#2563eb;
    padding:10px 16px;
    border-radius:12px;
    cursor:pointer;
    font-weight:600;
}

.edit-btn{
    border:none;
    background:#ecfdf5;
    color:#047857;
    padding:10px 16px;
    border-radius:12px;
    cursor:pointer;
    font-weight:600;
}

.delete-btn{
    border:none;
    background:#fee2e2;
    color:#dc2626;
    padding:10px 16px;
    border-radius:12px;
    cursor:pointer;
    font-weight:600;
}

.top-toolbar{

    display:flex;

    justify-content:space-between;

    align-items:center;

    gap:15px;

    margin-bottom:20px;

    background:#fff;

    padding:18px;

    border-radius:18px;

    box-shadow:
        0 4px 20px rgba(0,0,0,0.05);

}

#createSupplierBtn{

    border:none;

    padding:14px 22px;

    border-radius:14px;

    background:#9C0707;

    color:white;

    font-weight:600;

    cursor:pointer;

}

.modal{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,0.6);
    display:none;
    justify-content:center;
    align-items:center;
    z-index:9999;
    padding:20px;
}

.modal-content{
    width:100%;
    max-width:700px;
    background:white;
    border-radius:28px;
    padding:30px;
    position:relative;
}

.close-btn{
    position:absolute;
    top:18px;
    right:20px;
    font-size:28px;
    cursor:pointer;
    color:#64748b;
}

.form-group{
    margin-bottom:18px;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    font-weight:600;
    color:#475569;
}

.form-group input{
    width:100%;
    height:52px;
    border-radius:14px;
    border:1px solid #e2e8f0;
    padding:0 16px;
    background:#f8fafc;
}

.primary-btn{
    width:100%;
    height:52px;
    border:none;
    border-radius:14px;
    background:#9C0707;
    color:white;
    font-weight:600;
    cursor:pointer;
}

.product-card{
    background:#f8fafc;
    border-radius:18px;
    padding:22px;
    margin-top:16px;
}

.product-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:14px;
    margin-top:20px;
}

.info-box{
    background:white;
    border-radius:14px;
    padding:14px;
    border:1px solid #eef2f7;
}

.info-label{
    font-size:11px;
    text-transform:uppercase;
    color:#94a3b8;
    margin-bottom:6px;
}

.info-value{
    font-size:14px;
    font-weight:700;
}

.empty-products{
    text-align:center;
    padding:40px;
    color:#6b7280;
}

</style>

<div class="supplier-page">

    <div class="top-toolbar">

    <!-- LEFT SIDE -->
    <div
        style="
            display:flex;
            align-items:center;
            gap:14px;
            flex-wrap:wrap;
        "
    >

        <!-- SEARCH -->
        <form
            method="GET"
            style="
                display:flex;
                align-items:center;
                gap:10px;
            "
        >

            <input
                type="hidden"
                name="page"
                value="supplier"
            >

            <input
                type="text"
                name="search"
                placeholder="Search supplier or product..."
                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                style="
                    width:320px;
                    height:52px;
                    border-radius:14px;
                    border:1px solid #e2e8f0;
                    padding:0 16px;
                    background:#f8fafc;
                "
            >

            <button
                type="submit"
                style="
                    height:52px;
                    padding:0 20px;
                    border:none;
                    border-radius:14px;
                    background:#0f172a;
                    color:white;
                    font-weight:600;
                    cursor:pointer;
                "
            >

                Search

            </button>

        </form>

        <!-- FILTER -->
        <form method="GET">

            <input
                type="hidden"
                name="page"
                value="supplier"
            >

            <select
                name="filter_supplier"
                onchange="this.form.submit()"
                style="
                    width:260px;
                    height:52px;
                    border-radius:14px;
                    border:1px solid #e2e8f0;
                    padding:0 16px;
                    background:#f8fafc;
                    cursor:pointer;
                "
            >

                <option value="">
                    All Suppliers
                </option>

                <?php

                $supplierFilterQuery = mysqli_query($conn, "

                    SELECT *

                    FROM suppliers

                    ORDER BY supplier_name ASC

                ");

                while($filter = mysqli_fetch_assoc($supplierFilterQuery)){

                ?>

                    <option

                        value="<?= $filter['id'] ?>"

                        <?=

                        (
                            isset($_GET['filter_supplier'])
                            &&
                            $_GET['filter_supplier'] == $filter['id']
                        )

                        ? 'selected'
                        : ''

                        ?>

                    >

                        <?= $filter['supplier_name'] ?>

                    </option>

                <?php } ?>

            </select>

        </form>

        <!-- <a

            href="supplier_export_pdf.php
            ?search=<?= urlencode($_GET['search'] ?? '') ?>
            &filter_supplier=<?= urlencode($_GET['filter_supplier'] ?? '') ?>"

            target="_blank"

            style="
                height:52px;
                padding:0 22px;
                border-radius:14px;
                background:#2563eb;
                color:white;
                font-weight:600;
                text-decoration:none;
                display:flex;
                align-items:center;
                justify-content:center;
            "

        >

            Export PDF

        </a> -->

    </div>

    <!-- RIGHT SIDE -->
    <button
        id="createSupplierBtn"
        onclick="openCreateModal()"
    >

        + Create Supplier

    </button>

</div>

    <div class="table-card">

        <table class="supplier-table">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Supplier</th>
                    <th>Contact Person</th>
                    <th>Contact Number</th>
                    <th>Address</th>
                    <th>Email</th>
                    <th>Total Products</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

            <?php

            mysqli_data_seek($suppliers, 0);

            while($row = mysqli_fetch_assoc($suppliers)){

            ?>

                <tr>

                    <td>
                        <?= $row['id'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['supplier_name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['contact_person'] ?? '-') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['contact_number'] ?? '-') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['supplier_address'] ?? '-') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['supplier_email_address'] ?? '-') ?>
                    </td>

                    <td>
                        <?= $row['total_products'] ?>
                    </td>

                    <td>

                        <div class="action-buttons">

                            <button
                                class="view-btn"
                                onclick="openProductsModal(<?= $row['id'] ?>)"
                            >
                                View
                            </button>

                            <button
                                class="edit-btn"
                                onclick="openEditModal(
                                    '<?= $row['id'] ?>',
                                    '<?= htmlspecialchars(addslashes($row['supplier_name'])) ?>',
                                    '<?= htmlspecialchars(addslashes($row['contact_person'] ?? '')) ?>',
                                    '<?= htmlspecialchars(addslashes($row['contact_number'] ?? '')) ?>',
                                    '<?= htmlspecialchars(addslashes($row['supplier_address'] ?? '')) ?>',
                                    '<?= htmlspecialchars(addslashes($row['supplier_email_address'] ?? '')) ?>'
                                )"
                            >
                                Edit
                            </button>

                            <button
                                class="delete-btn"
                                onclick="confirmDelete(<?= $row['id'] ?>)"
                            >
                                Delete
                            </button>

                        </div>

                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>

    </div>

</div>

<!-- =========================================
   CREATE SUPPLIER MODAL
========================================= -->

<div
    class="modal"
    id="createModal"
>

    <div class="modal-content">

        <span
            class="close-btn"
            onclick="closeCreateModal()"
        >
            &times;
        </span>

        <h2 style="margin-bottom:24px;">

            Create Supplier

        </h2>

        <form method="POST">

            <div class="form-group">

                <label>Supplier Name</label>

                <input
                    type="text"
                    name="supplier_name"
                    placeholder="GIS Corp."
                    required
                >

            </div>

            <div class="form-group">

                <label>Contact Person</label>

                <input
                    type="text"
                    name="contact_person"
                    placeholder="e.g. Jhon Carlo Suan"
                >

            </div>

            <div class="form-group">

                <label>Contact Number</label>

                <input
                    type="text"
                    name="contact_number"
                    placeholder="0917 123 4567"
                >

            </div>

            <div class="form-group">

                <label>Address</label>

                <input
                    type="text"
                    name="supplier_address"
                    placeholder="Ormoc City, Leyte"
                >

            </div>

            <div class="form-group">

                <label>Email Address</label>

                <input
                    type="email"
                    name="supplier_email_address"
                    placeholder="supplier@example.com"
                >

            </div>

            <button
                type="submit"
                name="add_supplier"
                class="primary-btn"
            >

                Create Supplier

            </button>

        </form>

    </div>

</div>

<!-- =========================================
   EDIT SUPPLIER MODAL
========================================= -->

<div class="modal" id="editModal">

    <div class="modal-content">

        <span class="close-btn" onclick="closeEditModal()">&times;</span>

        <h2 style="margin-bottom:24px;">Edit Supplier</h2>

        <form method="POST">

            <input type="hidden" name="supplier_id" id="edit_supplier_id">

            <div class="form-group">
                <label>Supplier Name</label>
                <input type="text" name="supplier_name" id="edit_supplier_name" required>
            </div>

            <div class="form-group">
                <label>Contact Person</label>
                <input type="text" name="contact_person" id="edit_contact_person">
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number" id="edit_contact_number">
            </div>

            <div class="form-group">
                <label>Address</label>
                <input type="text" name="supplier_address" id="edit_supplier_address">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="supplier_email_address" id="edit_supplier_email_address">
            </div>

            <button type="submit" name="edit_supplier" class="primary-btn">Update Supplier</button>

        </form>

    </div>

</div>

<!-- =========================================
   SUPPLIER PRODUCTS MODAL
========================================= -->

<div
    class="modal"
    id="productsModal"
>

    <div class="modal-content">

        <span
            class="close-btn"
            onclick="closeProductsModal()"
        >
            &times;
        </span>

        <h2 id="supplierTitle">

            Supplier Products

        </h2>

        <div id="supplierProductsContainer">

        <?php

        mysqli_data_seek($suppliers, 0);

        while($supplier = mysqli_fetch_assoc($suppliers)){

            $supplier_id = $supplier['id'];

            $items = mysqli_query($conn, "

                SELECT

                    products.product_name,

                    products.barcode,

                    products.brand,

                    products.final_price,

                    products.size,

                    products.unit,

                    inventory_restock.quantity

                FROM products

                LEFT JOIN inventory_restock
                ON products.id = inventory_restock.product_id

                WHERE products.supplier_id = $supplier_id

            ");

            while($item = mysqli_fetch_assoc($items)){

        ?>

            <div
                class="product-card supplier-product"
                data-supplier="<?= $supplier_id ?>"
                style="display:none;"
            >

                <h3>

                    <?= htmlspecialchars($item['product_name']) ?>

                </h3>

                <div class="product-grid">

                    <div class="info-box">

                        <div class="info-label">
                            Barcode
                        </div>

                        <div class="info-value">
                            <?= $item['barcode'] ?>
                        </div>

                    </div>

                    <div class="info-box">

                        <div class="info-label">
                            Brand
                        </div>

                        <div class="info-value">
                            <?= $item['brand'] ?>
                        </div>

                    </div>

                    <div class="info-box">

                        <div class="info-label">
                            Final Price
                        </div>

                        <div class="info-value">
                            ₱ <?= number_format($item['final_price'],2) ?>
                        </div>

                    </div>

                    <div class="info-box">

                        <div class="info-label">
                            Stock
                        </div>

                        <div class="info-value">
                            <?= $item['quantity'] ?>
                        </div>

                    </div>

                    <div class="info-box">

                        <div class="info-label">
                            Size
                        </div>

                        <div class="info-value">
                            <?= $item['size'] ?>
                        </div>

                    </div>

                    <div class="info-box">

                        <div class="info-label">
                            Unit
                        </div>

                        <div class="info-value">
                            <?= $item['unit'] ?>
                        </div>

                    </div>

                </div>

            </div>

        <?php

            }

        }

        ?>

        </div>

    </div>

</div>

<script>

function openCreateModal(){

    document.getElementById('createModal')
    .style.display = 'flex';

}

function closeCreateModal(){

    document.getElementById('createModal')
    .style.display = 'none';

}

function openEditModal(id, supplierName, contactPerson, contactNumber, supplierAddress, supplierEmail){
    document.getElementById('edit_supplier_id').value = id;
    document.getElementById('edit_supplier_name').value = supplierName;
    document.getElementById('edit_contact_person').value = contactPerson || '';
    document.getElementById('edit_contact_number').value = contactNumber || '';
    document.getElementById('edit_supplier_address').value = supplierAddress || '';
    document.getElementById('edit_supplier_email_address').value = supplierEmail || '';
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal(){
    document.getElementById('editModal').style.display = 'none';
}

function openProductsModal(supplierId){

    document.getElementById('productsModal')
    .style.display = 'flex';

    const products =
        document.querySelectorAll('.supplier-product');

    let found = false;

    products.forEach(product => {

        if(product.dataset.supplier == supplierId){

            product.style.display = 'block';

            found = true;

        } else {

            product.style.display = 'none';

        }

    });

    if(!found){

        document.getElementById(
            'supplierProductsContainer'
        ).innerHTML = `

            <div class="empty-products">

                No products found.

            </div>

        `;

    }

}

function closeProductsModal(){

    document.getElementById('productsModal')
    .style.display = 'none';

    location.reload();

}

function confirmDelete(id){

    Swal.fire({

        title: 'Delete Supplier?',

        text: 'This action cannot be undone',

        icon: 'warning',

        showCancelButton: true,

        confirmButtonColor: '#9C0707',

        confirmButtonText: 'Delete'

    }).then((result) => {

        if(result.isConfirmed){

            window.location =
                'index.php?page=supplier&delete=' + id;

        }

    });

}

window.onclick = function(event){

    const createModal =
        document.getElementById('createModal');

    const productsModal =
        document.getElementById('productsModal');

    if(event.target == createModal){

        createModal.style.display = 'none';

    }

    if(event.target == productsModal){

        productsModal.style.display = 'none';

    }

    if(event.target == document.getElementById('editModal')){

        document.getElementById('editModal').style.display = 'none';

    }

}

</script>