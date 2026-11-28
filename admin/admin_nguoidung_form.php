<?php
include 'admin_init.php';
mysqli_report(MYSQLI_REPORT_OFF);

// Một form dùng chung: có ?id= là sửa, không có là thêm
$id = (int)($_GET['id'] ?? 0);
$u  = ['hoten' => '', 'email' => '', 'username' => '', 'role' => 'user'];
if ($id) {
    $st = $conn->prepare("SELECT * FROM users WHERE id=?");
    $st->bind_param("i", $id);
    $st->execute();
    $u = $st->get_result()->fetch_assoc();
    if (!$u) { header("Location: admin_nguoidung.php"); exit(); }
}

$loi = "";
if (isset($_POST['luu'])) {
    $u = ['hoten' => trim($_POST['hoten']), 'email' => trim($_POST['email']),
          'username' => trim($_POST['username']), 'role' => $_POST['role']];
    $pass = $_POST['password'];

    // username / email đã bị người khác dùng chưa
    $st = $conn->prepare("SELECT id FROM users WHERE (username=? OR email=?) AND id<>?");
    $st->bind_param("ssi", $u['username'], $u['email'], $id);
    $st->execute();

    if ($u['hoten'] == "" || $u['email'] == "" || $u['username'] == "" || (!$id && $pass == "")) $loi = "Vui lòng nhập đầy đủ thông tin.";
    elseif (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $loi = "Email không hợp lệ.";
    elseif ($pass != "" && strlen($pass) < 6) $loi = "Mật khẩu phải có ít nhất 6 ký tự.";
    elseif (!in_array($u['role'], ['user', 'admin'])) $loi = "Quyền không hợp lệ.";
    elseif ($id == $_SESSION['id'] && $u['role'] != 'admin') $loi = "Không thể tự hạ quyền của chính mình.";
    elseif ($st->get_result()->num_rows > 0) $loi = "Tên đăng nhập hoặc email đã được sử dụng.";
    else {
        $hash = $pass == "" ? "" : password_hash($pass, PASSWORD_DEFAULT);
        if ($id) {   // sửa: để trống mật khẩu thì giữ mật khẩu cũ
            $st = $conn->prepare("UPDATE users SET hoten=?, email=?, username=?, role=?, password=IF(?='', password, ?) WHERE id=?");
            $st->bind_param("ssssssi", $u['hoten'], $u['email'], $u['username'], $u['role'], $hash, $hash, $id);
            if ($id == $_SESSION['id']) $_SESSION['hoten'] = $u['hoten'];
        } else {     // thêm
            $st = $conn->prepare("INSERT INTO users (hoten, email, username, password, role) VALUES (?,?,?,?,?)");
            $st->bind_param("sssss", $u['hoten'], $u['email'], $u['username'], $hash, $u['role']);
        }
        if ($st->execute()) { header("Location: admin_nguoidung.php?ok=1"); exit(); }
        $loi = "Không lưu được.";
    }
}

$page_title = $id ? "Sửa Người Dùng #$id" : "Thêm Người Dùng";
$current_page = "nguoidung";
include 'admin_header.php';
?>

        <div class="content-block">
            <?php if ($loi): ?>
                <p class="msg-error"><?php echo htmlspecialchars($loi); ?></p>
            <?php endif; ?>

            <form method="post" style="max-width:450px">
                <div class="form-group">
                    <label>Họ và tên</label>
                    <input class="form-control" name="hoten" value="<?php echo htmlspecialchars($u['hoten']); ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control" name="email" value="<?php echo htmlspecialchars($u['email']); ?>">
                </div>
                <div class="form-group">
                    <label>Tên đăng nhập</label>
                    <input class="form-control" name="username" value="<?php echo htmlspecialchars($u['username']); ?>">
                </div>
                <div class="form-group">
                    <label>Mật khẩu <?php echo $id ? "(để trống nếu không đổi)" : ""; ?></label>
                    <input class="form-control" type="password" name="password">
                </div>
                <div class="form-group">
                    <label>Quyền</label>
                    <select class="form-control" name="role">
                        <?php foreach (['user', 'admin'] as $r): ?>
                            <option value="<?php echo $r; ?>"<?php echo ($u['role'] == $r) ? ' selected' : ''; ?>><?php echo $r; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" name="luu"><i class="fas fa-save"></i> Lưu</button>
                <a class="btn btn-soft" href="admin_nguoidung.php">Quay lại</a>
            </form>
        </div>

<?php include 'admin_footer.php'; ?>
