<?php
include("xuly/conn.php");

$self = basename($_SERVER['PHP_SELF']);

// Lấy ID sách từ URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

// Lấy thông tin chi tiết cuốn sách
$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<h3 style='text-align:center; margin-top:50px;'>Không tìm thấy sách! <br><br> <a href='index.php'>Quay lại trang chủ</a></h3>";
    exit();
}

$book = $result->fetch_assoc();

// ===== Giá & giảm giá =====
// Nếu có cột old_price hợp lệ thì dùng, không thì giả lập = giá bán + 20%
$price = (float)$book['price'];
$old_price = (isset($book['old_price']) && $book['old_price'] > $price)
    ? (float)$book['old_price']
    : $price * 1.2;
$discount = $old_price > 0 ? round((1 - $price / $old_price) * 100) : 0;

// ===== Tồn kho (cột stock; không có cột thì coi như không giới hạn) =====
$has_stock = array_key_exists('stock', $book) && $book['stock'] !== null;
$stock = $has_stock ? (int)$book['stock'] : null;
$out_of_stock = $has_stock && $stock <= 0;
$max_qty = $has_stock ? max($stock, 1) : 99;

// ===== Thông tin chi tiết (các cột tùy chọn) =====
$details = [];
$detail_map = [
    'publisher' => 'Nhà xuất bản',
    'year'      => 'Năm xuất bản',
    'pages'     => 'Số trang',
    'size'      => 'Kích thước',
];
foreach ($detail_map as $col => $label) {
    if (!empty($book[$col])) {
        $value = $book[$col];
        if ($col === 'pages') $value .= ' trang';
        $details[$label] = $value;
    }
}

// ===== Gửi đánh giá (POST) =====
$review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $r_name    = trim($_POST['reviewer'] ?? '');
    $r_rating  = intval($_POST['rating'] ?? 0);
    $r_comment = trim($_POST['comment'] ?? '');

    if ($r_name === '' || mb_strlen($r_name) > 50) {
        $review_error = 'Vui lòng nhập tên (tối đa 50 ký tự).';
    } elseif ($r_rating < 1 || $r_rating > 5) {
        $review_error = 'Vui lòng chọn số sao từ 1 đến 5.';
    } elseif ($r_comment === '' || mb_strlen($r_comment) > 1000) {
        $review_error = 'Nhận xét không được để trống và tối đa 1000 ký tự.';
    } else {
        try {
            $ins = $conn->prepare("INSERT INTO reviews (book_id, name, rating, comment) VALUES (?, ?, ?, ?)");
            $ins->bind_param("isis", $id, $r_name, $r_rating, $r_comment);
            $ins->execute();
            header("Location: $self?id=$id&reviewed=1#reviews");
            exit();
        } catch (Throwable $e) {
            $review_error = 'Chưa gửi được đánh giá. Kiểm tra bảng reviews đã được tạo chưa.';
        }
    }
}

// ===== Đọc đánh giá =====
$reviews = [];
$avg_rating = 0;
$review_count = 0;
try {
    $rs = $conn->prepare("SELECT name AS user_name, rating, comment, created_at FROM reviews WHERE book_id = ? ORDER BY created_at DESC LIMIT 20");
    $rs->bind_param("i", $id);
    $rs->execute();
    $rres = $rs->get_result();
    while ($row = $rres->fetch_assoc()) $reviews[] = $row;

    $st = $conn->prepare("SELECT COUNT(*) AS c, AVG(rating) AS a FROM reviews WHERE book_id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $stat = $st->get_result()->fetch_assoc();
    $review_count = (int)$stat['c'];
    $avg_rating = $stat['a'] ? round($stat['a'], 1) : 0;
} catch (Throwable $e) {
    // Bảng reviews chưa tồn tại: bỏ qua, trang vẫn chạy
}

// ===== Sách cùng thể loại =====
$related = [];
$rel = $conn->prepare("SELECT id, name, image, price FROM books WHERE category = ? AND id != ? ORDER BY RAND() LIMIT 4");
$rel->bind_param("si", $book['category'], $id);
$rel->execute();
$relres = $rel->get_result();
while ($row = $relres->fetch_assoc()) $related[] = $row;

/** @param float|int $n */
function stars($n) {
    $n = (int)round($n);
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['name']); ?> - FAHASA</title>
    <link rel="stylesheet" href="css/theme.css">
    <style>
        body { padding: 20px; display: flex; justify-content: center; }
        .container { max-width: 900px; width: 100%; }
        .breadcrumb { font-size: 14px; color: var(--muted); margin-bottom: 14px; }
        .breadcrumb a:hover { text-decoration: underline; }
        .section-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 30px; box-shadow: 0 4px 14px rgba(31,58,95,.06); margin-bottom: 22px; }
        .product-card { display: flex; gap: 30px; }
        .section-title { font-size: 18px; color: var(--navy); margin: 0 0 16px; }

        /* Ảnh + zoom */
        .product-image { width: 320px; height: 320px; border: 1px solid var(--border); border-radius: 8px; display: flex; align-items: center; justify-content: center; padding: 10px; flex-shrink: 0; overflow: hidden; cursor: zoom-in; }
        .product-image img { max-width: 100%; max-height: 100%; object-fit: contain; transition: transform .15s ease-out; }
        .product-image:hover img { transform: scale(1.8); }

        .product-info { flex: 1; min-width: 0; }
        .product-title { font-size: 24px; margin: 0 0 8px; }
        .rating-line { font-size: 14px; color: var(--muted); margin-bottom: 10px; }
        .rating-line .stars { color: #e5a100; letter-spacing: 1px; }
        .product-meta { font-size: 14px; color: var(--muted); margin-bottom: 6px; }
        .product-meta strong { color: var(--text); font-weight: 600; }
        .product-meta a:hover strong { color: var(--navy); text-decoration: underline; }

        .price-box { background: var(--navy-soft); padding: 14px 20px; border-radius: 8px; margin: 18px 0; display: flex; align-items: baseline; flex-wrap: wrap; gap: 14px; }
        .current-price { color: var(--navy); font-size: 26px; font-weight: 600; }
        .old-price { color: var(--muted); text-decoration: line-through; font-size: 15px; }
        .discount-badge { background: #d62828; color: #fff; font-size: 13px; font-weight: 600; padding: 2px 8px; border-radius: 4px; align-self: center; }

        .stock-line { font-size: 14px; margin-bottom: 16px; }
        .stock-ok { color: #1b7f3b; }
        .stock-low { color: #c2570c; }
        .stock-out { color: #d62828; font-weight: 600; }

        .description-title { font-weight: 600; font-size: 15px; color: var(--navy); margin-bottom: 6px; }
        .description-text { font-size: 14px; color: var(--muted); line-height: 1.7; margin-bottom: 22px; }

        .quantity-section { display: flex; align-items: center; gap: 14px; margin-bottom: 22px; }
        .quantity-label { font-weight: 600; font-size: 15px; }
        .quantity-control { display: flex; border: 1px solid var(--border); border-radius: 6px; overflow: hidden; }
        .quantity-btn { background: #fff; color: var(--navy); border: none; border-radius: 0; width: 34px; height: 34px; padding: 0; font-size: 16px; }
        .quantity-btn:hover { background: var(--navy-soft); color: var(--navy); }
        .quantity-input { width: 56px; height: 34px; border: none; border-left: 1px solid var(--border); border-right: 1px solid var(--border); border-radius: 0; text-align: center; padding: 0; -moz-appearance: textfield; appearance: textfield; }
        .quantity-input::-webkit-outer-spin-button, .quantity-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        .action-buttons { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-add-cart { background: #fff; color: var(--navy); padding: 12px 20px; }
        .btn-add-cart:hover { background: var(--navy-soft); color: var(--navy); }
        .btn-buy-now { padding: 12px 30px; }
        .action-buttons button:disabled { opacity: .45; cursor: not-allowed; }

        /* Chính sách */
        .policy-list { list-style: none; margin: 22px 0 0; padding: 14px 0 0; border-top: 1px solid var(--border); display: grid; gap: 6px; font-size: 13px; color: var(--muted); }

        /* Bảng thông tin */
        .detail-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .detail-table th { text-align: left; width: 180px; font-weight: 400; color: var(--muted); padding: 10px 0; border-bottom: 1px solid var(--border); }
        .detail-table td { padding: 10px 0; border-bottom: 1px solid var(--border); font-weight: 600; }
        .detail-table tr:last-child th, .detail-table tr:last-child td { border-bottom: none; }

        /* Sách liên quan */
        .related-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
        .related-item { border: 1px solid var(--border); border-radius: 8px; padding: 10px; text-align: center; transition: border-color .15s; display: block; }
        .related-item:hover { border-color: var(--navy); }
        .related-item img { width: 100%; height: 150px; object-fit: contain; }
        .related-name { font-size: 13px; margin: 8px 0 4px; height: 34px; overflow: hidden; line-height: 1.3; }
        .related-price { color: var(--navy); font-weight: 600; font-size: 14px; }

        /* Đánh giá */
        .review-summary { display: flex; align-items: center; gap: 14px; margin-bottom: 20px; }
        .review-avg { font-size: 36px; font-weight: 600; color: var(--navy); }
        .review-summary .stars { color: #e5a100; font-size: 18px; letter-spacing: 1px; }
        .review-item { padding: 14px 0; border-top: 1px solid var(--border); }
        .review-head { display: flex; gap: 10px; align-items: baseline; flex-wrap: wrap; font-size: 14px; }
        .review-head .stars { color: #e5a100; }
        .review-date { color: var(--muted); font-size: 12px; }
        .review-body { font-size: 14px; line-height: 1.6; margin-top: 4px; }
        .empty-reviews { color: var(--muted); font-size: 14px; padding: 10px 0; }

        .review-form { margin-top: 22px; padding-top: 20px; border-top: 1px solid var(--border); display: grid; gap: 12px; }
        .review-form input[type=text], .review-form textarea { width: 100%; box-sizing: border-box; }
        .review-form textarea { min-height: 90px; resize: vertical; }
        .star-input { display: inline-flex; flex-direction: row-reverse; justify-content: flex-end; gap: 2px; }
        .star-input input { position: absolute; opacity: 0; width: 0; height: 0; }
        .star-input label { font-size: 28px; color: #ccd3dd; cursor: pointer; line-height: 1; }
        .star-input input:checked ~ label,
        .star-input label:hover,
        .star-input label:hover ~ label { color: #e5a100; }
        .star-input input:focus-visible + label { outline: 2px solid var(--navy); outline-offset: 2px; }
        .form-error { color: #d62828; font-size: 14px; }
        .form-success { color: #1b7f3b; font-size: 14px; margin-bottom: 12px; }

        /* Toast */
        .toast { position: fixed; bottom: 24px; left: 50%; transform: translate(-50%, 20px); background: var(--navy); color: #fff; padding: 12px 22px; border-radius: 8px; font-size: 14px; opacity: 0; pointer-events: none; transition: opacity .25s, transform .25s; z-index: 50; }
        .toast.show { opacity: 1; transform: translate(-50%, 0); }
        .toast.error { background: #d62828; }

        @media (max-width: 650px) {
            .product-card { flex-direction: column; }
            .product-image { width: 100%; height: auto; }
            .related-grid { grid-template-columns: repeat(2, 1fr); }
            .detail-table th { width: 120px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .product-image:hover img { transform: none; }
            .toast { transition: none; }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Breadcrumb: Trang chủ / Thể loại / Tên sách -->
    <div class="breadcrumb">
        <a href="index.php">Trang chủ</a> /
        <a href="index.php?category=<?php echo urlencode($book['category']); ?>"><?php echo htmlspecialchars($book['category']); ?></a> /
        <?php echo htmlspecialchars($book['name']); ?>
    </div>

    <div class="section-card product-card">
        <!-- Cột trái: Ảnh sản phẩm (rê chuột để phóng to) -->
        <div class="product-image" id="zoomBox">
            <img id="zoomImg" src="image/<?php echo htmlspecialchars($book['image']); ?>" alt="<?php echo htmlspecialchars($book['name']); ?>">
        </div>

        <!-- Cột phải: Thông tin sản phẩm -->
        <div class="product-info">
            <h1 class="product-title"><?php echo htmlspecialchars($book['name']); ?></h1>

            <div class="rating-line">
                <?php if ($review_count > 0): ?>
                    <span class="stars"><?php echo stars($avg_rating); ?></span>
                    <?php echo $avg_rating; ?>/5 · <a href="#reviews"><?php echo $review_count; ?> đánh giá</a>
                <?php else: ?>
                    <a href="#reviews">Chưa có đánh giá. Viết đánh giá đầu tiên</a>
                <?php endif; ?>
            </div>

            <div class="product-meta">
                Tác giả: <strong><?php echo htmlspecialchars($book['author'] ?? 'Chưa cập nhật'); ?></strong>
            </div>

            <div class="product-meta">
                Thể loại:
                <a href="index.php?category=<?php echo urlencode($book['category']); ?>">
                    <strong><?php echo htmlspecialchars($book['category']); ?></strong>
                </a>
            </div>

            <!-- Khung giá -->
            <div class="price-box">
                <span class="current-price"><?php echo number_format($price, 0, ',', '.'); ?> đ</span>
                <span class="old-price"><?php echo number_format($old_price, 0, ',', '.'); ?> đ</span>
                <?php if ($discount > 0): ?>
                    <span class="discount-badge">-<?php echo $discount; ?>%</span>
                <?php endif; ?>
            </div>

            <!-- Tồn kho -->
            <?php if ($has_stock): ?>
                <div class="stock-line">
                    <?php if ($out_of_stock): ?>
                        <span class="stock-out">Tạm hết hàng</span>
                    <?php elseif ($stock <= 5): ?>
                        <span class="stock-low">Chỉ còn <?php echo $stock; ?> sản phẩm</span>
                    <?php else: ?>
                        <span class="stock-ok">Còn <?php echo $stock; ?> sản phẩm</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Mô tả sản phẩm -->
            <div class="description-title">Mô tả sản phẩm:</div>
            <div class="description-text">
                <?php
                    if (!empty($book['description'])) {
                        echo nl2br(htmlspecialchars($book['description']));
                    } else {
                        echo htmlspecialchars($book['name']) . ' đưa ra các lời khuyên về cách ứng xử, cư xử và giao tiếp với mọi người để đạt được thành công trong cuộc sống.';
                    }
                ?>
            </div>

            <!-- Form chọn số lượng & nút bấm -->
            <form action="xuly/them_vao_gio.php" method="POST" id="cartForm">
                <input type="hidden" name="id" value="<?php echo $book['id']; ?>">

                <div class="quantity-section">
                    <span class="quantity-label">Số lượng:</span>
                    <div class="quantity-control">
                        <button type="button" class="quantity-btn" onclick="changeQuantity(-1)" aria-label="Giảm số lượng" <?php echo $out_of_stock ? 'disabled' : ''; ?>>-</button>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $max_qty; ?>" class="quantity-input" <?php echo $out_of_stock ? 'disabled' : ''; ?>>
                        <button type="button" class="quantity-btn" onclick="changeQuantity(1)" aria-label="Tăng số lượng" <?php echo $out_of_stock ? 'disabled' : ''; ?>>+</button>
                    </div>
                </div>

                <div class="action-buttons">
                    <button type="submit" name="action" value="add" class="btn-add-cart" id="btnAdd" <?php echo $out_of_stock ? 'disabled' : ''; ?>>
                        🛒 Thêm vào giỏ hàng
                    </button>
                    <button type="submit" name="action" value="buy" class="btn-buy-now" <?php echo $out_of_stock ? 'disabled' : ''; ?>>
                        Mua ngay
                    </button>
                </div>
            </form>

            <!-- Chính sách -->
            <ul class="policy-list">
                <li>🚚 Giao hàng toàn quốc</li>
                <li>↩️ Đổi trả trong 7 ngày nếu sách lỗi</li>
                <li>✅ Sách chính hãng 100%</li>
            </ul>
        </div>
    </div>

    <!-- Thông tin chi tiết -->
    <?php if (!empty($details)): ?>
    <div class="section-card">
        <h2 class="section-title">Thông tin chi tiết</h2>
        <table class="detail-table">
            <?php foreach ($details as $label => $value): ?>
                <tr>
                    <th><?php echo $label; ?></th>
                    <td><?php echo htmlspecialchars($value); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>

    <!-- Đánh giá -->
    <div class="section-card" id="reviews">
        <h2 class="section-title">Đánh giá của khách hàng</h2>

        <?php if ($review_count > 0): ?>
            <div class="review-summary">
                <span class="review-avg"><?php echo $avg_rating; ?></span>
                <div>
                    <div class="stars"><?php echo stars($avg_rating); ?></div>
                    <div class="review-date"><?php echo $review_count; ?> đánh giá</div>
                </div>
            </div>
            <?php foreach ($reviews as $r): ?>
                <div class="review-item">
                    <div class="review-head">
                        <strong><?php echo htmlspecialchars($r['user_name']); ?></strong>
                        <span class="stars"><?php echo stars($r['rating']); ?></span>
                        <span class="review-date"><?php echo date('d/m/Y', strtotime($r['created_at'])); ?></span>
                    </div>
                    <div class="review-body"><?php echo nl2br(htmlspecialchars($r['comment'])); ?></div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-reviews">Chưa có đánh giá nào cho cuốn sách này.</div>
        <?php endif; ?>

        <form method="POST" action="<?php echo $self; ?>?id=<?php echo $id; ?>#reviews" class="review-form">
            <strong>Viết đánh giá</strong>
            <?php if (isset($_GET['reviewed'])): ?>
                <div class="form-success">Đã gửi đánh giá. Cảm ơn bạn!</div>
            <?php endif; ?>
            <?php if ($review_error): ?>
                <div class="form-error"><?php echo htmlspecialchars($review_error); ?></div>
            <?php endif; ?>

            <div class="star-input" role="radiogroup" aria-label="Số sao">
                <input type="radio" name="rating" id="s5" value="5"><label for="s5" title="5 sao">★</label>
                <input type="radio" name="rating" id="s4" value="4"><label for="s4" title="4 sao">★</label>
                <input type="radio" name="rating" id="s3" value="3"><label for="s3" title="3 sao">★</label>
                <input type="radio" name="rating" id="s2" value="2"><label for="s2" title="2 sao">★</label>
                <input type="radio" name="rating" id="s1" value="1"><label for="s1" title="1 sao">★</label>
            </div>
            <input type="text" name="reviewer" placeholder="Tên của bạn" maxlength="50" required>
            <textarea name="comment" placeholder="Bạn thấy cuốn sách này thế nào?" maxlength="1000" required></textarea>
            <div><button type="submit" name="submit_review" value="1">Gửi đánh giá</button></div>
        </form>
    </div>

    <!-- Sách cùng thể loại -->
    <?php if (!empty($related)): ?>
    <div class="section-card">
        <h2 class="section-title">Sách cùng thể loại</h2>
        <div class="related-grid">
            <?php foreach ($related as $rb): ?>
                <a class="related-item" href="<?php echo $self; ?>?id=<?php echo $rb['id']; ?>">
                    <img src="image/<?php echo htmlspecialchars($rb['image']); ?>" alt="<?php echo htmlspecialchars($rb['name']); ?>">
                    <div class="related-name"><?php echo htmlspecialchars($rb['name']); ?></div>
                    <div class="related-price"><?php echo number_format($rb['price'], 0, ',', '.'); ?> đ</div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
    var MAX_QTY = <?php echo (int)$max_qty; ?>;
    var qtyInput = document.getElementById('quantity');

    function clampQuantity() {
        var v = parseInt(qtyInput.value);
        if (isNaN(v) || v < 1) v = 1;
        if (v > MAX_QTY) {
            v = MAX_QTY;
            showToast('Chỉ còn ' + MAX_QTY + ' sản phẩm trong kho', true);
        }
        qtyInput.value = v;
    }
    function changeQuantity(step) {
        qtyInput.value = (parseInt(qtyInput.value) || 1) + step;
        clampQuantity();
    }
    qtyInput.addEventListener('change', clampQuantity);

    // Toast
    var toastTimer;
    function showToast(msg, isError) {
        var t = document.getElementById('toast');
        t.textContent = msg;
        t.classList.toggle('error', !!isError);
        t.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { t.classList.remove('show'); }, 2500);
    }

    // "Thêm vào giỏ hàng": gửi nền, không rời trang, rồi báo thành công
    document.getElementById('btnAdd').addEventListener('click', function (e) {
        e.preventDefault();
        clampQuantity();
        var form = document.getElementById('cartForm');
        var data = new FormData(form);
        data.append('action', 'add');
        fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (res) {
                if (res.ok) showToast('Đã thêm vào giỏ hàng');
                else showToast('Không thêm được vào giỏ hàng', true);
            })
            .catch(function () { showToast('Lỗi kết nối, vui lòng thử lại', true); });
    });

    // Zoom ảnh theo vị trí chuột
    var box = document.getElementById('zoomBox');
    var img = document.getElementById('zoomImg');
    box.addEventListener('mousemove', function (e) {
        var r = box.getBoundingClientRect();
        img.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
    });
    box.addEventListener('mouseleave', function () { img.style.transformOrigin = 'center'; });
</script>

</body>
</html>
