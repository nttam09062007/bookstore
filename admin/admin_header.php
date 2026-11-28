<?php
// Cần khai báo trước khi include: $page_title, $current_page
// $current_page: thongke | sach | donhang | nguoidung
$menu = [
    'thongke'   => ['admin_thongke.php',   'fa-chart-line',    'Thống kê'],
    'sach'      => ['admin_sach.php',      'fa-book',          'Quản lý Sách'],
    'donhang'   => ['admin_donhang.php',   'fa-shopping-cart', 'Quản lý Đơn hàng'],
    'nguoidung' => ['admin_nguoidung.php', 'fa-users',         'Quản lý Người dùng'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Trang Quản Trị</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/theme.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>

    <div class="sidebar">
        <h2>ADMIN PANEL</h2>
        <ul>
            <?php foreach ($menu as $key => $item): ?>
                <li>
                    <a href="<?php echo $item[0]; ?>" class="<?php echo ($current_page === $key) ? 'active' : ''; ?>">
                        <i class="fas <?php echo $item[1]; ?>"></i> <?php echo $item[2]; ?>
                    </a>
                </li>
            <?php endforeach; ?>
            <li><a href="../index.php"><i class="fas fa-globe"></i> Xem trang chủ</a></li>
            <li><a href="../xuly/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h2><?php echo htmlspecialchars($page_title); ?></h2>
            <span>Xin chào, <strong><?php echo htmlspecialchars($_SESSION['hoten'] ?? 'Admin'); ?></strong></span>
        </div>
