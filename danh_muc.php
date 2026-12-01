<?php
include 'config/ketnoi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM danh_muc WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$danhmuc = $stmt->get_result()->fetch_assoc();

if (!$danhmuc) {
    header("Location: index.php");
    exit;
}

$loc_con_hang = ($_GET['con_hang'] ?? '') === '1';
$loc_giam_gia = ($_GET['giam_gia'] ?? '') === '1';
$sql = 'SELECT * FROM mon_an WHERE id_danh_muc = ?';
if ($loc_con_hang) $sql .= ' AND (con_hang IS NULL OR con_hang <> 0)';
if ($loc_giam_gia) $sql .= ' AND gia_goc > gia';
$stmt2 = $conn->prepare($sql . ' ORDER BY id');
$stmt2->bind_param("i", $id);
$stmt2->execute();
$ds_mon = $stmt2->get_result();
include 'includes/header.php';
?>

<div class="container my-4">

    <nav class="mb-3">
        <a href="index.php" class="text-decoration-none text-muted">Trang chủ</a>
        <span class="text-muted"> / </span>
        <span class="fw-bold"><?php echo htmlspecialchars($danhmuc['ten_danh_muc'], ENT_QUOTES, 'UTF-8'); ?></span>
    </nav>

    <h2 class="fw-bold mb-4"><?php echo htmlspecialchars($danhmuc['ten_danh_muc'], ENT_QUOTES, 'UTF-8'); ?></h2>

    <form method="get" class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <input type="hidden" name="id" value="<?= $id ?>">
        <label class="form-check mb-0">
            <input type="checkbox" name="con_hang" value="1" class="form-check-input" <?= $loc_con_hang ? 'checked' : '' ?>>
            Còn hàng
        </label>
        <label class="form-check mb-0">
            <input type="checkbox" name="giam_gia" value="1" class="form-check-input" <?= $loc_giam_gia ? 'checked' : '' ?>>
            Đang giảm giá
        </label>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Lọc món</button>
        <?php if ($loc_con_hang || $loc_giam_gia): ?>
            <a href="danh_muc.php?id=<?= $id ?>" class="small">Bỏ lọc</a>
        <?php endif; ?>
    </form>

    <?php if ($ds_mon->num_rows == 0): ?>
        <p class="text-muted">Không có món phù hợp trong danh mục này.</p>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            <?php while ($mon = $ds_mon->fetch_assoc()): ?>
                <?php include 'includes/the_mon_an.php'; ?>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>