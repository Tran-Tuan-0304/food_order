<?php
require_once __DIR__ . '/../config/ham_dung_chung.php';

function docMonGio(mysqli $conn, array $ids, bool $khoa = false): array
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) return [];

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT id, ten_mon, gia, hinh_anh, con_hang FROM mon_an WHERE id IN ($placeholders) ORDER BY id";
    $stmt = $conn->prepare($sql . ($khoa ? ' FOR UPDATE' : ''));
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $ds = [];
    while ($mon = $result->fetch_assoc()) $ds[(int) $mon['id']] = $mon;
    $stmt->close();
    return $ds;
}

function conBanMon(?array $mon): bool
{
    return $mon !== null && (!isset($mon['con_hang']) || (int) $mon['con_hang'] !== 0);
}

function dongGioTheoMon(array $mon, int $so_luong): array
{
    return [
        'ten_mon' => $mon['ten_mon'],
        'gia' => (int) $mon['gia'],
        'so_luong' => $so_luong,
        'hinh_anh' => $mon['hinh_anh'],
    ];
}

function kiemTraGio(mysqli $conn, bool $khoa = false): array
{
    $gio = $_SESSION['gio_hang'] ?? [];
    $mon_hien_tai = docMonGio($conn, array_keys($gio), $khoa);
    $gio_moi = [];
    $thong_bao = [];
    $tam_tinh = 0;
    foreach ($gio as $id => $dong) {
        $mon = $mon_hien_tai[$id] ?? null;
        if (!conBanMon($mon)) {
            $thong_bao[] = 'Đã bỏ khỏi giỏ: ' . $dong['ten_mon'] . ' hiện không còn bán.';
            continue;
        }
        $so_luong = (int) $dong['so_luong'];
        if ($so_luong < 1) {
            $thong_bao[] = 'Đã bỏ số lượng không hợp lệ của món ' . $mon['ten_mon'] . '.';
            continue;
        }
        $gia_moi = (int) $mon['gia'];
        if ((int) $dong['gia'] !== $gia_moi) {
            $thong_bao[] = $mon['ten_mon'] . ' đổi giá từ ' . number_format($dong['gia'])
                . 'đ thành ' . number_format($gia_moi) . 'đ.';
        }
        $gio_moi[$id] = dongGioTheoMon($mon, $so_luong);
        $tam_tinh += $gia_moi * $so_luong;
    }

    $_SESSION['gio_hang'] = $gio_moi;
    $voucher = null;
    $voucher_cu = $_SESSION['voucher'] ?? null;
    if ($voucher_cu !== null) {
        $stmt = $conn->prepare('SELECT * FROM ma_giam_gia WHERE id = ?' . ($khoa ? ' FOR UPDATE' : ''));
        $stmt->bind_param('i', $voucher_cu['id']);
        $stmt->execute();
        $ma = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($gio_moi && $ma && (int) $ma['kich_hoat'] === 1 && (int) $ma['so_luong'] > 0
            && ($ma['han_dung'] === null || $ma['han_dung'] >= date('Y-m-d'))
            && $tam_tinh >= (int) $ma['don_toi_thieu']) {
            $giam = (int) $ma['gia_tri'];
            if ($ma['loai'] === 'phan_tram') {
                $giam = (int) round($tam_tinh * $giam / 100);
                if ($ma['giam_toi_da'] !== null) $giam = min($giam, (int) $ma['giam_toi_da']);
            }
            $voucher = ['id' => (int) $ma['id'], 'ma' => $ma['ma'], 'tien_giam' => max(0, min($giam, $tam_tinh))];
            if ($voucher['tien_giam'] !== (int) $voucher_cu['tien_giam']) {
                $thong_bao[] = 'Số tiền giảm đã cập nhật theo giỏ hàng hiện tại.';
            }
        } else {
            $thong_bao[] = 'Mã giảm giá ' . $voucher_cu['ma'] . ' không còn áp dụng cho giỏ hàng này.';
        }
        if ($voucher === null) unset($_SESSION['voucher']);
        else $_SESSION['voucher'] = $voucher;
    }

    $phi_ship = $gio_moi ? tinhPhiShip($tam_tinh) : 0;
    $tien_giam = $voucher['tien_giam'] ?? 0;
    return [
        'mon' => $gio_moi,
        'tam_tinh' => $tam_tinh,
        'phi_ship' => $phi_ship,
        'tien_giam' => $tien_giam,
        'thanh_toan' => $tam_tinh + $phi_ship - $tien_giam,
        'id_voucher' => $voucher['id'] ?? null,
        'thong_bao' => $thong_bao,
    ];
}

function dauGio(array $gio): string
{
    $dong = [];
    foreach ($gio['mon'] as $id => $mon) $dong[$id] = [$mon['gia'], $mon['so_luong']];
    ksort($dong);
    return hash('sha256', serialize([$dong, $gio['phi_ship'], $gio['id_voucher'], $gio['tien_giam']]));
}

function ghiThongBaoGio(array $thong_bao): void
{
    $_SESSION['thong_bao_gio'] = array_merge($_SESSION['thong_bao_gio'] ?? [], $thong_bao);
}

function maXacThucDonHang(): string
{
    return $_SESSION['csrf_don_hang'] ??= bin2hex(random_bytes(32));
}

function hopLePostDonHang(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_SESSION['csrf_don_hang'], $_POST['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf_don_hang'], $_POST['csrf']);
}
