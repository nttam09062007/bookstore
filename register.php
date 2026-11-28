<?php
include("xuly/dbcon.php");
$tt = new dbcon;
$loi = ""; $hoten = $email = $username = "";

if (isset($_POST['dangky'])) {
    $hoten    = trim($_POST['hoten']);
    $email    = trim($_POST['email']);
    $username = trim($_POST['username']);
    $pass     = $_POST['password'];

    if ($hoten == "" || $email == "" || $username == "" || $pass == "") $loi = "Vui lòng nhập đầy đủ thông tin.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $loi = "Email không hợp lệ.";
    elseif (strlen($pass) < 6) $loi = "Mật khẩu phải có ít nhất 6 ký tự.";
    elseif ($pass != $_POST['confirm']) $loi = "Mật khẩu nhập lại không khớp.";
    elseif ($tt->TonTaiUser($username, $email)) $loi = "Tên đăng nhập hoặc email đã được sử dụng.";
    elseif ($tt->XuLyDangKy($hoten, $email, $username, $pass)) { header("location:login.php?registered=1"); exit; }
    else $loi = "Không tạo được tài khoản.";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký</title>
    <link rel="stylesheet" href="css/theme.css">
    <style>
        body { background: var(--navy-soft); min-height: 100vh; display: flex; justify-content: center; align-items: center; }
        .auth-page { width: 100%; max-width: 420px; margin: 30px auto; padding: 0 16px; }
        .auth-form { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 30px 26px; box-shadow: 0 8px 24px rgba(31,58,95,.10); }
        .auth-form h1 { margin: 0 0 20px; font-size: 1.5rem; text-align: center; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-weight: 600; font-size: 14px; }
        .form-group input { width: 100%; margin-top: 6px; font-weight: 400; }
        .btn-primary { width: 100%; padding: 12px; font-size: 15px; }
        .form-errors { margin: 0 0 16px; padding: 10px 14px; border: 1px solid #e6c4c4; border-radius: 6px; background: #fbf0f0; color: var(--danger); font-size: 14px; }
        .form-note { margin: 16px 0 0; text-align: center; font-size: 14px; color: var(--muted); }
        .form-note a { font-weight: 600; }
    </style>
</head>
<body>
<main class="auth-page">
<form class="auth-form" method="post">
    <h1>Tạo tài khoản</h1>
    <?php if ($loi) echo "<p class='form-errors'>" . htmlspecialchars($loi) . "</p>"; ?>
    <div class="form-group"><label>Họ và tên <input name="hoten" value="<?= htmlspecialchars($hoten) ?>"></label></div>
    <div class="form-group"><label>Email <input name="email" value="<?= htmlspecialchars($email) ?>"></label></div>
    <div class="form-group"><label>Tên đăng nhập <input name="username" value="<?= htmlspecialchars($username) ?>"></label></div>
    <div class="form-group"><label>Mật khẩu <input type="password" name="password"></label></div>
    <div class="form-group"><label>Nhập lại mật khẩu <input type="password" name="confirm"></label></div>
    <button class="btn-primary" name="dangky">Đăng ký</button>
    <p class="form-note">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</form>
</main>
</body>
</html>