<?php
// header.php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit;
}
?>
<header style="
    position: fixed;
    top: 0; left: 0; right: 0;
    height: 60px;
    background: #264653;
    color: white;
    display: flex;
    align-items: center;
    padding: 0 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    z-index: 1000;
    font-family: Arial, sans-serif;
">
    <div style="font-weight: 700; font-size: 1.3em; letter-spacing: 1px;">
       Gentlemen BarberShop Staff Panel
    </div>

    <nav style="margin-left:auto; display:flex; align-items:center; gap:20px;">
        <span>Welcome, <?= htmlspecialchars($_SESSION['employee_name']) ?></span>
        <a href="logout.php" style="
            color: #e76f51;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        " onmouseover="this.style.color='#d45a3e'" onmouseout="this.style.color='#e76f51'">Logout</a>
    </nav>
</header>
