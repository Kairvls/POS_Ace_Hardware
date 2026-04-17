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