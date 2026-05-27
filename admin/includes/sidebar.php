<?php
require_once(__DIR__ . "/../../includes/config.php");
$current = basename($_SERVER['PHP_SELF']);
?>

<div class="overlay" id="overlay" onclick="toggleMenu()"></div>

<div class="menu-btn" id="menuBtn" onclick="toggleMenu()">
    <span></span>
    <span></span>
    <span></span>
</div>

<div class="sidebar" id="sidebar">

    <div class="sidebar-header">
        <div class="logo-circle">W</div>
        <div class="brand">
            <h6>Warehouse</h6>
            <small>Admin Panel</small>
        </div>
    </div>

   <nav>

    <a href="<?= BASE_URL ?>public/index.php"
   class="<?= ($current == 'index.php') ? 'active' : '' ?>">
    🌐 เว็บไซต์
</a>

<a href="<?= BASE_URL ?>admin/dashboard.php"
   class="<?= ($current == 'dashboard.php') ? 'active' : '' ?>">
    🏠 Dashboard
</a>

<a href="<?= BASE_URL ?>admin/show_warehouse.php"
   class="<?= ($current == 'show_warehouse.php') ? 'active' : '' ?>">
    📦 รายการโกดัง
</a>

<a href="<?= BASE_URL ?>admin/add_warehouse.php"
   class="<?= ($current == 'add_warehouse.php') ? 'active' : '' ?>">
    ➕ เพิ่มโกดัง
</a>

<a href="<?= BASE_URL ?>admin/bookings.php"
   class="<?= ($current == 'bookings.php') ? 'active' : '' ?>">
    📅 การจอง
</a>

<a href="<?= BASE_URL ?>admin/contracts.php"
   class="<?= ($current == 'contracts.php') ? 'active' : '' ?>">
    📅 การทำสัญญา
</a>

</nav>

<a href="<?= BASE_URL ?>admin/logout.php" class="logout">
    🚪 ออกจากระบบ
</a>

</div>

<script>
function toggleMenu(){
    document.getElementById("sidebar").classList.toggle("active");
    document.getElementById("menuBtn").classList.toggle("active");
    document.getElementById("menuBtn").classList.toggle("shift");
    document.getElementById("overlay").classList.toggle("active");
}
</script>