<?php
session_start();
include 'xuly/conn.php';
if (!isset($_SESSION['id'])) { header("Location: login.php"); exit(); }

$cart = $_SESSION['cart'] ?? [];
if (!$cart && !isset($_GET['ok'])) { header("Location: gio_hang.php"); exit(); }

$total = 0;
foreach ($cart as $c) $total += $c['price'] * $c['quantity'];

$loi = "";
if (isset($_POST['dat'])) {
    $hoten  = trim($_POST['hoten']);
    $sdt    = trim($_POST['sdt']);
    $diachi = trim($_POST['diachi']);

    if ($hoten == "" || $sdt == "" || $diachi == "") {
        $loi = "Vui lòng nhập đầy đủ thông tin.";
    } else {
        $uid = $_SESSION['id'];
        $st = $conn->prepare("INSERT INTO orders (user_id, hoten, sdt, diachi, total) VALUES (?,?,?,?,?)");
        $st->bind_param("isssd", $uid, $hoten, $sdt, $diachi, $total);
        $st->execute();
        $oid = $conn->insert_id;

        $st = $conn->prepare("INSERT INTO order_items (order_id, book_id, price, quantity) VALUES (?,?,?,?)");
        foreach ($cart as $c) {
            $st->bind_param("iidi", $oid, $c['id'], $c['price'], $c['quantity']);
            $st->execute();
        }
        unset($_SESSION['cart']);
        header("Location: checkout.php?ok=$oid");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán - FAHASA</title>
    <link rel="stylesheet" href="css/theme.css">
    <style>
        .box { width: 500px; max-width: 92%; margin: 30px auto; background: #fff; border: 1px solid var(--border); padding: 28px; border-radius: 12px; box-shadow: 0 4px 14px rgba(31,58,95,.06); }
        .box h2 { margin-top: 0; }
        .box p { margin: 8px 0; }
        input { width: 100%; margin: 5px 0 14px; }
        button { width: 100%; padding: 12px; }
        .loi { color: var(--danger); }
    </style>
</head>
<body>
<div class="box">
<?php if (isset($_GET['ok'])) { ?>
    <h2>Đặt hàng thành công!</h2>
    <p>Mã đơn hàng: <b>#<?php echo (int)$_GET['ok']; ?></b></p>
    <p>Đang chuyển về trang chủ...</p>
    <a href="index.php">Quay về ngay</a>

    <script>
        setTimeout(function() {
            window.location.href = "index.php";
        }, 3000);
    </script>
<?php } else { ?>
    <h2>Thanh toán</h2>
    <?php foreach ($cart as $c) { ?>
        <p><?php echo htmlspecialchars($c['name']); ?> × <?php echo $c['quantity']; ?>
           — <?php echo number_format($c['price'] * $c['quantity'], 0, ',', '.'); ?> đ</p>
    <?php } ?>
    <p><b>Tổng: <?php echo number_format($total, 0, ',', '.'); ?> đ</b></p>

    <?php if ($loi) echo "<p class='loi'>$loi</p>"; ?>
    <form method="post">
        Họ tên <input name="hoten" value="<?php echo htmlspecialchars($_SESSION['hoten']); ?>">
        Số điện thoại <input name="sdt">
        Địa chỉ <input name="diachi">
        <button name="dat">Đặt hàng (thanh toán khi nhận hàng)</button>
    </form>
<?php } ?>
</div>
</body>
</html>