<?php
session_start();
require_once __DIR__ . '/../config/ketnoi.php';
require_once __DIR__ . '/gio_hang_chung.php';

if (!isset($_SESSION['dang_nhap'])) {
    header("Location: ../auth/dang_nhap.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: don_hang_cua_toi.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM don_hang WHERE id = ? AND id_nguoi_dung = ?");
$stmt->bind_param("ii", $id, $_SESSION['id_nguoi_dung']);
$stmt->execute();
$don = $stmt->get_result()->fetch_assoc();

if (!$don) {
    header("Location: don_hang_cua_toi.php");
    exit;
}

// Thêm mon_an.hinh_anh vào câu truy vấn để hiển thị ảnh từng món
$stmt2 = $conn->prepare("
    SELECT chi_tiet_don_hang.*, mon_an.ten_mon, mon_an.hinh_anh
    FROM chi_tiet_don_hang 
    JOIN mon_an ON chi_tiet_don_hang.id_mon = mon_an.id 
    WHERE id_don_hang = ?
");
$stmt2->bind_param("i", $id);
$stmt2->execute();
$chi_tiet = $stmt2->get_result();

$stmt3 = $conn->prepare("SELECT * FROM lich_su_don_hang WHERE id_don_hang = ? ORDER BY thoi_gian ASC, id ASC");
$stmt3->bind_param("i", $id);
$stmt3->execute();
$lich_su = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
$moc_trang_thai = [];
foreach ($lich_su as $dong) $moc_trang_thai[$dong['trang_thai']] = $dong['thoi_gian'];
$moc_trang_thai['cho_xac_nhan'] ??= $don['ngay_dat'];
$buoc = ['cho_xac_nhan', 'da_nhan', 'dang_lam', 'dang_giao', 'hoan_thanh'];
$vi_tri = array_search($don['trang_thai'], $buoc, true);
include __DIR__ . '/../includes/header.php';

function tenTrangThai2($ma) {
    $ds = ['cho_xac_nhan'=>'Chờ quán xác nhận','da_nhan'=>'Quán đã nhận đơn','dang_lam'=>'Đang chuẩn bị món','dang_giao'=>'Đang giao','hoan_thanh'=>'Hoàn thành','da_huy'=>'Đã hủy'];
    return $ds[$ma] ?? $ma;
}
function mauTrangThai2($ma) {
    $ds = ['cho_xac_nhan'=>'warning','da_nhan'=>'info','dang_lam'=>'primary','dang_giao'=>'success','hoan_thanh'=>'success','da_huy'=>'secondary'];
    return $ds[$ma] ?? 'secondary';
}
?>

<div class="container my-4">
    <a href="don_hang_cua_toi.php" class="btn btn-outline-secondary btn-sm mb-3">← Quay lại danh sách</a>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h2 class="fw-bold mb-0">Đơn hàng #<?php echo $don['id']; ?></h2>
        <span class="badge bg-<?php echo mauTrangThai2($don['trang_thai']); ?> fs-6 px-3 py-2">
            <?php echo tenTrangThai2($don['trang_thai']); ?>
        </span>
    </div>

    <div class="row g-4">
        <div class="col-md-7">
            <!-- Danh sách món ăn kèm ảnh -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">🍽️ Món đã đặt</h5>
                    <?php while ($mon = $chi_tiet->fetch_assoc()):
                        $anh = !empty($mon['hinh_anh']) ? $mon['hinh_anh'] : 'no-image.jpg';
                    ?>
                    <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                        <img src="../assets/img/<?php echo $anh; ?>" style="width:55px;height:55px;object-fit:cover;border-radius:8px;">
                        <div class="flex-grow-1">
                            <div class="fw-bold"><?php echo $mon['ten_mon']; ?></div>
                            <div class="text-muted small"><?php echo number_format($mon['don_gia']); ?>đ × <?php echo $mon['so_luong']; ?></div>
                        </div>
                        <div class="fw-bold"><?php echo number_format($mon['don_gia'] * $mon['so_luong']); ?>đ</div>
                    </div>
                    <?php endwhile; ?>

                    <div class="d-flex justify-content-between pt-3 mt-2">
                        <span>Phí vận chuyển</span>
                        <span><?php echo $don['phi_ship'] == 0 ? 'Miễn phí' : number_format($don['phi_ship']).'đ'; ?></span>
                    </div>
                    <?php if ($don['tien_giam'] > 0): ?>
                    <div class="d-flex justify-content-between" style="color:var(--secondary);">
                        <span>Giảm giá</span>
                        <span>-<?php echo number_format($don['tien_giam']); ?>đ</span>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fw-bold fs-5 mt-2 pt-2 border-top">
                        <span>Tổng cộng</span>
                        <span style="color:var(--primary);"><?php echo number_format($don['tong_tien']); ?>đ</span>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">🕒 Tiến độ đơn hàng</h5>
                    <?php if ($don['trang_thai'] === 'da_huy'): ?>
                        <div class="alert alert-secondary">
                            Đơn hàng đã bị hủy.
                            <?php if (isset($moc_trang_thai['da_huy'])): ?>
                                <?= date('d/m/Y H:i', strtotime($moc_trang_thai['da_huy'])) ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <ol class="list-group list-group-numbered list-group-flush">
                        <?php foreach ($buoc as $i => $ma):
                            $da_qua = isset($moc_trang_thai[$ma]) || ($vi_tri !== false && $i < $vi_tri);
                        ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="me-auto <?= $da_qua || $i === $vi_tri ? 'fw-bold' : 'text-muted' ?>">
                                    <?= tenTrangThai2($ma) ?>
                                </span>
                                <?php if (isset($moc_trang_thai[$ma])): ?>
                                    <time class="text-muted small"><?= date('d/m/Y H:i', strtotime($moc_trang_thai[$ma])) ?></time>
                                <?php elseif ($i === $vi_tri): ?>
                                    <span class="badge bg-primary">Hiện tại</span>
                                <?php elseif ($da_qua): ?>
                                    <span class="text-muted small">Chưa có thời gian ghi nhận</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <?php if ($lich_su): ?>
                        <details class="mt-3">
                            <summary class="fw-bold">Xem lịch sử cập nhật</summary>
                            <ul class="small text-muted mt-2 mb-0">
                                <?php foreach ($lich_su as $dong): ?>
                                    <li><?= date('d/m/Y H:i', strtotime($dong['thoi_gian'])) ?> — <?= htmlspecialchars($dong['ghi_chu'] ?? '', ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <!-- Địa chỉ giao hàng -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">📍 Giao đến</h5>
                    <p class="mb-0"><?php echo htmlspecialchars($don['dia_chi_giao']); ?></p>
                </div>
            </div>

            <!-- Thanh toán -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">💳 Thanh toán</h5>
                    <p class="mb-1"><?php echo $don['phuong_thuc_tt'] == 'chuyen_khoan' ? '🏦 Chuyển khoản ngân hàng' : '💵 Tiền mặt khi nhận hàng (COD)'; ?></p>
                    <?php if ($don['phuong_thuc_tt'] == 'chuyen_khoan'): ?>
                        <p class="mb-0">
                            Trạng thái:
                            <?php if ($don['trang_thai_tt'] == 'da_thanh_toan'): ?>
                                <span class="badge bg-success">Đã thanh toán</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Chưa thanh toán</span>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($don['ten_shipper'])): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">🛵 Shipper phụ trách</h5>
                    <p class="mb-1"><strong>Tên:</strong> <?php echo htmlspecialchars($don['ten_shipper']); ?></p>
                    <p class="mb-0"><strong>SĐT:</strong> <?php echo htmlspecialchars($don['sdt_shipper']); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <form method="post" action="dat_lai.php" class="mb-3">
                <input type="hidden" name="csrf" value="<?= maXacThucDonHang() ?>">
                <input type="hidden" name="id_don" value="<?= (int) $don['id'] ?>">
                <button type="submit" class="btn btn-brand w-100">Đặt lại các món còn bán</button>
            </form>
            <?php if ($don['trang_thai'] == 'cho_xac_nhan'): ?>
                <a href="huy_don.php?id=<?php echo $don['id']; ?>" class="btn btn-outline-danger w-100" onclick="return confirm('Hủy đơn hàng này?')">Hủy đơn</a>
            <?php else: ?>
                <button class="btn btn-outline-danger w-100" disabled>Hủy đơn</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>