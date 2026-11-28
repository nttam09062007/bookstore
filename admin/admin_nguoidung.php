<?php
include 'admin_init.php';
mysqli_report(MYSQLI_REPORT_OFF);   // lỗi khóa ngoại trả về false thay vì ném exception

$q  = trim($_GET['q'] ?? '');
$tb = isset($_GET['ok']) ? "Đã lưu thành công." : "";
$tb_loi = false;

// Xóa người dùng
if (isset($_POST['xoa'])) {
    $id = (int)$_POST['id'];
    if ($id == $_SESSION['id']) {
        $tb = "Không thể xóa tài khoản đang đăng nhập.";
        $tb_loi = true;
    } else {
        $st = $conn->prepare("DELETE FROM users WHERE id=?");
        $st->bind_param("i", $id);
        if ($st->execute()) {
            $tb = "Đã xóa người dùng.";
        } else {
            $tb = "Không xóa được (người dùng đã có đơn hàng).";
            $tb_loi = true;
        }
    }
}

// Danh sách + tìm kiếm
$like = "%$q%";
$st = $conn->prepare("SELECT * FROM users WHERE hoten LIKE ? OR username LIKE ? OR email LIKE ? ORDER BY id DESC");
$st->bind_param("sss", $like, $like, $like);
$st->execute();
$ds = $st->get_result();

$page_title = "Quản Lý Người Dùng";
$current_page = "nguoidung";
include 'admin_header.php';
?>

        <div class="content-block">
            <?php if ($tb): ?>
                <p class="<?php echo $tb_loi ? 'msg-error' : 'msg-success'; ?>"><?php echo htmlspecialchars($tb); ?></p>
            <?php endif; ?>

            <form method="get" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <input name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Tìm theo tên, username, email" size="30">
                <button class="btn btn-primary"><i class="fas fa-search"></i> Tìm</button>
                <a class="btn btn-soft" href="admin_nguoidung.php">Làm mới</a>
                <a class="btn btn-primary" href="admin_nguoidung_form.php" style="margin-left:auto;"><i class="fas fa-plus"></i> Thêm người dùng</a>
            </form>

            <table>
                <thead>
                    <tr><th>ID</th><th>Họ tên</th><th>Email</th><th>Username</th><th>Quyền</th><th>Thao tác</th></tr>
                </thead>
                <tbody>
                    <?php while ($u = $ds->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $u['id']; ?></td>
                        <td><?php echo htmlspecialchars($u['hoten']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td><?php echo htmlspecialchars($u['role']); ?></td>
                        <td>
                            <a class="btn btn-soft" href="admin_nguoidung_form.php?id=<?php echo $u['id']; ?>"><i class="fas fa-pen"></i> Sửa</a>
                            <?php if ($u['id'] != $_SESSION['id']): ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Xóa người dùng này?')">
                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                <button class="btn btn-danger" name="xoa"><i class="fas fa-trash"></i> Xóa</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <p>Tổng: <b><?php echo $ds->num_rows; ?></b> người dùng</p>
        </div>

<?php include 'admin_footer.php'; ?>
