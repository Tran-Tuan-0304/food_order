<?php
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: index.php');
    exit;
}

require __DIR__ . '/config/ketnoi.php';

$stmt = $conn->prepare(
    'SELECT mon_an.id, mon_an.ten_mon, mon_an.hinh_anh, mon_an.gia, mon_an.gia_goc,
            mon_an.mo_ta, mon_an.con_hang, mon_an.id_danh_muc, danh_muc.ten_danh_muc
     FROM mon_an JOIN danh_muc ON mon_an.id_danh_muc = danh_muc.id
     WHERE mon_an.id = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$mon_chi_tiet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mon_chi_tiet) {
    header('Location: index.php');
    exit;
}

$thoat_html = static fn ($gia_tri) => htmlspecialchars((string) $gia_tri, ENT_QUOTES, 'UTF-8');
$dinh_dang_gia = static fn ($gia_tri) => number_format($gia_tri, 0, ',', '.') . ' ₫';

$ten_mon = $thoat_html($mon_chi_tiet['ten_mon']);
$ten_danh_muc = $thoat_html($mon_chi_tiet['ten_danh_muc']);
$id_danh_muc = (int) $mon_chi_tiet['id_danh_muc'];
$anh = $thoat_html($mon_chi_tiet['hinh_anh'] ?: 'no-image.jpg');
$gia = (float) $mon_chi_tiet['gia'];
$gia_goc = (float) $mon_chi_tiet['gia_goc'];
$co_giam_gia = $gia_goc > $gia;
$phan_tram_giam = $co_giam_gia ? round((1 - $gia / $gia_goc) * 100) : 0;
$het_hang = isset($mon_chi_tiet['con_hang']) && (int) $mon_chi_tiet['con_hang'] === 0;

$stmt = $conn->prepare(
    'SELECT id, ten_mon, hinh_anh, gia FROM mon_an
     WHERE id_danh_muc = ? AND id != ? ORDER BY id LIMIT 4'
);
$stmt->bind_param('ii', $id_danh_muc, $id);
$stmt->execute();
$mon_lien_quan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <nav class="mb-3" aria-label="Đường dẫn">
        <a href="index.php" class="text-decoration-none text-muted">Trang chủ</a>
        <span class="text-muted"> / </span>
        <a href="danh_muc.php?id=<?= $id_danh_muc ?>" class="text-decoration-none text-muted"><?= $ten_danh_muc ?></a>
        <span class="text-muted"> / </span>
        <span class="fw-bold" aria-current="page"><?= $ten_mon ?></span>
    </nav>

    <div class="row g-4">
        <div class="col-md-5">
            <img src="assets/img/<?= $anh ?>" alt="<?= $ten_mon ?>"
                 class="img-fluid rounded shadow-sm w-100" style="aspect-ratio:1/1;object-fit:cover;">
        </div>

        <div class="col-md-7">
            <span class="badge rounded-pill mb-2" style="background:var(--secondary);"><?= $ten_danh_muc ?></span>
            <h2 class="fw-bold"><?= $ten_mon ?></h2>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="fw-bold fs-3" style="color:var(--primary);"
                      id="gia-mon" data-gia="<?= $thoat_html($gia) ?>"><?= $dinh_dang_gia($gia) ?></span>
                <?php if ($co_giam_gia): ?>
                    <del class="text-muted fs-5"><?= $dinh_dang_gia($gia_goc) ?></del>
                    <span class="badge badge-giam">-<?= $phan_tram_giam ?>%</span>
                <?php endif; ?>
            </div>

            <p class="text-muted"><?= nl2br($thoat_html($mon_chi_tiet['mo_ta'] ?? '')) ?></p>
            <hr>

            <?php if ($het_hang): ?>
                <button type="button" class="btn btn-secondary btn-lg px-5" disabled>Hết hàng</button>
            <?php else: ?>
                <label class="fw-bold mb-2 d-block" for="so-luong-input">Số lượng</label>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <div class="btn-group" role="group" aria-label="Chọn số lượng">
                        <button type="button" class="btn btn-outline-secondary" id="giam-so-luong"
                                aria-label="Giảm số lượng" disabled>−</button>
                        <input type="text" id="so-luong-input" value="1" class="form-control text-center"
                               style="width:60px;" readonly>
                        <button type="button" class="btn btn-outline-secondary" id="tang-so-luong"
                                aria-label="Tăng số lượng">+</button>
                    </div>
                    <span class="text-muted">Tạm tính <strong class="ms-1 text-dark" id="tam-tinh-mon"
                        aria-live="polite"><?= $dinh_dang_gia($gia) ?></strong></span>
                </div>
                <button type="button" class="btn btn-brand btn-lg px-5 btn-them-gio"
                        data-id="<?= $id ?>" data-qty-input="so-luong-input">🛒 Thêm vào giỏ</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($mon_lien_quan): ?>
        <h4 class="fw-bold mt-5 mb-3">Món khác cùng danh mục</h4>
        <div class="row row-cols-2 row-cols-md-4 g-3">
            <?php foreach ($mon_lien_quan as $lq): ?>
                <div class="col">
                    <a href="mon_chi_tiet.php?id=<?= (int) $lq['id'] ?>" class="text-decoration-none">
                        <div class="card h-100 shadow-sm border-0">
                            <img src="assets/img/<?= $thoat_html($lq['hinh_anh'] ?: 'no-image.jpg') ?>"
                                 alt="" loading="lazy" class="card-img-top" style="height:120px;object-fit:cover;">
                            <div class="card-body p-2">
                                <p class="small fw-bold mb-1" style="color:var(--dark);"><?= $thoat_html($lq['ten_mon']) ?></p>
                                <p class="small mb-0" style="color:var(--primary);"><?= $dinh_dang_gia($lq['gia']) ?></p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$het_hang): ?>
<script>
(() => {
    const gia = Number(document.getElementById('gia-mon').dataset.gia);
    const soLuong = document.getElementById('so-luong-input');
    const giam = document.getElementById('giam-so-luong');
    const tang = document.getElementById('tang-so-luong');
    const tamTinh = document.getElementById('tam-tinh-mon');
    const dinhDang = new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 0});

    function doiSoLuong(delta) {
        const giaTri = Math.max(1, Number(soLuong.value) + delta);
        soLuong.value = giaTri;
        giam.disabled = giaTri === 1;
        tamTinh.textContent = dinhDang.format(gia * giaTri) + ' ₫';
    }

    giam.addEventListener('click', () => doiSoLuong(-1));
    tang.addEventListener('click', () => doiSoLuong(1));
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
