<?php
require_once __DIR__ . '/../../config/database.php';
/** @var mysqli $conn */

$error = "";
$success = "";

/* =========================
   GET NEXT AVAILABLE SEQUENCE (GAP-FILLING)
========================= */
function getNextBarcodeNumber($conn, $categoryCode, $productCode, $excludeId = null) {

    $sql = "
        SELECT barcode 
        FROM inventory_restock
        WHERE barcode LIKE '$categoryCode-$productCode-%'
    ";

    if ($excludeId !== null) {
        $sql .= " AND id != $excludeId";
    }

    $result = mysqli_query($conn, $sql);

    $usedNumbers = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $parts = explode('-', $row['barcode']);
        if (isset($parts[2])) {
            $usedNumbers[] = (int)$parts[2];
        }
    }

    sort($usedNumbers);

    // FIND SMALLEST MISSING NUMBER
    $expected = 1;

    foreach ($usedNumbers as $num) {
        if ($num == $expected) {
            $expected++;
        } elseif ($num > $expected) {
            break;
        }
    }

    return str_pad($expected, 3, '0', STR_PAD_LEFT);
}


/* =========================
   SAVE PRODUCT
========================= */
if(isset($_POST['save'])) {

    $original_name = trim($_POST['product_name']);

    $categoryName = mysqli_real_escape_string($conn, $_POST['category']);

    
    /* =========================
    GET CATEGORY ID
    ========================= */

    $categoryQuery = mysqli_query($conn, "

        SELECT id

        FROM categories

        WHERE category_name = '$categoryName'

        LIMIT 1

    ");

    $categoryData = mysqli_fetch_assoc($categoryQuery);

    $category = $categoryData['id'];


    $price = $_POST['price'];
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
            INSERT INTO suppliers (supplier_name)
            VALUES ('$supplier_name')
        ");

        $supplier_id = mysqli_insert_id($conn);
    }
    
    $minimum = $_POST['minimum_level'];
    $size = $_POST['size'];
    $unit = $_POST['unit'];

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
        preg_replace('/[^A-Za-z]/', '', $original_name),
        0,
        3
    ));

    $productCode = str_pad($productCode, 3, "X");

    // GET LAST NUMBER ONLY (SIMPLE INCREMENT IS OK FOR NEW)
    $barcodeQuery = mysqli_query($conn, "
        SELECT barcode
        FROM inventory_restock
        WHERE barcode LIKE '$categoryCode-$productCode-%'
        ORDER BY id DESC
        LIMIT 1
    ");

    if(mysqli_num_rows($barcodeQuery) > 0){
        $row = mysqli_fetch_assoc($barcodeQuery);
        $parts = explode('-', $row['barcode']);
        $lastNumber = (int)$parts[2];
        $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $nextNumber = "001";
    }

    $newBarcode = $categoryCode . "-" . $productCode . "-" . $nextNumber;

    $imagePath = null;

    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $targetDir = "uploads/";

        if(!is_dir($targetDir)){
            mkdir($targetDir, 0777, true);
        }

        $imagePath = $targetDir . time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);
    }

    $existingProduct = mysqli_query($conn, "

    SELECT id

    FROM products

    WHERE product_name = '$original_name'

    LIMIT 1

");

    if(mysqli_num_rows($existingProduct) > 0){

        $existingData = mysqli_fetch_assoc($existingProduct);

        $product_id = $existingData['id'];

    } else {

        mysqli_query($conn, "

            
            INSERT INTO products

            (
                product_name
            )

            VALUES

            (
                '$original_name'
            )
            


        ");

        $product_id = mysqli_insert_id($conn);
    }

    mysqli_query($conn, "



    INSERT INTO inventory_restock
    (
        product_id,
        barcode,
        category_id,
        supplier_id,
        price,
        reorder_level,
        image,
        size,
        unit,
        quantity
    )

    VALUES
    (
        '$product_id',
        '$newBarcode',
        '$category',
        '$supplier_id',
        '$price',
        '$minimum',
        '$imagePath',
        '$size',
        '$unit',
        0
    )





    ");

    $success = "added";
}


/* =========================
   UPDATE PRODUCT
========================= */
if(isset($_POST['update'])){

    $id = (int)$_POST['inventory_id'];

    $original_name = trim($_POST['product_name']);
    $categoryName = mysqli_real_escape_string($conn, $_POST['category']);


    /* =========================
    GET CATEGORY ID
    ========================= */

    $categoryQuery = mysqli_query($conn, "

        SELECT id

        FROM categories

        WHERE category_name = '$categoryName'

        LIMIT 1

    ");

    $categoryData = mysqli_fetch_assoc($categoryQuery);

    $category = $categoryData['id'];


    $price = $_POST['price'];
    $supplier_name = mysqli_real_escape_string(
        $conn,
        $_POST['supplier_name']
    );
    /* ========================= CREATE / GET SUPPLIER ========================= */ $supplierCheck = mysqli_query($conn, " SELECT id FROM suppliers WHERE supplier_name = '$supplier_name' LIMIT 1 "); if(mysqli_num_rows($supplierCheck) > 0){ $supplierData = mysqli_fetch_assoc($supplierCheck); $supplier_id = $supplierData['id']; } else { mysqli_query($conn, " INSERT INTO suppliers ( supplier_name ) VALUES ( '$supplier_name' ) "); $supplier_id = mysqli_insert_id($conn); }
    
    
    
    

    // ❗ GET CURRENT BARCODE (KEEP IT FOREVER)
    $currentProduct = mysqli_query($conn, "SELECT image FROM inventory_restock WHERE id = $id");
    $currentData = mysqli_fetch_assoc($currentProduct);


    // IMAGE UPDATE
    $imageSQL = "";

    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $targetDir = "uploads/";
        if(!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $imagePath = $targetDir . time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);

        $imageSQL = "image='$imagePath'";
    }

    // ✅ IMPORTANT: BARCODE IS NEVER CHANGED

    mysqli_query($conn, "

        UPDATE products

        SET
            product_name = '$original_name'

        WHERE id = (

            SELECT product_id

            FROM inventory_restock

            WHERE id = $id

        )

    ");


    
    
    $updateQuery = "

        UPDATE inventory_restock

        SET

            category_id = '$category',
            supplier_id = '$supplier_id',
            price = '$price'

    ";

    if(!empty($imageSQL)){

        $updateQuery .= ",

            $imageSQL

        ";

    }

    $updateQuery .= "

        WHERE id = $id

    ";

    mysqli_query($conn, $updateQuery);







    $success = "updated";
}

$productsResult = mysqli_query($conn, "

    
    SELECT


        inventory_restock.id AS inventory_id,

        inventory_restock.barcode,
        inventory_restock.price,
        
        inventory_restock.image,

        products.id AS product_id,
        products.product_name,

        categories.category_name,

        suppliers.supplier_name

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

    LEFT JOIN categories
    ON inventory_restock.category_id = categories.id

    LEFT JOIN suppliers
    ON inventory_restock.supplier_id = suppliers.id

    ORDER BY inventory_restock.id DESC
    


");

/* =========================
   FETCH PRODUCTS (WITH SEARCH)
========================= */
$search = $_GET['search'] ?? '';
$search = mysqli_real_escape_string($conn, $search);

/*if($search){
    $products = mysqli_query($conn, "
        SELECT * FROM products 
        WHERE products.product_name LIKE '%$search%' 
        OR inventory_restock.barcode LIKE '%$search%'
        ORDER BY id DESC
    ");
} else {
    $products = mysqli_query($conn, "
        SELECT * FROM products 
        ORDER BY id DESC
    ");
}*/

if($search){

    $products = mysqli_query($conn, "

        SELECT

            inventory_restock.id AS inventory_id,

            inventory_restock.barcode,
            inventory_restock.price,
            
            inventory_restock.image,

            products.id AS product_id,
            products.product_name,

            categories.category_name,

            suppliers.supplier_name

        FROM inventory_restock

        INNER JOIN products
        ON inventory_restock.product_id = products.id

        LEFT JOIN categories
        ON inventory_restock.category_id = categories.id

        LEFT JOIN suppliers
        ON inventory_restock.supplier_id = suppliers.id

        WHERE
            products.product_name LIKE '%$search%'
            OR inventory_restock.barcode LIKE '%$search%'

        ORDER BY inventory_restock.id DESC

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
            placeholder="Search product name..."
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
                <th>Product Name</th>
                <th>Barcode</th>
                <th>Category</th>
                <th>Supplier</th>
                <th>Price</th>
                <th>Actions</th>

            </tr>

        </thead>

        <tbody>

        <?php while ($row = mysqli_fetch_assoc($productsResult)) {

            

        ?>

            <tr>

                <td>

                    <?php if(!empty($row['image'])){ ?>

                        <img
                            src="<?= $row['image'] ?>"
                            class="product-img"
                        >

                    <?php } else { ?>

                        <img
                            src="placeholder.png"
                            class="product-img"
                        >

                    <?php } ?>

                </td>

                <td><?= $row['product_id'] ?></td>

                <td>

                    <?= $row['product_name'] ?>

                    

                </td>

                <td><?= $row['barcode'] ?></td>

                <td><?= $row['category_name'] ?></td>

                <td><?= $row['supplier_name'] ?></td>

                <td>₱ <?= number_format($row['price'],2) ?></td>



                <td>

                    <button
                        type="button"
                        class="btn btn-edit"

                        onclick="openEditModal( <?= $row['inventory_id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'])) ?>', '<?= htmlspecialchars(addslashes($row['category_name'])) ?>', '<?= htmlspecialchars(addslashes($row['supplier_name'])) ?>', <?= $row['price'] ?>, '<?= $row['barcode'] ?>', '<?= !empty($row['image']) ? $row['image'] : 'placeholder.png' ?>' )"

                    >

                        ✏️

                    </button>

                    <button
                        type="button"
                        class="btn btn-delete"
                        onclick="event.preventDefault(); confirmDelete(<?= $row['inventory_id'] ?>)"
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

        <h2>Add New Product</h2>

        <form method="POST" enctype="multipart/form-data" class="product-form">

            <div class="form-group">

                <label>
                    Product Name
                    <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="product_name"
                    required
                >

            </div>

            <div class="form-group">

                <label>
                    Category
                    <span class="required">*</span>
                </label>

                <select name="category" required>

                    <option value="">
                        Select Category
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

            <div class="form-group">

                <label>
                    Supplier
                    <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="supplier_name"
                    required
                >

            </div>

            <div class="form-group">

                <label>
                    Price
                    <span class="required">*</span>
                </label>

                <input
                    type="number"
                    step="0.01"
                    name="price"
                    required
                >

            </div>

            <div class="form-group">

                <label>Size</label>

                <input
                    type="text"
                    name="size"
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
                    <option value="size">size</option>
                    <option value="inch/s">inch/s</option>
                    <option value="W">W</option>

                </select>

            </div>

            <div class="form-group">

                <label>Barcode</label>

                <input
                    type="text"
                    name="barcode"
                    id="barcode"
                    readonly
                >

            </div>

            <div class="form-group">

                <label>
                    Reorder Level
                    <span class="required">*</span>
                </label>

                <input
                    type="number"
                    name="minimum_level"
                    value="10"
                    required
                >

            </div>

            <div class="image-preview full-width">

                <img
                    src="placeholder.png"
                    id="addCurrentImage"
                    class="product-img zoomable"
                >

            </div>

            <div class="form-group full-width">

                <label>Choose Image File</label>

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

                <label>
                    Product Name
                    <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="product_name"
                    id="edit_name"
                    required
                >

            </div>

            <div class="form-group">

                <label>
                    Category
                    <span class="required">*</span>
                </label>

                <select
                    name="category"
                    id="edit_category"
                    required
                >

                    <option value="">
                        Select Category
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

            <div class="form-group">

                <label>
                    Supplier
                    <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="supplier_name"
                    id="edit_supplier"
                    required
                >

            </div>

            <div class="form-group">

                <label>Price</label>

                <input
                    type="number"
                    step="0.01"
                    name="price"
                    id="edit_price"
                    required
                >

            </div>

            

            <div class="form-group">

                <label>Barcode</label>

                <input
                    type="text"
                    name="barcode"
                    id="edit_barcode"
                    readonly
                >

            </div>

            <div class="image-preview full-width">

                <img
                    src=""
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
                id="updateBtn"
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
    // =====================
    // ===== MODALS =====
    // =====================
    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');

    document.getElementById('openAddModal').onclick = () => addModal.style.display='flex';
    document.getElementById('closeAddModal').onclick = () => addModal.style.display='none';
    document.getElementById('closeEditModal').onclick = () => editModal.style.display='none';

    window.onclick = function(e){
        if(e.target == addModal) addModal.style.display = 'none';
        if(e.target == editModal) editModal.style.display = 'none';
    };

    // =====================
    // IMAGE PREVIEW (ADD)
    // =====================
    const addImageInput = document.getElementById('add_image');
    const addCurrentImage = document.getElementById('addCurrentImage');

    addImageInput.addEventListener('change', function() {
        const file = this.files[0];
        if(file){
            const reader = new FileReader();
            reader.onload = e => addCurrentImage.src = e.target.result;
            reader.readAsDataURL(file);
        } else {
            addCurrentImage.src = 'uploads';
        }
    });

    // =====================
    // EDIT MODAL
    // =====================
    const editId = document.getElementById('edit_id');
    const editName = document.getElementById('edit_name');
    const editCategory = document.getElementById('edit_category');
    const editPrice = document.getElementById('edit_price');
    const editSupplier = document.getElementById('edit_supplier');
    
    
    
    const editBarcode = document.getElementById('edit_barcode');
    const updateBtn = document.getElementById('updateBtn');
    const editImageInput = document.getElementById('edit_image');
    const currentImage = document.getElementById('currentImage');

    let originalData = {};


    // OPEN EDIT MODAL
    function openEditModal( id, name, category, supplier, price, barcode, image ){
        editId.value = id;
        editName.value = name;
        editCategory.value = category;
        editSupplier.value = supplier;
        editPrice.value = price;
        
        
        
        editBarcode.value = barcode;

        currentImage.src = image || 'uploads';

        // Save original values
        originalData = { name: name.trim(), category, supplier: supplier, price: String(price), barcode };

        
        editModal.style.display = 'flex';
    }

    // IMAGE PREVIEW (EDIT)
    editImageInput.addEventListener('change', function(){
        const file = this.files[0];
        if(file){
            const reader = new FileReader();
            reader.onload = e => currentImage.src = e.target.result;
            reader.readAsDataURL(file);
        }
    });

    // CHECK CHANGES
    function checkChanges(){
        const currentData = { name: editName.value.trim(), category: editCategory.value, supplier: editSupplier.value.trim(), price: editPrice.value };

        const changed = Object.keys(originalData).some(key => 
            originalData[key] !== currentData[key]
        );

       
    }


    /* =====================
    NO CHANGES DETECTION
    ===================== */

    document.querySelector('#editModal form')

    .addEventListener('submit', function(e){

        const currentData = {

            name: editName.value.trim(),

            category: editCategory.value,

            supplier: editSupplier.value.trim(),

            price: editPrice.value


        };

        const changed = Object.keys(currentData).some(key =>

            originalData[key] !== currentData[key]

        );

        const imageChanged =
            editImageInput.files.length > 0;

        if(!changed && !imageChanged){

            e.preventDefault();

            editModal.style.display = 'none';

            Swal.fire({

                icon: 'info',

                title: 'No Changes Made',

                text: 'Nothing was updated.',

                timer: 1800,

                showConfirmButton: false,

                background: '#ffffff'

            });

        }

    });



    function updateEditBarcodePreview(){
        const category = editCategory.value;
        const product = editName.value;

        if(!category || !product) return;

        const categoryCode = prefixes[category] || "GEN";

        let productCode = product.replace(/[^A-Za-z]/g, '').substring(0, 3).toUpperCase();

        while(productCode.length < 3){
            productCode += "X";
        }

        editBarcode.value = `${categoryCode}-${productCode}-...`;
    }

    // Listen to changes
    [
        editName, editCategory, editSupplier, editPrice
    ].forEach(input => {
        input.addEventListener('input', checkChanges);
        input.addEventListener('change', checkChanges);
    });

    // =====================
    // DELETE (SweetAlert)
    // =====================
    
    function confirmDelete(id){

        Swal.fire({

            title: 'Delete Product?',

            text: 'This action cannot be undone!',

            icon: 'warning',

            showCancelButton: true,

            confirmButtonText: 'Delete',

            cancelButtonText: 'Cancel'

        }).then((result) => {

            if(result.isConfirmed){

                fetch(`products/delete.php?id=${id}`, {

                    method: 'GET'

                })

                .then(response => response.text())

                .then(data => {

                    console.log(data);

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

                })

                .catch(error => {

                    console.error(error);

                    Swal.fire({

                        icon: 'error',

                        title: 'Request Failed',

                        text: 'Unable to connect to delete handler.'

                    });

                });

            }

        });

    }



    // =====================
    // FILTER TABLE
    // =====================
    
    const searchInput = document.getElementById('searchName');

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

            const name =
                row.children[2]
                .textContent
                .toLowerCase();

            const barcode =
                row.children[3]
                .textContent
                .toLowerCase();

            const category =
                row.children[4]
                .textContent;

            const matchesSearch =

                name.includes(searchText)

                ||

                barcode.includes(searchText);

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


</script>

<script>
    const viewer = document.getElementById("imageViewer");
    const viewerImg = document.getElementById("viewerImg");

    document.addEventListener("click", function(e) {

        if (e.target.classList.contains("zoomable")) {
            viewer.style.display = "flex";
            viewerImg.src = e.target.src;
        }

        if (e.target.classList.contains("zoom-btn")) {
            const img = e.target.parentElement.querySelector("img");
            viewer.style.display = "flex";
            viewerImg.src = img.src;
        }

    });

    // Close button
    document.querySelector(".close-viewer").onclick = function() {
        viewer.style.display = "none";
    }

    // Close when clicking outside image
    viewer.onclick = function(e) {
        if (e.target === viewer) {
            viewer.style.display = "none";
        }
    }
</script>

<script>
const categorySelect = document.querySelector('select[name="category"]');
const productInput = document.querySelector('input[name="product_name"]');
const barcodeInput = document.getElementById('barcode');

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

function previewBarcode() {
    const category = categorySelect.value;
    const product = productInput.value;

    if (!category || !product) {
        barcodeInput.value = '';
        return;
    }

    const categoryCode = prefixes[category] || 'GEN';
    let productCode = product.replace(/[^A-Za-z]/g, '').substring(0, 3).toUpperCase();

    while (productCode.length < 3) {
        productCode += 'X';
    }

    barcodeInput.value = `${categoryCode}-${productCode}-...`;
}
function previewEditBarcode() {
    const category = editCategory.value;
    const product = editName.value;

    if (!category || !product) return;

    const categoryCode = prefixes[category] || "GEN";

    let productCode = product.replace(/[^A-Za-z]/g, '').substring(0, 3).toUpperCase();

    while (productCode.length < 3) {
        productCode += "X";
    }

    editBarcode.value = `${categoryCode}-${productCode}-...`;
}

categorySelect.addEventListener('change', previewBarcode);
productInput.addEventListener('input', previewBarcode);
</script>

