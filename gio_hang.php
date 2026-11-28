<?php
session_start();
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

// Xử lý cập nhật số lượng hoặc xóa sản phẩm
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($action == 'delete' && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    } elseif ($action == 'update') {
        foreach ($_POST['qty'] as $book_id => $quantity) {
            $quantity = intval($quantity);
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$book_id]);
            } else {
                if (isset($_SESSION['cart'][$book_id])) {
                    $_SESSION['cart'][$book_id]['quantity'] = $quantity;
                }
            }
        }
    } elseif ($action == 'clear') {
        unset($_SESSION['cart']);
    }
    
    header("Location: gio_hang.php");
    exit();
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : array();
$total_price = 0;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - FAHASA</title>
    <link rel="stylesheet" href="css/theme.css">
    <style>
        .container { width: 80%; max-width: 1000px; margin: 30px auto; background: #fff; border: 1px solid var(--border); padding: 30px; border-radius: 12px; box-shadow: 0 4px 14px rgba(31,58,95,.06); }
        h2 { margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 12px; text-align: center; border-bottom: 1px solid var(--border); }
        th { background: var(--navy); color: #fff; font-weight: 600; }
        td img { width: 60px; height: 70px; object-fit: contain; }
        .cart-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 24px; }
        .btn-update { background: var(--navy-soft); color: var(--navy); border-color: var(--navy-soft); }
        .btn-update:hover { background: #d9e4f1; border-color: #d9e4f1; color: var(--navy); }
        .btn-clear { background: #fff; color: var(--danger); border-color: var(--danger); }
        .btn-clear:hover { background: var(--danger); border-color: var(--danger); color: #fff; }
        .btn-checkout { font-size: 15px; }
        .total-box { font-size: 19px; font-weight: 600; color: var(--navy); text-align: right; margin-top: 20px; }
        .empty-cart { text-align: center; padding: 40px; color: var(--muted); font-size: 17px; }
    </style>
</head>
<body>

<header>
    <h1>FAHASA</h1>
    <p>Giỏ hàng của bạn</p>
</header>

<nav>
    <a href="index.php">Trang chủ</a>
    <a href="index.php">Sách mới</a>
    <a href="gio_hang.php" class="current">Giỏ hàng (<?php echo count($cart); ?>)</a>
</nav>

<div class="container">
    <h2>Chi tiết giỏ hàng</h2>

    <?php if (!empty($cart)) { ?>
        <form action="gio_hang.php?action=update" method="POST">
            <table>
                <tr>
                    <th>Hình ảnh</th>
                    <th>Tên sách</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                    <th>Thao tác</th>
                </tr>
                <?php foreach ($cart as $item) { 
                    $subtotal = $item['price'] * $item['quantity'];
                    $total_price += $subtotal;
                ?>
                <tr>
                    <td><img src="image/<?php echo htmlspecialchars($item['image']); ?>" alt=""></td>
                    <td style="text-align: left; padding-left: 20px;"><?php echo htmlspecialchars($item['name']); ?></td>
                    <td><?php echo number_format($item['price'], 0, ',', '.'); ?> đ</td>
                    <td>
                        <input type="number" name="qty[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" style="width: 60px; text-align: center; padding: 5px;">
                    </td>
                    <td class="price"><?php echo number_format($subtotal, 0, ',', '.'); ?> đ</td>
                    <td>
                        <a href="gio_hang.php?action=delete&id=<?php echo $item['id']; ?>" onclick="return confirm('Bạn có chắc muốn xóa sách này?');" style="color: var(--danger); font-weight: 600;">Xóa</a>
                    </td>
                </tr>
                <?php } ?>
            </table>

            <div class="total-box">
                Tổng tiền thanh toán: <?php echo number_format($total_price, 0, ',', '.'); ?> đ
            </div>

            <div class="cart-actions">
                <div>
                    <button type="submit" class="btn btn-update">Cập nhật giỏ hàng</button>
                    <a href="gio_hang.php?action=clear" class="btn btn-clear" onclick="return confirm('Bạn có muốn làm trống giỏ hàng?');">Xóa tất cả</a>
                </div>
                <div>
                    <a href="checkout.php" class="btn btn-checkout">Tiến hành thanh toán</a>
                </div>
            </div>
        </form>
    <?php } else { ?>
        <div class="empty-cart">
            <p>Giỏ hàng của bạn đang trống!</p>
            <a href="index.php" class="btn btn-update" style="display: inline-block; margin-top: 15px;">Tiếp tục mua sắm</a>
        </div>
    <?php } ?>
</div>

</body>
</html>