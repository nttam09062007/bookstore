<?php
session_start();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Thư viện</title>
    <link rel="stylesheet" href="css/theme.css">
    <style>
        body { background: var(--navy-soft); min-height: 100vh; display: flex; justify-content: center; align-items: center; }
        .login-box { width: 380px; background: #fff; padding: 34px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 8px 24px rgba(31,58,95,.10); }
        h2 { text-align: center; margin: 0 0 24px; letter-spacing: 1px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; }
        input { width: 100%; margin-bottom: 16px; }
        button { width: 100%; padding: 12px; font-size: 15px; }
        .message { text-align: center; margin-bottom: 14px; font-size: 14px; }
        .register { text-align: center; margin-top: 18px; font-size: 14px; color: var(--muted); }
        .register a { font-weight: 600; }
    </style>
</head>
<body>

<div class="login-box">
    <h2>ĐĂNG NHẬP</h2>

    <?php
    if (isset($_GET['error'])) {
        echo '<p class="message msg-error">Sai tài khoản hoặc mật khẩu!</p>';
    }
    if (isset($_GET['registered'])) {
        echo '<p class="message msg-success">Đăng ký thành công! Hãy đăng nhập.</p>';
    }
    ?>

    <form action="xuly/process.php" method="POST">
        <label>Tên đăng nhập hoặc Email</label>
        <input type="text" name="username" placeholder="Nhập username hoặc email" required>

        <label>Mật khẩu</label>
        <input type="password" name="password" placeholder="Nhập mật khẩu" required>

        <button type="submit" name="login">ĐĂNG NHẬP</button>
    </form>

    <div class="register">
        Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
    </div>
</div>

</body>
</html>