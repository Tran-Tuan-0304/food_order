<?php if (!empty($la_trang_admin)): ?>
<footer class="text-center py-3 text-muted border-top mt-5 small">
    Trang quản trị — Ngon Mỗi Ngày
</footer>

<?php else: ?>
<footer class="mt-5 pt-5 pb-4 border-top" style="background:#fff;">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <h5 class="fw-bold" style="color:var(--primary);">😋 Ngon Mỗi Ngày</h5>
        <p class="text-muted small mb-1">Đặt đồ ăn online nhanh, ngon, giao tận nơi.</p>
        <p class="text-muted small mb-0">🕒 Mở cửa 8:00 – 22:00 mỗi ngày</p>
      </div>
      <div class="col-6 col-md-4">
        <h6 class="fw-bold mb-3">Khám phá</h6>
        <ul class="list-unstyled small mb-0">
          <li class="mb-2"><a href="/food_order/index.php" class="text-decoration-none text-muted">Trang chủ</a></li>
          <li class="mb-2"><a href="/food_order/cart.php" class="text-decoration-none text-muted">Giỏ hàng</a></li>
          <?php if (isset($_SESSION['dang_nhap'])): ?>
            <li class="mb-2"><a href="<?php echo $link_tai_khoan; ?>" class="text-decoration-none text-muted">Tài khoản</a></li>
          <?php else: ?>
            <li class="mb-2"><a href="/food_order/auth/dang_nhap.php" class="text-decoration-none text-muted">Đăng nhập</a></li>
          <?php endif; ?>
          <li class="mb-2"><a href="/food_order/contact.php" class="text-decoration-none text-muted">📞 Liên hệ</a></li>
        </ul>
      </div>
      <div class="col-6 col-md-4">
        <h6 class="fw-bold mb-3">Chính sách</h6>
        <ul class="list-unstyled small text-muted mb-0">
          <li class="mb-2">🚚 Miễn phí ship cho đơn đạt mức tối thiểu</li>
          <li class="mb-2">💳 Thanh toán COD hoặc chuyển khoản QR</li>
          <li class="mb-2">↩️ Hủy đơn khi đang chờ quán xác nhận</li>
        </ul>
      </div>
    </div>
  </div>
</footer>
<?php endif; ?>

<button id="btn-len-dau" title="Lên đầu trang">↑</button>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>

<script>
// Nút lên đầu trang
const btnLenDau = document.getElementById('btn-len-dau');
window.addEventListener('scroll', function() {
    btnLenDau.style.display = window.scrollY > 300 ? 'flex' : 'none';
});
btnLenDau.addEventListener('click', function() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
});

// Nút ☰ Menu: màn hình lớn ghim/mở rộng dải bên trái, màn hình nhỏ mở ngăn kéo
const nutMenu = document.getElementById('nut-menu');
if (nutMenu) {
    nutMenu.addEventListener('click', function() {
        if (window.innerWidth >= 992 && document.body.classList.contains('co-rail')) {
            const dangMo = document.body.classList.toggle('rail-mo');
            localStorage.setItem('railMo', dangMo ? '1' : '0');
        } else {
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('menuTrai')).toggle();
        }
    });
}

// Thu gọn / mở rộng sidebar admin
const nutThuGon = document.getElementById('nut-thu-gon');
if (nutThuGon) {
    nutThuGon.addEventListener('click', function() {
        const dangThuGon = document.body.classList.toggle('sidebar-thu-gon');
        localStorage.setItem('sbThuGon', dangThuGon ? '1' : '0');
    });
}

// Banner tự chạy (nếu trang có banner)
let slideHienTai = 0;
const slides = document.querySelectorAll('.banner-slide');
const dots = document.querySelectorAll('.dot');
function chuyenSlide() {
    if (slides.length === 0) return;
    slides[slideHienTai].classList.remove('active');
    dots[slideHienTai].classList.remove('active');
    slideHienTai = (slideHienTai + 1) % slides.length;
    slides[slideHienTai].classList.add('active');
    dots[slideHienTai].classList.add('active');
}
if (slides.length > 0) setInterval(chuyenSlide, 4000);

// AJAX thêm giỏ hàng - cập nhật số trên mọi chỗ hiển thị giỏ hàng
const daDangNhap = <?php echo isset($_SESSION['dang_nhap']) ? 'true' : 'false'; ?>;

document.querySelectorAll('.btn-them-gio').forEach(function(nut) {
    nut.addEventListener('click', function() {
        if (!daDangNhap) {
            const trangHienTai = window.location.pathname + window.location.search;
            window.location.href = '/food_order/auth/dang_nhap.php'
                + '?quay_lai=' + encodeURIComponent(trangHienTai)
                + '&loi=' + encodeURIComponent('Vui lòng đăng nhập để thêm món vào giỏ hàng');
            return;
        }

        const idMon = this.dataset.id;
        const nutBamHienTai = this;
        let soLuong = 1;
        if (this.dataset.qtyInput) {
            soLuong = parseInt(document.getElementById(this.dataset.qtyInput).value) || 1;
        }

        nutBamHienTai.disabled = true;
        fetch('/food_order/donhang/ajax_them_gio_hang.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + idMon + '&so_luong=' + soLuong
        })
        .then(response => response.json())
        .then(data => {
            if (!data.thanh_cong) {
                alert(data.loi || 'Chưa thêm được món vào giỏ.');
                return;
            }
            const badges = [
                ['badge-gio-hang', 'inline-block'],
                ['badge-gio-hang-di-dong', 'inline-block'],
                ['badge-gio-hang-noi', 'flex']
            ];
            badges.forEach(([id, display]) => {
                const badge = document.getElementById(id);
                if (badge) {
                    badge.textContent = data.so_luong_gio;
                    badge.style.display = display;
                }
            });

            if (!nutBamHienTai.dataset.nhanGoc) {
                nutBamHienTai.dataset.nhanGoc = nutBamHienTai.textContent.trim();
            }
            nutBamHienTai.textContent = 'Đã thêm ✓';
            setTimeout(() => { nutBamHienTai.textContent = nutBamHienTai.dataset.nhanGoc; }, 1000);
        })
        .catch(() => alert('Không kết nối được. Vui lòng thử thêm món lại.'))
        .finally(() => { nutBamHienTai.disabled = false; });
    });
});

// Tự động quay về trang chủ khi xóa hết chữ trong ô tìm kiếm
const oTimKiem = document.getElementById('o-tim-kiem');
if (oTimKiem) {
    const gtriBanDau = oTimKiem.value;
    oTimKiem.addEventListener('input', function() {
        if (this.value.trim() === '' && gtriBanDau !== '') {
            window.location.href = '/food_order/index.php';
        }
    });
}
</script>
</body>
</html>