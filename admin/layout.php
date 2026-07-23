<?php
/** @var mysqli $conn */
if(!isset($_SESSION)) session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

$currentPage = $_GET['page'] ?? 'dashboard';

$pageDescriptions = [
    'dashboard' => 'Overview of the system',
    'products' => 'Manage products items',
    'supplier' => 'Supplier with product',
    'categories' => 'Organize and monitor products by category',
    'inventory' => 'Monitor stock levels and manage restocking',
    'sales' => 'View and track sales',
    'reports' => 'Sales and inventory reports'
];

$pageIcons = [
    'dashboard' => '📉',
    'products' => '📦',
    'supplier' => '👤',
    'categories' => '🗂️',
    'inventory' => '🏬',
    'sales' => '💰',
    'reports' => '📈'
];

$description = $pageDescriptions[$currentPage] ?? ucfirst($currentPage);
$icon = $pageIcons[$currentPage] ?? '📌';


$low_stock_query = mysqli_query($conn, "

    SELECT

        products.product_name,

        SUM(inventory_restock.quantity) AS total_stock,

        MAX(products.reorder_level) AS reorder_level

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

    GROUP BY
        products.id,
        products.product_name

    HAVING
        SUM(inventory_restock.quantity) <= MAX(products.reorder_level)

");



$low_stock_items = [];

while($row = mysqli_fetch_assoc($low_stock_query)){

    $low_stock_items[] = $row;

    // 🔥 CREATE NOTIFICATION MESSAGE
    $message = $row['product_name'] . " is low on stock";

    // ✅ INSERT ONLY IF NOT EXISTS (NO DUPLICATES)
    mysqli_query($conn, "
        INSERT INTO notifications (type, message)
        SELECT 'low_stock', '$message'
        WHERE NOT EXISTS (
            SELECT 1 FROM notifications 
            WHERE message = '$message' 
            AND is_read = 0
        )
    ");
}

$username = $_SESSION['username'] ?? '';

$userQuery = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' LIMIT 1");
$user = mysqli_fetch_assoc($userQuery);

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
            
            width: 64%;
            margin: 2px auto 16px;
            transition: 0.3s ease;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .page-header h1, .page-header p {
            animation: fadeInUp 0.5s ease-out forwards;
        }

        /* DARK MODE BASE */
        body.dark {
            background: #1e1e1e;       
            color: #e0e0e0;           
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* CONTENT / MAIN AREA */
        body.dark .dashboard,
        body.dark .content {
            background: #1e1e1e;     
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

        /* CARDS */
        body.dark .card,
        body.dark .chart-card,
        body.dark .monthly-card,
        body.dark .alert {
            background: #1f1f1f;          
            color: #e0e0e0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.6); 
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        /* Small cards SVGs in dark mode */
        body.dark .card svg,
        body.dark .monthly-card svg {
            fill: #f87171; 
        }

        /* Low stock alert */
        body.dark .alert {
            background: #331010; 
            border-left: 5px solid #f87171;
        }

        /* ================= SIDEBAR ================= */
        body.dark .sidebar {
            background: #1f1f1f;
            color: #e0e0e0;
            box-shadow: 4px 0 20px rgba(0,0,0,0.6);
        }

        body.dark .sidebar a {
            color: #e0e0e0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        body.dark .sidebar a:hover {
            background: #333;
            color: #f87171; 
            border-radius: 8px;
        }

        body.dark .sidebar a.active {
            background: #333;
            color: #f87171; 
            font-weight: bold;
        }

        /* ================= CHARTS ================= */
        body.dark canvas {
            background: transparent; 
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

        /* ==== Reports ==== */
        body.dark .panel h3 {
            color: white;
        }

        body.dark .card h3 {
            color: white;
        }

        body.dark .section h3 {
            color: white;
        }








        

        /* --------------------- PAGE HEADER ---------------- */
        .page-header {
            display: flex;
            flex-direction: column;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e5e5e5;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #111827; 
            margin-bottom: 5px;
        }

        .breadcrumbs {
            font-size: 14px;
            color: #555;
        }

        .breadcrumbs a {
            text-decoration: none;
            color: #555;
            font-weight: 500;
        }

        .breadcrumbs a:hover {
            text-decoration: underline;
            color: #b91c1c;
        }

        .breadcrumbs span {
            margin: 0 5px;
        }

        /* Dark mode for header */
        body.dark .page-header h1 {
            color: #fff;
        }

        body.dark .breadcrumbs,
        body.dark .breadcrumbs a {
            color: #ccc;
        }

        body.dark .breadcrumbs a:hover {
            color: #f87171;
        }









        /*------------------- HEADER ------------------------*/
        .topbar {
            position: fixed;
            top: 0;
            left: 260px;
            right: 0;
            height: 85px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            padding: 0 20px;

            background: white;
            backdrop-filter: blur(12px);

            border-bottom: 1px solid rgba(0,0,0,0.05);
            z-index: 999;
        }

        /* SEARCH */
        .topbar-left input {
            width: 320px;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            outline: none;
            background: white;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            width: 350px;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #ddd;
        }

        .search-results {
            animation: fadeIn 0.2s ease;
        }

        .search-item small {
            color: #6b7280;
            font-size: 12px;
        }

        .search-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .search-item:hover {
            background: #f9fafb;
            padding-left: 14px;
        }

        /* dark mode */
        body.dark .search-results {
            background: #1f1f1f;
            color: #fff;
        }

        body.dark .search-group {
            background: #2c2c2c;
        }

        body.dark .search-item:hover {
            background: #333;
        }

        /* RIGHT SIDE */
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        /* NOTIFICATION */
        .notif {
            position: relative;
            font-size: 20px;
            cursor: pointer;
        }

        

        /* badge */
        .badges {
            position: absolute;
            top: -6px;
            right: -10px;
            background: #ef4444;
            color: white;
            font-size: 11px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* PANEL (better than hover dropdown) */
        .notif-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 25px;

            width: 320px;
            background: white;
            
            border-top-left-radius: 14px;
            border-bottom-right-radius: 14px;
            border-bottom-left-radius: 14px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);

            padding: 10px;
            z-index: 999;
        }

        /* OPEN ON CLICK */
        .notif-dropdown.show {
            display: block;
        }

        /* header inside panel */
        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 8px;
            border-bottom: 1px solid #eee;
        }

        .notif-header button {
            font-size: 11px;
            border: none;
            background: #ef4444;
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            cursor: pointer;
        }

        /* items */
        .notif-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            transition: 0.2s;
        }

        .notif-item:hover {
            background: #f9fafb;
        }

        .notif-item small {
            color: #dc2626;
        }

        /* empty state */
        .empty {
            padding: 10px;
            font-size: 13px;
            color: #666;
        }

        /* DARK MODE */
        body.dark .notif-dropdown {
            background: #1f1f1f;
            color: white;
        }

        body.dark .notif-item {
            border-bottom: 1px solid #333;
        }

        #toast {
            position: fixed;
            bottom: 20px;
            right: 20px;

            background: #111827;
            color: white;
            padding: 12px 18px;
            border-radius: 8px;

            display: none;
            z-index: 9999;
        }

        @keyframes blink {
            0% { transform: scale(1); color: red; }
            50% { transform: scale(1.2); color: #ff0000; }
            100% { transform: scale(1); color: red; }
        }

        .notif.alert {
            animation: blink 1s infinite;
        }


        /* PROFILE DROPDOWN */
        .profile {
            position: relative;
            display: flex;
            align-items: center;
            cursor: pointer;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 12px;
            border-radius: 12px;
            transition: 0.2s;
            background: #f3f4f6;
        }

        .profile-btn:hover {
            background: #E7E7E7;
        }

        .profile-img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #111827;
        }

        .profile-info .name {
            font-size: 14px;
            font-weight: 600;
            color: #111827;
        }

        .profile-info .username {
            font-size: 12px;
            color: #6b7280;
        }

        .role {
            font-size: 10px;
            padding: 3px 6px;
            background: #111827;
            color: white;
            border-radius: 6px;
            margin-left: 8px;
        }

        .profile .dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 55px;
            background: white;
            min-width: 180px;
            border-radius: 12px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            overflow: hidden;
            z-index: 999;
        }

        .profile .dropdown a {
            display: block;
            padding: 10px 14px;
            text-decoration: none;
            color: #111827;
            font-size: 14px;
        }

        .profile .dropdown a:hover {
            background: #f3f4f6;
        }

        .profile .dropdown .logout {
            color: red;
        }

        .profile .dropdown.show {
            display: block;
        }








        /* ---------------- SIDEBAR --------------*/
        .sidebar {
            width: 260px;
            height: 100vh;
            background: white;
            color: white;
            position: fixed;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
            border-bottom-right-radius: 30px;
            display: flex;
            flex-direction: column;

            
            padding: 30px 0;
        }

        .sidebar h2 {
            margin-bottom: 40px;
            text-align: center;
            letter-spacing: 1px;
            color: black;
        }

        /* wrap links */
        .menu-links {
            flex-grow: 1;

            
            padding: 0 20px;
        }









        /* ---------------- LINKS ------------- */
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 8px;

            width: 100%;              
            box-sizing: border-box;   

            color: black;
            text-decoration: none;

            margin: 16px 0;
            padding: 12px 15px;

            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            font-family: Verdana, Geneva, Tahoma, sans-serif;

            transition: 0.2s ease;
        }

        /* hover effect */
        .sidebar a:hover {
            background: #F5F5F5;
            transform: translateX(4px);

            width: calc(100% + 20px);   
            margin-right: -12px;         
            border-radius: 8px 0 0 8px; 
        }

        /* active state */
        .sidebar a.active {
            background: #111827;
            color: white;
            font-weight: 600;
            position: relative;

            width: calc(100% + 20px);   
            margin-right: -12px;         
            border-radius: 8px 0 0 8px; 
        }

        .sidebar a.active::before {
            content: "";
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 4px;
            border-radius: 10px;
            background: linear-gradient(180deg, #3b82f6, #06b6d4);
            box-shadow: 0 0 10px rgba(59,130,246,0.6);
        }










        /* -------------------- TOGGLE ---------------- */
        .mode-toggle {
            margin-top: auto;
            padding: 0 20px 30px 20px;
        }

        .mode-toggle button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            background: white;
            color: #c8102e;
        }

        .mode-toggle button:hover {
            background: #f1f1f1;
        }










        /*----------------------- CONTENT -----------------------*/
        .content {
            margin-left: 260px;
            margin-top: 80px; 
            padding: 40px;
            width: 100%;
            min-height: 100vh;
        }

        .sidebar.collapsed ~ .topbar {
            left: 80px;
        }

        body.sidebar-collapsed .topbar {
            left: 80px;
        }

        /* when sidebar is collapsed */
        .sidebar.collapsed ~ .content {
            margin-left: 80px;
        }

        .topbar {
            margin-bottom:30px;
        }











        /*------------------- CARDS --------------------*/
        .cards {
            display:grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap:20px;
        }

        .card {
            padding:25px;
            border-radius:12px;
            background:white;
            border: 1px solid #e5e7eb;
        }

        .card h3 {
            color:#666;
            margin-bottom:10px;
            font-size:14px;
        }

        .card h2 {
            color:#111827;
            font-size:24px;
        }

        .mode-toggle {
            margin-top: auto;       
            display: flex;          
            justify-content: center; 
            align-items: center;     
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












        /* ------------------- PRODUCTS/INDEX.PHP --------------------- */
        h2 {
            color: #b91c1c; 
        }

        /* ------------------- NAVBAR ----------------- */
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

        /* ----------- BUTTONS -------------- */
        .btn {
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.25s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        .btn-add {
            background: #9C0707; 
            color: #fff;
        }

        .btn-add:hover {
            background: #701705; 
            transform: translateY(-2px) scale(1.03);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .btn-edit {
            background: #F2F527;
            color: #111827;
        }

        .btn-edit:hover {
            background: #F0F40B; 
            color: #111827;
            transform: translateY(-2px) scale(1.03);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .btn-delete {
            background: #9C0707; 
            color: #fff;
        }

        .btn-delete:hover {
            background: #ef4444; 
            transform: translateY(-2px) scale(1.03);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        /* --------------- TABLE -------------- */
        .table-container {
            overflow-x: auto;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            background: #f3f4f6; 
            padding: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff; 
            min-width: 700px;
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 14px 16px;
            text-align: left;
            transition: background 0.3s ease;
        }

        th {
            background: #F7F9FA; 
            color: black;
            font-weight: 600;
            text-transform: uppercase;
        }

        tr.low-stock {
            background: #fef2f2; 
        }

        tr:hover {
            background: #e5e7eb; 
            transform: scale(1.01);
            transition: all 0.2s ease-in-out;
        }

        #updateBtn:disabled {
            background: #ccc !important;
            cursor: not-allowed;
            opacity: 0.7;
        }

        /* ------------------- PRODUCT IMAGE ------------- */
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        /* ---------------- MODAL ----------------- */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: #ffffff;
            width: 900px;
            max-width: 95%;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            position: relative;
        }

        .close-btn {
            position: absolute;
            top: 18px;
            right: 22px;
            font-size: 22px;
            cursor: pointer;
            color: #555;
        }

        .close-btn:hover {
            color: #b91c1c;
        }

        /* --------------------- GRID LAYOUT ------------- */
        .product-form {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }

        .wide-2 {
            grid-column: span 2;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        /* -------------------- FORM ------------------ */
        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
            color: #444;
        }

        .required {
            color: #b91c1c;
        }

        /* Inputs & Select */
        .modal-content input,
        .modal-content select {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
            background: white;
            transition: 0.2s ease;
        }

        .modal-content input:focus,
        .modal-content select:focus {
            outline: none;
            border-color: #b91c1c;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(185,28,28,0.15);
        }

        /* --------------------- IMAGE -------------- */
        .image-preview img {
            width: 100%;
            height: 280px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #eee;
        }

        /* ------------------- BUTTON ---------------- */
        .modal-content button {
            padding: 12px;
            border-radius: 10px;
            border: none;
            background: #b91c1c;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .modal-content button:hover {
            background: #7f0f0f;
            transform: translateY(-1px);
        }

        /* ------------------- RESPONSIVE -------------------- */
        @media (max-width: 768px) {
            .modal-content form {
                grid-template-columns: 1fr;
            }
        }


        .toggle-btns {
            margin-top: auto;
            background: transparent;
            color: black;
            font-size: 20px;
            font-weight: bold;
            padding: 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s ease;
        }

        .toggle-btns:hover {
            background: transparent;
            border: 1px solid #e5e7eb;
            color: gray;
        }











        /* --------------------------- SIDEBAR COLLAPSE ----------------- */
        .sidebar.collapsed {
            width: 80px;
        }

        /* hide text when collapsed */
        .sidebar.collapsed a span {
            display: none;
        }

        /* center icons */
        .sidebar.collapsed a {
            justify-content: center;
        }

        /* shrink logo */
        .sidebar.collapsed img {
            width: 40px;
        }

        /* fix active style in collapsed */
        .sidebar.collapsed a.active {
            width: 50px;
            margin: 10px auto;
            border-radius: 10px;

            width: calc(100% + 20px);   /* extend to edge */
            margin-right: -12px;         /* cancel .menu-links padding */
            border-radius: 8px 0 0 8px; /* modern sidebar look */
        }
        
        body.sidebar-collapsed .content {
            margin-left: 80px;
        }




        /* Collapsed and Expanded */ 
        .hamburger {
        cursor: pointer;
        margin-right: 10px;
            margin-left: -12px;
            margin-top: 8px;
            padding: 10px;
            border: none;
            background: transparent;
            color: black;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
        }

        .hamburger:hover {
            background: #f3f4f6;
            border-radius: 50%;
        }

        .hamburger input {
        display: none;
        }

        .hamburger svg {
        /* The size of the SVG defines the overall size */
        height: 1.5em;
        /* Define the transition for transforming the SVG */
        transition: transform 600ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        .line {
        fill: none;
        stroke: black;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 3;
        /* Define the transition for transforming the Stroke */
        transition: stroke-dasharray 600ms cubic-bezier(0.4, 0, 0.2, 1),
                    stroke-dashoffset 600ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        .line-top-bottom {
        stroke-dasharray: 12 63;
        }

        .hamburger input:checked + svg {
        transform: rotate(-45deg);
        }

        .hamburger input:checked + svg .line-top-bottom {
        stroke-dasharray: 20 300;
        stroke-dashoffset: -32.42;
        }

    </style>
</head>
<body>

    <!-- TOPBAR -->
    <div class="topbar">

        <div class="topbar-left" style="display:flex; align-items: center; justify-content: center;">
            
        <button id="toggleSidebar" class="hamburger">
            <input type="checkbox">
            <svg viewBox="0 0 32 32">
                <path class="line line-top-bottom" d="M27 10 13 10C10.8 10 9 8.2 9 6 9 3.5 10.8 2 13 2 15.2 2 17 3.8 17 6L17 26C17 28.2 18.8 30 21 30 23.2 30 25 28.2 25 26 25 23.8 23.2 22 21 22L7 22"></path>
                <path class="line" d="M7 16 27 16"></path>
            </svg>
        </button>
        
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="products">

                <div class="search-box">
                    <input type="text" name="search" id="globalSearch"
                        placeholder="Search products, barcode, sales..." autocomplete="off">

                    <div id="searchResults" class="search-results"></div>
                </div>
            </form>
        </div>

        <div class="topbar-right">

            <!-- NOTIFICATIONS -->
            <div class="notif" id="notifBell">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-bell-fill" viewBox="0 0 16 16">
                <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2m.995-14.901a1 1 0 1 0-1.99 0A5 5 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7 0-2.42-1.72-4.44-4.005-4.901"/>
                </svg>
                <?php if(!empty($low_stock_items)): ?>
                    <span class="badges"><?= count($low_stock_items) ?></span>
                <?php endif; ?>

                <div class="notif-dropdown" id="notifPanel">
                    <div class="notif-header">
                        <h4>Low Stock Alerts</h4>
                        <button id="markAllReadBtn">Mark all as read</button>
                    </div>

                    <ul id="notifList">
                        <?php if(!empty($low_stock_items)): ?>
                            <?php foreach($low_stock_items as $row): ?>
                                <li class="notif-item">
                                    ⚠️ <?= htmlspecialchars($row['product_name']) ?>
                                    <small>(<?= $row['total_stock'] ?> left)</small>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="empty">No low stock items 🎉</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- PROFILE -->
            <?php
                $profileImg = !empty($user['profile_image'])
                    ? $user['profile_image']
                    : "https://ui-avatars.com/api/?name=" . urlencode($user['fullname'] ?? 'Admin') . "&background=111827&color=fff";
                ?>

                <div class="profile">
                    <div class="profile-btn" onclick="toggleProfileMenu()">
                        <img src="<?= $profileImg ?>" class="profile-img">

                        <div class="profile-info">
                            <div class="name"><?= htmlspecialchars($user['fullname'] ?? 'Admin') ?></div>
                            <div class="username">@<?= htmlspecialchars($user['username'] ?? 'admin') ?></div>
                        </div>

                        <span class="role"><?= strtoupper($user['role'] ?? 'ADMIN') ?></span>
                    </div>

                    <div class="dropdown" id="profileDropdown">
                        <a href="profile.php">👤 View Profile</a>
                        <a href="settings.php">⚙️ Settings</a>
                        <a href="../logout.php" class="logout">🚪 Logout</a>
                    </div>
                </div>

        </div>
    </div>

    <div class="sidebar">
        <img src="../assets/images/Ace-Hardware-logo.png" alt="Ace Hardware Logo">

        <div class="menu-links">
            <!-- Dashboard (keep old) -->
            <a href="index.php?page=dashboard"
            class="<?php if($currentPage=='dashboard') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-house" viewBox="0 0 16 16">
            <path d="M8.707 1.5a1 1 0 0 0-1.414 0L.646 8.146a.5.5 0 0 0 .708.708L2 8.207V13.5A1.5 1.5 0 0 0 3.5 15h9a1.5 1.5 0 0 0 1.5-1.5V8.207l.646.647a.5.5 0 0 0 .708-.708L13 5.793V2.5a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1.293zM13 7.207V13.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V7.207l5-5z"/>
            </svg>
            <span style="margin-left: 6px;">Dashboard</span>
            
            </a>

            <!-- Manage Products (modern box/grid icon) -->
            <a href="index.php?page=products"
            class="<?php if($currentPage=='products') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-basket3" viewBox="0 0 16 16">
            <path d="M5.757 1.071a.5.5 0 0 1 .172.686L3.383 6h9.234L10.07 1.757a.5.5 0 1 1 .858-.514L13.783 6H15.5a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5H.5a.5.5 0 0 1-.5-.5v-1A.5.5 0 0 1 .5 6h1.717L5.07 1.243a.5.5 0 0 1 .686-.172zM3.394 15l-1.48-6h-.97l1.525 6.426a.75.75 0 0 0 .729.574h9.606a.75.75 0 0 0 .73-.574L15.056 9h-.972l-1.479 6z"/>
            </svg>
            <span style="margin-left: 6px;">Manage Products</span>
            
            </a>

            <a href="index.php?page=supplier"
            class="<?php if($currentPage=='supplier') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-person-circle" viewBox="0 0 16 16">
            <path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0"/>
            <path fill-rule="evenodd" d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8m8-7a7 7 0 0 0-5.468 11.37C3.242 11.226 4.805 10 8 10s4.757 1.225 5.468 2.37A7 7 0 0 0 8 1"/>
            </svg>
            <span style="margin-left: 6px;">Supplier</span>
            
            </a>

            <!-- Category (modern box/grid icon) -->
            <a href="index.php?page=categories"
            class="<?php if($currentPage=='categories') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-tags" viewBox="0 0 16 16">
            <path d="M3 2v4.586l7 7L14.586 9l-7-7zM2 2a1 1 0 0 1 1-1h4.586a1 1 0 0 1 .707.293l7 7a1 1 0 0 1 0 1.414l-4.586 4.586a1 1 0 0 1-1.414 0l-7-7A1 1 0 0 1 2 6.586z"/>
            <path d="M5.5 5a.5.5 0 1 1 0-1 .5.5 0 0 1 0 1m0 1a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3M1 7.086a1 1 0 0 0 .293.707L8.75 15.25l-.043.043a1 1 0 0 1-1.414 0l-7-7A1 1 0 0 1 0 7.586V3a1 1 0 0 1 1-1z"/>
            </svg>
            <span style="margin-left: 6px;">Category</span>
            
            </a>

            <!-- Inventory (modern stacked boxes icon) -->
            <a href="index.php?page=inventory"
            class="<?php if($currentPage=='inventory') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-box-seam" viewBox="0 0 16 16">
            <path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5l2.404.961L10.404 2zm3.564 1.426L5.596 5 8 5.961 14.154 3.5zm3.25 1.7-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923zM7.443.184a1.5 1.5 0 0 1 1.114 0l7.129 2.852A.5.5 0 0 1 16 3.5v8.662a1 1 0 0 1-.629.928l-7.185 2.874a.5.5 0 0 1-.372 0L.63 13.09a1 1 0 0 1-.63-.928V3.5a.5.5 0 0 1 .314-.464z"/>
            </svg>
            <span style="margin-left: 6px;">Inventory</span>
            
            </a>

            <!-- Sales (modern chart icon) -->
            <a href="index.php?page=sales"
            class="<?php if($currentPage=='sales') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-bar-chart-line" viewBox="0 0 16 16">
            <path d="M11 2a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12h.5a.5.5 0 0 1 0 1H.5a.5.5 0 0 1 0-1H1v-3a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3h1V7a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7h1zm1 12h2V2h-2zm-3 0V7H7v7zm-5 0v-3H2v3z"/>
            </svg>
            <span style="margin-left: 6px;">Sales</span>
            
            </a>

            <!-- Reports (modern document icon) -->
            <a href="index.php?page=reports"
            class="<?php if($currentPage=='reports') echo 'active'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-clipboard-pulse" viewBox="0 0 16 16">
            <path fill-rule="evenodd" d="M10 1.5a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h3a.5.5 0 0 0 .5-.5zm-5 0A1.5 1.5 0 0 1 6.5 0h3A1.5 1.5 0 0 1 11 1.5v1A1.5 1.5 0 0 1 9.5 4h-3A1.5 1.5 0 0 1 5 2.5zm-2 0h1v1H3a1 1 0 0 0-1 1V14a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V3.5a1 1 0 0 0-1-1h-1v-1h1a2 2 0 0 1 2 2V14a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V3.5a2 2 0 0 1 2-2m6.979 3.856a.5.5 0 0 0-.968.04L7.92 10.49l-.94-3.135a.5.5 0 0 0-.895-.133L4.232 10H3.5a.5.5 0 0 0 0 1h1a.5.5 0 0 0 .416-.223l1.41-2.115 1.195 3.982a.5.5 0 0 0 .968-.04L9.58 7.51l.94 3.135A.5.5 0 0 0 11 11h1.5a.5.5 0 0 0 0-1h-1.128z"/>
            </svg>
            <span style="margin-left: 6px;">Reports</span>
            
            </a>

            <!-- Logout (keep old) 
            <a href="../logout.php">
            <svg xmlns="http://www.w3.org/2000/svg" data-title="Logout" width="18" height="18" fill="currentColor" class="bi bi-box-arrow-left" viewBox="0 0 16 16">
            <path fill-rule="evenodd" d="M6 12.5a.5.5 0 0 0 .5.5h8a.5.5 0 0 0 .5-.5v-9a.5.5 0 0 0-.5-.5h-8a.5.5 0 0 0-.5.5v2a.5.5 0 0 1-1 0v-2A1.5 1.5 0 0 1 6.5 2h8A1.5 1.5 0 0 1 16 3.5v9a1.5 1.5 0 0 1-1.5 1.5h-8A1.5 1.5 0 0 1 5 12.5v-2a.5.5 0 0 1 1 0z"/>
            <path fill-rule="evenodd" d="M.146 8.354a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L1.707 7.5H10.5a.5.5 0 0 1 0 1H1.707l2.147 2.146a.5.5 0 0 1-.708.708z"/>
            </svg>
            <span style="margin-left: 6px;">Logout</span>
            
            </a> -->
        </div>

        
    </div>

    <!-- CONTENT -->
    <div class="content">

        <div class="page-header">
            <h1><?= $icon ?> <?= ucfirst($currentPage) ?></h1>
            <p><?= $description ?></p>
        </div>

        <?php echo $content ?? ''; ?>

    </div>


<!-- ================= JS FIXES ================= -->

<script>
const sidebar = document.querySelector('.sidebar');
const toggleBtn = document.getElementById('toggleSidebar');

/* SIDEBAR TOGGLE */
toggleBtn?.addEventListener('click', () => {

    if(window.innerWidth <= 768){
        sidebar.classList.toggle("mobile-open");
        return;
    }

    sidebar.classList.toggle("collapsed");
    document.body.classList.toggle("sidebar-collapsed");

    localStorage.setItem("sidebar",
        sidebar.classList.contains("collapsed") ? "collapsed" : "expanded"
    );
});

/* LOAD SIDEBAR STATE */
window.addEventListener("DOMContentLoaded", () => {
    if(localStorage.getItem("sidebar") === "collapsed"){
        sidebar.classList.add("collapsed");
        document.body.classList.add("sidebar-collapsed");
    }
});
</script>

<!-- DARK MODE FIX -->
<script>
const toggle = document.getElementById('darkModeToggle');

if(toggle){

    if(localStorage.getItem("mode") === "dark"){
        document.body.classList.add("dark");
        toggle.checked = true;
    }

    toggle.addEventListener('change', function(){
        if(this.checked){
            document.body.classList.add("dark");
            localStorage.setItem("mode","dark");
        } else {
            document.body.classList.remove("dark");
            localStorage.setItem("mode","light");
        }
    });
}
</script>

<!-- NOTIFICATIONS FIX -->
<script>
const bell = document.getElementById("notifBell");
const panel = document.getElementById("notifPanel");

bell?.addEventListener("click", (e) => {
    e.stopPropagation();
    panel.classList.toggle("show");
});

document.addEventListener("click", () => {
    panel?.classList.remove("show");
});

function loadNotifications(){

    fetch("ajax/low_stock.php")
    .then(res => res.json())
    .then(data => {

        const badges = document.querySelector(".badges");
        const list = document.getElementById("notifList");

        if(list && data.html){
            list.innerHTML = data.html;
        }

        if(data.count > 0){
            if(!badges){
                document.querySelector(".notif").insertAdjacentHTML(
                    "beforeend",
                    `<span class="badges">${data.count}</span>`
                );
            } else {
                badges.innerText = data.count;
            }
        }

        if(data.new_alert){
            showToast("⚠️ New Low Stock Alert!");
            shakeBell();
        }
    });
}

/* ONLY ONE INTERVAL (FIXED DUPLICATE BUG) */
setInterval(loadNotifications, 10000);
</script>

<script>
document.getElementById("markAllReadBtn")?.addEventListener("click", () => {

    fetch("ajax/mark_all_read.php")
    .then(res => res.json())
    .then(data => {

        if(data.success){

            // remove badge
            const badge = document.querySelector(".badges");
            if(badge) badge.remove();

            // update list UI
            document.getElementById("notifList").innerHTML = `
                <li class="empty">No notifications 🎉</li>
            `;

        }

    });

});
</script>

<script>
function showToast(msg){
    const toast = document.getElementById("toast");
    if(!toast) return;

    toast.innerText = msg;
    toast.style.display = "block";

    setTimeout(() => toast.style.display = "none", 3000);
}

function shakeBell(){
    const bell = document.getElementById("notifBell");
    if(!bell) return;

    bell.classList.add("alert");
    setTimeout(() => bell.classList.remove("alert"), 3000);
}
</script>


<script>
function toggleProfileMenu() {
    document.getElementById("profileDropdown").classList.toggle("show");
}

document.addEventListener("click", function(e){
    const profile = document.querySelector(".profile");
    const dropdown = document.getElementById("profileDropdown");

    if (!profile.contains(e.target)) {
        dropdown.classList.remove("show");
    }
});
</script>

<!-- SEARCH FIX -->
<script>
const searchInput = document.getElementById("globalSearch");
const resultsBox = document.getElementById("searchResults");

searchInput.addEventListener("keyup", function () {
    let query = this.value.trim();

    if (query.length < 2) {
        resultsBox.style.display = "none";
        return;
    }

    searchInput.addEventListener("keypress", function(e){
        if(e.key === "Enter"){
            let query = this.value.trim();

            if(query !== ""){
                window.location.href = "index.php?page=products&search=" + encodeURIComponent(query);
            }
        }
    });

    fetch("search.php?q=" + encodeURIComponent(query))
        .then(res => res.json())
        .then(data => {

            let html = "";

            const products = data.products || [];
            const inventory = data.inventory || [];
            const sales = data.sales || [];

            /* PRODUCTS */
            if (products.length > 0) {
                html += `<div class="search-group">📦 Products</div>`;
                products.forEach(p => {
                    html += `
                        <div class="search-item" onclick="goToProduct('${p.product_name}')">
                            ${p.product_name} 
                            <small>(${p.barcode})</small>
                        </div>`;
                });
            }

            if (products.length > 0) {
                html += `<div class="search-group">📦 Category</div>`;
                products.forEach(p => {
                    html += `
                        <div class="search-item" onclick="goToCategories('${p.product_name}')">
                            ${p.product_name} 
                            <small>(${p.barcode})</small>
                        </div>`;
                });
            }

            /* INVENTORY */
            if (inventory.length > 0) {
                html += `<div class="search-group">🏬 Inventory</div>`;
                inventory.forEach(i => {
                    html += `
                        <div class="search-item" onclick="goToInventory('${i.product_name}')">
                            ${i.product_name} → ${i.quantity} left
                        </div>`;
                });
            }

            /* SALES */
            if (sales.length > 0) {
                html += `<div class="search-group">💰 Sales</div>`;
                sales.forEach(s => {
                    html += `
                        <div class="search-item">
                            ${s.product_name} sold: ${s.qty}
                        </div>`;
                });
            }

            if(html === ""){
                html = `<div class="empty">No results found</div>`;
            }

            resultsBox.innerHTML = html;
            resultsBox.style.display = "block";
        })
        .catch(err => {
            console.error("Search error:", err);
        });
});
</script>
</body>
</html>
