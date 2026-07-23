
<?php
require_once __DIR__ . '/../../config/database.php';
/** @var mysqli $conn */

$error = "";
$success = "";

function getNextBarcodeNumber($conn, $categoryCode, $productCode) {

    $sql = "
        SELECT barcode
        FROM products
        WHERE barcode LIKE '$categoryCode-$productCode-%'
    ";

    $result = mysqli_query($conn, $sql);

    $usedNumbers = [];

    while($row = mysqli_fetch_assoc($result)) {

        $parts = explode('-', $row['barcode']);

        if(isset($parts[2])) {
            $usedNumbers[] = (int)$parts[2];
        }
    }

    sort($usedNumbers);

    $expected = 1;

    foreach($usedNumbers as $num) {

        if($num == $expected) {
            $expected++;
        } elseif($num > $expected) {
            break;
        }
    }

    return str_pad($expected, 3, '0', STR_PAD_LEFT);
}

/* =========================================
   SUPPLIER OPTIONS
========================================= */

$supplierOptions = mysqli_query($conn, "

    SELECT *

    FROM suppliers

    ORDER BY supplier_name ASC

");

/* =========================================
   SAVE PRODUCT
========================================= */

if(isset($_POST['save'])) {

    $product_name = trim($_POST['product_name']);

    $categoryName = mysqli_real_escape_string(
        $conn,
        $_POST['category']
    );

    $categoryQuery = mysqli_query($conn, "

        SELECT id

        FROM categories

        WHERE category_name = '$categoryName'

        LIMIT 1

    ");

    $categoryData = mysqli_fetch_assoc($categoryQuery);

    $category_id = $categoryData['id'];

    $supplier_name = mysqli_real_escape_string(
        $conn,
        $_POST['supplier_name']
    );

    $supplierCheck = mysqli_query($conn, "

        SELECT id

        FROM suppliers

        WHERE supplier_name = '$supplier_name'

        LIMIT 1

    ");

    if(mysqli_num_rows($supplierCheck) > 0){

        $supplierData = mysqli_fetch_assoc($supplierCheck);

        $supplier_id = $supplierData['id'];

    } else {

        mysqli_query($conn, "

            INSERT INTO suppliers
            (
                supplier_name
            )

            VALUES
            (
                '$supplier_name'
            )

        ");

        $supplier_id = mysqli_insert_id($conn);
    }

    $brand = trim($_POST['brand'] ?? '');

    if($_POST['size'] === 'custom'){

        $size = trim($_POST['custom_size']);

    } else {

        $size = trim($_POST['size']);
    }
    $unit = trim($_POST['unit'] ?? '');

    $base_price = (float)$_POST['base_price'];

    $tax_percentage = (float)$_POST['tax_percentage'];

    $discount_type = $_POST['discount_type'];

    $discount_value = (float)$_POST['discount_value'];

    $reorder_level = (int)$_POST['reorder_level'];

    $shelf_location = trim($_POST['shelf_location']);

    $categoryPrefixes = [

        "Electrical" => "ELEC",
        "Tools" => "TOOL",
        "Plumbing" => "PLUM",
        "Hardware" => "HARD",
        "Paints & Sundries" => "PAINT",
        "Automotive" => "AUTO",
        "Cleaning & Chemicals" => "CLEAN",
        "Storage" => "STOR",
        "Appliances" => "APP",
        "Lawn, Garden & Outdoor" => "LAWN",
        "Pets" => "PET"

    ];

    $categoryCode = $categoryPrefixes[$categoryName] ?? "GEN";

    $productCode = strtoupper(substr(

        preg_replace('/[^A-Za-z]/', '', $product_name),

        0,

        3

    ));

    $productCode = str_pad($productCode, 3, "X");

    $nextNumber = getNextBarcodeNumber(
        $conn,
        $categoryCode,
        $productCode
    );

    $barcode = $categoryCode . "-" . $productCode . "-" . $nextNumber;

    $tax_amount = $base_price * ($tax_percentage / 100);

    $price_with_tax = $base_price + $tax_amount;

    $final_price = $price_with_tax;

    if($discount_type == "percentage") {

        $final_price -= (
            $price_with_tax *
            ($discount_value / 100)
        );

    } elseif($discount_type == "fixed") {

        $final_price -= $discount_value;
    }

    if($final_price < 0) {
        $final_price = 0;
    }

    $imagePath = null;

    if(
        isset($_FILES['image']) &&
        $_FILES['image']['name'] != ''
    ){

        $targetDir = "uploads/";

        if(!is_dir($targetDir)) {

            mkdir($targetDir, 0777, true);
        }

        $imagePath = $targetDir .
            time() .
            "_" .
            basename($_FILES['image']['name']);

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            $imagePath
        );
    }

    $duplicate = mysqli_query($conn, "

        SELECT id

        FROM products

        WHERE product_name = '$product_name'

        LIMIT 1

    ");

    if(mysqli_num_rows($duplicate) > 0){

        $error = "duplicate_add";

    } else {

        mysqli_query($conn, "

            INSERT INTO products
            (
                product_name,
                barcode,
                category_id,
                supplier_id,
                brand,
                size,
                unit,
                base_price,
                tax_percentage,
                discount_type,
                discount_value,
                final_price,
                reorder_level,
                shelf_location,
                image
            )

            VALUES
            (
                '$product_name',
                '$barcode',
                '$category_id',
                '$supplier_id',
                '$brand',
                '$size',
                '$unit',
                '$base_price',
                '$tax_percentage',
                '$discount_type',
                '$discount_value',
                '$final_price',
                '$reorder_level',
                '$shelf_location',
                '$imagePath'
            )

        ");

        $product_id = mysqli_insert_id($conn);

        mysqli_query($conn, "

            INSERT INTO inventory_restock
            (
                product_id,
                quantity
            )

            VALUES
            (
                '$product_id',
                0
            )

        ");

        $success = "added";
    }
}

/* =========================================
   UPDATE PRODUCT
========================================= */

if(isset($_POST['update'])) {

    $inventory_id = (int)$_POST['inventory_id'];

    $product_name = trim($_POST['product_name']);

    $categoryName = mysqli_real_escape_string(
        $conn,
        $_POST['category']
    );

    $categoryQuery = mysqli_query($conn, "

        SELECT id

        FROM categories

        WHERE category_name = '$categoryName'

        LIMIT 1

    ");

    $categoryData = mysqli_fetch_assoc($categoryQuery);

    $category_id = $categoryData['id'];

    $supplier_name = mysqli_real_escape_string(
        $conn,
        $_POST['supplier_name']
    );

    $supplierCheck = mysqli_query($conn, "

        SELECT id

        FROM suppliers

        WHERE supplier_name = '$supplier_name'

        LIMIT 1

    ");

    if(mysqli_num_rows($supplierCheck) > 0){

        $supplierData = mysqli_fetch_assoc($supplierCheck);

        $supplier_id = $supplierData['id'];

    } else {

        mysqli_query($conn, "

            INSERT INTO suppliers
            (
                supplier_name
            )

            VALUES
            (
                '$supplier_name'
            )

        ");

        $supplier_id = mysqli_insert_id($conn);
    }

    $brand = trim($_POST['brand']);

    if($_POST['size'] === 'custom'){

        $size = trim($_POST['custom_size']);

    } else {

        $size = trim($_POST['size']);
    }
    $unit = trim($_POST['unit']);

    $base_price = (float)$_POST['base_price'];

    $tax_percentage = (float)$_POST['tax_percentage'];

    $discount_type = $_POST['discount_type'];

    $discount_value = (float)$_POST['discount_value'];

    

    $shelf_location = trim($_POST['shelf_location']);

    $tax_amount = $base_price * ($tax_percentage / 100);

    $price_with_tax = $base_price + $tax_amount;

    $final_price = $price_with_tax;

    if($discount_type == "percentage") {

        $final_price -= (
            $price_with_tax *
            ($discount_value / 100)
        );

    } elseif($discount_type == "fixed") {

        $final_price -= $discount_value;
    }

    if($final_price < 0) {
        $final_price = 0;
    }

    $imageSQL = "";

    if(
        isset($_FILES['image']) &&
        $_FILES['image']['name'] != ''
    ){

        $targetDir = "uploads/";

        if(!is_dir($targetDir)) {

            mkdir($targetDir, 0777, true);
        }

        $imagePath = $targetDir .
            time() .
            "_" .
            basename($_FILES['image']['name']);

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            $imagePath
        );

        $imageSQL = ",
            image = '$imagePath'
        ";
    }

    mysqli_query($conn, "

        UPDATE products

        SET

            product_name = '$product_name',

            category_id = '$category_id',

            supplier_id = '$supplier_id',

            brand = '$brand',

            size = '$size',

            unit = '$unit',

            base_price = '$base_price',

            tax_percentage = '$tax_percentage',

            discount_type = '$discount_type',

            discount_value = '$discount_value',

            final_price = '$final_price',

            

            shelf_location = '$shelf_location'

            $imageSQL

        WHERE id = (

            SELECT product_id

            FROM inventory_restock

            WHERE id = '$inventory_id'

        )

    ");

    $success = "updated";
}

/* =========================================
   FETCH PRODUCTS
========================================= */

$productsResult = mysqli_query($conn, "

    SELECT

        inventory_restock.id AS inventory_id,

        inventory_restock.quantity,

        products.id AS product_id,

        products.product_name,
        products.barcode,
        products.brand,
        products.size,
        products.unit,

        products.base_price,
        products.tax_percentage,
        products.discount_type,
        products.discount_value,

        products.final_price,
        products.reorder_level,
        products.shelf_location,
        products.image,

        categories.category_name,

        suppliers.supplier_name

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

    LEFT JOIN categories
    ON products.category_id = categories.id

    LEFT JOIN suppliers
    ON products.supplier_id = suppliers.id

    ORDER BY products.id DESC

");

$search = $_GET['search'] ?? '';

$search = mysqli_real_escape_string(
    $conn,
    $search
);

if($search){

    $products = mysqli_query($conn, "

        SELECT

            inventory_restock.id AS inventory_id,

            inventory_restock.quantity,

            products.id AS product_id,

            products.product_name,
            products.barcode,
            products.brand,
            products.size,
            products.unit,
            products.base_price,
            products.tax_percentage,
            products.discount_type,
            products.discount_value,
            products.final_price,
            products.reorder_level,
            products.shelf_location,
            products.image,

            categories.category_name,

            suppliers.supplier_name

        FROM inventory_restock

        INNER JOIN products
        ON inventory_restock.product_id = products.id

        LEFT JOIN categories
        ON products.category_id = categories.id

        LEFT JOIN suppliers
        ON products.supplier_id = suppliers.id

        WHERE

            products.product_name LIKE '%$search%'

            OR products.barcode LIKE '%$search%'

        ORDER BY products.id DESC

    ");

} else {

    $products = $productsResult;
}
?>


<style>
    .navbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .search-filter {
        display: flex;
        gap: 10px;
    }

    
    /* =========================================
    CATEGORY FILTER DROPDOWN
    ========================================= */

    #filterCategory{

        width:260px;

        height:52px;

        padding:0 16px;

        border-radius:14px;

        border:1px solid #e5e7eb;

        background:#f8fafc;

        font-size:14px;

        font-weight:500;

        color:#111827;

        cursor:pointer;

        transition:0.2s;

        appearance: none;

    }

    #filterCategory:focus{

        outline:none;

        border-color:#9C0707;

        box-shadow:
            0 0 0 4px rgba(156,7,7,0.12);

    }

    .search-filter input, .search-filter select {
        padding: 5px 10px;
        border-radius: 5px;
        border: 1px solid #ccc;
        cursor: pointer;
    }

    .image-preview {
        position: relative;
        text-align: center;
    }

    .zoom-btn {
        position: absolute;
        bottom: 10px;
        right: 10px;
        background-color: white;
        color: white;
        border: none;
        padding: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 28px;
    }

    .zoom-btn:hover {
        background: gray;
    }

    .image-viewer {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.9);
        justify-content: center;
        align-items: center;
    }

    .image-viewer img {
        max-width: 90%;
        max-height: 90%;
        border-radius: 10px;
    }

    .close-viewer {
        position: absolute;
        top: 20px;
        right: 40px;
        font-size: 40px;
        color: white;
        cursor: pointer;
    }
</style>

<style>


/* =========================================
   MODAL OVERLAY
========================================= */

.modal{

    display:none;

    position:fixed;

    inset:0;

    z-index:9999;

    background:rgba(15,23,42,0.55);

    backdrop-filter:blur(6px);

    justify-content:center;

    align-items:center;

    padding:24px;

}

/* =========================================
   MODAL CONTENT
========================================= */

.modal-content{

    width:100%;

    max-width:1150px;

    max-height:95vh;

    overflow-y:auto;

    background:#fff;

    border-radius:30px;

    padding:35px;

    position:relative;

    box-shadow:
        0 25px 60px rgba(0,0,0,0.18);

    animation:modalFade .25s ease;

}

/* =========================================
   MODAL ANIMATION
========================================= */

@keyframes modalFade{

    from{

        opacity:0;

        transform:
            translateY(20px)
            scale(.98);

    }

    to{

        opacity:1;

        transform:
            translateY(0)
            scale(1);

    }

}

/* =========================================
   CLOSE BUTTON
========================================= */

.close-btn{

    position:absolute;

    top:20px;
    right:22px;

    width:42px;
    height:42px;

    border-radius:50%;

    background:#f3f4f6;

    display:flex;

    align-items:center;

    justify-content:center;

    font-size:24px;

    cursor:pointer;

    transition:.2s ease;

}

.close-btn:hover{

    background:#9C0707;

    color:#fff;

}

/* =========================================
   MODAL TITLE
========================================= */

.modal-content h2{

    font-size:30px;

    font-weight:700;

    color:#111827;

    margin-bottom:30px;

}

/* =========================================
   PRODUCT FORM GRID
========================================= */

.product-form{

    display:grid;

    grid-template-columns:
        repeat(2,minmax(0,1fr));

    gap:24px;

}

/* =========================================
   FULL WIDTH
========================================= */

.full-width{

    grid-column:1 / -1;

}

/* =========================================
   FORM GROUP
========================================= */

.form-group{

    display:flex;

    flex-direction:column;

    gap:10px;

}

/* =========================================
   LABELS
========================================= */

.form-group label{

    font-size:14px;

    font-weight:600;

    color:#374151;

}

.required{

    color:#dc2626;

}

/* =========================================
   INPUTS
========================================= */

.form-group input,
.form-group select,
.form-group textarea{

    width:100%;

    height:56px;

    padding:0 18px;

    border-radius:18px;

    border:1px solid #e5e7eb;

    background:#f9fafb;

    font-size:14px;

    transition:.2s ease;

    outline:none;

}

.form-group textarea{

    height:120px;

    resize:none;

    padding-top:16px;

}

/* =========================================
   INPUT FOCUS
========================================= */

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus{

    border-color:#9C0707;

    background:#fff;

    box-shadow:
        0 0 0 4px rgba(156,7,7,0.08);

}

/* =========================================
   IMAGE PREVIEW
========================================= */

.image-preview{

    position:relative;

    background:#f9fafb;

    border:2px dashed #e5e7eb;

    border-radius:24px;

    padding:30px;

    text-align:center;

}

/* =========================================
   PRODUCT IMAGE
========================================= */

.product-img{

    width:100px;

    height:80px;

    object-fit:cover;

    border-radius:20px;

    border:1px solid #e5e7eb;

    transition:.25s ease;

}

.product-img:hover{

    transform:scale(1.03);

}

/* =========================================
   ZOOM BUTTON
========================================= */

.zoom-btn{

    position:absolute;

    bottom:18px;
    right:18px;

    width:48px;
    height:48px;

    border:none;

    border-radius:14px;

    background:#9C0707;

    color:#fff;

    display:flex;

    align-items:center;

    justify-content:center;

    cursor:pointer;

    font-size:18px;

    transition:.2s ease;

}

.zoom-btn:hover{

    transform:scale(1.05);

    background:#7d0505;

}

/* =========================================
   IMAGE VIEWER
========================================= */

.image-viewer{

    display:none;

    position:fixed;

    z-index:99999;

    inset:0;

    background:rgba(0,0,0,0.9);

    justify-content:center;

    align-items:center;

    padding:30px;

}

.image-viewer img{

    max-width:90%;

    max-height:90%;

    border-radius:20px;

    box-shadow:
        0 20px 40px rgba(0,0,0,0.4);

}

/* =========================================
   CLOSE IMAGE VIEWER
========================================= */

.close-viewer{

    position:absolute;

    top:20px;
    right:40px;

    font-size:42px;

    color:#fff;

    cursor:pointer;

}

/* =========================================
   FILE INPUT
========================================= */

input[type="file"]{

    padding:14px !important;

    height:auto !important;

    background:#fff !important;

}

/* =========================================
   BUTTONS
========================================= */

.product-form button{

    height:58px;

    border:none;

    border-radius:18px;

    background:
        linear-gradient(
            135deg,
            #9C0707,
            #c40d0d
        );

    color:#fff;

    font-size:15px;

    font-weight:600;

    cursor:pointer;

    transition:.25s ease;

}

.product-form button:hover{

    transform:translateY(-2px);

    box-shadow:
        0 12px 24px rgba(156,7,7,0.25);

}

/* =========================================
   SWEET ALERT
========================================= */

.swal2-popup{

    border-radius:24px !important;

    backdrop-filter:blur(12px);

    background:
        rgba(255,255,255,0.92) !important;

    box-shadow:
        0 15px 40px rgba(0,0,0,0.15);

    padding:28px !important;

}

.swal2-title{

    font-size:24px !important;

    font-weight:700 !important;

    color:#111827 !important;

}

.swal2-confirm{

    border-radius:50px !important;

    padding:12px 28px !important;

    font-weight:600 !important;

    background:#9C0707 !important;

    border:none !important;

}

.swal2-cancel{

    border-radius:50px !important;

    padding:12px 28px !important;

}

/* =========================================
   SUCCESS ICON
========================================= */

.swal2-icon-success-custom{

    border:none !important;

    background:transparent !important;

    box-shadow:none !important;

}

.swal2-icon.swal2-success{

    width:82px !important;

    height:82px !important;

    border:4px solid #22c55e !important;

    border-radius:50%;

    display:flex !important;

    justify-content:center !important;

    align-items:center !important;

}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:900px){

    .product-form{

        grid-template-columns:1fr;

    }

    .modal-content{

        padding:24px;

    }

}

@media(max-width:600px){

    .navbar{

        flex-direction:column;

        align-items:stretch;

    }

    .search-filter{

        flex-direction:column;

        width:100%;

    }

    .search-filter input,
    .search-filter select,
    #filterCategory{

        width:100%;

    }

    .modal-content{

        padding:20px;

        border-radius:22px;

    }

    .modal-content h2{

        font-size:24px;

    }

}
</style>

<style>
    .swal2-popup {
        border-radius: 20px !important;
        backdrop-filter: blur(12px);
        background: rgba(255,255,255,0.85) !important;
        box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        padding: 25px !important;
    }

    .swal2-title {
        font-size: 22px !important;
        font-weight: 600 !important;
    }

    .swal2-confirm {
        border-radius: 50px !important;
        padding: 10px 25px !important;
        font-weight: 500 !important;
        background: #9C0707;
        border: none !important;
    }

    .swal2-cancel {
        border-radius: 50px !important;
        padding: 10px 25px !important;
    }
    .swal2-icon-success-custom {
        border: none !important;   
        background: transparent !important;
        box-shadow: none !important;
    }

    .swal2-icon.swal2-success {
        width: 80px !important;      
        height: 80px !important;
        margin: 0 auto 15px auto;    
        border: 4px solid #4ade80;  
        border-radius: 50%;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .swal2-icon.swal2-success::before, 
    .swal2-icon.swal2-success::after {
        background: #4ade80 !important;  
    }

    .swal2-icon.swal2-success .swal2-success-line-tip,
    .swal2-icon.swal2-success .swal2-success-line-long {
        width: 5px !important;
        height: 30px !important;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if($error == "duplicate_add"): ?>
<script>
    Swal.fire({
        title: 'This product already exists.',
        icon: 'warning',
        confirmButtonText: 'Okay',
        html: 'Please use a different name.',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return new Promise((resolve) => {
                setTimeout(() => {
                    resolve();
                }, 500);
            });
        }
    });
</script>
<?php endif; ?>

<?php if($error == "duplicate_update"): ?>
<script>
    Swal.fire({
        icon: 'error',
        title: 'Name Already Used',
        text: 'Another product already uses this name.',
        confirmButtonText: 'Okay',
        showLoaderOnConfirm: true,
        allowOutsideClick: false,
        allowEscapeKey: false,
        preConfirm: () => {
            return new Promise((resolve) => {
                setTimeout(() => {
                    resolve();
                }, 600);
            });
        }
    }).then(() => {
        const input = document.querySelector('input[name="product_name"]');
        if(input){
            input.focus();
            input.select();
        }
    });
</script>
<?php endif; ?>

<?php if($success == "added"): ?>
<script>
    Swal.fire({
        title: 'Product Added!',
        html: 'The product has been successfully saved.',
        iconHtml: '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" fill="#09C81C" class="bi bi-check-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg>', // you can put any emoji or HTML here
        customClass: {
            icon: 'swal2-icon-success-custom' 
        },
        timer: 1800,
        showConfirmButton: false
    });
</script>
<?php endif; ?>


<?php if($success == "updated"): ?>
<script>
    Swal.fire({
        title: 'Updated Successfully!',
        html: 'Changes have been saved.',
        iconHtml: '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" fill="#09C81C" class="bi bi-check-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg>', // custom SVG
        customClass: {
            icon: 'swal2-icon-success-custom'
        },
        timer: 1800,
        showConfirmButton: false
    });
</script>
<?php endif; ?>

<?php

$categoryOptions = mysqli_query($conn, "

    SELECT *

    FROM categories

    ORDER BY category_name ASC

");

?>

<div class="navbar">
    <div class="search-filter">

        <input
            type="text"
            id="searchName"
            placeholder="Search product, barcode, category, brand, supplier..."
        >

        
        <select id="filterCategory">

            <option value="">
                All Categories
            </option>

            <?php

            mysqli_data_seek($categoryOptions, 0);

            while($cat = mysqli_fetch_assoc($categoryOptions)) {

            ?>

                <option
                    value="<?= htmlspecialchars($cat['category_name']) ?>"
                >

                    <?= htmlspecialchars($cat['category_name']) ?>

                </option>

            <?php } ?>

        </select>

    </div>

    <button class="btn btn-add" id="openAddModal">
        + Add Product
    </button>

</div>


<div class="table-container">

    <table>

        <thead>

            <tr>

                <th>Image</th>
                <th>ID</th>
                <th>Product</th>
                <th>Barcode</th>
                <th>Category</th>
                <th>Brand</th>
                <th>Supplier</th>
                <th>Final Price</th>
                <th>Product Placement</th>
                <th>Reorder Level</th>
                <th>Actions</th>

            </tr>

        </thead>

        <tbody>

        <?php while ($row = mysqli_fetch_assoc($products)) { ?>

            <tr>

                <td>

                    <img
                        src="<?= !empty($row['image']) ? $row['image'] : 'placeholder.png' ?>"
                        class="product-img zoomable"
                    >

                </td>

                <td>

                    <?= $row['product_id'] ?>

                </td>

                <td>

                    <?= htmlspecialchars($row['product_name']) ?>

                    <?php if(!empty($row['size']) && !empty($row['unit'])) { ?>

                        <br>

                        <small>

                            <?= htmlspecialchars($row['size']) ?>

                            <?= htmlspecialchars($row['unit']) ?>

                        </small>

                    <?php } ?>

                </td>

                <td>

                    <?= htmlspecialchars($row['barcode']) ?>

                </td>

                <td>

                    <?= htmlspecialchars($row['category_name']) ?>

                </td>

                <td>

                    <?= htmlspecialchars($row['brand']) ?>

                </td>

                <td>

                    <?= htmlspecialchars($row['supplier_name']) ?>

                </td>

                <td>

                    ₱ <?= number_format($row['final_price'], 2) ?>

                </td>

                <td>

                    <?= htmlspecialchars($row['shelf_location']) ?>

                <td>

                    <?= $row['reorder_level'] ?>

                </td>

                <td style="display: flex;">

                    <button
                        type="button"
                        class="btn btn-edit"

                        onclick="openEditModal(

                            '<?= $row['inventory_id'] ?>',

                            '<?= htmlspecialchars(addslashes($row['product_name'])) ?>',

                            '<?= htmlspecialchars(addslashes($row['category_name'])) ?>',

                            '<?= htmlspecialchars(addslashes($row['supplier_name'])) ?>',

                            '<?= htmlspecialchars(addslashes($row['brand'])) ?>',

                            '<?= htmlspecialchars(addslashes($row['size'])) ?>',

                            '<?= htmlspecialchars(addslashes($row['unit'])) ?>',

                            '<?= $row['base_price'] ?>',

                            '<?= $row['tax_percentage'] ?>',

                            '<?= $row['discount_type'] ?>',

                            '<?= $row['discount_value'] ?>',

                            

                            '<?= htmlspecialchars(addslashes($row['shelf_location'])) ?>',

                            '<?= $row['barcode'] ?>',

                            '<?= !empty($row['image']) ? $row['image'] : 'placeholder.png' ?>'

                        )"
                    >

                        ✏️

                    </button>

                    <button
                        type="button"
                        class="btn btn-delete"
                        onclick="confirmDelete(<?= $row['inventory_id'] ?>)"
                    >

                        🗑️

                    </button>

                </td>

            </tr>

        <?php } ?>

        </tbody>

    </table>

</div>

<!-- =========================================
     ADD PRODUCT MODAL
========================================= -->

<div class="modal" id="addModal">

    <div class="modal-content">

        <span class="close-btn" id="closeAddModal">
            &times;
        </span>

        <h2>Add Product</h2>

        <form method="POST" enctype="multipart/form-data" class="product-form">

            <div class="form-group">

                <label>Product Name</label>

                <input
                    type="text"
                    name="product_name"
                    required
                >

            </div>

            <div class="form-group">

                <label>Category</label>

                <select name="category" required>

                    <option value="">Select Category</option>

                    <?php
                    mysqli_data_seek($categoryOptions, 0);

                    while($cat = mysqli_fetch_assoc($categoryOptions)) {
                    ?>

                        <option
                            value="<?= htmlspecialchars($cat['category_name']) ?>"
                        >

                            <?= htmlspecialchars($cat['category_name']) ?>

                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="form-group">

            <label>Supplier</label>

            <select
                name="supplier_name"
                required
            >

                <option value="">
                    Select Supplier
                </option>

                <?php

                mysqli_data_seek($supplierOptions, 0);

                while($supplier = mysqli_fetch_assoc($supplierOptions)){

                ?>

                    <option
                        value="<?= htmlspecialchars($supplier['supplier_name']) ?>"
                    >

                        <?= htmlspecialchars($supplier['supplier_name']) ?>

                    </option>

                <?php } ?>

            </select>

        </div>

            <div class="form-group">

                <label>Brand</label>

                <select name="brand" required>
                    <option value="">Select Brand</option>
                    <option value="Ace Hardware">Ace Hardware</option>
                    <option value="Philips">Philips</option>
                    <option value="Stanley">Stanley</option>
                    <option value="Makita">Makita</option>
                    <option value="Bosch">Bosch</option>
                    <option value="Husky">Husky</option>
                    <option value="DeWalt">DeWalt</option>
                    <option value="Kaspersky">Kaspersky</option>
                    <option value="Generic">Generic</option>
                    <option value="Other">Other</option>
                </select>

            </div>

            <div class="form-group">

            <label>Size</label>

            <select
                name="size"
                id="add_size_select"
                class="modern-select"
            >

                <option value="">
                    Select Size
                </option>

                <!-- COMMON -->
                <option value="Small">
                    Small
                </option>

                <option value="Medium">
                    Medium
                </option>

                <option value="Large">
                    Large
                </option>

                <!-- NUMERIC -->
                <option value="1">
                    1
                </option>

                <option value="2">
                    2
                </option>

                <option value="3">
                    3
                </option>

                <option value="4">
                    4
                </option>

                <option value="5">
                    5
                </option>

                <option value="6">
                    6
                </option>

                <option value="7">
                    7
                </option>

                <option value="8">
                    8
                </option>

                <option value="9">
                    9
                </option>

                <option value="10">
                    10
                </option>

                <option value="custom">
                    Custom Size
                </option>

            </select>

        </div>

        <div
            class="form-group"
            id="add_custom_size_wrapper"
            style="display:none;"
        >

            <label>Custom Size</label>

            <input
                type="text"
                name="custom_size"
                id="add_custom_size_input"
                placeholder="Enter custom size"
            >

        </div>

            <div class="form-group">

                <label>Unit</label>

                <select name="unit">

                    <option value="">Select Unit</option>

                    <option value="pc/s">pc/s</option>
                    <option value="kg">kg</option>
                    <option value="L">L</option>
                    <option value="M">M</option>
                    <option value="box/s">box/s</option>
                    <option value="pack/s">pack/s</option>

                </select>

            </div>

            <div class="form-group">

                <label>Base Price</label>

                <input
                    type="number"
                    step="0.01"
                    name="base_price"
                    id="base_price"
                    required
                >

            </div>

            <div class="form-group">

                <label>Tax Percentage</label>

                <input
                    type="number"
                    step="0.01"
                    name="tax_percentage"
                    id="tax_percentage"
                    value="0"
                >

            </div>

            <div class="form-group">

                <label>Discount Type</label>

                <select
                    name="discount_type"
                    id="discount_type"
                >

                    <option value="none">None</option>
                    <option value="percentage">Percentage</option>
                    <option value="fixed">Fixed</option>

                </select>

            </div>

            <div class="form-group">

                <label>Discount Value</label>

                <input
                    type="number"
                    step="0.01"
                    name="discount_value"
                    id="discount_value"
                    value="0"
                >

            </div>

            <div class="form-group">

                <label>Final Price</label>

                <input
                    type="number"
                    step="0.01"
                    id="final_price_preview"
                    readonly
                >

            </div>

            <div class="form-group">

                <label>Reorder Level</label>

                <input
                    type="number"
                    name="reorder_level"
                    value="10"
                >

            </div>

            <div class="form-group">

                <label>Barcode</label>

                <input
                    type="text"
                    id="barcode"
                    readonly
                >

            </div>

            <div class="form-group full-width">

                <label>Shelf Location</label>

                <select name="shelf_location" required>
                    <option value="">Select shelf location</option>
                    <option value="Aisle A - Rack 1">Aisle A - Rack 1</option>
                    <option value="Aisle A - Rack 2">Aisle A - Rack 2</option>
                    <option value="Aisle A - Rack 3">Aisle A - Rack 3</option>
                    <option value="Aisle B - Shelf 1">Aisle B - Shelf 1</option>
                    <option value="Aisle B - Shelf 2">Aisle B - Shelf 2</option>
                    <option value="Aisle B - Shelf 3">Aisle B - Shelf 3</option>
                    <option value="Warehouse A - Shelf 1">Warehouse A - Shelf 1</option>
                    <option value="Warehouse B - Shelf 4">Warehouse B - Shelf 4</option>
                    <option value="Front Display">Front Display</option>
                    <option value="Electrical Section">Electrical Section</option>
                </select>

            </div>

            

            <div class="image-preview full-width">

                <img
                    src="placeholder.png"
                    id="addCurrentImage"
                    class="product-img zoomable"
                >

            </div>

            <div class="form-group full-width">

                <label>Choose Image</label>

                <input
                    type="file"
                    name="image"
                    id="add_image"
                    accept="image/*"
                >

            </div>

            <button
                type="submit"
                name="save"
                class="full-width"
            >

                Save Product

            </button>

        </form>

    </div>

</div>

<!-- =========================================
     EDIT PRODUCT MODAL
========================================= -->

<div class="modal" id="editModal">

    <div class="modal-content">

        <span class="close-btn" id="closeEditModal">
            &times;
        </span>

        <h2>Edit Product</h2>

        <form method="POST" enctype="multipart/form-data" class="product-form">

            <input
                type="hidden"
                name="inventory_id"
                id="edit_id"
            >

            <div class="form-group">

                <label>Product Name</label>

                <input
                    type="text"
                    name="product_name"
                    id="edit_name"
                    required
                >

            </div>

            <div class="form-group">

                <label>Category</label>

                <select
                    name="category"
                    id="edit_category"
                    required
                >

                    <?php
                    mysqli_data_seek($categoryOptions, 0);

                    while($cat = mysqli_fetch_assoc($categoryOptions)) {
                    ?>

                        <option
                            value="<?= htmlspecialchars($cat['category_name']) ?>"
                        >

                            <?= htmlspecialchars($cat['category_name']) ?>

                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="form-group">

            <label>Supplier</label>

            <select
                name="supplier_name"
                id="edit_supplier"
                required
            >

                <option value="">
                    Select Supplier
                </option>

                <?php

                mysqli_data_seek($supplierOptions, 0);

                while($supplier = mysqli_fetch_assoc($supplierOptions)){

                ?>

                    <option
                        value="<?= htmlspecialchars($supplier['supplier_name']) ?>"
                    >

                        <?= htmlspecialchars($supplier['supplier_name']) ?>

                    </option>

                <?php } ?>

            </select>

        </div>

            <div class="form-group">

                <label>Brand</label>

                <select name="brand" id="edit_brand" required>
                    <option value="">Select Brand</option>
                    <option value="Ace Hardware">Ace Hardware</option>
                    <option value="Philips">Philips</option>
                    <option value="Stanley">Stanley</option>
                    <option value="Makita">Makita</option>
                    <option value="Bosch">Bosch</option>
                    <option value="Husky">Husky</option>
                    <option value="DeWalt">DeWalt</option>
                    <option value="Kaspersky">Kaspersky</option>
                    <option value="Generic">Generic</option>
                    <option value="Other">Other</option>
                </select>

            </div>

            <div class="form-group">

            <label>Size</label>

            <select
                name="size"
                id="edit_size_select"
                class="modern-select"
            >

                <option value="">
                    Select Size
                </option>

                <!-- COMMON -->
                <option value="Small">
                    Small
                </option>

                <option value="Medium">
                    Medium
                </option>

                <option value="Large">
                    Large
                </option>

                <!-- NUMERIC -->
                <option value="1">
                    1
                </option>

                <option value="2">
                    2
                </option>

                <option value="3">
                    3
                </option>

                <option value="4">
                    4
                </option>

                <option value="5">
                    5
                </option>

                <option value="6">
                    6
                </option>

                <option value="7">
                    7
                </option>

                <option value="8">
                    8
                </option>

                <option value="9">
                    9
                </option>

                <option value="10">
                    10
                </option>

                <option value="custom">
                    Custom Size
                </option>

            </select>

        </div>

        <div
            class="form-group"
            id="edit_custom_size_wrapper"
            style="display:none;"
        >

            <label>Custom Size</label>

            <input
                type="text"
                name="custom_size"
                id="edit_custom_size_input"
                placeholder="Enter custom size"
            >

        </div>

            <div class="form-group">

                <label>Unit</label>

                <select
                    name="unit"
                    id="edit_unit"
                >

                    <option value="pc/s">pc/s</option>
                    <option value="kg">kg</option>
                    <option value="L">L</option>
                    <option value="M">M</option>
                    <option value="box/s">box/s</option>
                    <option value="pack/s">pack/s</option>

                </select>

            </div>

            <div class="form-group">

                <label>Base Price</label>

                <input
                    type="number"
                    step="0.01"
                    name="base_price"
                    id="edit_base_price"
                >

            </div>

            <div class="form-group">

                <label>Tax Percentage</label>

                <input
                    type="number"
                    step="0.01"
                    name="tax_percentage"
                    id="edit_tax_percentage"
                >

            </div>

            <div class="form-group">

                <label>Discount Type</label>

                <select
                    name="discount_type"
                    id="edit_discount_type"
                >

                    <option value="none">None</option>
                    <option value="percentage">Percentage</option>
                    <option value="fixed">Fixed</option>

                </select>

            </div>

            <div class="form-group">

                <label>Discount Value</label>

                <input
                    type="number"
                    step="0.01"
                    name="discount_value"
                    id="edit_discount_value"
                >

            </div>

            <div class="form-group">

                <label>Final Price</label>

                <input
                    type="number"
                    step="0.01"
                    id="edit_final_price"
                    readonly
                >

            </div>

            <div class="form-group">

                <label>Barcode</label>

                <input
                    type="text"
                    id="edit_barcode"
                    readonly
                >

            </div>

            <div class="form-group full-width">

                <label>Shelf Location</label>

                <select name="shelf_location" id="edit_shelf_location" required>
                    <option value="">Select shelf location</option>
                    <option value="Aisle A - Rack 1">Aisle A - Rack 1</option>
                    <option value="Aisle A - Rack 2">Aisle A - Rack 2</option>
                    <option value="Aisle A - Rack 3">Aisle A - Rack 3</option>
                    <option value="Aisle B - Shelf 1">Aisle B - Shelf 1</option>
                    <option value="Aisle B - Shelf 2">Aisle B - Shelf 2</option>
                    <option value="Aisle B - Shelf 3">Aisle B - Shelf 3</option>
                    <option value="Warehouse A - Shelf 1">Warehouse A - Shelf 1</option>
                    <option value="Warehouse B - Shelf 4">Warehouse B - Shelf 4</option>
                    <option value="Front Display">Front Display</option>
                    <option value="Electrical Section">Electrical Section</option>
                </select>

            </div>

            

            <div class="image-preview full-width">

                <img
                    src="placeholder.png"
                    id="currentImage"
                    class="product-img zoomable"
                >

            </div>

            <div class="form-group full-width">

                <label>Change Image</label>

                <input
                    type="file"
                    name="image"
                    id="edit_image"
                    accept="image/*"
                >

            </div>

            <button
                type="submit"
                name="update"
                class="full-width"
            >

                Update Product

            </button>

        </form>

    </div>

</div>



<div id="imageViewer" class="image-viewer">

    <span class="close-viewer">
        &times;
    </span>

    <img id="viewerImg">

</div>



<script>

/* =========================================
   MODALS
========================================= */

const addModal = document.getElementById('addModal');
const editModal = document.getElementById('editModal');

document.getElementById('openAddModal').onclick = () => {
    addModal.style.display = 'flex';
};

document.getElementById('closeAddModal').onclick = () => {
    addModal.style.display = 'none';
};

document.getElementById('closeEditModal').onclick = () => {
    editModal.style.display = 'none';
};

window.onclick = function(e){

    if(e.target === addModal){
        addModal.style.display = 'none';
    }

    if(e.target === editModal){
        editModal.style.display = 'none';
    }
};

/* =========================================
   IMAGE PREVIEW
========================================= */

const addImageInput = document.getElementById('add_image');
const addCurrentImage = document.getElementById('addCurrentImage');

addImageInput.addEventListener('change', function(){

    const file = this.files[0];

    if(file){

        const reader = new FileReader();

        reader.onload = e => {
            addCurrentImage.src = e.target.result;
        };

        reader.readAsDataURL(file);

    } else {

        addCurrentImage.src = 'placeholder.png';
    }
});

/* =========================================
   EDIT MODAL ELEMENTS
========================================= */

const editId = document.getElementById('edit_id');

const editName = document.getElementById('edit_name');

const editCategory = document.getElementById('edit_category');

const editSupplier = document.getElementById('edit_supplier');

const editBrand = document.getElementById('edit_brand');

const editSize = document.getElementById('edit_size_select');

const editUnit = document.getElementById('edit_unit');

const editBasePrice = document.getElementById('edit_base_price');

const editTax = document.getElementById('edit_tax_percentage');

const editDiscountType = document.getElementById('edit_discount_type');

const editDiscountValue = document.getElementById('edit_discount_value');



const editShelf = document.getElementById('edit_shelf_location');

const editBarcode = document.getElementById('edit_barcode');

function setShelfLocationValue(selectElement, value) {
    const normalized = (value || '').trim();

    if (!normalized) {
        selectElement.value = '';
        return;
    }

    const exists = Array.from(selectElement.options).some(option => option.value === normalized);

    if (exists) {
        selectElement.value = normalized;
        return;
    }

    const customOption = new Option(normalized, normalized, true, true);
    selectElement.add(customOption);
    selectElement.value = normalized;
}

const editFinalPrice = document.getElementById('edit_final_price');

const editImageInput = document.getElementById('edit_image');

const currentImage = document.getElementById('currentImage');

let originalData = {};

/* =========================================
   OPEN EDIT MODAL
========================================= */

function openEditModal(

    id,
    name,
    category,
    supplier,
    brand,
    size,
    unit,
    basePrice,
    tax,
    discountType,
    discountValue,
    shelfLocation,
    barcode,
    image

){

    editId.value = id;

    editName.value = name;

    editCategory.value = category;

    editSupplier.value = supplier;

    const brandSelect = document.getElementById('edit_brand');
    if (brandSelect) {
        const brandExists = Array.from(brandSelect.options).some(option => option.value === brand);
        if (!brandExists) {
            brandSelect.add(new Option(brand, brand, true, true));
        }
        brandSelect.value = brand;
    }

    const predefinedSizes = [

    "Small",
    "Medium",
    "Large",
    "1",
    "2",
    "3",
    "4",
    "5",
    "6",
    "7",
    "8",
    "9",
    "10"

];

if(predefinedSizes.includes(size)){

    const predefinedSizes = [

    "Small",
    "Medium",
    "Large",
    "1",
    "2",
    "3",
    "4",
    "5",
    "6",
    "7",
    "8",
    "9",
    "10"

];

if(predefinedSizes.includes(size)){

    editSize.value = size;

        editCustomWrapper.style.display = 'none';

        editCustomInput.value = '';

    } else {

        editSize.value = 'custom';

        editCustomWrapper.style.display = 'flex';

        editCustomInput.value = size;
    }

    editCustomWrapper.style.display = 'none';

    editCustomInput.value = '';

} else {

    editSize.value = 'custom';

    editCustomWrapper.style.display = 'flex';

    editCustomInput.value = size;
}

    editUnit.value = unit;

    editBasePrice.value = basePrice;

    editTax.value = tax;

    editDiscountType.value = discountType;

    editDiscountValue.value = discountValue;

    setShelfLocationValue(editShelf, shelfLocation);

    editBarcode.value = barcode;

    currentImage.src = image || 'placeholder.png';

    calculateEditFinalPrice();

    originalData = {

        name,
        category,
        supplier,
        brand,
        size,
        unit,
        basePrice,
        tax,
        discountType,
        discountValue,
        
        shelfLocation

    };

    editModal.style.display = 'flex';
}

/* =========================================
   EDIT IMAGE PREVIEW
========================================= */

editImageInput.addEventListener('change', function(){

    const file = this.files[0];

    if(file){

        const reader = new FileReader();

        reader.onload = e => {
            currentImage.src = e.target.result;
        };

        reader.readAsDataURL(file);
    }
});

/* =========================================
   AUTO PRICE CALCULATOR
========================================= */

const basePriceInput =
    document.getElementById('base_price');

const taxInput =
    document.getElementById('tax_percentage');

const discountTypeInput =
    document.getElementById('discount_type');

const discountValueInput =
    document.getElementById('discount_value');

const finalPricePreview =
    document.getElementById('final_price_preview');

function calculateFinalPrice(){

    let base =
        parseFloat(basePriceInput.value) || 0;

    let tax =
        parseFloat(taxInput.value) || 0;

    let discount =
        parseFloat(discountValueInput.value) || 0;

    let total =
        base + (base * (tax / 100));

    if(discountTypeInput.value === 'percentage'){

        total -= total * (discount / 100);

    } else if(discountTypeInput.value === 'fixed'){

        total -= discount;
    }

    if(total < 0){
        total = 0;
    }

    finalPricePreview.value = total.toFixed(2);
}

[
    basePriceInput,
    taxInput,
    discountTypeInput,
    discountValueInput
].forEach(input => {

    input.addEventListener(
        'input',
        calculateFinalPrice
    );

    input.addEventListener(
        'change',
        calculateFinalPrice
    );
});

/* =========================================
   EDIT FINAL PRICE
========================================= */

function calculateEditFinalPrice(){

    let base =
        parseFloat(editBasePrice.value) || 0;

    let tax =
        parseFloat(editTax.value) || 0;

    let discount =
        parseFloat(editDiscountValue.value) || 0;

    let total =
        base + (base * (tax / 100));

    if(editDiscountType.value === 'percentage'){

        total -= total * (discount / 100);

    } else if(editDiscountType.value === 'fixed'){

        total -= discount;
    }

    if(total < 0){
        total = 0;
    }

    editFinalPrice.value = total.toFixed(2);
}

[
    editBasePrice,
    editTax,
    editDiscountType,
    editDiscountValue
].forEach(input => {

    input.addEventListener(
        'input',
        calculateEditFinalPrice
    );

    input.addEventListener(
        'change',
        calculateEditFinalPrice
    );
});

/* =========================================
   ADD SIZE DROPDOWN
========================================= */

const addSizeSelect =
    document.getElementById('add_size_select');

const addCustomWrapper =
    document.getElementById('add_custom_size_wrapper');

const addCustomInput =
    document.getElementById('add_custom_size_input');

addSizeSelect.addEventListener('change', function(){

    if(this.value === 'custom'){

        addCustomWrapper.style.display = 'flex';

    } else {

        addCustomWrapper.style.display = 'none';

        addCustomInput.value = '';
    }
});

/* =========================================
   EDIT SIZE DROPDOWN
========================================= */

const editSizeSelect =
    document.getElementById('edit_size_select');

const editCustomWrapper =
    document.getElementById('edit_custom_size_wrapper');

const editCustomInput =
    document.getElementById('edit_custom_size_input');

editSizeSelect.addEventListener('change', function(){

    if(this.value === 'custom'){

        editCustomWrapper.style.display = 'flex';

    } else {

        editCustomWrapper.style.display = 'none';

        editCustomInput.value = '';
    }
});

/* =========================================
   DELETE PRODUCT
========================================= */

function confirmDelete(id){

    Swal.fire({

        title: 'Delete Product?',

        text: 'This action cannot be undone.',

        icon: 'warning',

        showCancelButton: true,

        confirmButtonText: 'Delete',

        cancelButtonText: 'Cancel'

    }).then((result) => {

        if(result.isConfirmed){

            fetch(`products/delete.php?id=${id}`)

            .then(response => response.text())

            .then(data => {

                if(data.trim() === "Deleted"){

                    Swal.fire({

                        icon: 'success',

                        title: 'Deleted Successfully',

                        timer: 1500,

                        showConfirmButton: false

                    }).then(() => {

                        location.reload();
                    });

                } else {

                    Swal.fire({

                        icon: 'error',

                        title: 'Delete Failed',

                        text: data
                    });
                }
            });
        }
    });
}

/* =========================================
   TABLE FILTER
========================================= */

const searchInput =
    document.getElementById('searchName');

const filterSelect =
    document.getElementById('filterCategory');

const tableRows =
    document.querySelectorAll('table tbody tr');

function filterTable(){

    const searchText =
        searchInput.value.toLowerCase();

    const filterCategory =
        filterSelect.value;

    tableRows.forEach(row => {

        const rowText =
            row.textContent
            .toLowerCase();

        const category =
            row.children[4]
            .textContent
            .trim();

        const matchesSearch =
            searchText === ''
            || rowText.includes(searchText);

        const matchesCategory =

            filterCategory === ""

            ||

            category === filterCategory;

        row.style.display =

            (matchesSearch && matchesCategory)

            ? ""

            : "none";
    });
}

searchInput.addEventListener(
    'input',
    filterTable
);

filterSelect.addEventListener(
    'change',
    filterTable
);

/* =========================================
   IMAGE VIEWER
========================================= */

const viewer =
    document.getElementById("imageViewer");

const viewerImg =
    document.getElementById("viewerImg");

document.addEventListener("click", function(e){

    if(e.target.classList.contains("zoomable")){

        viewer.style.display = "flex";

        viewerImg.src = e.target.src;
    }
});

document.querySelector(".close-viewer").onclick = function(){

    viewer.style.display = "none";
};

viewer.onclick = function(e){

    if(e.target === viewer){

        viewer.style.display = "none";
    }
};

/* =========================================
   BARCODE PREVIEW
========================================= */

const categorySelect =
    document.querySelector('select[name="category"]');

const productInput =
    document.querySelector('input[name="product_name"]');

const barcodeInput =
    document.getElementById('barcode');

const prefixes = {

    "Electrical": "ELEC",
    "Tools": "TOOL",
    "Plumbing": "PLUM",
    "Hardware": "HARD",
    "Paints & Sundries": "PAINT",
    "Automotive": "AUTO",
    "Cleaning & Chemicals": "CLEAN",
    "Storage": "STOR",
    "Appliances": "APP",
    "Lawn, Garden & Outdoor": "LAWN",
    "Pets": "PET"
};

function previewBarcode(){

    const category = categorySelect.value;

    const product = productInput.value;

    if(!category || !product){

        barcodeInput.value = '';

        return;
    }

    const categoryCode =
        prefixes[category] || 'GEN';

    let productCode =
        product
        .replace(/[^A-Za-z]/g, '')
        .substring(0, 3)
        .toUpperCase();

    while(productCode.length < 3){

        productCode += 'X';
    }

    barcodeInput.value =
        `${categoryCode}-${productCode}-...`;
}

categorySelect.addEventListener(
    'change',
    previewBarcode
);

productInput.addEventListener(
    'input',
    previewBarcode
);

</script>

