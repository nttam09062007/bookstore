<?php
session_start();
session_unset();     // Xóa toàn bộ biến session
session_destroy();   // Hủy phiên làm việc
header("Location: ../login.php"); // Quay về trang đăng nhập
exit();
?>