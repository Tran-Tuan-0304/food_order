<?php
session_start();
if (empty($_SESSION['dang_nhap']) || empty($_SESSION['id_nguoi_dung'])) {
    header('Location: ../auth/dang_nhap.php?quay_lai=%2Ffood_order%2Fdonhang%2Fdat_hang.php');
    exit;
}

require_once __DIR__ . '/../config/ketnoi.php';
require_once __DIR__ . '/gio_hang_chung.php';
$gio = kiemTraGio($conn);
if (!$gio['mon'] || $gio['thong_bao'] || !empty($_SESSION['thong_bao_gio'])) {
    ghiThongBaoGio($gio['thong_bao']);
    header('Location: ../cart.php');
    exit;
}

$_SESSION['xac_nhan_dat_hang'] = ['ma' => bin2hex(random_bytes(24)), 'dau_gio' => dauGio($gio)];
$tong_tien = $gio['tam_tinh'];
$phi_ship = $gio['phi_ship'];
$tien_giam = $gio['tien_giam'];
$tong_thanh_toan = $gio['thanh_toan'];

$stmt = $conn->prepare('SELECT ho_ten, sdt, dia_chi FROM nguoi_dung WHERE id = ?');
$stmt->bind_param('i', $_SESSION['id_nguoi_dung']);
$stmt->execute();
$tt = $stmt->get_result()->fetch_assoc() ?? [];
$stmt->close();
$ho_ten_cu = $tt['ho_ten'] ?? '';
$sdt_cu = $tt['sdt'] ?? '';
$dia_chi_cu = $tt['dia_chi'] ?? '';
$loi_dat_hang = $_SESSION['loi_dat_hang'] ?? '';
unset($_SESSION['loi_dat_hang']);
include __DIR__ . '/../includes/header.php';
?>


<div class="container">
    <h2>📝 Thông tin đặt hàng</h2>
    <?php if ($loi_dat_hang !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= htmlspecialchars($loi_dat_hang, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

<p>
    Tạm tính: <?php echo number_format($tong_tien); ?>đ
    <br>Phí vận chuyển: <?php echo $phi_ship == 0 ? 'Miễn phí' : number_format($phi_ship).'đ'; ?>
    <?php if ($tien_giam > 0): ?>
        <br>Giảm giá: -<?php echo number_format($tien_giam); ?>đ
    <?php endif; ?>
    <br>Tổng tiền cần thanh toán: <strong class="fs-5" style="color:var(--primary);"><?php echo number_format($tong_thanh_toan); ?>đ</strong>
</p>
    <form action="xu_ly_dat_hang.php" method="POST">
    <input type="hidden" name="csrf" value="<?= maXacThucDonHang() ?>">
    <input type="hidden" name="ma_luot_dat" value="<?= $_SESSION['xac_nhan_dat_hang']['ma'] ?>">
    <div class="mb-3">
        <label class="form-label fw-bold">Họ tên</label>
        <input type="text" name="ten_khach" class="form-control" value="<?php echo htmlspecialchars($ho_ten_cu); ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label fw-bold">Số điện thoại</label>
        <input type="text" name="sdt" class="form-control" value="<?php echo htmlspecialchars($sdt_cu); ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label fw-bold">Địa chỉ giao hàng</label>
        <textarea name="dia_chi" class="form-control" required><?php echo htmlspecialchars($dia_chi_cu); ?></textarea>
    </div>

    <div class="mb-4">
        <label class="form-label fw-bold d-block">Phương thức thanh toán</label>

        <div class="form-check card p-3 mb-2 border-0 shadow-sm">
            <input class="form-check-input" type="radio" name="phuong_thuc_tt" value="cod" id="pt-cod" checked>
            <label class="form-check-label w-100" for="pt-cod">
                💵 <strong>Thanh toán khi nhận hàng (COD)</strong>
                <div class="text-muted small">Trả tiền mặt trực tiếp cho shipper khi nhận đồ ăn</div>
            </label>
        </div>

        <div class="form-check card p-3 border-0 shadow-sm">
            <input class="form-check-input" type="radio" name="phuong_thuc_tt" value="chuyen_khoan" id="pt-ck">
            <label class="form-check-label w-100" for="pt-ck">
                🏦 <strong>Chuyển khoản ngân hàng</strong>
                <div class="text-muted small">Quét mã QR để chuyển khoản sau khi đặt hàng thành công</div>
            </label>
        </div>
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2 fw-bold">Xác nhận đặt hàng</button>
</form>
</div>

<?php include '../includes/footer.php'; ?>