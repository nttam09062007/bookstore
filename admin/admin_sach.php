<?php
// admin_sach.php
session_start();

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli("localhost", "root", "", "thuvien");
$conn->set_charset("utf8mb4");

// ---------- Cấu hình ----------
const IMG_DIR      = "../image/";
const PER_PAGE     = 10;
const LOW_STOCK    = 5;
const MAX_IMG_SIZE = 2 * 1024 * 1024; // 2MB

// ---------- CSRF ----------
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function csrf_ok(): bool {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---------- Flash message ----------
function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function redirect(string $url = 'admin_sach.php'): void {
    header("Location: $url");
    exit();
}

// ---------- Upload ảnh an toàn ----------
// Trả về tên file mới, '' nếu không có file, hoặc false nếu lỗi (kèm $err)
function upload_image(array $file, ?string &$err) {
    $err = null;
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = "Upload ảnh thất bại (mã lỗi {$file['error']}).";
        return false;
    }
    if ($file['size'] > MAX_IMG_SIZE) {
        $err = "Ảnh quá lớn (tối đa 2MB).";
        return false;
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info || !isset($allowed[$info[2]])) {
        $err = "File không phải ảnh hợp lệ (chỉ nhận JPG, PNG, GIF, WEBP).";
        return false;
    }
    if (!is_dir(IMG_DIR)) {
        mkdir(IMG_DIR, 0755, true);
    }
    // Đuôi file lấy theo nội dung thật, không tin tên file người dùng gửi
    $name = time() . '_' . random_int(1000, 9999) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], IMG_DIR . $name)) {
        $err = "Không thể lưu file ảnh lên server.";
        return false;
    }
    return $name;
}

function delete_image_file(?string $name): void {
    if (!empty($name)) {
        $path = IMG_DIR . basename($name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

// ---------- 1. XÓA SÁCH (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_delete'])) {
    if (!csrf_ok()) {
        flash('error', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
        redirect();
    }
    $id = intval($_POST['id']);

    $stmt = $conn->prepare("SELECT image FROM books WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    try {
        $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        if ($deleted) {
            delete_image_file($old['image'] ?? '');
            flash('success', 'Đã xóa sách thành công.');
        } else {
            flash('error', 'Không tìm thấy sách cần xóa.');
        }
    } catch (mysqli_sql_exception $e) {
        // Thường do ràng buộc khóa ngoại (sách đã có trong đơn hàng)
        flash('error', 'Không thể xóa: sách này đã có trong đơn hàng. Hãy đặt tồn kho về 0 thay vì xóa.');
    }
    redirect();
}

// ---------- 2. THÊM / SỬA SÁCH ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['btn_add']) || isset($_POST['btn_update']))) {
    $is_update = isset($_POST['btn_update']);
    $id = $is_update ? intval($_POST['id']) : 0;
    $back = $is_update ? "admin_sach.php?edit=$id" : "admin_sach.php";

    if (!csrf_ok()) {
        flash('error', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
        redirect();
    }

    $name        = trim($_POST['name'] ?? '');
    $author      = trim($_POST['author'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = floatval($_POST['price'] ?? 0);
    $stock       = intval($_POST['stock'] ?? 0);

    // Kiểm tra dữ liệu phía server
    if ($name === '' || $author === '') {
        flash('error', 'Tên sách và tác giả không được để trống.');
        redirect($back);
    }
    if ($price < 0 || $stock < 0) {
        flash('error', 'Giá và số lượng tồn kho không được âm.');
        redirect($back);
    }

    $err = null;
    $new_image = upload_image($_FILES['image'] ?? [], $err);
    if ($new_image === false) {
        flash('error', $err ?? 'Upload ảnh thất bại.');
        redirect($back);
    }

    if ($is_update) {
        $stmt = $conn->prepare("SELECT image FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $old = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$old) {
            if ($new_image) delete_image_file($new_image);
            flash('error', 'Không tìm thấy sách cần sửa.');
            redirect();
        }

        if ($new_image !== '') {
            $sql = "UPDATE books SET name=?, author=?, price=?, category=?, description=?, stock=?, image=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdssisi", $name, $author, $price, $category, $description, $stock, $new_image, $id);
        } else {
            $sql = "UPDATE books SET name=?, author=?, price=?, category=?, description=?, stock=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdssii", $name, $author, $price, $category, $description, $stock, $id);
        }
        $stmt->execute();
        $stmt->close();

        if ($new_image !== '') {
            delete_image_file($old['image'] ?? ''); // xóa ảnh cũ khi đã thay ảnh mới
        }
        flash('success', 'Đã cập nhật sách thành công.');
        redirect();
    } else {
        $sql = "INSERT INTO books (name, author, price, category, description, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssis", $name, $author, $price, $category, $description, $stock, $new_image);
        $stmt->execute();
        $stmt->close();
        flash('success', 'Đã thêm sách mới thành công.');
        redirect();
    }
}

// ---------- 3. Chế độ sửa: lấy dữ liệu sách ----------
$edit_book = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->bind_param("i", $eid);
    $stmt->execute();
    $edit_book = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------- 4. Tìm kiếm + phân trang ----------
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page   = max(1, intval($_GET['page'] ?? 1));

$where = '';
$params = [];
$types = '';
if ($search !== '') {
    $where = "WHERE name LIKE ? OR author LIKE ? OR category LIKE ?";
    $like = "%{$search}%";
    $params = [$like, $like, $like];
    $types = "sss";
}

// Đếm tổng
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM books $where");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$total_pages = max(1, (int)ceil($total / PER_PAGE));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * PER_PAGE;

// Lấy dữ liệu trang hiện tại
$stmt = $conn->prepare("SELECT * FROM books $where ORDER BY id DESC LIMIT ? OFFSET ?");
$types_page = $types . "ii";
$params_page = array_merge($params, [PER_PAGE, $offset]);
$stmt->bind_param($types_page, ...$params_page);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Danh sách thể loại có sẵn (gợi ý khi nhập)
$cats = [];
$rc = $conn->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category <> '' ORDER BY category");
while ($c = $rc->fetch_assoc()) $cats[] = $c['category'];

// Lấy flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function page_url(int $p, string $search): string {
    $q = ['page' => $p];
    if ($search !== '') $q['search'] = $search;
    return 'admin_sach.php?' . http_build_query($q);
}
/** @param mixed $v */
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Sản Phẩm Sách</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/theme.css">
    <style>
        :root { --accent: var(--navy); }
        body { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: var(--navy); color: #fff; padding: 22px 0; position: fixed; height: 100%; overflow-y: auto; }
        .sidebar h2 { text-align: center; margin: 0 0 28px; font-size: 18px; color: #fff; letter-spacing: 2px; font-weight: 600; }
        .sidebar ul { list-style: none; margin: 0; padding: 0; }
        .sidebar ul li a { display: block; padding: 14px 25px; color: #dbe5f1; transition: .2s; font-size: 15px; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background: var(--navy-dark); color: #fff; }
        .sidebar ul li a i { margin-right: 10px; }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 26px; background: #fff; border: 1px solid var(--border); padding: 14px 24px; border-radius: 10px; }
        .header h2 { margin: 0; font-size: 20px; }
        .content-block { background: #fff; border: 1px solid var(--border); padding: 24px; border-radius: 10px; margin-bottom: 26px; }
        .content-block h3 { margin: 0 0 18px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 18px; }
        .form-group { margin-bottom: 14px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
        .form-control { width: 100%; padding: 8px 12px; border: 1px solid var(--border); border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 8px 15px; border: none; cursor: pointer; border-radius: 4px; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-primary { background: var(--navy); color: #fff; }
        .btn-warning { background: #f0ad4e; color: #fff; }
        .btn-secondary { background: #6c757d; color: #fff; }
        .btn-danger { background: #dc3545; color: #fff; }
        .actions { display: flex; gap: 6px; }
        .actions form { margin: 0; }
        .search-box { display: flex; gap: 10px; margin-bottom: 15px; }
        .search-box input { flex: 1; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table th, table td { padding: 12px 14px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: middle; font-size: 14px; }
        table th { background: var(--navy-soft); color: var(--navy); font-weight: 600; }
        .img-thumb { width: 50px; height: 70px; object-fit: cover; border-radius: 4px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: 600; margin-left: 6px; }
        .badge-low { background: #fff3cd; color: #856404; }
        .badge-out { background: #f8d7da; color: #721c24; }
        .list-head { display: flex; justify-content: space-between; align-items: center; }
        .list-head .count { color: #666; font-size: 14px; }
        .pagination { display: flex; gap: 6px; justify-content: center; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 6px 12px; border: 1px solid var(--border); border-radius: 4px; font-size: 14px; color: var(--navy); text-decoration: none; }
        .pagination a:hover { background: var(--navy-soft); }
        .pagination .current { background: var(--navy); color: #fff; border-color: var(--navy); }
        .pagination .disabled { color: #aaa; }
        .preview { margin-top: 8px; max-height: 120px; border-radius: 4px; display: none; }
        .current-img { margin-top: 8px; display: flex; align-items: center; gap: 10px; font-size: 13px; color: #666; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>ADMIN PANEL</h2>
        <ul>
            <li><a href="admin_thongke.php"><i class="fas fa-chart-line"></i> Thống kê</a></li>
            <li><a href="admin_sach.php" class="active"><i class="fas fa-book"></i> Quản lý Sách</a></li>
            <li><a href="admin_donhang.php"><i class="fas fa-shopping-cart"></i> Quản lý Đơn hàng</a></li>
            <li><a href="admin_nguoidung.php"><i class="fas fa-users"></i> Quản lý Người dùng</a></li>
            <li><a href="../index.php"><i class="fas fa-globe"></i> Xem trang chủ</a></li>
            <li><a href="../xuly/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h2>Quản Lý Sản Phẩm Sách</h2>
            <span>Xin chào, <strong><?php echo e($_SESSION['hoten'] ?? 'Admin'); ?></strong></span>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo e($flash['msg']); ?>
            </div>
        <?php endif; ?>

        <!-- Form Thêm / Sửa -->
        <div class="content-block" id="form-block">
            <h3><?php echo $edit_book ? 'Sửa Sách #' . (int)$edit_book['id'] : 'Thêm Sách Mới'; ?></h3>
            <?php if (isset($_GET['edit']) && !$edit_book): ?>
                <div class="alert alert-error">Không tìm thấy sách cần sửa.</div>
            <?php endif; ?>
            <form action="admin_sach.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?php echo e($_SESSION['csrf']); ?>">
                <?php if ($edit_book): ?>
                    <input type="hidden" name="id" value="<?php echo (int)$edit_book['id']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên Sách</label>
                        <input type="text" name="name" class="form-control" required value="<?php echo e($edit_book['name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Tác giả</label>
                        <input type="text" name="author" class="form-control" required value="<?php echo e($edit_book['author'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Thể loại</label>
                        <input type="text" name="category" class="form-control" list="cat-list" autocomplete="off" value="<?php echo e($edit_book['category'] ?? ''); ?>">
                        <datalist id="cat-list">
                            <?php foreach ($cats as $c): ?>
                                <option value="<?php echo e($c); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label>Giá (VNĐ)</label>
                        <input type="number" name="price" class="form-control" step="1000" min="0" required value="<?php echo e($edit_book ? (int)$edit_book['price'] : ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Số lượng tồn kho</label>
                        <input type="number" name="stock" class="form-control" min="0" required value="<?php echo e($edit_book['stock'] ?? 10); ?>">
                    </div>
                    <div class="form-group">
                        <label>Hình Ảnh <?php echo $edit_book ? '(bỏ trống nếu giữ ảnh cũ)' : ''; ?></label>
                        <input type="file" name="image" id="image-input" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                        <img id="preview" class="preview" alt="Xem trước">
                        <?php if ($edit_book && !empty($edit_book['image'])): ?>
                            <div class="current-img">
                                <img src="../image/<?php echo e($edit_book['image']); ?>" class="img-thumb" alt="Ảnh hiện tại">
                                <span>Ảnh hiện tại</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group full">
                        <label>Mô tả</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo e($edit_book['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <?php if ($edit_book): ?>
                    <button type="submit" name="btn_update" class="btn btn-primary"><i class="fas fa-save"></i> Lưu thay đổi</button>
                    <a href="admin_sach.php" class="btn btn-secondary"><i class="fas fa-times"></i> Hủy</a>
                <?php else: ?>
                    <button type="submit" name="btn_add" class="btn btn-primary"><i class="fas fa-plus"></i> Thêm Sách</button>
                <?php endif; ?>
            </form>
        </div>

        <!-- Danh sách Sách & Tìm kiếm -->
        <div class="content-block">
            <div class="list-head">
                <h3>Danh Sách Sách Trong Thư Viện</h3>
                <span class="count">
                    <?php echo $search !== '' ? "Tìm thấy <strong>$total</strong> sách" : "Tổng cộng <strong>$total</strong> sách"; ?>
                </span>
            </div>
            <form action="admin_sach.php" method="GET" class="search-box">
                <input type="text" name="search" class="form-control" placeholder="Tìm kiếm tên sách, tác giả, thể loại..." value="<?php echo e($search); ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tìm kiếm</button>
                <?php if ($search !== ''): ?>
                    <a href="admin_sach.php" class="btn btn-secondary">Xóa lọc</a>
                <?php endif; ?>
            </form>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Hình ảnh</th>
                        <th>Tên Sách</th>
                        <th>Tác giả</th>
                        <th>Thể loại</th>
                        <th>Giá</th>
                        <th>Tồn kho</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                                $img = (!empty($row['image']) && file_exists(IMG_DIR . $row['image']))
                                    ? IMG_DIR . $row['image']
                                    : IMG_DIR . 'sach1.jpg';
                                $stock_val = (int)($row['stock'] ?? 0);
                            ?>
                            <tr>
                                <td><?php echo (int)$row['id']; ?></td>
                                <td><img src="<?php echo e($img); ?>" class="img-thumb" alt="Book Image"></td>
                                <td><strong><?php echo e($row['name']); ?></strong></td>
                                <td><?php echo e($row['author']); ?></td>
                                <td><?php echo e($row['category']); ?></td>
                                <td><?php echo number_format($row['price'] ?? 0, 0, ',', '.'); ?> đ</td>
                                <td>
                                    <?php echo $stock_val; ?>
                                    <?php if ($stock_val <= 0): ?>
                                        <span class="badge badge-out">Hết hàng</span>
                                    <?php elseif ($stock_val < LOW_STOCK): ?>
                                        <span class="badge badge-low">Sắp hết</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="admin_sach.php?edit=<?php echo (int)$row['id']; ?>#form-block" class="btn btn-warning"><i class="fas fa-edit"></i> Sửa</a>
                                        <form action="admin_sach.php" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa sách này?')">
                                            <input type="hidden" name="csrf" value="<?php echo e($_SESSION['csrf']); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" name="btn_delete" class="btn btn-danger"><i class="fas fa-trash"></i> Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center;">Không tìm thấy dữ liệu sách.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo e(page_url($page - 1, $search)); ?>">&laquo; Trước</a>
                    <?php else: ?>
                        <span class="disabled">&laquo; Trước</span>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <?php if ($p == 1 || $p == $total_pages || abs($p - $page) <= 2): ?>
                            <?php if ($p == $page): ?>
                                <span class="current"><?php echo $p; ?></span>
                            <?php else: ?>
                                <a href="<?php echo e(page_url($p, $search)); ?>"><?php echo $p; ?></a>
                            <?php endif; ?>
                        <?php elseif (abs($p - $page) == 3): ?>
                            <span class="disabled">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="<?php echo e(page_url($page + 1, $search)); ?>">Sau &raquo;</a>
                    <?php else: ?>
                        <span class="disabled">Sau &raquo;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Xem trước ảnh khi chọn file
        document.getElementById('image-input').addEventListener('change', function () {
            var preview = document.getElementById('preview');
            if (this.files && this.files[0]) {
                preview.src = URL.createObjectURL(this.files[0]);
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        });
    </script>
</body>
</html>
