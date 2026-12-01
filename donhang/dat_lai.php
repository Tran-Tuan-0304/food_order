<?php
session_start();
require_once __DIR__ . '/gio_hang_chung.php';

if (!hopLePostDonHang()) {
    http_response_code(403);
    exit('Biểu mẫu không hợp lệ.');
}
if (empty($_SESSION['dang_nhap']) || empty($_SESSION['id_nguoi_dung'])) {
    header('Location: ../auth/dang_nhap.php');
    exit;
}

$id_don = filter_input(INPUT_POST, 'id_don', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id_don) {
    header('Location: don_hang_cua_toi.php');
    exit;
}

require_once __DIR__ . '/../config/ketnoi.php';
$id_nguoi_dung = (int) $_SESSION['id_nguoi_dung'];
$stmt = $conn->prepare(
    'SELECT ct.id_mon, ct.so_luong, ct.don_gia, m.id, m.ten_mon, m.gia, m.hinh_anh, m.con_hang
     FROM don_hang d JOIN chi_tiet_don_hang ct ON ct.id_don_hang = d.id
     LEFT JOIN mon_an m ON m.id = ct.id_mon
     WHERE d.id = ? AND d.id_nguoi_dung = ?'
);
$stmt->bind_param('ii', $id_don, $id_nguoi_dung);
$stmt->execute();
$chi_tiet = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
if (!$chi_tiet) {
    header('Location: don_hang_cua_toi.php');
    exit;
}

$thong_bao = [];
$dem = 0;
foreach ($chi_tiet as $mon) {
    $id = (int) $mon['id_mon'];
    $so_luong = (int) $mon['so_luong'];
    if ($mon['id'] === null || !conBanMon($mon) || $so_luong < 1) {
        $thong_bao[] = 'Bỏ qua ' . ($mon['ten_mon'] ?? ('món #' . $id)) . ' vì hiện không còn bán.';
        continue;
    }
    if ((int) $mon['don_gia'] !== (int) $mon['gia']) {
        $thong_bao[] = $mon['ten_mon'] . ' được thêm với giá hiện tại ' . number_format($mon['gia']) . 'đ.';
    }
    $so_luong += (int) ($_SESSION['gio_hang'][$id]['so_luong'] ?? 0);
    $_SESSION['gio_hang'][$id] = dongGioTheoMon($mon, $so_luong);
    $dem++;
}
if ($dem > 0) array_unshift($thong_bao, 'Đã thêm ' . $dem . ' dòng món từ đơn cũ vào giỏ. Vui lòng kiểm tra lại trước khi đặt.');
ghiThongBaoGio($thong_bao);
header('Location: ../cart.php');
exit;
