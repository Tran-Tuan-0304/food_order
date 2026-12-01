<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['dang_nhap'])) {
    echo json_encode(['thanh_cong' => false, 'loi' => 'Vui lòng đăng nhập để thêm món.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/ketnoi.php';
require_once __DIR__ . '/gio_hang_chung.php';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$them = filter_input(INPUT_POST, 'so_luong', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($them === null) $them = 1;
$mon = $id && $them ? (docMonGio($conn, [$id])[$id] ?? null) : null;

if (!conBanMon($mon)) {
    echo json_encode(['thanh_cong' => false, 'loi' => 'Món không còn bán hoặc số lượng không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$cu = $_SESSION['gio_hang'][$id] ?? null;
$so_luong = (int) ($cu['so_luong'] ?? 0) + $them;
if ($cu !== null && (int) $cu['gia'] !== (int) $mon['gia']) {
    ghiThongBaoGio([$mon['ten_mon'] . ' đã được cập nhật theo giá mới ' . number_format($mon['gia']) . 'đ.']);
}
$_SESSION['gio_hang'][$id] = dongGioTheoMon($mon, $so_luong);
echo json_encode([
    'thanh_cong' => true,
    'so_luong_gio' => array_sum(array_column($_SESSION['gio_hang'], 'so_luong')),
]);
