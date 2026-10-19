<?php
// Bộ đệm đầu ra: giữ toàn bộ HTML lại, cho đến khi trang chạy xong mới gửi đi.
// Nhờ vậy header("Location: ...") ở bất kỳ trang nào phía sau cũng chạy được.
ob_start();

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../config/ketnoi.php';

$so_luong_gio = 0;
if (isset($_SESSION['gio_hang'])) {
    foreach ($_SESSION['gio_hang'] as $mon) {
        $so_luong_gio += $mon['so_luong'];
    }
}

$la_admin = isset($_SESSION['dang_nhap']) && ($_SESSION['vai_tro'] ?? '') == 'admin';
$duong_dan = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$la_trang_admin = $la_admin && strpos($duong_dan, '/admin/') !== false;
$trang_hien_tai = basename($duong_dan);
$link_tai_khoan = $la_admin ? '/food_order/admin/tai_khoan.php' : '/food_order/tai_khoan.php';

// ===== Menu ADMIN =====
$menu_admin = [
    ['tai_khoan.php',   '🏠', 'Tổng quan'],
    ['mon_an.php',      '🍽️', 'Món ăn'],
    ['don_hang.php',    '📦', 'Đơn hàng'],
    ['banner.php',      '🖼️', 'Banner'],
    ['ma_giam_gia.php', '🎟️', 'Mã giảm giá'],
    ['chi_phi.php',     '💰', 'Chi phí'],
    ['thong_ke.php',    '📊', 'Thống kê'],
];
$trang_cung_nhom = ['sua_mon.php' => 'mon_an.php', 'chi_tiet_don.php' => 'don_hang.php'];
$trang_chon = $trang_cung_nhom[$trang_hien_tai] ?? $trang_hien_tai;

$so_don_cho = 0;
if ($la_trang_admin) {
    $kq_cho = $conn->query("SELECT COUNT(*) AS c FROM don_hang WHERE trang_thai = 'cho_xac_nhan'");
    $so_don_cho = (int) $kq_cho->fetch_assoc()['c'];
}

// ===== Menu KHÁCH =====
$ds_dm_menu = [];
if (!$la_trang_admin) {
    $kq_menu = $conn->query("SELECT id, ten_danh_muc FROM danh_muc ORDER BY id");
    while ($dm_m = $kq_menu->fetch_assoc()) { $ds_dm_menu[] = $dm_m; }
}
$icon_dm_menu = [
    'Trà sữa' => '🧋', 'Cơm' => '🍚', 'Đồ ăn vặt' => '🍟',
    'Bún - Phở' => '🍜', 'Burger - Pizza' => '🍔', 'Nước uống' => '🥤',
    'Tráng miệng' => '🍰', 'Món chay' => '🥗', 'Lẩu - Nướng' => '🍢',
];
$id_dm_dang_xem = ($trang_hien_tai == 'danh_muc.php') ? (int)($_GET['id'] ?? 0) : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>😋 Ngon Mỗi Ngày - Đặt đồ ăn online</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/food_order/assets/css/style.css">
</head>
<body class="<?php echo $la_trang_admin ? 'co-sidebar-admin' : 'co-rail'; ?>">
<script>
// Khôi phục trạng thái đã chọn ngay từ đầu để tránh giật hình khi chuyển trang
if (localStorage.getItem('sbThuGon') === '1') document.body.classList.add('sidebar-thu-gon');
if (localStorage.getItem('railMo') === '1') document.body.classList.add('rail-mo');
</script>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm sticky-top" style="background: var(--primary);">
  <div class="container">
    <!-- Nút ☰ Menu: máy tính = ghim/mở rộng dải bên trái, điện thoại = mở ngăn kéo -->
    <button type="button" id="nut-menu" class="nut-menu <?php echo $la_trang_admin ? 'd-lg-none' : ''; ?>" aria-label="Mở menu">☰<span class="chu-menu d-none d-md-inline">Menu</span></button>

    <a class="navbar-brand fw-bold fs-4" href="/food_order/index.php">😋 Ngon Mỗi Ngày</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">

      <form action="/food_order/index.php" method="GET" class="d-flex mx-lg-4 my-2 my-lg-0 flex-grow-1 position-relative" style="max-width:400px;">
        <input type="text" name="tim" id="o-tim-kiem" class="form-control form-control-sm"
               placeholder="Tìm món ăn..."
               style="<?php echo isset($_GET['tim']) && $_GET['tim'] != '' ? 'padding-right:28px;' : ''; ?>"
               value="<?php echo isset($_GET['tim']) ? htmlspecialchars($_GET['tim']) : ''; ?>">
        <?php if (isset($_GET['tim']) && $_GET['tim'] != ''): ?>
        <a href="/food_order/index.php" title="Xóa tìm kiếm"
           style="position:absolute; right:52px; top:50%; transform:translateY(-50%); color:#999; text-decoration:none; font-size:14px; line-height:1;">✕</a>
        <?php endif; ?>
        <button class="btn btn-light btn-sm ms-1" type="submit">🔍</button>
      </form>

      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a class="nav-link" href="/food_order/cart.php">
            Giỏ hàng
            <span id="badge-gio-hang" class="badge rounded-pill"
                  style="background:#fff;color:var(--primary); <?php echo $so_luong_gio>0?'':'display:none;'; ?>">
                <?php echo $so_luong_gio; ?>
            </span>
          </a>
        </li>
        <?php if (isset($_SESSION['dang_nhap'])): ?>
          <li class="nav-item">
            <a class="btn btn-light btn-sm fw-bold ms-lg-2" href="<?php echo $link_tai_khoan; ?>">
              👤 Xin chào, <?php echo $_SESSION['ho_ten']; ?>
            </a>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-light btn-sm fw-bold ms-lg-2" href="/food_order/auth/dang_nhap.php">Đăng nhập</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- ===== NGĂN KÉO MENU BÊN TRÁI (dùng trên điện thoại / màn hình nhỏ) ===== -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="menuTrai" style="width:280px;">
  <div class="offcanvas-header" style="background:var(--primary);">
    <h5 class="offcanvas-title text-white mb-0">😋 Ngon Mỗi Ngày</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body p-0">

  <?php if ($la_trang_admin): ?>
    <div class="list-group list-group-flush">
      <?php foreach ($menu_admin as $muc_ad): ?>
        <a href="/food_order/admin/<?php echo $muc_ad[0]; ?>"
           class="list-group-item list-group-item-action <?php echo $trang_chon == $muc_ad[0] ? 'active' : ''; ?>">
          <?php echo $muc_ad[1] . ' ' . $muc_ad[2]; ?>
          <?php if ($muc_ad[0] == 'don_hang.php' && $so_don_cho > 0): ?>
            <span class="badge rounded-pill float-end" style="background:var(--accent);color:var(--dark);"><?php echo $so_don_cho; ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a href="/food_order/index.php" class="list-group-item list-group-item-action">↩️ Xem trang khách</a>
      <a href="/food_order/auth/dang_xuat.php" class="list-group-item list-group-item-action text-danger">🚪 Đăng xuất</a>
    </div>

  <?php else: ?>
    <div class="px-3 pt-3 pb-2 text-muted small fw-bold">DANH MỤC MÓN ĂN</div>
    <div class="list-group list-group-flush">
      <?php foreach ($ds_dm_menu as $dm_m): ?>
        <a href="/food_order/danh_muc.php?id=<?php echo $dm_m['id']; ?>" class="list-group-item list-group-item-action">
          <?php echo ($icon_dm_menu[$dm_m['ten_danh_muc']] ?? '🍽️') . ' ' . $dm_m['ten_danh_muc']; ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="px-3 pt-4 pb-2 text-muted small fw-bold">TÀI KHOẢN</div>
    <div class="list-group list-group-flush">
      <a href="/food_order/cart.php" class="list-group-item list-group-item-action">🛒 Giỏ hàng</a>
      <?php if (isset($_SESSION['dang_nhap'])): ?>
        <?php if (!$la_admin): ?>
          <a href="/food_order/donhang/don_hang_cua_toi.php" class="list-group-item list-group-item-action">📦 Đơn hàng của tôi</a>
        <?php endif; ?>
        <a href="<?php echo $link_tai_khoan; ?>" class="list-group-item list-group-item-action">👤 <?php echo $la_admin ? 'Trang quản trị' : 'Tài khoản của tôi'; ?></a>
        <a href="/food_order/contact.php" class="list-group-item list-group-item-action">📞 Liên hệ</a>
        <a href="/food_order/auth/dang_xuat.php" class="list-group-item list-group-item-action text-danger">🚪 Đăng xuất</a>
      <?php else: ?>
        <a href="/food_order/auth/dang_nhap.php" class="list-group-item list-group-item-action">🔑 Đăng nhập</a>
        <a href="/food_order/auth/dang_ky.php" class="list-group-item list-group-item-action">📝 Đăng ký</a>
        <a href="/food_order/contact.php" class="list-group-item list-group-item-action">📞 Liên hệ</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  </div>
</div>

<?php if ($la_trang_admin): ?>
<!-- ===== SIDEBAR CỐ ĐỊNH CHO ADMIN (màn hình lớn) ===== -->
<aside class="sidebar-admin">
  <button type="button" id="nut-thu-gon" class="btn btn-sm btn-outline-secondary w-100 mb-3" title="Thu gọn / mở rộng">⇔</button>
  <?php foreach ($menu_admin as $muc_ad): ?>
    <a href="/food_order/admin/<?php echo $muc_ad[0]; ?>" title="<?php echo $muc_ad[2]; ?>"
       class="muc-menu <?php echo $trang_chon == $muc_ad[0] ? 'dang-chon' : ''; ?>">
      <span class="icon-menu"><?php echo $muc_ad[1]; ?></span>
      <span class="nhan-menu"><?php echo $muc_ad[2]; ?></span>
      <?php if ($muc_ad[0] == 'don_hang.php' && $so_don_cho > 0): ?>
        <span class="badge-menu"><?php echo $so_don_cho; ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
  <hr>
  <a href="/food_order/index.php" class="muc-menu" title="Xem trang khách">
    <span class="icon-menu">↩️</span><span class="nhan-menu">Xem trang khách</span>
  </a>
  <a href="/food_order/auth/dang_xuat.php" class="muc-menu" title="Đăng xuất">
    <span class="icon-menu">🚪</span><span class="nhan-menu">Đăng xuất</span>
  </a>
</aside>
<?php else: ?>
<!-- ===== DẢI MENU BÊN TRÁI CHO KHÁCH (màn hình lớn) ===== -->
<aside class="rail-khach">
  <a href="/food_order/index.php" title="Trang chủ" class="muc-rail <?php echo $trang_hien_tai == 'index.php' ? 'dang-chon' : ''; ?>">
    <span class="icon-rail">🏠</span><span class="nhan-rail">Trang chủ</span>
  </a>

  <div class="rail-tieu-de">DANH MỤC</div>
  <?php foreach ($ds_dm_menu as $dm_m): ?>
    <a href="/food_order/danh_muc.php?id=<?php echo $dm_m['id']; ?>" title="<?php echo htmlspecialchars($dm_m['ten_danh_muc']); ?>"
       class="muc-rail <?php echo $id_dm_dang_xem == $dm_m['id'] ? 'dang-chon' : ''; ?>">
      <span class="icon-rail"><?php echo $icon_dm_menu[$dm_m['ten_danh_muc']] ?? '🍽️'; ?></span>
      <span class="nhan-rail"><?php echo $dm_m['ten_danh_muc']; ?></span>
    </a>
  <?php endforeach; ?>

  <hr class="my-2">
  <a href="/food_order/cart.php" title="Giỏ hàng" class="muc-rail <?php echo $trang_hien_tai == 'cart.php' ? 'dang-chon' : ''; ?>">
    <span class="icon-rail">🛒</span><span class="nhan-rail">Giỏ hàng</span>
    <span id="badge-gio-hang-rail" class="badge-rail" style="<?php echo $so_luong_gio>0?'':'display:none;'; ?>"><?php echo $so_luong_gio; ?></span>
  </a>
  <?php if (isset($_SESSION['dang_nhap'])): ?>
    <?php if (!$la_admin): ?>
    <a href="/food_order/donhang/don_hang_cua_toi.php" title="Đơn hàng của tôi"
       class="muc-rail <?php echo in_array($trang_hien_tai, ['don_hang_cua_toi.php','chi_tiet_don_cua_toi.php']) ? 'dang-chon' : ''; ?>">
      <span class="icon-rail">📦</span><span class="nhan-rail">Đơn hàng của tôi</span>
    </a>
    <?php endif; ?>
    <a href="<?php echo $link_tai_khoan; ?>" title="<?php echo $la_admin ? 'Trang quản trị' : 'Tài khoản của tôi'; ?>"
       class="muc-rail <?php echo $trang_hien_tai == 'tai_khoan.php' ? 'dang-chon' : ''; ?>">
      <span class="icon-rail">👤</span><span class="nhan-rail"><?php echo $la_admin ? 'Trang quản trị' : 'Tài khoản của tôi'; ?></span>
    </a>
  <?php else: ?>
    <a href="/food_order/auth/dang_nhap.php" title="Đăng nhập" class="muc-rail">
      <span class="icon-rail">🔑</span><span class="nhan-rail">Đăng nhập</span>
    </a>
    <a href="/food_order/auth/dang_ky.php" title="Đăng ký" class="muc-rail">
      <span class="icon-rail">📝</span><span class="nhan-rail">Đăng ký</span>
    </a>
  <?php endif; ?>
  <a href="/food_order/contact.php" title="Liên hệ" class="muc-rail <?php echo $trang_hien_tai == 'contact.php' ? 'dang-chon' : ''; ?>">
    <span class="icon-rail">📞</span><span class="nhan-rail">Liên hệ</span>
  </a>
  <?php if (isset($_SESSION['dang_nhap'])): ?>
    <a href="/food_order/auth/dang_xuat.php" title="Đăng xuất" class="muc-rail">
      <span class="icon-rail">🚪</span><span class="nhan-rail">Đăng xuất</span>
    </a>
  <?php endif; ?>
</aside>

<a href="/food_order/cart.php" class="gio-hang-noi" title="Xem giỏ hàng">
    🛒
    <span id="badge-gio-hang-noi" class="badge-noi" style="<?php echo $so_luong_gio>0?'':'display:none;'; ?>">
        <?php echo $so_luong_gio; ?>
    </span>
</a>
<?php endif; ?>