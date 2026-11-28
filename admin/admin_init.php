<?php
// File dùng chung cho các trang admin: kiểm tra quyền + kết nối database
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "thuvien");
$conn->set_charset("utf8mb4");
?>
