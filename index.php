<?php
session_start();
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

include 'xuly/conn.php';

// Lấy dữ liệu tìm kiếm và lọc
$search   = $_GET['search'] ?? '';
$filter   = $_GET['filter'] ?? '';
$category = $_GET['category'] ?? '';

// Danh sách thể loại
$categories = $conn->query("SELECT DISTINCT category FROM books ORDER BY category");

// Truy vấn sách
$sql = "SELECT * FROM books WHERE name LIKE ?";
$like = "%" . $search . "%";

if ($filter == "low") {
    $sql .= " AND price < 100000";
} elseif ($filter == "high") {
    $sql .= " AND price >= 100000";
}

if ($category != '') {
    $sql .= " AND category = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $like, $category);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $like);
}

$stmt->execute();
$result = $stmt->get_result();

// Lịch sử đơn hàng của tài khoản hiện tại
$uid = (int) $_SESSION['id'];
$orderStmt = $conn->prepare("SELECT o.id, o.hoten, o.sdt, o.diachi, o.total, o.status, o.created_at, oi.quantity, oi.price, b.name AS book_name FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id LEFT JOIN books b ON b.id = oi.book_id WHERE o.user_id = ? ORDER BY o.id DESC");
$orderStmt->bind_param("i", $uid);
$orderStmt->execute();
$orderResult = $orderStmt->get_result();
$orders = [];
$counts = ['Chờ xử lý'=>0, 'Đang giao'=>0, 'Đã hoàn thành'=>0, 'Đã hủy'=>0];
while ($r = $orderResult->fetch_assoc()) {
    $id = (int)$r['id'];
    if (!isset($orders[$id])) {
        $r['status'] = $r['status'] ?? 'Chờ xử lý';
        $orders[$id] = ['info'=>$r, 'items'=>[]];
        if (isset($counts[$r['status']])) $counts[$r['status']]++;
    }
    if ($r['quantity'] !== null) $orders[$id]['items'][] = $r;
}
$orderStmt->close();
function orderEscape($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$cartCount = array_sum(array_column($_SESSION['cart'] ?? [], 'quantity'));
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MỌT SÁCH - Nhà sách online</title>
    <link rel="stylesheet" href="css/theme.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { display: flex; min-height: 100vh; }

        .sidebar { width: 250px; background: var(--navy); color: #fff; padding: 22px 0; position: fixed; top: 0; left: 0; height: 100%; overflow-y: auto; }
        .sidebar h2 { text-align: center; margin: 0 0 20px; font-size: 18px; color: #fff; }
        .sidebar .group-title { padding: 10px 25px 6px; font-size: 12px; text-transform: uppercase; color: #9fb3cc; }
        .sidebar ul { list-style: none; margin: 0 0 8px; padding: 0; }
        .sidebar ul li a { display: block; padding: 11px 25px; color: #dbe5f1; font-size: 15px; }
        .sidebar ul li a:hover { background: var(--navy-dark); color: #fff; }

        .user-box { margin: 0 18px 18px; padding: 14px; background: var(--navy-dark); border-radius: 8px; font-size: 13px; }
        .user-box div { margin-top: 3px; word-break: break-all; }

        .main-content { margin-left: 250px; flex: 1; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 26px; background: #fff; border: 1px solid var(--border); padding: 14px 24px; border-radius: 10px; }
        .header h2 { margin: 0; font-size: 20px; }
        .header form { display: flex; gap: 8px; flex-wrap: wrap; }

        .book-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 18px; }
        .book { background: #fff; border: 1px solid var(--border); border-radius: 10px; padding: 14px; text-align: center; }
        .book img { width: 100%; height: 220px; object-fit: contain; }
        .book h3 { font-size: 15px; margin: 10px 0 6px; }
        .book p { margin: 4px 0; font-size: 14px; }
        .book form { margin-top: 8px; }
        .book button { width: 100%; }

        @media (max-width: 900px) {
            body { display: block; }
            .sidebar { position: static; width: 100%; height: auto; }
            .main-content { margin-left: 0; padding: 18px; }
        }

        body { background:#f1f5fa; }
        .sidebar { background:linear-gradient(155deg,#101e36,#254b75); box-shadow:4px 0 24px #10204015; }
        .sidebar h2 { font-size:24px; letter-spacing:2px; }
        .sidebar ul li a { margin:4px 12px; padding:12px 14px; border-radius:10px; }
        .sidebar ul li a i { width:24px; }
        .main-content { min-width:0; }
        .welcome { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:22px; }
        .welcome h1 { margin:0; font-size:27px; } .welcome p { margin:0; color:var(--muted); }
        .hero { position:relative; overflow:hidden; border-radius:22px; margin-bottom:22px; box-shadow:0 12px 28px #183a6520; }
        .hero-slide { display:none; min-height:300px; padding:38px 42px 52px; background:linear-gradient(120deg,#122b50,#2563a8); color:white; align-items:center; gap:24px; }
        .hero-slide.active { display:flex; } .hero-slide:nth-child(2) { background:linear-gradient(120deg,#443078,#7958ad); } .hero-slide:nth-child(3) { background:linear-gradient(120deg,#124b48,#268477); }
        .hero-copy { flex:1; } .hero-copy h2 { color:white; font-size:clamp(25px,3vw,40px); line-height:1.2; margin:12px 0; font-weight:800; } .hero-copy p { max-width:440px; color:#edf5ff; }
        .hero-kicker { letter-spacing:2px; font-size:12px; font-weight:bold; } .hero .btn { background:white; color:#183a65; border:0; border-radius:10px; margin-top:10px; }
        .hero-art { display:flex; align-items:center; justify-content:center; width:35%; gap:10px; } .hero-art img { width:42%; height:185px; object-fit:contain; filter:drop-shadow(0 12px 12px #0005); transform:rotate(-9deg); } .hero-art img+img { transform:rotate(9deg); }
        .hero-controls { position:absolute; bottom:12px; left:0; right:0; display:flex; justify-content:center; gap:8px; } .hero-controls button { padding:4px 10px; border:1px solid #ffffff80; background:#ffffff20; border-radius:20px; font-size:12px; } .hero-controls button.active { background:white; color:#183a65; }
        .perks { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:28px; } .perks div { background:white; border:1px solid var(--border); border-radius:12px; padding:16px; font-weight:700; } .perks i { color:#2563a8; margin-right:8px; }
        .header { border-radius:16px; } .header form { flex:1; } .header input { flex:1; min-width:140px; } .header select { max-width:100%; }
        .book-list { grid-template-columns:repeat(auto-fill,minmax(205px,1fr)); } .book { display:flex; flex-direction:column; text-align:left; border-radius:16px; padding:15px; transition:transform .2s,box-shadow .2s; } .book:hover { transform:translateY(-4px); box-shadow:0 12px 25px #183a651a; }
        .book img { background:#f5f7fb; border-radius:10px; padding:12px; } .book h3 { font-size:16px; font-weight:700; } .book .category { color:var(--muted); font-size:12px; } .book .price { color:#b52c38; font-size:21px; font-weight:800; margin-top:auto; padding-top:10px; } .book .detail { display:block; text-align:center; margin-top:10px; } .book-actions { display:flex; gap:7px; } .book-actions .cart { width:45px; flex-shrink:0; padding:10px; } .book-actions .buy { flex:1; background:#2563a8; border-color:#2563a8; padding:10px 5px; } .book-actions .buy:hover { background:#183a65; } footer { border-radius:14px; }
        @media(max-width:900px) { .hero-slide { padding:28px 24px 48px; } }
        @media(max-width:600px) { .hero-art { display:none; } .perks { grid-template-columns:1fr; } .book-list { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; } .book { padding:10px; } .book img { height:170px; } .header form { flex-basis:100%; } .header input,.header select { width:100%; } }
        @media(prefers-reduced-motion:reduce) { .book { transition:none; } }
    
        .orders-panel { margin:28px 0; padding:22px; background:white; border:1px solid var(--border); border-radius:18px; scroll-margin-top:20px; }
        .orders-panel h2 { margin:0 0 8px; } .orders-panel p { margin:6px 0; }
        .order-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(125px,1fr)); gap:10px; margin:18px 0; }
        .order-stat { background:#f1f5fa; padding:14px; border-radius:12px; } .order-stat strong { display:block; font-size:24px; color:#183a65; }
        .order-card { border:1px solid #dce5ef; border-radius:12px; margin:12px 0; overflow:hidden; }
        .order-card summary { cursor:pointer; padding:15px; display:flex; flex-wrap:wrap; align-items:center; gap:12px; background:#f8fafc; }
        .order-card summary .order-total { margin-left:auto; font-weight:bold; color:#b52c38; }
        .order-status { padding:5px 10px; border-radius:20px; background:#e2e8f0; font-size:12px; font-weight:bold; }
        .order-status.pending { background:#fff3d6; color:#805400; } .order-status.shipping { background:#dbeafe; color:#1d4ed8; } .order-status.done { background:#dcfce7; color:#166534; } .order-status.cancelled { background:#fee2e2; color:#991b1b; }
        .order-detail { padding:16px; overflow-wrap:anywhere; } .order-table { width:100%; border-collapse:collapse; } .order-table th,.order-table td { padding:9px; border-bottom:1px solid #e2e8f0; text-align:left; } .order-table-wrap { overflow-x:auto; }

    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>MỌT SÁCH</h2>

    <div class="user-box">
        <div><b><?php echo htmlspecialchars($_SESSION['hoten'] ?? 'Khách hàng'); ?></b></div>
        <div><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
        <div><?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?></div>
    </div>

    <div class="group-title">Khám phá</div>
    <ul><li><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li><li><a href="index.php?filter=low#products"><i class="fas fa-tags"></i> Sách giá tốt</a></li></ul>
    <div class="group-title">Tài khoản</div>
    <ul>
        <li><a href="#my-orders"><i class="fas fa-box"></i> Đơn hàng của tôi (<?= count($orders) ?>)</a></li>
        <li><a href="gio_hang.php"><i class="fas fa-shopping-cart"></i> Giỏ hàng</a></li>
        <?php if (($_SESSION['role'] ?? '') === 'admin') { ?>
            <li><a href="admin/admin_thongke.php"><i class="fas fa-user-shield"></i> Trang quản trị</a></li>
        <?php } ?>
        <li><a href="xuly/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
    </ul>
</div>

<!-- NỘI DUNG CHÍNH -->
<div class="main-content">
    <div class="welcome"><div><p>Chào mừng đến với MỌT SÁCH</p><h1>Khám phá thế giới tri thức</h1></div><a class="btn" href="gio_hang.php"><i class="fas fa-shopping-cart"></i> Giỏ hàng (<?= (int)$cartCount ?>)</a></div>
    <section class="hero" aria-label="Banner giới thiệu">
<div class="hero-slide active"><div class="hero-copy"><span class="hero-kicker">KHÁM PHÁ TRI THỨC</span><h2>Mở một cuốn sách, mở cả thế giới.</h2><p>Tìm nguồn cảm hứng mới qua những trang sách mỗi ngày.</p><a class="btn" href="index.php#products">Mua sắm ngay <i class="fas fa-arrow-right"></i></a></div><div class="hero-art" aria-hidden="true"><img src="image/sach1.jpg" alt=""><img src="image/sach2.jpg" alt=""></div></div>
<div class="hero-slide "><div class="hero-copy"><span class="hero-kicker">SÁCH HAY · GIÁ TỐT</span><h2>Khám phá sách dưới 100.000đ</h2><p>Lựa chọn đầu sách phù hợp với ngân sách của bạn.</p><a class="btn" href="index.php?filter=low#products">Xem sách giá tốt <i class="fas fa-arrow-right"></i></a></div><div class="hero-art" aria-hidden="true"><img src="image/sach3.jpg" alt=""><img src="image/sach4.jpg" alt=""></div></div>
<div class="hero-slide "><div class="hero-copy"><span class="hero-kicker">GÓC ĐỌC MỖI NGÀY</span><h2>Kiến thức cho hành trình mới</h2><p>Tìm cuốn sách tiếp theo cho bộ sưu tập của bạn.</p><a class="btn" href="index.php#products">Khám phá ngay <i class="fas fa-arrow-right"></i></a></div><div class="hero-art" aria-hidden="true"><img src="image/sach5.jpg" alt=""><img src="image/sach6.jpg" alt=""></div></div>
<div class="hero-controls"><button type="button" class="active" aria-label="Banner 1">1</button><button type="button" aria-label="Banner 2">2</button><button type="button" aria-label="Banner 3">3</button><button type="button" id="pause-banner" aria-label="Dừng chuyển banner">❚❚</button></div></section>
    <div class="perks"><div><i class="fas fa-book"></i> Đa dạng đầu sách</div><div><i class="fas fa-tags"></i> Giá cả phù hợp</div><div><i class="fas fa-shopping-bag"></i> Đặt hàng trực tuyến</div></div>
    <h2 id="products">Khám phá sách <small style="font-size:13px;color:var(--muted)">(<?= $result->num_rows ?> kết quả)</small></h2>


    <div class="header">
        <h2>Danh sách sách</h2>

        <!-- Một form duy nhất: tìm kiếm + thể loại + giá -->
        <form method="GET" action="index.php#products">
            <input type="text" name="search" placeholder="Nhập tên sách..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <select name="category">
                <option value="">Tất cả thể loại</option>
                <?php while ($cat = $categories->fetch_assoc()) { ?>
                    <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                        <?php if ($category == $cat['category']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($cat['category']); ?>
                    </option>
                <?php } ?>
            </select>

            <select name="filter">
                <option value="">Tất cả mức giá</option>
                <option value="low"  <?php if ($filter == 'low')  echo 'selected'; ?>>Dưới 100.000đ</option>
                <option value="high" <?php if ($filter == 'high') echo 'selected'; ?>>Từ 100.000đ trở lên</option>
            </select>

            <button type="submit"><i class="fas fa-search"></i> Lọc</button>
            <a href="index.php" class="btn btn-soft">Làm mới</a>
        </form>
    </div>

    <div class="book-list">
        <?php if ($result->num_rows > 0) { ?>
            <?php while ($row = $result->fetch_assoc()) { ?>
                <div class="book">
                    <img src="image/<?php echo htmlspecialchars($row['image']); ?>"
                         alt="<?php echo htmlspecialchars($row['name']); ?>">

                    <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                    <p class="category">Thể loại: <?php echo htmlspecialchars($row['category']); ?></p>
                    <p class="price"><b><?php echo number_format($row['price'], 0, ',', '.'); ?>đ</b></p>

                    <a class="btn btn-outline detail" href="detail.php?id=<?= (int)$row['id'] ?>">Chi tiết sách</a>

                    <form action="xuly/them_vao_gio.php" method="POST">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <div class="book-actions"><button class="btn-outline cart" type="submit" name="action" value="cart" aria-label="Thêm vào giỏ" title="Thêm vào giỏ"><i class="fas fa-cart-plus"></i></button><button class="buy" type="submit" name="action" value="buy">Mua ngay</button></div>
                    </form>
                </div>
            <?php } ?>
        <?php } else { ?>
            <p>Không tìm thấy sách phù hợp.</p>
        <?php } ?>
    </div>


    <section class="orders-panel" id="my-orders">
        <h2><i class="fas fa-box"></i> Đơn hàng của tôi</h2>
        <p>Theo dõi lịch sử mua sách và tình trạng giao hàng.</p>
        <div class="order-stats">
            <div class="order-stat"><strong><?= count($orders) ?></strong>Tổng đơn hàng</div>
            <?php foreach ($counts as $label => $count): ?>
                <div class="order-stat"><strong><?= $count ?></strong><?= orderEscape($label) ?></div>
            <?php endforeach; ?>
        </div>
        <?php if (!$orders): ?>
            <p>Bạn chưa có đơn hàng nào.</p>
        <?php endif; ?>
        <?php foreach ($orders as $order): $o = $order['info'];
            $statusClass = ['Chờ xử lý'=>'pending','Đang giao'=>'shipping','Đã hoàn thành'=>'done','Đã hủy'=>'cancelled'][$o['status']] ?? ''; ?>
            <details class="order-card">
                <summary>
                    <strong>Đơn #<?= (int)$o['id'] ?></strong>
                    <span><?= orderEscape($o['created_at']) ?></span>
                    <span class="order-status <?= $statusClass ?>"><?= orderEscape($o['status']) ?></span>
                    <span class="order-total"><?= number_format($o['total'],0,',','.') ?>đ</span>
                    <span><i class="fas fa-chevron-down"></i> Chi tiết</span>
                </summary>
                <div class="order-detail">
                    <p><strong>Người nhận:</strong> <?= orderEscape($o['hoten']) ?></p>
                    <p><strong>Điện thoại:</strong> <?= orderEscape($o['sdt']) ?></p>
                    <p><strong>Địa chỉ:</strong> <?= orderEscape($o['diachi']) ?></p>
                    <p><strong>Thanh toán:</strong> Khi nhận hàng (COD)</p>
                    <div class="order-table-wrap"><table class="order-table">
                        <thead><tr><th>Tên sách</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
                        <tbody><?php foreach ($order['items'] as $item): ?>
                            <tr><td><?= orderEscape($item['book_name'] ?? 'Sách đã xóa') ?></td><td><?= (int)$item['quantity'] ?></td><td><?= number_format($item['price'],0,',','.') ?>đ</td><td><?= number_format($item['price']*$item['quantity'],0,',','.') ?>đ</td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                </div>
            </details>
        <?php endforeach; ?>
    </section>

    <footer>
        <p>© 2026 MỌT SÁCH - Nhà Sách Online</p>
    </footer>

</div>

<script>
 const slides=[...document.querySelectorAll('.hero-slide')], dots=[...document.querySelectorAll('.hero-controls button:not(#pause-banner)')];
 let current=0, timer=null; const pause=document.getElementById('pause-banner');
 function show(i){current=i; slides.forEach((s,n)=>s.classList.toggle('active',n===i)); dots.forEach((d,n)=>{d.classList.toggle('active',n===i);d.setAttribute('aria-pressed',String(n===i));});}
 function stop(){clearInterval(timer);timer=null;pause.textContent='▶';pause.setAttribute('aria-label','Tiếp tục chuyển banner');}
 function start(){clearInterval(timer);timer=setInterval(()=>show((current+1)%slides.length),5000);pause.textContent='❚❚';pause.setAttribute('aria-label','Dừng chuyển banner');}
 dots.forEach((d,i)=>d.addEventListener('click',()=>show(i)));pause.addEventListener('click',()=>timer?stop():start());show(0);if(matchMedia('(prefers-reduced-motion: reduce)').matches)stop();else start();
</script></body>
</html>

<?php
$stmt->close();
$conn->close();
?>