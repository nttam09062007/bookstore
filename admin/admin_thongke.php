<?php
include 'admin_init.php';

// Xóa đơn hàng
if (isset($_GET['action']) && $_GET['action'] == 'delete_order' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    // Xóa chi tiết đơn hàng trước để tránh lỗi khóa ngoại
    $stmt1 = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
    $stmt1->bind_param("i", $order_id);
    $stmt1->execute();
    $stmt1->close();

    $stmt2 = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt2->bind_param("i", $order_id);
    $stmt2->execute();
    $stmt2->close();

    header("Location: admin_thongke.php");
    exit();
}

// Tổng số sách
$res_books = $conn->query("SELECT COUNT(*) AS c FROM books");
$total_books = $res_books ? (int)$res_books->fetch_assoc()['c'] : 0;

// Danh sách đơn hàng
$result_orders = $conn->query("SELECT * FROM orders ORDER BY id DESC");
$total_orders = $result_orders ? $result_orders->num_rows : 0;

// Tổng doanh thu
$res_rev = $conn->query("SELECT SUM(total) AS total_rev FROM orders");
$total_revenue = 0;
if ($res_rev && $row_rev = $res_rev->fetch_assoc()) {
    $total_revenue = $row_rev['total_rev'] ?? 0;
}

$page_title = "Thống kê";
$current_page = "thongke";
include 'admin_header.php';
?>

        <!-- Thống kê tổng quan -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-book"></i>
                <div>
                    <h4>Tổng số sách</h4>
                    <p><?php echo $total_books; ?></p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-shopping-bag"></i>
                <div>
                    <h4>Tổng đơn hàng</h4>
                    <p><?php echo $total_orders; ?></p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-dollar-sign"></i>
                <div>
                    <h4>Tổng doanh thu</h4>
                    <p><?php echo number_format($total_revenue, 0, ',', '.'); ?> đ</p>
                </div>
            </div>
        </div>

        <!-- Đơn hàng & doanh thu -->
        <div class="content-block">
            <h3>Đơn Hàng & Doanh Thu</h3>
            <table>
                <thead>
                    <tr>
                        <th>Mã ĐH</th>
                        <th>Khách hàng</th>
                        <th>Số điện thoại</th>
                        <th>Địa chỉ giao</th>
                        <th>Chi tiết sản phẩm mua</th>
                        <th>Tổng tiền</th>
                        <th>Ngày đặt</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_orders && $result_orders->num_rows > 0): ?>
                        <?php while ($ord = $result_orders->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $ord['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($ord['hoten'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($ord['sdt'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($ord['diachi'] ?? ''); ?></td>
                                <td>
                                    <ul class="order-items-list">
                                        <?php
                                            $o_id = intval($ord['id']);
                                            $sql_items = "SELECT oi.*, b.name AS book_name FROM order_items oi LEFT JOIN books b ON oi.book_id = b.id WHERE oi.order_id = $o_id";
                                            $res_items = $conn->query($sql_items);
                                            if ($res_items && $res_items->num_rows > 0) {
                                                while ($item = $res_items->fetch_assoc()) {
                                                    echo "<li>• " . htmlspecialchars($item['book_name'] ?? 'Sách đã xóa') . " (SL: " . $item['quantity'] . " - " . number_format($item['price'], 0, ',', '.') . "đ)</li>";
                                                }
                                            } else {
                                                echo "<li>Không có sản phẩm</li>";
                                            }
                                        ?>
                                    </ul>
                                </td>
                                <td><strong style="color: var(--navy);"><?php echo number_format($ord['total'] ?? 0, 0, ',', '.'); ?> đ</strong></td>
                                <td><?php echo $ord['created_at'] ?? ''; ?></td>
                                <td>
                                    <a href="admin_thongke.php?action=delete_order&id=<?php echo $ord['id']; ?>" class="btn btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa đơn hàng này?')"><i class="fas fa-trash"></i> Xóa</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center;">Chưa có đơn hàng nào trong hệ thống.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

<?php include 'admin_footer.php'; ?>
