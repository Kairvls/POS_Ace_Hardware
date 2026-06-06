<?php
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

/* =========================================
   ADD CATEGORY
========================================= */

if(isset($_POST['add_category'])){

    $category_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['category_name'])
    );

    $category_code = mysqli_real_escape_string(
        $conn,
        trim($_POST['category_code'])
    );

    if($category_name != '' && $category_code != ''){

        $check = mysqli_query($conn, "

            SELECT id

            FROM categories

            WHERE category_name = '$category_name'
            OR category_code = '$category_code'

            LIMIT 1

        ");

        if(mysqli_num_rows($check) == 0){

            mysqli_query($conn, "

                INSERT INTO categories
                (
                    category_name,
                    category_code
                )

                VALUES
                (
                    '$category_name',
                    '$category_code'
                )

            ");

            echo "

            <script>

                Swal.fire({

                    icon: 'success',

                    title: 'Category Added',

                    text: 'New category created successfully',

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

                    title: 'Duplicate Category',

                    text: 'Category already exists'

                });

            </script>

            ";

        }

    }

}

/* =========================================
   DELETE CATEGORY
========================================= */

if(isset($_GET['delete'])){

    $delete_id = (int)$_GET['delete'];

    mysqli_query($conn, "

        DELETE FROM categories

        WHERE id = $delete_id

    ");

    echo "

    <script>

        Swal.fire({

            icon: 'success',

            title: 'Deleted',

            text: 'Category removed successfully',

            timer: 1500,

            showConfirmButton: false

        }).then(() => {

            window.location='index.php?page=categories';

        });

    </script>

    ";

}

/* =========================================
   FETCH CATEGORIES
========================================= */

$categories = mysqli_query($conn, "

    SELECT

        categories.id,

        categories.category_name,

        categories.category_code,

        COUNT(inventory_restock.id) AS total_items

    FROM categories

    LEFT JOIN inventory_restock
    ON categories.id = inventory_restock.category_id

    GROUP BY categories.id

    ORDER BY

        total_items DESC,

        categories.category_name ASC

");

?>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>

*{
    box-sizing:border-box;
}

/* =========================================
   PAGE
========================================= */

.category-page{
    display:flex;
    flex-direction:column;
    gap:24px;
}


/* =========================================
   BUTTONS
========================================= */

.primary-btn{
    height:52px;
    width: 200px;
    padding:0 22px;
    border:none;
    border-radius:16px;
    background:
        linear-gradient(
            135deg,
            #2563eb,
            #1d4ed8
        );
    color:white;
    font-weight:700;
    cursor:pointer;
    transition:0.25s;
    
}

.primary-btn:hover{
    transform:translateY(-2px);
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

.delete-btn{
    border:none;
    background:#fee2e2;
    color:#dc2626;
    padding:10px 16px;
    border-radius:12px;
    cursor:pointer;
    font-weight:600;
}

/* =========================================
   TABLE CARD
========================================= */

.table-card{
    background:white;
    border-bottom-left-radius: 12px;
    border-bottom-right-radius: 12px;
    overflow:hidden;
    box-shadow:
        0 10px 40px rgba(15,23,42,0.06);
}

.category-table{
    width:100%;
    border-collapse:collapse;
}

.category-table th{
    background:#f8fafc;
    color:#64748b;
    text-align:left;
    padding:18px;
    font-size:13px;
    text-transform:uppercase;
}

.category-table td{
    padding:20px 18px;
    border-top:1px solid #f1f5f9;
    color:#111827;
}

.category-table tr:hover{
    background:#fafafa;
}

.code-badge{
    background:#111827;
    color:white;
    padding:8px 14px;
    border-radius:999px;
    font-size:12px;
}

/* =========================================
   ACTIONS
========================================= */

.action-buttons{
    display:flex;
    gap:10px;
}

/* =========================================
   MODAL
========================================= */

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
    max-width:520px;
    background:white;
    border-radius:28px;
    padding:30px;
    position:relative;
    animation:popup 0.25s ease;
}

@keyframes popup{

    from{
        transform:scale(0.9);
        opacity:0;
    }

    to{
        transform:scale(1);
        opacity:1;
    }

}

.close-btn{
    position:absolute;
    top:18px;
    right:20px;
    font-size:28px;
    cursor:pointer;
    color:#64748b;
}

/* =========================================
   FORM
========================================= */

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

.form-group input:focus{
    outline:none;
    border-color:#2563eb;
}

/* =========================================
   PRODUCT CAROUSEL
========================================= */

.carousel-wrapper{
    overflow:hidden;
    position:relative;
}

.carousel-track{
    display:flex;
    transition:0.3s ease;
}

.product-slide{
    min-width:100%;
    padding:10px;
}

.product-card{
    background: #f8fafc;
    border-radius:20px;
    padding:22px;
    border:1px solid #e2e8f0;
}

.product-name{
    font-size:22px;
    font-weight:700;
    margin-bottom:10px;
}

.product-price{
    font-size:24px;
    font-weight:700;
    color: green;
    margin-bottom:18px;
}

.product-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:14px;
}

.info-box{
    background:white;
    border-radius:14px;
    padding:12px;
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

/* =========================================
   CAROUSEL NAV
========================================= */

.carousel-nav{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:14px;
    margin-top:20px;
}

.carousel-btn{
    width:42px;
    height:42px;
    border:none;
    border-radius:50%;
    background:#111827;
    color:white;
    cursor:pointer;
    font-size:18px;
}

.empty-state{
    text-align:center;
    color:#94a3b8;
    padding:40px;
}

.empty-products{
    width:100%;
    min-height:320px;

    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;

    text-align:center;
    padding:40px 20px;
}

.empty-icon{
    font-size:60px;
    margin-bottom:18px;
    opacity:0.8;
}

.empty-products h3{
    font-size:24px;
    color:#111827;
    margin-bottom:10px;
}

.empty-products p{
    color:#6b7280;
    font-size:15px;
    line-height:1.6;
    max-width:320px;
}

.category-topbar{
    display:flex;
    justify-content:flex-end;
    align-items:center;
    margin-bottom:8px;
}


/* =========================================
   TOP TOOLBAR
========================================= */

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

/* SEARCH */

.top-toolbar input{

    width:320px;

    max-width:100%;

    padding:14px 16px;

    border-radius:14px;

    border:1px solid #e5e7eb;

    background:#f8fafc;

    font-size:14px;

    transition:.2s;

}

.top-toolbar input:focus{

    outline:none;

    border-color:#2563eb;

    box-shadow:
        0 0 0 4px rgba(37,99,235,0.12);

}

/* CATEGORY DROPDOWN */

#categoryFilter{

    width:320px;

    max-width:100%;

    height:52px;

    padding:0 16px;

    border-radius:14px;

    border:1px solid #e5e7eb;

    background:#f8fafc;

    font-size:14px;

    font-weight:500;

    color:#111827;

    cursor:pointer;

    transition:.2s;

    appearance: none;

}

#categoryFilter:focus{

    outline:none;

    border-color:#9C0707;

    box-shadow:
        0 0 0 4px rgba(156,7,7,0.12);

}

/* CREATE BUTTON */

.create-category-btn{

    border:none;

    padding:14px 22px;

    border-radius:14px;

    background: #9C0707;

    color:white;

    font-weight:600;

    cursor:pointer;

    transition:.25s;

}

.create-category-btn:hover{

    transform:translateY(-2px);

    box-shadow:
        0 12px 24px rgba(37,99,235,0.25);

}

/* MOBILE */

@media(max-width:768px){

    .top-toolbar{

        flex-direction:column;

        align-items:stretch;

    }

    .top-toolbar input{

        width:100%;

    }

}



</style>

<div class="category-page">

    
    <!-- =========================================
    TOP TOOLBAR
    ========================================= -->

    <div class="top-toolbar">

        <!-- SEARCH -->
        
        <select id="categoryFilter">

            <option value="">
                All Categories
            </option>

            <?php

            mysqli_data_seek($categories, 0);

            while($cat = mysqli_fetch_assoc($categories)) {

            ?>

                <option
                    value="<?= strtolower($cat['category_name']) ?>"
                >

                    <?= htmlspecialchars($cat['category_name']) ?>

                </option>

            <?php } ?>

        </select>



        <!-- CREATE BUTTON -->
        <button
            class="create-category-btn"
            onclick="openCreateModal()"
        >

            + Create Category

        </button>

    </div>



    

    <!-- TABLE -->

    <div class="table-card">

        <table class="category-table">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Category</th>
                    <th>Code</th>
                    <th>Total Products</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

            <?php mysqli_data_seek($categories, 0); while($row = mysqli_fetch_assoc($categories)) { ?>

                <tr>

                    <td>
                        <?= $row['id'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['category_name']) ?>
                    </td>

                    <td>

                        <span class="code-badge">
                            <?= htmlspecialchars($row['category_code']) ?>
                        </span>

                    </td>

                    <td>
                        <?= $row['total_items'] ?>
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
   CREATE CATEGORY MODAL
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

        <h2 style="margin-bottom:24px; color:black;">
            Create Category
        </h2>

        <form method="POST">

            <div class="form-group">

                <label>
                    Category Name
                </label>

                <input
                    type="text"
                    name="category_name"
                    placeholder="Plastic"
                    required
                >

            </div>

            <div class="form-group">

                <label>
                    Category Code
                </label>

                <input
                    type="text"
                    name="category_code"
                    maxlength="5"
                    placeholder="PLAST"
                    required
                >

            </div>

            <button
                type="submit"
                name="add_category"
                class="primary-btn"
                style="width:100%; background: #9C0707;"
            >
                Create Category
            </button>

        </form>

    </div>

</div>

<!-- =========================================
   PRODUCTS MODAL
========================================= -->

<div
    class="modal"
    id="productsModal"
>

    <div
        class="modal-content"
        style="max-width:700px;"
    >

        <span
            class="close-btn"
            onclick="closeProductsModal()"
        >
            &times;
        </span>

        <h2
            id="modalCategoryTitle"
            style="margin-bottom:24px; color: black; margin-left: 8px;"
        >
            Category Products
        </h2>

        <div
            class="carousel-wrapper"
            id="carouselWrapper"
        >

            <div
                class="carousel-track"
                id="carouselTrack"
            >

            <?php

            mysqli_data_seek($categories, 0);

            while($category = mysqli_fetch_assoc($categories)) {

                $category_id = $category['id'];

                $items = mysqli_query($conn, "

                    SELECT

                        products.product_name,

                        inventory_restock.barcode,

                        inventory_restock.price,

                        inventory_restock.quantity,

                        inventory_restock.reorder_level,

                        inventory_restock.size,

                        inventory_restock.unit,

                        suppliers.supplier_name

                    FROM inventory_restock

                    INNER JOIN products
                    ON inventory_restock.product_id = products.id

                    LEFT JOIN suppliers
                    ON inventory_restock.supplier_id = suppliers.id

                    WHERE inventory_restock.category_id = $category_id

                ");

                while($item = mysqli_fetch_assoc($items)) {

            ?>

                <div
                    class="product-slide"
                    data-category="<?= $category_id ?>"
                >

                    <div class="product-card">

                        <div class="product-name">
                            <?= $item['product_name'] ?>
                        </div>

                        <div class="product-price">
                            ₱ <?= number_format($item['price'],2) ?>
                        </div>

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
                                    Supplier
                                </div>

                                <div class="info-value">
                                    <?= $item['supplier_name'] ?>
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
                                    Reorder
                                </div>

                                <div class="info-value">
                                    <?= $item['reorder_level'] ?>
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

                </div>

            <?php

                }

            }

            ?>

            </div>

        </div>

        <div class="carousel-nav">

            <button
                class="carousel-btn"
                onclick="prevSlide()"
            >
                <-
            </button>

            <button
                class="carousel-btn"
                onclick="nextSlide()"
            >
                ➔
            </button>

        </div>

    </div>

</div>

<script>
    
/* =========================================
   CATEGORY FILTER
========================================= */

    const categoryFilter =

        document.getElementById(
            'categoryFilter'
        );

    categoryFilter.addEventListener(
        'change',

        function(){

            const filter =
                this.value.toLowerCase();

            const rows =
                document.querySelectorAll(
                    '.category-table tbody tr'
                );

            rows.forEach(row => {

                const category =
                    row.cells[1]
                    .innerText
                    .toLowerCase();

                if(

                    filter === ''

                    ||

                    category.includes(filter)

                ){

                    row.style.display = '';

                }

                else{

                    row.style.display = 'none';

                }

            });

        }

    );


</script>

<script>

let currentSlide = 0;
let activeSlides = [];

function openCreateModal(){

    document.getElementById('createModal')
    .style.display = 'flex';

}

function closeCreateModal(){

    document.getElementById('createModal')
    .style.display = 'none';

}

function openProductsModal(categoryId){

    document.getElementById('productsModal')
    .style.display = 'flex';

    const slides =
        document.querySelectorAll('.product-slide');

    const carouselNav =
        document.querySelector('.carousel-nav');

    const carouselTrack =
        document.getElementById('carouselTrack');

    activeSlides = [];

    slides.forEach((slide) => {

        if(slide.dataset.category == categoryId){

            slide.style.display = 'block';

            activeSlides.push(slide);

        } else {

            slide.style.display = 'none';

        }

    });

    /* =========================================
       EMPTY STATE
    ========================================= */

    if(activeSlides.length === 0){

        carouselTrack.innerHTML = `

            <div class="empty-products">

                <div class="empty-icon">
                    📦
                </div>

                <h3>
                    No Products Yet
                </h3>

                <p>
                    This category currently has no
                    assigned products.
                </p>

            </div>

        `;

        carouselNav.style.display = 'none';

        return;

    }

    
    /* =========================================
    SINGLE PRODUCT
    ========================================= */

    if(activeSlides.length === 1){

        carouselNav.style.display = 'none';

    }

    /* =========================================
    MULTIPLE PRODUCTS
    ========================================= */

    else{

        carouselNav.style.display = 'flex';

    }

    currentSlide = 0;

    updateCarousel();



}

function closeProductsModal(){

    document.getElementById('productsModal')
    .style.display = 'none';

    location.reload();

}
function updateCarousel(){

    activeSlides.forEach((slide,index) => {

        slide.style.display =
            index === currentSlide
            ? 'block'
            : 'none';

    });

}

function nextSlide(){

    if(activeSlides.length === 0) return;

    currentSlide++;

    if(currentSlide >= activeSlides.length){

        currentSlide = 0;

    }

    updateCarousel();

}

function prevSlide(){

    if(activeSlides.length === 0) return;

    currentSlide--;

    if(currentSlide < 0){

        currentSlide = activeSlides.length - 1;

    }

    updateCarousel();

}

function confirmDelete(id){

    Swal.fire({

        title: 'Delete Category?',

        text: 'This action cannot be undone',

        icon: 'warning',

        showCancelButton: true,

        confirmButtonColor: '#9C0707',

        confirmButtonText: 'Delete'

    }).then((result) => {

        if(result.isConfirmed){

            window.location =
                'index.php?page=categories&delete=' + id;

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

}

</script>

