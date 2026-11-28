
<?php
session_start();

include("dbcon.php");

$tt = new dbcon();

if (isset($_POST['login'])) {

    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    $kq = $tt->XuLyDangNhap($user, $pass);

    if ($kq != false) {

        $_SESSION['id'] = $kq['id'];
        $_SESSION['hoten'] = $kq['hoten'];
        $_SESSION['email'] = $kq['email'];
        $_SESSION['username'] = $kq['username'];
        $_SESSION['role'] = $kq['role'];

        // Admin vào trang quản trị, user thường vào trang chủ
        if ($kq["role"] == "admin") header("Location: ../admin/admin_nguoidung.php");
        else header("Location: ../index.php");
        exit();

    } else {
        header("Location: ../login.php?error=1");
        exit();
    }

} else {
    header("Location: ../login.php");
    exit();
}
?>
