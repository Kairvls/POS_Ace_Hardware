<?php
if(!isset($_SESSION)) {
    session_start();
}

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

$currentPage = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        * {
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Segoe UI', Arial;
            transition: all 0.3s ease;
        }

        body {
            display:flex;
            background:#F5F5F5;
        }

        img {
            
            width: 75%;
            margin-bottom: -10px;
            margin: 0 auto;
        }

        /* ================= DARK MODE ================= */
        /* ================= DARK MODE BASE ================= */
        body.dark {
            background: #121212;       /* dark background for the page */
            color: #e0e0e0;           /* light gray text for readability */
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* ================= CONTENT / MAIN AREA ================= */
        body.dark .dashboard,
        body.dark .content {
            background: #1e1e1e;      /* slightly lighter than page for contrast */
            color: #e0e0e0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        body.dark td {
            color: black;
        }

        /* Headings inside content */
        body.dark .content h1,
        body.dark h4,
        body.dark h2 {
            color: #ffffff;
        }

        body.dark h3 {
            color: black;
        }

        /* ================= CARDS ================= */
        body.dark .card,
        body.dark .chart-card,
        body.dark .monthly-card,
        body.dark .alert {
            background: #1f1f1f;          /* dark card background */
            color: #e0e0e0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.6); /* subtle shadow for depth */
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        /* Small cards SVGs in dark mode */
        body.dark .card svg,
        body.dark .monthly-card svg {
            fill: #f87171; /* slightly soft red for icons */
        }

        /* Low stock alert */
        body.dark .alert {
            background: #331010; /* dark red alert */
            border-left: 5px solid #f87171;
        }

        /* ================= SIDEBAR ================= */
        body.dark .sidebar {
            background: #1f1f1f;
            color: #e0e0e0;
            box-shadow: 4px 0 20px rgba(0,0,0,0.6);
        }

        /* Sidebar links */
        body.dark .sidebar a {
            color: #e0e0e0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        body.dark .sidebar a:hover {
            background: #333;
            color: #f87171; /* hover red accent */
            border-radius: 8px;
        }

        body.dark .sidebar a.active {
            background: #333;
            color: #f87171; /* active link highlight */
            font-weight: bold;
        }

        /* ================= CHARTS ================= */
        body.dark canvas {
            background: transparent; /* ensure charts stay visible */
        }

        /* ================= SEARCH BOX ================= */
        body.dark .search-box input {
            background: white;
            color: black;
            border: 1px solid #444;
        }

        body.dark .search-box input::placeholder {
            color: #999;
        }

        body.dark .profile {
            color: black;
        }

        body.dark .panel { background: #2c2c2c; color: #fff; }
        body.dark .section { background: #1f1f1f; color: #fff; }
        body.dark table th { background: #333; color: #fff; }

        /* ================= HIGHLIGHT FOR SEARCH ================= */
        body.dark .searchable.highlight {
            box-shadow: 0 0 0 2px orange, 0 4px 12px rgba(0,0,0,0.6); /* green glow without layout shift */
        }

        /* ================= TRANSITIONS ================= */
        body.dark .card,
        body.dark .sidebar,
        body.dark .search-box input,
        body.dark h1, body.dark h2, body.dark h4 {
            transition: all 0.3s ease;
        }

        .header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 60px;
    background: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    z-index: 1001;
}

.header-left h1 {
    font-size: 22px;
    color: #b91c1c;
    margin: 0;
}

.header-right .profile-name {
    font-size: 14px;
    font-weight: 500;
    color: #333;
}

        /* ================= SIDEBAR ================= */
        .sidebar {
    position: fixed;
    top: 60px; /* start below header */
    left: 0;
    width: 260px;
    height: calc(100vh - 60px); /* full height minus header */
    background: white;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    
    box-shadow: 4px 0 20px rgba(0,0,0,0.1);
    z-index: 1000;
}

        .sidebar h2 {
            margin-bottom:40px;
            text-align:center;
            letter-spacing:1px;
        }

        .sidebar a {
            display: flex;           /* <- enable flex */
            align-items: center;     /* <- vertically center icon + text */
            gap: 8px;                /* <- spacing between icon and text */
            color: black;
            text-decoration: none;
            margin: 12px 0;
            padding: 12px 15px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            font-family: Verdana, Geneva, Tahoma, sans-serif;
        }

        /* Optional hover & active states remain the same */
        .sidebar a:hover {
            background: #F5F5F5;
            padding-left: 20px;
        }

        .sidebar a.active {
            background: #FFE6E6;
            color: red;
            font-weight: bold;
        }

        /* Push toggle button to bottom */
        menu-links {
    flex-grow: 1;
}

.mode-toggle {
    margin-top: auto;
}

/* ================= MAIN CONTENT ================= */
.content {
    margin-left: 260px; /* sidebar width */
    margin-top: 60px;   /* header height */
    padding: 40px;
    width: calc(100% - 260px);
    min-height: calc(100vh - 60px);
    background: #F5F5F5;
}

/* DARK MODE ADJUSTMENTS */
body.dark .header {
    background: #1f1f1f;
    color: #e0e0e0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.6);
}

body.dark .sidebar {
    background: #1f1f1f;
    color: #e0e0e0;
}

body.dark .content {
    background: #1e1e1e;
    color: #e0e0e0;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .sidebar {
        width: 200px;
    }
    .content {
        margin-left: 200px;
        width: calc(100% - 200px);
        padding: 20px;
    }
}

        .topbar {
            margin-bottom:30px;
        }

        /* ================= CARDS ================= */
        .cards {
            display:grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap:20px;
        }

        .card {
            padding:25px;
            border-radius:12px;
            background:white;
            box-shadow:0 6px 20px rgba(0,0,0,0.08);
        }

        .card h3 {
            color:#666;
            margin-bottom:10px;
            font-size:14px;
        }

        .card h2 {
            color:#c8102e;
            font-size:24px;
        }

        /* From Uiverse.io by Galahhad */ 
        /* switch settings 👇 */

        .mode-toggle {
            margin-top: auto;       /* keeps it at the bottom */
            display: flex;          /* make it a flex container */
            justify-content: center; /* center horizontally */
            align-items: center;     /* center vertically (optional here) */
        }

        .ui-switch {
            /* switch track */
            --switch-bg: rgb(255, 230, 230); /* light red/pink track for off state */
            --switch-width: 48px;
            --switch-height: 20px;

            /* circle */
            --circle-diameter: 32px;
            --circle-bg: rgb(200, 10, 46); /* Ace Hardware red circle */
            --circle-inset: calc((var(--circle-diameter) - var(--switch-height)) / 2);
        }

        .ui-switch input {
        display: none;
        }

        .slider {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        width: var(--switch-width);
        height: var(--switch-height);
        background: var(--switch-bg);
        border-radius: 999px;
        position: relative;
        cursor: pointer;
        }

        .slider .circle {
        top: calc(var(--circle-inset) * -1);
        left: 0;
        width: var(--circle-diameter);
        height: var(--circle-diameter);
        position: absolute;
        background: var(--circle-bg);
        border-radius: inherit;
        background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIGhlaWdodD0iMjAiIHdpZHRoPSIyMCIgdmlld0JveD0iMCAwIDIwIDIwIj4KICAgIDxwYXRoIGZpbGw9IiNmZmYiCiAgICAgICAgZD0iTTkuMzA1IDEuNjY3VjMuNzVoMS4zODlWMS42NjdoLTEuMzl6bS00LjcwNyAxLjk1bC0uOTgyLjk4Mkw1LjA5IDYuMDcybC45ODItLjk4Mi0xLjQ3My0xLjQ3M3ptMTAuODAyIDBMMTMuOTI3IDUuMDlsLjk4Mi45ODIgMS40NzMtMS40NzMtLjk4Mi0uOTgyek0xMCA1LjEzOWE0Ljg3MiA0Ljg3MiAwIDAwLTQuODYyIDQuODZBNC44NzIgNC44NzIgMCAwMDEwIDE0Ljg2MiA0Ljg3MiA0Ljg3MiAwIDAwMTQuODYgMTAgNC44NzIgNC44NzIgMCAwMDEwIDUuMTM5em0wIDEuMzg5QTMuNDYyIDMuNDYyIDAgMDExMy40NzEgMTBhMy40NjIgMy40NjIgMCAwMS0zLjQ3MyAzLjQ3MkEzLjQ2MiAzLjQ2MiAwIDAxNi41MjcgMTAgMy40NjIgMy40NjIgMCAwMTEwIDYuNTI4ek0xLjY2NSA5LjMwNXYxLjM5aDIuMDgzdi0xLjM5SDEuNjY2em0xNC41ODMgMHYxLjM5aDIuMDg0di0xLjM5aC0yLjA4NHpNNS4wOSAxMy45MjhMMy42MTYgMTUuNGwuOTgyLjk4MiAxLjQ3My0xLjQ3My0uOTgyLS45ODJ6bTkuODIgMGwtLjk4Mi45ODIgMS40NzMgMS40NzMuOTgyLS45ODItMS40NzMtMS40NzN6TTkuMzA1IDE2LjI1djIuMDgzaDEuMzg5VjE2LjI1aC0xLjM5eiIgLz4KPC9zdmc+");
        background-repeat: no-repeat;
        background-position: center center;
        -webkit-transition: left 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms, -webkit-transform 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms;
        -o-transition: left 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms, transform 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms;
        transition: left 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms, transform 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms, -webkit-transform 150ms cubic-bezier(0.4, 0, 0.2, 1) 0ms;
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        -webkit-box-pack: center;
        -ms-flex-pack: center;
        justify-content: center;
        box-shadow: 0px 2px 1px -1px rgba(0,0,0,0.2), 0px 1px 1px 0px rgba(0,0,0,0.14), 0px 1px 3px 0px rgba(0,0,0,0.12);
        ;
        }

        .slider .circle::before {
        content: "";
        position: absolute;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.75);
        border-radius: inherit;
        -webkit-transition: all 500ms;
        -o-transition: all 500ms;
        transition: all 500ms;
        opacity: 0;
        }

        /* actions */

        .ui-switch input:checked+.slider .circle {
        left: calc(100% - var(--circle-diameter));
        background-image: url("data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIGhlaWdodD0iMjAiIHdpZHRoPSIyMCIgdmlld0JveD0iMCAwIDIwIDIwIj4KICAgIDxwYXRoIGZpbGw9IiNmZmYiCiAgICAgICAgZD0iTTQuMiAyLjVsLS43IDEuOC0xLjguNyAxLjguNy43IDEuOC42LTEuOEw2LjcgNWwtMS45LS43LS42LTEuOHptMTUgOC4zYTYuNyA2LjcgMCAxMS02LjYtNi42IDUuOCA1LjggMCAwMDYuNiA2LjZ6IiAvPgo8L3N2Zz4=");
        }

        .ui-switch input:active+.slider .circle::before {
        -webkit-transition: 0s;
        -o-transition: 0s;
        transition: 0s;
        opacity: 1;
        width: 0;
        height: 0;
        }


        /* ================= PRODUCTS/INDEX.PHP ================= */


        h2 {
            color: #b91c1c; 
        }

        /* ================= NAVBAR ================= */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            padding: 15px 20px;
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-radius: 10px;
            margin-bottom: 15px;
        }

        /* ===== BUTTONS ===== */
        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            color: white;
            margin-right: 5px;
            cursor: pointer;
            border: none;
        }

        .btn-add {
            background: #b91c1c;
            margin-bottom: 10px;
            justify-content: flex-end;
        }
        .btn-add:hover {
            background: #7f0f0f;
        }

        .btn-edit {
            background: #2563eb; /* Blue */
        }
        .btn-edit:hover {
            background: #1e40af;
        }

        .btn-delete {
            background: #dc2626; /* Red */
        }
        .btn-delete:hover {
            background: #991b1b;
        }

        /* ===== TABLE ===== */
        .table-container {
            overflow-x: auto;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            min-width: 700px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
        }

        th {
            background: #b91c1c; /* Ace Hardware red header */
            color: white;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Low stock highlight */
        tr.low-stock {
            background: #fee2e2;
        }

        /* Hover effect */
        tr:hover {
            background: #fdf2f2;
        }

        /* Product image */
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
        }

        /* ===== MODAL ===== */
        .modal {
            display: none; /* hidden by default */
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 600px;
            max-width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
        }

        /* ===== DROPDOWN / SELECT ===== */
        .modal-content select {
            width: 100%;
            padding: 8px;
            margin: 8px 0;
            border-radius: 6px;
            border: 1px solid #ddd;
            font-size: 15px;
            background: white;
            color: #333;
            cursor: pointer;
            transition: 0.3s;
        }

        .modal-content select:focus {
            outline: none;
            border-color: #b91c1c; /* Ace Hardware red on focus */
            box-shadow: 0 0 5px rgba(185, 28, 28, 0.5);
        }

        .modal-content h2 {
            margin-top: 0;
            color: #b91c1c;
        }

        .modal-content input {
            width: 100%;
            padding: 8px;
            margin: 8px 0;
            border-radius: 6px;
            border: 1px solid #ddd;
        }

        .modal-content button {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border: none;
            border-radius: 6px;
            background: #b91c1c;
            color: white;
            cursor: pointer;
        }

        .modal-content button:hover {
            background: #7f0f0f;
        }

        /* Close button */
        .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 20px;
            cursor: pointer;
            color: #333;
        }

        /* ===== MODAL GRID LAYOUT FIX ===== */
        .modal-content.modal-grid form {
            display: grid;
            grid-template-columns: repeat(6, 1fr); /* 6 flexible columns */
            gap: 12px;
        }

        /* Hide hidden input from layout */
        .modal-content.modal-grid input[type="hidden"] {
            display: none;
        }

        /* ===== Row 1 (2 items) ===== */
        .modal-content.modal-grid .form-group:nth-of-type(1),
        .modal-content.modal-grid .form-group:nth-of-type(2) {
            grid-column: span 3;
        }

        /* ===== Row 2 (3 items) ===== */
        .modal-content.modal-grid .form-group:nth-of-type(3),
        .modal-content.modal-grid .form-group:nth-of-type(4),
        .modal-content.modal-grid .form-group:nth-of-type(5) {
            grid-column: span 2;
        }

        .modal-content.modal-grid .image-preview img {
        width: 100%;
        height: 300px; /* you can adjust */
        object-fit: cover;
        border-radius: 6px;
        }

        /* ===== Full Width Elements ===== */
        .modal-content.modal-grid .image-preview,
        .modal-content.modal-grid input[type="file"],
        .modal-content.modal-grid button {
            grid-column: 1 / -1; /* span entire row */
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #333;
        }

        .required {
            color: #b91c1c; /* Ace red */
        }

        /* Make file input full width */
        .full-width {
            grid-column: 1 / -1;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            table, th, td {
                font-size: 14px;
            }

            .btn {
                padding: 6px 10px;
                font-size: 14px;
            }

            .product-img {
                width: 50px;
                height: 50px;
            }
        }

        
        

    </style>
</head>
<body>
<!-- TOP HEADER -->
    <div class="header">
        <div class="header-left">
            <h1><?php echo ucfirst($currentPage); ?></h1>
        </div>
        <div class="header-right">
            <!-- Optional: notifications or profile -->
            <span class="profile-name">Admin</span>
        </div>
    </div>

<div class="sidebar">
    <img src="../assets/images/Ace-Hardware-logo.png" alt="Ace Hardware Logo">

    <div class="menu-links">
        <!-- Dashboard (keep old) -->
        <a href="index.php?page=dashboard"
        class="<?php if($currentPage=='dashboard') echo 'active'; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" style="margin-right:8px;">
            <path d="M0 0h16v16H0V0z" fill="none"/>
            <path d="M8 0L0 8h3v8h4V11h2v5h4V8h3L8 0z"/>
        </svg>
        Dashboard
        </a>

        <!-- Manage Products (modern box/grid icon) -->
        <a href="index.php?page=products"
        class="<?php if($currentPage=='products') echo 'active'; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 24 24" style="margin-right:8px;">
            <rect x="3" y="3" width="7" height="7" rx="1"/>
            <rect x="14" y="3" width="7" height="7" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/>
            <rect x="14" y="14" width="7" height="7" rx="1"/>
        </svg>
        Manage Products
        </a>

        <!-- Inventory (modern stacked boxes icon) -->
        <a href="index.php?page=inventory"
        class="<?php if($currentPage=='inventory') echo 'active'; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 24 24" style="margin-right:8px;">
            <path d="M3 3h18v2H3V3zm2 4h14v2H5V7zm-2 4h18v2H3v-2zm2 4h14v2H5v-2z"/>
        </svg>
        Inventory
        </a>

        <!-- Sales (modern chart icon) -->
        <a href="index.php?page=sales"
        class="<?php if($currentPage=='sales') echo 'active'; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 24 24" style="margin-right:8px;">
            <path d="M3 17h2v2H3zm4-4h2v6H7zm4-6h2v12h-2zm4 4h2v8h-2zm4-8h2v16h-2z"/>
        </svg>
        Sales
        </a>

        <!-- Reports (modern document icon) -->
        <a href="index.php?page=reports"
        class="<?php if($currentPage=='reports') echo 'active'; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 24 24" style="margin-right:8px;">
            <path d="M6 2h12a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm0 2v16h12V4H6zm2 3h8v2H8V7zm0 4h8v2H8v-2z"/>
        </svg>
        Reports
        </a>

        <!-- Logout (keep old) -->
        <a href="../logout.php">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" style="margin-right:8px;">
            <path d="M6 2v2H2v8h4v2H0V2h6zm4.5 3.5l2 2-2 2V9h-3V7h3V5.5z"/>
        </svg>
        Logout
        </a>
    </div>


    <div class="mode-toggle">
        <label class="ui-switch">
            <input type="checkbox" id="darkModeToggle">
            <div class="slider">
                <div class="circle"></div>
            </div>
        </label>
    </div>

    
</div>

<div class="content">
    <?php echo $content; ?>
</div>

    

<script>
const toggle = document.getElementById('darkModeToggle');

// Load saved mode
window.onload = function() {
    if(localStorage.getItem("mode") === "dark"){
        document.body.classList.add("dark");
        toggle.checked = true; // sync checkbox
    }
};

// Listen for toggle changes
toggle.addEventListener('change', function() {
    if(this.checked){
        document.body.classList.add("dark");
        localStorage.setItem("mode", "dark");
    } else {
        document.body.classList.remove("dark");
        localStorage.setItem("mode", "light");
    }
});
</script>
</body>
</html>
















<!-- ADD MODAL -->
<div class="modal" id="addModal">
  <div class="modal-content modal-grid">
    <span class="close-btn" id="closeAddModal">&times;</span>
    <h2>Add New Product</h2>

    <form method="POST" enctype="multipart/form-data">

      <!-- Row 1: Product Info -->
      <div class="form-group">
        <label>Product Name <span class="required">*</span></label>
        <input type="text" name="product_name" required>
      </div>

      <div class="form-group">
        <label>Category <span class="required">*</span></label>
        <select name="category" required>
          <option value="">-- Select Category --</option>
          <option value="Electrical">Electrical</option>
          <option value="Tools">Tools</option>
          <option value="Plumbing">Plumbing</option>
          <option value="Hardware">Hardware</option>
          <option value="Paints & Sundries">Paints & Sundries</option>
          <option value="Automotive">Automotive</option>
          <option value="Cleaning & Chemicals">Cleaning & Chemicals</option>
          <option value="Storage">Storage</option>
          <option value="Appliances">Appliances</option>
          <option value="Lawn, Garden & Outdoor">Lawn, Garden & Outdoor</option>
          <option value="Pets">Pets</option>
        </select>
      </div>

      <!-- Row 2: Specification -->
      <div class="form-group">
        <label>Size</label>
        <input type="text" name="size" placeholder="Example: 40, 4, 100">
      </div>

      <div class="form-group">
        <label>Unit</label>
        <select name="unit">
          <option value="">Select Unit</option>
          <option value="pcs">pcs</option>
          <option value="kg">kg</option>
          <option value="L">Liter</option>
          <option value="box">box</option>
          <option value="pack">pack</option>
          <option value="meter">meter</option>
        </select>
      </div>

      <!-- Row 3: Pricing & Stock -->
      <div class="form-group">
        <label>Price <span class="required">*</span></label>
        <input type="number" step="0.01" name="price" required>
      </div>

      <div class="form-group">
        <label>Quantity <span class="required">*</span></label>
        <input type="number" name="quantity" required>
      </div>

      <div class="form-group">
        <label>Minimum Level <span class="required">*</span></label>
        <input type="number" name="minimum_level" value="10" required>
      </div>

      <!-- Row 4: Image Preview -->
      <div class="image-preview">
        <img src="placeholder.png" id="addCurrentImage" class="product-img" alt="Preview Image">
      </div>

      <!-- Row 5: Upload -->
      <div class="form-group full-width">
        <label>Product Image</label>
        <input type="file" name="image" id="add_image" accept="image/*">
      </div>

      <!-- Row 6 -->
      <button type="submit" name="save">Save Product</button>

    </form>
  </div>
</div>


<!-- EDIT MODAL -->
<div class="modal" id="editModal">
  <div class="modal-content modal-grid">
    <span class="close-btn" id="closeEditModal">&times;</span>
    <h2>Edit Product</h2>

    <form method="POST" enctype="multipart/form-data">

      <input type="hidden" name="product_id" id="edit_id">

      <!-- Row 1: Product Info -->
      <div class="form-group">
        <label>Product Name <span class="required">*</span></label>
        <input type="text" name="product_name" id="edit_name" required>
      </div>

      <div class="form-group">
        <label>Category <span class="required">*</span></label>
        <select name="category" id="edit_category" required>
          <option value="">-- Select Category --</option>
          <option value="Electrical">Electrical</option>
          <option value="Tools">Tools</option>
          <option value="Plumbing">Plumbing</option>
          <option value="Hardware">Hardware</option>
          <option value="Paints & Sundries">Paints & Sundries</option>
          <option value="Automotive">Automotive</option>
          <option value="Cleaning & Chemicals">Cleaning & Chemicals</option>
          <option value="Storage">Storage</option>
          <option value="Appliances">Appliances</option>
          <option value="Lawn, Garden & Outdoor">Lawn, Garden & Outdoor</option>
          <option value="Pets">Pets</option>
        </select>
      </div>

      <!-- Row 2: Specification -->
      <div class="form-group">
        <label>Size</label>
        <input type="text" name="size" id="edit_size">
      </div>

      <div class="form-group">
        <label>Unit</label>
        <select name="unit" id="edit_unit">
          <option value="">Select Unit</option>
          <option value="pcs">pcs</option>
          <option value="kg">kg</option>
          <option value="L">Liter</option>
          <option value="box">box</option>
          <option value="pack">pack</option>
          <option value="meter">meter</option>
        </select>
      </div>

      <!-- Row 3: Pricing & Stock -->
      <div class="form-group">
        <label>Price <span class="required">*</span></label>
        <input type="number" step="0.01" name="price" id="edit_price" required>
      </div>

      <div class="form-group">
        <label>Quantity <span class="required">*</span></label>
        <input type="number" name="quantity" id="edit_quantity" required>
      </div>

      <div class="form-group">
        <label>Minimum Level <span class="required">*</span></label>
        <input type="number" name="minimum_level" id="edit_minimum" required>
      </div>

      <!-- Row 4: Image -->
      <div class="image-preview">
        <img src="" id="currentImage" class="product-img" alt="Preview Image">
      </div>

      <div class="form-group full-width">
        <label>Change Image</label>
        <input type="file" name="image" id="edit_image" accept="image/*">
      </div>

      <!-- Row 5 -->
      <button type="submit" name="update">Update Product</button>

    </form>
  </div>
</div>


https://www.svgrepo.com/svg/527633/check-circle






<?php

/* =========================
   SAVE PRODUCT
========================= */
if(isset($_POST['save'])){

    $original_name = trim($_POST['product_name']);
    $normalized_name = strtolower($original_name);
    $normalized_name = rtrim($normalized_name, "s");
    $normalized_name = mysqli_real_escape_string($conn, $normalized_name);

    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $minimum = $_POST['minimum_level'];
    $size = $_POST['size'];
    $unit = $_POST['unit'];

    $check = mysqli_query($conn, "
        SELECT id 
        FROM products 
        WHERE LOWER(TRIM(TRAILING 's' FROM product_name)) = '$normalized_name'
    ");

    if(mysqli_num_rows($check) > 0){
        $error = "duplicate_add";
    } else {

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

        $categoryCode = $categoryPrefixes[$category] ?? "GEN";

        $productCode = strtoupper(substr(
            preg_replace('/[^A-Za-z]/', '', $original_name),
            0,
            3
        ));

        $productCode = str_pad($productCode, 3, "X");

        $barcodeQuery = mysqli_query($conn, "
            SELECT barcode
            FROM products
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

        mysqli_query($conn, "
            INSERT INTO products 
            (product_name, category, price, quantity, minimum_level, image, barcode, size, unit)
            VALUES
            ('$original_name', '$category', '$price', '$quantity', '$minimum', '$imagePath', '$newBarcode', '$size', '$unit')
        ");

        $success = "added";
    }
}

/* =========================
   UPDATE PRODUCT
========================= */
if(isset($_POST['update'])){

    $id = (int)$_POST['product_id'];

    $original_name = trim($_POST['product_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $minimum = $_POST['minimum_level'];
    $size = $_POST['size'];
    $unit = $_POST['unit'];

    $currentProduct = mysqli_query($conn, "SELECT barcode FROM products WHERE id = $id");
    $currentData = mysqli_fetch_assoc($currentProduct);
    $currentBarcode = $currentData['barcode'];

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

    $categoryCode = $categoryPrefixes[$category] ?? "GEN";

    $productCode = strtoupper(substr(
        preg_replace('/[^A-Za-z]/', '', $original_name),
        0,
        3
    ));

    $productCode = str_pad($productCode, 3, "X");

    $barcodeParts = explode("-", $currentBarcode);
    $sequence = $barcodeParts[2] ?? "001";

    $newBarcode = $categoryCode . "-" . $productCode . "-" . $sequence;

    $imageSQL = "";

    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $targetDir = "uploads/";
        if(!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $imagePath = $targetDir . time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);

        $imageSQL = ", image='$imagePath'";
    }

    mysqli_query($conn, "
        UPDATE products SET 
            product_name='$original_name',
            category='$category',
            price='$price',
            quantity='$quantity',
            minimum_level='$minimum',
            size='$size',
            unit='$unit',
            barcode='$newBarcode'
            $imageSQL
        WHERE id=$id
    ");

    $success = "updated";
}

$productsResult = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
?>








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

    $categoryCode = $categoryPrefixes[$category] ?? "GEN";

    $productCode = strtoupper(substr(
        preg_replace('/[^A-Za-z]/', '', $original_name),
        0,
        3
    ));

    $productCode = str_pad($productCode, 3, "X");

    $barcodeQuery = mysqli_query($conn, "
        SELECT barcode
        FROM products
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





    //barcode
    /* =========================
   GET NEXT AVAILABLE SEQUENCE (GAP-FILLING)
========================= */
function getNextBarcodeNumber($conn, $categoryCode, $productCode, $excludeId = null) {

    $sql = "
        SELECT barcode 
        FROM products 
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
if(isset($_POST['save'])){

    $original_name = trim($_POST['product_name']);

    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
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

    $categoryCode = $categoryPrefixes[$category] ?? "GEN";

    $productCode = strtoupper(substr(
        preg_replace('/[^A-Za-z]/', '', $original_name),
        0,
        3
    ));

    $productCode = str_pad($productCode, 3, "X");

    // GAP-FILLING NUMBER
    $nextNumber = getNextBarcodeNumber($conn, $categoryCode, $productCode);

    $newBarcode = $categoryCode . "-" . $productCode . "-" . $nextNumber;

    // IMAGE
    $imagePath = null;

    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $targetDir = "uploads/";

        if(!is_dir($targetDir)){
            mkdir($targetDir, 0777, true);
        }

        $imagePath = $targetDir . time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);
    }

    mysqli_query($conn, "
        INSERT INTO products 
        (product_name, category, price, quantity, minimum_level, image, barcode, size, unit)
        VALUES
        ('$original_name', '$category', '$price', '$quantity', '$minimum', '$imagePath', '$newBarcode', '$size', '$unit')
    ");

    $success = "added";
}


/* =========================
   UPDATE PRODUCT
========================= */
if(isset($_POST['update'])){

    $id = (int)$_POST['product_id'];

    $original_name = trim($_POST['product_name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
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

    $categoryCode = $categoryPrefixes[$category] ?? "GEN";

    $productCode = strtoupper(substr(
        preg_replace('/[^A-Za-z]/', '', $original_name),
        0,
        3
    ));

    $productCode = str_pad($productCode, 3, "X");

    // GET CURRENT BARCODE (KEEP FALLBACK SAFE)
    $current = mysqli_query($conn, "SELECT barcode FROM products WHERE id = $id");
    $currentData = mysqli_fetch_assoc($current);
    $currentBarcode = $currentData['barcode'] ?? '';

    $parts = explode("-", $currentBarcode);
    $currentNumber = isset($parts[2]) ? (int)$parts[2] : 0;

    // TEMPORARILY FREE CURRENT SLOT (so system can reuse it)
    $excludeId = $id;

    $nextNumber = getNextBarcodeNumber($conn, $categoryCode, $productCode, $excludeId);

    $newBarcode = $categoryCode . "-" . $productCode . "-" . $nextNumber;

    // IMAGE UPDATE
    $imageSQL = "";

    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $targetDir = "uploads/";
        if(!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $imagePath = $targetDir . time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);

        $imageSQL = ", image='$imagePath'";
    }

    mysqli_query($conn, "
        UPDATE products SET 
            product_name='$original_name',
            category='$category',
            price='$price',
            quantity='$quantity',
            minimum_level='$minimum',
            size='$size',
            unit='$unit',
            barcode='$newBarcode'
            $imageSQL
        WHERE id=$id
    ");

    $success = "updated";
}













<script>
    const checkoutForm = document.getElementById('checkoutForm');

    checkoutForm.addEventListener('submit', function(e){
        e.preventDefault(); // prevent normal form submission

        const formData = new FormData(checkoutForm);

        fetch('checkout.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.error){
                alert(data.error);
                return;
            }
            // Open receipt in new tab
            window.open('receipt.php?sale_id=' + data.sale_id, '_blank');
            // Reload POS page to clear cart
            window.location.reload();
        })
        .catch(err => {
            alert('Checkout failed. Try again.');
            console.error(err);
        });
    });
</script>

<script>
    const input = document.getElementById('barcodes');
    const rows = document.querySelectorAll('.products-section tbody tr');

    // Function to filter table
    function filterTable() {
        const filter = input.value.toLowerCase().trim();

        rows.forEach(row => {
            const nameCell = row.cells[0].textContent.toLowerCase();
            const barcodeCell = row.dataset.barcode ? row.dataset.barcode.toLowerCase() : '';

            if (
                filter === '' ||
                nameCell.includes(filter) ||
                barcodeCell.includes(filter)
            ) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // 🔥 THIS is the important part
    input.addEventListener('input', filterTable);
</script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>

<script>
const openScanner = document.getElementById("openScanner");
const closeScanner = document.getElementById("closeScanner");
const scannerContainer = document.getElementById("scanner-container");
const scannerTarget = document.querySelector("#scanner");

let scannerRunning = false;
let lastScan = null;
let scanCooldown = false;

// 🔥 BARCODE GUN BUFFER
let barcodeBuffer = "";
let lastKeyTime = Date.now();

/* =========================
   OPEN CAMERA
========================= */
openScanner.addEventListener("click", function () {
    scannerContainer.style.display = "block";

    if (scannerRunning) return;

    // wait for camera to load then inject laser
    setTimeout(() => {
        const scanner = document.getElementById("scanner");

        // avoid duplicate laser
        if (!document.querySelector(".scanner-laser")) {
            const laser = document.createElement("div");
            laser.classList.add("scanner-laser");
            scanner.appendChild(laser);
        }

    }, 200);

    Quagga.init({
        inputStream: {
            name: "Live",
            type: "LiveStream",
            target: scannerTarget,
            constraints: {
                facingMode: "environment"
            }
        },
        decoder: {
            readers: [
                "code_128_reader" // 🔥 IMPORTANT (your format)
            ]
        },
        locate: true
    }, function (err) {
        if (err) {
            console.error(err);
            alert("Camera error");
            return;
        }

        Quagga.start();
        scannerRunning = true;
    });
});

Quagga.onProcessed(function () {
    const video = document.querySelector("#scanner video");

    if (video) {
        video.style.width = "100%";
        video.style.height = "100%";
        video.style.objectFit = "cover"; // IMPORTANT for clean POS look
        video.style.borderRadius = "12px";
    }
});

/* =========================
   CAMERA SCAN DETECT
========================= */
Quagga.onDetected(function(result){
    const code = result.codeResult.code;
    

    // 🔥 prevent duplicate fast scans
    if(scanCooldown || code === lastScan) return;

    lastScan = code;
    scanCooldown = true;

    processScan(code);

    setTimeout(() => {
        scanCooldown = false;
    }, 100);

    
});

/* =========================
   PROCESS SCAN (REUSABLE)
========================= */
function processScan(code){
    fetch('scan_add_to_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'barcode=' + encodeURIComponent(code)
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            playBeep();
            updateCartUI();
        } else {
            console.log(data.error);
        }
    })
    .catch(err => console.error("Scan error:", err));
}

/* =========================
   STOP SCANNER
========================= */
function stopScanner() {
    if (scannerRunning) {
        Quagga.stop();
        scannerRunning = false;
    }
    scannerContainer.style.display = "none";
}

closeScanner.addEventListener("click", stopScanner);

/* =========================
   FAST CART UPDATE (NO RELOAD)
========================= */
function updateCartUI(){
    fetch('refresh_cart.php')
    .then(res => res.json())
    .then(data => {
        console.log(data.html); // 👈 CHECK THIS

        const wrapper = document.querySelector('.cart-table-wrapper');
        wrapper.innerHTML = data.html;
        document.querySelector('.cart-total').innerHTML = "Total: ₱ " + data.total;
    });
}


/* =========================
   KEYBOARD / USB SCANNER SUPPORT
========================= */
document.addEventListener("keydown", function(e){

    const currentTime = Date.now();

    // reset buffer if typing is slow (human typing)
    if(currentTime - lastKeyTime > 100){
        barcodeBuffer = "";
    }

    lastKeyTime = currentTime;

    // ignore special keys except Enter
    if(e.key.length > 1 && e.key !== "Enter") return;

    if(e.key === "Enter"){
        if(barcodeBuffer.length > 3){
            processScan(barcodeBuffer);
        }
        barcodeBuffer = "";
    } else {
        barcodeBuffer += e.key;
    }
});

/* =========================
   SOUND + VISUAL FEEDBACK
========================= */
function playBeep(){
    let beep = new Audio("https://www.soundjay.com/button/beep-07.wav");
    beep.play();

    // flash effect
    document.body.style.background = "#d1fae5";
    setTimeout(() => document.body.style.background = "", 80);
}

/* =========================
   ALWAYS READY INPUT (POS FEEL)
========================= */
setInterval(() => {
    const input = document.getElementById("barcode");
    if(input) input.focus();
}, 300);

function changeQty(index, change){
    fetch('update_cart_qty.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'index=' + index + '&change=' + change
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            updateCartUI();
            playBeep(); // optional 🔥 POS feel
        }
    });
}

function removeItem(index){
    fetch('update_cart_qty.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'index=' + index + '&change=-999'
    })
    .then(()=> updateCartUI());
}

</script>
















<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'cashier'){
    header("Location: ../login.php");
    exit();
}

// --- Fetch sales data ---
$today_sales = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at)=CURDATE() AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$transactions = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM sales WHERE DATE(created_at)=CURDATE() AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$weekly_sales = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as total FROM sales WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1) AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$monthly_sales = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as total FROM sales WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$items_sold = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(si.quantity) as total_qty FROM sale_items si JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at)=CURDATE() AND s.cashier_id=".$_SESSION['user_id']))['total_qty'] ?? 0;
$low_stock_count = mysqli_num_rows(mysqli_query($conn,"SELECT product_name, quantity FROM products WHERE quantity<=minimum_level"));

$top_products_query = mysqli_query($conn,"SELECT p.product_name, SUM(si.quantity) as sold_qty FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at)=CURDATE() AND s.cashier_id=".$_SESSION['user_id']." GROUP BY si.product_id ORDER BY sold_qty DESC LIMIT 5");
$top_products = []; while($row = mysqli_fetch_assoc($top_products_query)) $top_products[]=$row;

$sales_chart_query = mysqli_query($conn,"SELECT DATE(created_at) as date, SUM(total_amount) as total FROM sales WHERE created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND cashier_id=".$_SESSION['user_id']." GROUP BY DATE(created_at) ORDER BY DATE(created_at)");
$sales_chart_labels=[]; $sales_chart_data=[];
while($row=mysqli_fetch_assoc($sales_chart_query)) { $sales_chart_labels[]=$row['date']; $sales_chart_data[]=$row['total']; }

$top_products_labels=[]; $top_products_data=[];
foreach($top_products as $prod){ $top_products_labels[]=$prod['product_name']; $top_products_data[]=$prod['sold_qty']; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard</title>
<?php include 'header.php'; ?>
<style>
    body {
        background: #f3f4f6;
        position: relative;
    }

    body::after {
        content: "";
        position: fixed;
        bottom: 0;
        right: 0;
        width: 450px;
        height: 450px;
        background: url('../assets/images/data-pattern.png') no-repeat;
        background-size: contain;
        opacity: 0.04;
        pointer-events: none;
    }

    /* ===== Main Content ===== */
    .content { 
        margin-left:260px; 
        padding:40px; 
        width:100%; 
        font-family:'Inter', sans-serif; 
    }

    /* ===== Header ===== */
    .content h2 { 
        font-size:22px; 
        font-weight:700; 
        margin-bottom:15px; 
        color:#2f3640; 
    }

    /* ===== Cards Grid ===== */
    .cards { 
        display:grid; 
        grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); 
        gap:20px; 
    }

    /* ===== Card Styles ===== */
    .card {
        background: linear-gradient(145deg, #ffffff, #f9f9f9);
        border-radius:16px;
        padding:25px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.07);
        transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { 
        transform: translateY(-6px); 
        box-shadow: 0 14px 30px rgba(0,0,0,0.1); 
    }

    .card h3 { 
        font-weight:600; 
        font-size:16px; 
        color:#ef4444; 
        margin-bottom:10px; 
        text-transform:uppercase; 
        letter-spacing:0.5px; 
    }
    .card h2 { 
        font-size:22px; 
        color:#2f3640; 
        font-weight:700; 
    }

    .card ul { 
        margin-top:10px; 
        padding-left:15px; 
        list-style:circle; 
    }
    .card ul li { 
        font-size:14px; 
        margin-bottom:5px; 
        color:#555; 
    }

    /* ===== Top Cards Grid ===== */
    .top-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 40px;
    }

    /* ===== Stat Card (Modern Colored) ===== */
    .stat-card {
        border-radius: 18px;
        background: white;
        padding: 22px;
        display: flex;
        align-items: center;
        gap: 18px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        min-height: 450px;
        border: 1px solid #e5e7eb;
    }

    /* Hover */
    .stat-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.08);
    }

    /* Icon */
    .stat-icon {
        width: 55px;
        height: 55px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        background: rgba(255,255,255,0.6);
        backdrop-filter: blur(5px);
    }

    /* Text */
    .stat-info p {
        font-size: 13px;
        color: rgba(0,0,0,0.6);
        margin-bottom: 5px;
    }

    .stat-info h2 {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
    }

    /* ===== Soft Gradient Backgrounds ===== */
    .card-blue {
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        border: 1px solid #bfdbfe;
    }

    .card-purple {
        background: linear-gradient(135deg, #f5f3ff, #e9d5ff);
        border: 1px solid #d8b4fe;
    }

    .card-green {
        background: linear-gradient(135deg, #ecfdf5, #d1fae5);
        border: 1px solid #a7f3d0;
    }

    .card-orange {
        background: linear-gradient(135deg, #fff7ed, #ffedd5);
        border: 1px solid #fdba74;
    }

    .card-indigo {
        background: linear-gradient(135deg, #eef2ff, #e0e7ff);
        border: 1px solid #c7d2fe;
    }

    .card-red {
        background: linear-gradient(135deg, #fef2f2, #fee2e2);
        border: 1px solid #fecaca;
    }

    .card-gray {
        background: linear-gradient(135deg, #f9fafb, #f3f4f6);
        border: 1px solid #e5e7eb;
    }

    .card-dark {
        background: linear-gradient(135deg, #180501, #180501);
        
    }

    .card-white {
        background: white;
        border: 1px solid #d1d5db;
    }


    /* POS link */
    .pos-link {
        text-decoration: none;
        color: #111827;
        font-weight: 600;
    }

    .pos-link:hover {
        color: #ef4444;
    }

    /* Responsive */
    @media (max-width: 1200px) {
        .top-cards { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 900px) {
        .top-cards { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
        .top-cards { grid-template-columns: 1fr; }
    }

    /* ===== Buttons ===== */
    .card button {
        background:#ef4444; color:white; border:none; border-radius:8px; padding:10px 18px; cursor:pointer;
        font-weight:600; transition:0.3s;
    }
    .card button:hover { background:#dc2626; }

    /* ===== Chart Cards ===== */
    .chart-card { grid-column: span 2; background:#fff; border-radius:16px; padding:20px; box-shadow:0 8px 24px rgba(0,0,0,0.07); }
    .chart-card canvas { background:#fefefe; border-radius:12px; padding:10px; }

    /* ===== Responsive ===== */
    @media(max-width:1024px){ 
        .chart-card{ grid-column: span 1; } 
    }
    @media(max-width:768px){ 
        .content{ margin-left:0; padding:20px; }
        .cards{ grid-template-columns: repeat(auto-fit, minmax(180px,1fr)); }
    }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
    <div class="content">
        <h2>Welcome, Cashier</h2>

        <!-- ===== Top Cards ===== -->
        <div class="top-cards">

        <!-- Today's Sales -->
        <div class="stat-card ">
            <div class="stat-icon bg-blue card-blue">
                💰
            </div>
            <div class="stat-info">
                <p>Today's Sales</p>
                <h2>₱ <?php echo number_format($today_sales,2); ?></h2>
            </div>
        </div>

        <!-- Transactions -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-purple card-purple">
                🧾
            </div>
            <div class="stat-info">
                <p>Transactions</p>
                <h2><?php echo $transactions; ?></h2>
            </div>
        </div>

        <!-- Weekly Sales -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-green card-green">
                📈
            </div>
            <div class="stat-info">
                <p>Weekly Sales</p>
                <h2>₱ <?php echo number_format($weekly_sales,2); ?></h2>
            </div>
        </div>

        <!-- Monthly Sales -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-orange card-orange">
                📊
            </div>
            <div class="stat-info">
                <p>Monthly Sales</p>
                <h2>₱ <?php echo number_format($monthly_sales,2); ?></h2>
            </div>
        </div>

        <!-- Items Sold -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-indigo card-indigo">
                📦
            </div>
            <div class="stat-info">
                <p>Items Sold</p>
                <h2><?php echo $items_sold; ?> pcs</h2>
            </div>
        </div>

        <!-- Low Stock -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-red card-red">
                ⚠️
            </div>
            <div class="stat-info">
                <p>Low Stock</p>
                <h2><?php echo $low_stock_count; ?> items</h2>
            </div>
        </div>

        <!-- Top Products -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-gray card-white">
                🏆
            </div>
            <div class="stat-info">
                <p>Top Products</p>
                <h2><?php echo count($top_products); ?> Products</h2>
            </div>
        </div>

        <!-- POS -->
        <div class="stat-card card-white">
            <div class="stat-icon bg-dark card-dark">
                🛒
            </div>
            <div class="stat-info">
                <p>Start Selling</p>
                <h2><a href="pos.php" class="pos-link">Open POS</a></h2>
            </div>
        </div>
    </div>

        <!-- ===== Charts Section ===== -->
        <div class="cards" style="margin-top:40px;">
            <div class="chart-card">
                <h3>Sales Last 7 Days</h3>
                <canvas id="salesChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>Top Products Sold Today</h3>
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>
    </div>

<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx,{
        type:'line',
        data:{
            labels: <?php echo json_encode($sales_chart_labels); ?>,
            datasets:[{
                label:'Sales ₱',
                data: <?php echo json_encode($sales_chart_data); ?>,
                borderColor:'#ef4444',
                backgroundColor:'rgba(239,68,68,0.15)',
                tension:0.4,
                fill:true,
                pointRadius:4,
                pointBackgroundColor:'#ef4444'
            }]
        },
        options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
    });

    const topCtx = document.getElementById('topProductsChart').getContext('2d');
    new Chart(topCtx,{
        type:'bar',
        data:{
            labels: <?php echo json_encode($top_products_labels); ?>,
            datasets:[{
                label:'Quantity Sold',
                data: <?php echo json_encode($top_products_data); ?>,
                backgroundColor:'#9C0707',
                borderRadius:6,
                barThickness:30
            }]
        },
        options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
    });
</script>
</body>
</html>




<?php
// header.php
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
        .sidebar {
    width: 260px;
    height: 100vh;
    background: white;
    position: fixed;
    padding: 20px;
    box-shadow: 4px 0 20px rgba(0,0,0,0.1);
    border-top-right-radius: 30px;

    display: flex;
    flex-direction: column;
    transition: 0.3s ease;
    overflow: hidden;
}

/* logo */
.sidebar img {
    width: 75%;
    margin: 10px auto 20px;
    transition: 0.3s ease;
}

/* links */
.sidebar a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #111;
    text-decoration: none;
    margin: 8px 0;
    padding: 12px 15px;
    border-radius: 8px;
    font-size: 14px;
    transition: 0.2s ease;
}

/* hover */
.sidebar a:hover {
    background: #F3F4F6;
}

/* ACTIVE (NORMAL) */
.sidebar a.active {
    background: #111827;
    color: white;
}

/* icons */
.sidebar a svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

/* toggle button */
.toggle-btns {
    margin-top: auto;
    background: #111827;
    color: white;
    border: none;
    padding: 14px;
    border-radius: 10px;
    cursor: pointer;
    transition: 0.3s ease;
}

.toggle-btns:hover {
    background: #374151;
}

/* ================= COLLAPSED MODE ================= */

.sidebar.collapsed {
    width: 80px;
}

/* center icons */
.sidebar.collapsed a {
    justify-content: center;
}

/* hide text */
.sidebar.collapsed a span {
    display: none;
}

/* remove spacing */
.sidebar.collapsed a svg {
    margin: 0;
}

/* shrink logo */
.sidebar.collapsed img {
    width: 40px;
}

/* ACTIVE IN COLLAPSED MODE (FIXED) */
.sidebar.collapsed a.active {
    background: #111827;
    color: white;
    width: 45px;
    margin: 8px auto;
    border-radius: 10px;
}
</style>























































<?php
$product_count = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) as total FROM products")
)['total'] ?? 0;

$sales_today = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT SUM(total_amount) as total 
        FROM sales 
        WHERE DATE(created_at)=CURDATE()
    ")
)['total'] ?? 0;

$monthly_sales = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT SUM(total_amount) as total 
        FROM sales 
        WHERE MONTH(created_at)=MONTH(CURDATE()) 
        AND YEAR(created_at)=YEAR(CURDATE())
    ")
)['total'] ?? 0;

$low_stock_query = mysqli_query($conn, "
    SELECT product_name, quantity 
    FROM products 
    WHERE quantity <= minimum_level
    ORDER BY quantity ASC
    LIMIT 5
");
$low_stock_count = mysqli_num_rows($low_stock_query);

$monthly_totals = [];
for($m=1;$m<=12;$m++){
    $total = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT SUM(total_amount) as total 
            FROM sales 
            WHERE MONTH(created_at)=$m AND YEAR(created_at)=YEAR(CURDATE())
        ")
    )['total'] ?? 0;
    $monthly_totals[] = $total;
}
$monthly_totals_json = json_encode($monthly_totals);

$weekly_totals = [];
for($w=0;$w<4;$w++){
    $week_start = date('Y-m-d', strtotime("-$w week monday"));
    $week_end = date('Y-m-d', strtotime("-$w week sunday"));
    $total = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT SUM(total_amount) as total 
            FROM sales 
            WHERE DATE(created_at) BETWEEN '$week_start' AND '$week_end'
        ")
    )['total'] ?? 0;
    $weekly_totals[] = $total;
}
$weekly_totals = array_reverse($weekly_totals); // oldest week first
$weekly_totals_json = json_encode($weekly_totals);
?>


    
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', sans-serif;
        background: #f3f4f6;
        color: #333;
    }

    .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        padding: 15px 20px;
        background: white;
        
        border-radius: 10px;
        margin-bottom: 15px;
    }

    .searchable.highlight {
        /* border: 2px solid #16a34a;  <- remove */
        box-shadow: 0 0 0 1px gray, 0 4px 12px rgba(0,0,0,0.08); 
        transition: box-shadow 0.3s ease;
    }

    .search-box input {
        padding: 8px 12px;
        width: 260px;
        border-radius: 8px;
        border: 1px solid #ddd;
        font-size: 14px;
    }

    .dashboard {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        width: 100%;
        max-width: 100%;
    }

    .left-top {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .left-section {
        display: flex;
        flex-direction: column;
    }

    /* ================= CARD STYLING ================= */
    .card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 16px;
        
    }

    .card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.08);
    }

    .small-card {
        height: 120px;
    }

    .card h4 {
        font-size: 13px;
        color: #6b7280;
    }

    .card h2 {
        margin-top: 8px;
        font-size: 20px;
    }

    .card.small-card {
        height: 140px; 
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 8px; 
    }

    .card.small-card svg {
        width: 40px;
        height: 40px;
        fill: #dc2626; 
    }

    /* ================= CHART CARDS ================= */
    .chart-card {
        background: white;
        border-radius: 12px;
        padding: 18px;
        border: 1px solid #e5e7eb;
        margin-top: 20px;
    }

    .chart-card canvas {
        height: 220px !important;
    }

    .monthly-card {
        display: flex;
        flex-direction: column;  
        align-items: center;     
        justify-content: flex-start; 
        text-align: center;
        padding: 20px;
        gap: 12px; 
    }

    .monthly-card svg {
        width: 48px;
        height: 48px;
        fill: #dc2626; 
    }

    .mini-chart {
        position: relative;
        width: 100%;
        height: 250px;
        margin-top: 10px;
    }

    /* ================= LOW STOCK ALERT ================= */
    .alert {
        background: #f3f4f6;
        padding: 16px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-top: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .alert ul {
        margin-top: 10px;
        font-family: Verdana, Geneva, Tahoma, sans-serif;
        font-weight: 400;
        list-style: none;

        display: grid;
        grid-template-columns: repeat(3, 1fr); /* 3 per row */
        gap: 8px;

        padding: 10px;
        border-radius: 2px;
        color: black;
    }

    .alert li {
        background: white;
        padding: 6px 8px;
        border-radius: 6px;
    }

    
</style>

    <!-- NAVBAR -->
    <div class="navbar">
        <div class="search-box">
            <input type="text" placeholder="Search or type stats name...">
        </div>
        <div class="profile">
            Welcome, <?php echo $_SESSION['fullname'] ?? 'Admin'; ?>
        </div>
    </div>
    <!-- LOW STOCK ALERT -->
    <?php if($low_stock_count > 0): ?>
        <div class="alert searchable" data-label="Low Stock Alert">
            <h4 style="display:flex; align-items:center; margin-left:12px; gap:8px; color:black; font-size:1.1rem;">
                <!-- Low Stock Icon -->
                <span style="font-size:1.3rem; margin-bottom: 8px;">⚠️</span>
                Low Stock Alert (<?php echo $low_stock_count; ?> items)
            </h4>
            <ul style="margin-top: -2px; margin-left: 6px;">
                <?php while($row = mysqli_fetch_assoc($low_stock_query)): ?>
                    <li>
                        <!-- Icon for each product -->
                        <span style="margin-right:10px; color:#dc2626;">➢</span>
                        <?php echo $row['product_name']; ?> (<?php echo $row['quantity']; ?> left)
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="dashboard">

        <!-- LEFT SECTION -->
        <div class="left-section">
            <div class="left-top">

                <!-- TOTAL PRODUCTS -->
                <div class="card small-card searchable" data-label="Total Products">
                    <h1>📦</h1>
                    <h4>Total Products</h4>
                    <h2><?php echo $product_count; ?></h2>
                </div>

                <!-- SALES TODAY -->
                <div class="card small-card searchable" data-label="Sales Today">
                    <h1>💰</h1>
                    <h4>Sales Today</h4>
                    <h2>₱ <?php echo number_format($sales_today,2); ?></h2>
                </div>
            </div>

            <div class="chart-card searchable" data-label="Monthly Sales Overview">
                <h4>Monthly Sales Overview</h4>
                <canvas id="barChart"></canvas>
            </div>
        </div>

        <!-- RIGHT SECTION -->
        <div class="card monthly-card searchable" data-label="Monthly Sales">
            <h1>🗓️</h1>

            <!-- Label -->
            <h4>Monthly Sales</h4>

            <!-- Amount -->
            <h2>₱ <?php echo number_format($monthly_sales,2); ?></h2>

            <!-- Chart -->
            <div class="mini-chart">
                <canvas id="targetChart"></canvas>
            </div>
        </div>
    </div>

    <!-- WEEKLY REVENUE -->
    <div class="chart-card searchable" data-label="Revenue Statistics" style="width:100%;">
        <h4>Revenue Statistics (Last 4 Weeks)</h4>
        <canvas id="salesChart" style="width:100%; height:300px;"></canvas>
    </div>

    

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    fetch('sales_chart.php')
    .then(response => response.json())
    .then(data => {
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Sales',
                    data: data.values,
                    backgroundColor: '#111827',
                    borderColor: 'rgba(217, 30, 24, 1)',
                    borderWidth: 1,
                    borderRadius: 5,
                }]
            },
            options: {
                responsive: true, // makes it scale to parent width
                maintainAspectRatio: false, // allows custom height
                plugins: {
                    legend: { display: true },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    });
</script>

<script>
    // Doughnut Chart (Monthly progress toward 100k)
    new Chart(document.getElementById('targetChart'),{
        type:'doughnut',
        data:{
            datasets:[{
                data:[<?php echo $monthly_sales; ?>, Math.max(0,100000-<?php echo $monthly_sales; ?>)],
                backgroundColor:['#111827','#e5e7eb'],
                borderWidth:0
            }]
        },
        options:{
            responsive:true,
            maintainAspectRatio:false,
            cutout:'75%',
            plugins:{legend:{display:false}}
        }
    });

    // Bar Chart (Monthly Sales)
    new Chart(document.getElementById('barChart'),{
        type:'bar',
        data:{
            labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
            datasets:[{
                data: <?php echo $monthly_totals_json; ?>,
                backgroundColor:'#111827'
            }]
        },
        options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}}}
    });

    
</script>

<script>
    const searchInput = document.querySelector('.search-box input');
    const cards = document.querySelectorAll('.searchable');

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.toLowerCase().trim();

        cards.forEach(card => {
            const label = card.dataset.label.toLowerCase();
            const numberText = card.querySelector('h2')?.textContent.toLowerCase() || '';

            if(query === "") {
                // Remove highlight when search bar is empty
                card.classList.remove('highlight');
            } else if (label.includes(query) || numberText.includes(query)) {
                // Add highlight if it matches
                card.classList.add('highlight');
            } else {
                card.classList.remove('highlight');
            }
        });
    });
</script>













<div class="mode-toggle">
            <label class="ui-switch">
                <input type="checkbox" id="darkModeToggle">
                <div class="slider">
                    <div class="circle"></div>
                </div>
            </label>
        </div>







        .daily { background: linear-gradient(135deg, #b91c1c, #ff6b6b); }
    .monthly { background: linear-gradient(135deg, #ff0000, #b91c1c); }
    .inventory { background: linear-gradient(135deg, #f87171, #fca5a5); color: black; }
    .lowstock { background: linear-gradient(135deg, #fee2e2, #fca5a5); color: black; }






    a8cqucGhu94mB








    <?php
                    if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
                    $total = 0;

                    if(count($_SESSION['cart']) > 0){
                        echo "<table>";
                        echo "<thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>";

                        foreach($_SESSION['cart'] as $index => $item){
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;

                            echo "<tr>
                                    <td>" . htmlspecialchars($item['name']) . 
                                        (!empty($item['size']) && !empty($item['unit']) 
                                            ? " (" . htmlspecialchars($item['size']) . " " . htmlspecialchars($item['unit']) . ")" 
                                            : "") . 
                                    "</td>

                                    <td style='display:flex;align-items:center;gap:10px'>
                                        <button type='button' onclick='changeQty($index, -1)'>-</button>
                                        <span id='qty-$index'>{$item['quantity']}</span>
                                        <button type='button' onclick='changeQty($index, 1)'>+</button>
                                    </td>

                                    <td>₱ ".number_format($subtotal,2)."</td>

                                    <td>
                                        <button class='btn-red' type='button' onclick='removeItem(".$index.")' 
                                            >
                                            Remove
                                        </button>
                                    </td>
                                </tr>";
                        }

                        echo "</tbody></table>";
                    } else {
                        echo "<p style='color:#6b7280;'>Cart is empty.</p>";
                    }
                    ?>










if (count($_SESSION['cart']) > 0) {

    echo "<table>";
    echo "<thead>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Subtotal</th>
                <th>Action</th>
            </tr>
          </thead><tbody>";

    foreach ($_SESSION['cart'] as $index => $item) {

        $subtotal = $item['price'] * $item['quantity'];
        $total += $subtotal;

        echo "<tr>
            <td>" . htmlspecialchars($item['name']) . 
            (!empty($item['size']) && !empty($item['unit']) 
                ? " (" . htmlspecialchars($item['size']) . " " . htmlspecialchars($item['unit']) . ")" 
                : "") .
            "</td>

            <td style='display:flex;align-items:center;gap:10px'>
                <button type='button' onclick='changeQty($index, -1)'>-</button>
                <span id='qty-$index'>{$item['quantity']}</span>
                <button type='button' onclick='changeQty($index, 1)'>+</button>
            </td>

            <td>₱ " . number_format($subtotal,2) . "</td>

            <td>
                <button class='btn-red' type='button' onclick='removeItem($index)' 
                    >
                    Remove
                </button>
            </td>
        </tr>";
    }

    echo "</tbody></table>";

} else {
    echo "<p style='color:#6b7280;'>Cart is empty.</p>";
}