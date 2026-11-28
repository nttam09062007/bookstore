<?php
session_start();
include 'conn.php';

// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $book = $result->fetch_assoc();

            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = array();
            }

            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$id] = array(
                    'id' => $book['id'],
                    'name' => $book['name'],
                    'price' => $book['price'],
                    'image' => $book['image'],
                    'quantity' => $quantity
                );
            }
        }
        $stmt->close();
    }

    $conn->close();

    // Nếu bấm nút "Mua ngay", chuyển thẳng đến trang giỏ hàng; ngược lại về trang chủ
    if (isset($_POST['action']) && $_POST['action'] == 'buy') {
        header("Location: ../gio_hang.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
} else {
    header("Location: ../index.php");
    exit();
}
?>