<?php
session_start();
require_once __DIR__ . '/gio_hang_chung.php';

if (!hopLePostDonHang()) {
    http_response_code(403);
    exit('Biểu mẫu không hợp lệ. Vui lòng mở lại trang đặt hàng.');
}

if (empty($_SESSION['dang_nhap']) || empty($_SESSION['id_nguoi_dung'])) {
    header('Location: ../auth/dang_nhap.php');
    exit;
}

$id_nguoi_dung = (int) $_SESSION['id_nguoi_dung'];
$ten_khach = trim(is_string($_POST['ten_khach'] ?? null) ? $_POST['ten_khach'] : '');
$sdt = trim(is_string($_POST['sdt'] ?? null) ? $_POST['sdt'] : '');
$dia_chi = trim(is_string($_POST['dia_chi'] ?? null) ? $_POST['dia_chi'] : '');
$phuong_thuc_tt = $_POST['phuong_thuc_tt'] ?? 'cod';

if ($ten_khach === '' || $sdt === '' || $dia_chi === '' ||
    !in_array($phuong_thuc_tt, ['cod', 'chuyen_khoan'], true)) {
    $_SESSION['loi_dat_hang'] = 'Vui lòng kiểm tra thông tin giao hàng và phương thức thanh toán.';
    header('Location: dat_hang.php');
    exit;
}

$xac_nhan = $_SESSION['xac_nhan_dat_hang'] ?? null;
unset($_SESSION['xac_nhan_dat_hang']);
if ($xac_nhan === null || !is_string($_POST['ma_luot_dat'] ?? null)
    || !hash_equals($xac_nhan['ma'], $_POST['ma_luot_dat'])) {
    ghiThongBaoGio(['Vui lòng kiểm tra lại giỏ hàng trước khi xác nhận đơn.']);
    header('Location: ../cart.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../config/ketnoi.php';

try {
    $conn->begin_transaction();
    $gio = kiemTraGio($conn, true);
    if (!$gio['mon'] || !hash_equals($xac_nhan['dau_gio'], dauGio($gio))) {
        $conn->rollback();
        ghiThongBaoGio(array_merge($gio['thong_bao'], ['Giỏ hàng đã thay đổi. Vui lòng xem lại và xác nhận đơn lần nữa.']));
        header('Location: ../cart.php');
        exit;
    }

    $tong = $gio['thanh_toan'];
    $id_voucher = $gio['id_voucher'];
    $tien_giam = $gio['tien_giam'];
    $phi_ship = $gio['phi_ship'];

    $stmt = $conn->prepare(
        'INSERT INTO don_hang (id_nguoi_dung, ten_khach, sdt, dia_chi_giao, tong_tien, id_ma_giam_gia,
         tien_giam, phi_ship, phuong_thuc_tt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('isssdidds', $id_nguoi_dung, $ten_khach, $sdt, $dia_chi, $tong, $id_voucher, $tien_giam, $phi_ship, $phuong_thuc_tt);
    $stmt->execute();
    $id_don = $conn->insert_id;
    $stmt->close();

    $stmt = $conn->prepare('INSERT INTO chi_tiet_don_hang (id_don_hang, id_mon, so_luong, don_gia) VALUES (?, ?, ?, ?)');
    foreach ($gio['mon'] as $id_mon => $mon) {
        $stmt->bind_param('iiid', $id_don, $id_mon, $mon['so_luong'], $mon['gia']);
        $stmt->execute();
    }
    $stmt->close();

    $stmt = $conn->prepare('UPDATE nguoi_dung SET sdt = ?, dia_chi = ? WHERE id = ?');
    $stmt->bind_param('ssi', $sdt, $dia_chi, $id_nguoi_dung);
    $stmt->execute();
    $stmt->close();

    if ($id_voucher !== null) {
        $stmt = $conn->prepare('UPDATE ma_giam_gia SET so_luong = so_luong - 1 WHERE id = ? AND so_luong > 0');
        $stmt->bind_param('i', $id_voucher);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('Voucher quota changed during checkout');
        $stmt->close();
    }

    $stmt = $conn->prepare("INSERT INTO lich_su_don_hang (id_don_hang, trang_thai, ghi_chu)
        VALUES (?, 'cho_xac_nhan', 'Đơn hàng đã được đặt, đang chờ quán xác nhận')");
    $stmt->bind_param('i', $id_don);
    $stmt->execute();
    $stmt->close();
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Không lưu được đơn hàng: ' . $e->getMessage());
    $_SESSION['loi_dat_hang'] = 'Chưa lưu được đơn hàng. Giỏ hàng vẫn còn, bạn có thể thử lại.';
    header('Location: dat_hang.php');
    exit;
}

unset($_SESSION['gio_hang'], $_SESSION['voucher']);
header('Location: thanh_cong.php?id=' . $id_don);
exit;
