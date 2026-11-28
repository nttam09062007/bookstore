<?php
include 'admin_init.php';

// 1. Xử lý Cập nhật trạng thái đơn hàng
if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = trim($_POST['status']);
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: admin_donhang.php?updated=1");
    exit();
}

// 2. Xử lý Xóa đơn hàng
if (isset($_GET['action']) && $_GET['action'] == 'delete_order' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    
    $stmt1 = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
    $stmt1->bind_param("i", $order_id);
    $stmt1->execute();
    $stmt1->close();

    $stmt2 = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt2->bind_param("i", $order_id);
    $stmt2->execute();
    $stmt2->close();

    header("Location: admin_donhang.php?deleted=1");
    exit();
}

// 3. Lấy danh sách đơn hàng
$result_orders = $conn->query("SELECT * FROM orders ORDER BY id DESC");

$page_title = "Quản Lý Đơn Hàng";
$current_page = "donhang";
include 'admin_header.php';
?>

        <div class="content-block">
            <h3>Quản Lý Đơn Hàng</h3>

            <?php if (isset($_GET['updated'])): ?>
                <p class="msg-success" style="margin-bottom: 15px;">Đã cập nhật trạng thái đơn hàng!</p>
            <?php endif; ?>
            
            <?php if (isset($_GET['deleted'])): ?>
                <p class="msg-success" style="margin-bottom: 15px;">Đã xóa đơn hàng thành công!</p>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>Mã ĐH</th>
                        <th>Khách hàng</th>
                        <th>Thông tin giao hàng</th>
                        <th>Chi tiết sản phẩm</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_orders && $result_orders->num_rows > 0): ?>
                        <?php while ($ord = $result_orders->fetch_assoc()): ?>
                            <?php $current_st = $ord['status'] ?? 'Chờ xử lý'; ?>
                            <tr>
                                <td><strong>#<?php echo $ord['id']; ?></strong></td>
                                <td><b><?php echo htmlspecialchars($ord['hoten'] ?? ''); ?></b></td>
                                <td>
                                    SĐT: <?php echo htmlspecialchars($ord['sdt'] ?? ''); ?><br>
                                    ĐC: <?php echo htmlspecialchars($ord['diachi'] ?? ''); ?>
                                </td>
                                <td>
                                    <ul style="margin: 0; padding-left: 15px; font-size: 13px;">
                                        <?php
                                            $o_id = intval($ord['id']);
                                            $sql_items = "SELECT oi.*, b.name AS book_name FROM order_items oi LEFT JOIN books b ON oi.book_id = b.id WHERE oi.order_id = $o_id";
                                            $res_items = $conn->query($sql_items);
                                            if ($res_items && $res_items->num_rows > 0) {
                                                while ($item = $res_items->fetch_assoc()) {
                                                    echo "<li>" . htmlspecialchars($item['book_name'] ?? 'Sách đã xóa') . " (x" . $item['quantity'] . " - " . number_format($item['price'], 0, ',', '.') . "đ)</li>";
                                                }
                                            } else {
                                                echo "<li>Không có sản phẩm</li>";
                                            }
                                        ?>
                                    </ul>
                                </td>
                                <td><strong style="color: var(--navy);"><?php echo number_format($ord['total'] ?? 0, 0, ',', '.'); ?> đ</strong></td>
                                <td>
                                    <form method="POST" style="display:flex; gap: 4px; align-items:center;">
                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                        <select name="status" style="padding: 4px 6px; font-size: 13px;">
                                            <option value="Chờ xử lý" <?php if ($current_st == 'Chờ xử lý') echo 'selected'; ?>>Chờ xử lý</option>
                                            <option value="Đang giao" <?php if ($current_st == 'Đang giao') echo 'selected'; ?>>Đang giao</option>
                                            <option value="Đã hoàn thành" <?php if ($current_st == 'Đã hoàn thành') echo 'selected'; ?>>Đã hoàn thành</option>
                                            <option value="Đã hủy" <?php if ($current_st == 'Đã hủy') echo 'selected'; ?>>Đã hủy</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-soft" style="padding: 4px 8px; font-size: 12px;">Lưu</button>
                                    </form>
                                </td>
                                <td><?php echo $ord['created_at'] ?? ''; ?></td>
                                <td>
                                    <a href="admin_donhang.php?action=delete_order&id=<?php echo $ord['id']; ?>" class="btn btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa đơn hàng này?')" style="padding: 5px 10px; font-size: 12px;">
                                        <i class="fas fa-trash"></i> Xóa
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 20px;">Chưa có đơn hàng nào trong hệ thống.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

<?php include 'admin_footer.php'; ?>