# Beauty Spa - Giỏ hàng & Thanh toán WooCommerce (bản đã tích hợp)

## Cài đặt
1. Sao lưu site (hoặc đổi tên thư mục theme cũ trong wp-content/themes).
2. Appearance > Themes > Add New > Upload Theme: chọn file zip này (hoặc giải nén vào wp-content/themes/ rồi Ctrl+F5).
3. Cài và kích hoạt WooCommerce.
4. QUAN TRỌNG - đổi 2 trang sang shortcode (WooCommerce mới mặc định dùng block, block bỏ qua template của theme):
   - Trang "Giỏ hàng": nội dung = [woocommerce_cart]
   - Trang "Thanh toán": nội dung = [woocommerce_checkout]
   - WooCommerce > Cài đặt > Nâng cao: chọn đúng hai trang đó.
5. WooCommerce > Cài đặt > Thanh toán: bật "Thanh toán khi nhận hàng" và "Chuyển khoản ngân hàng".
   WooCommerce > Cài đặt > Vận chuyển: thêm phương thức "Miễn phí vận chuyển".
6. Mở một sản phẩm của theme (Sản phẩm > Sửa > Cập nhật) hoặc chỉ cần mở trang Cửa hàng: hệ thống tự tạo sản phẩm WooCommerce ẩn tương ứng.

## Cơ chế cập nhật số lượng và giá
- Sản phẩm của theme là loại spa_product. File inc/woo-bridge.php đồng bộ mỗi sản phẩm sang 1 sản phẩm WooCommerce ẩn
  (giá, giá khuyến mãi, tên, ảnh, tình trạng hết hàng). Sửa giá ở sản phẩm của theme -> giỏ hàng dùng giá mới.
- Bấm "Thêm vào giỏ": badge trên icon giỏ hàng tăng ngay, hiện thông báo kèm Tạm tính, không tải lại trang.
- Trang giỏ hàng: bấm + / - hoặc gõ số lượng, sau ~0,6 giây Tạm tính và Tổng cộng tự cập nhật.
- Đặt hàng xong giỏ trống: badge ẩn đi.
- "Mua ngay" ở trang chi tiết: thêm vào giỏ rồi chuyển thẳng sang Thanh toán.

## Kiểm tra
- Ctrl+F5, xóa cache plugin nếu có. LocalWP > Open site shell: php -l từng file inc/woo-bridge.php, inc/woocommerce.php,
  woocommerce/cart/cart.php, woocommerce/checkout/form-checkout.php, woocommerce/checkout/payment.php, inc/shop.php, functions.php.
- WooCommerce > Trạng thái > Hệ thống > Templates: xem 3 template override có báo "lỗi thời" không.
- Test thủ công: thêm 2 sản phẩm -> badge = 2 -> vào giỏ đổi số lượng -> Tổng cộng đổi -> đặt hàng COD -> badge về 0.

## Các thay đổi so với bản gốc
- functions.php: thêm 2 dòng require_once (woo-bridge.php, woocommerce.php) sau dòng nạp inc/shop.php.
- inc/shop.php: beauty_add_to_cart_form() khi bật WooCommerce gọi bw_wc_add_to_cart_html() (trước đây trả về rỗng nên không có nút thêm giỏ).
- style.css: sửa luật `.cart-count,.cart-count.is-zero{display:none}` (đang ẩn mọi badge) thành `.cart-count.is-zero{display:none}`.
- File mới: inc/woo-bridge.php, inc/woocommerce.php, assets/css/beauty-woo.css, assets/js/beauty-woo.js, thư mục woocommerce/.
- Đã loại khỏi zip các thư mục sao lưu cũ (beauty-wordpress-theme-v2*, backup-*) để theme nhẹ; chúng vẫn còn trong zip gốc của bạn.
- Giỏ hàng tích hợp của theme (khi KHÔNG cài WooCommerce) giữ nguyên.

## Giỏ hàng tích hợp của theme (khi KHÔNG cài WooCommerce) - tự cập nhật
- Trang /gio-hang/: bấm - / + hoặc gõ số lượng, sau ~0,35 giây Thành tiền từng dòng, Tạm tính, Vận chuyển, Tổng cộng và badge trên icon giỏ hàng tự đổi, không tải lại trang.
- Nút "x" xóa dòng ngay; xóa hết sản phẩm thì trang tự hiện "Giỏ hàng đang trống".
- Đã bỏ nút "Cập nhật giỏ hàng" khỏi giao diện (chỉ còn 1 nút ẩn cho trình đọc màn hình / khi tắt JavaScript).
- Ô số lượng gọn khoảng 116px dạng [ - ] [ 3 ] [ + ] (nút 36x38px, bo góc 10px); màn hình hẹp thì dòng sản phẩm tự xếp 2 hàng (tên + xóa, số lượng + thành tiền).
- File liên quan: inc/cart-live.php (AJAX), assets/js/beauty-cart.js (phần "liveCart"), inc/shop.php (thêm data-id / data-bv vào markup).
- Nếu vẫn thấy giao diện cũ: Ctrl+F5 và xóa cache plugin (đã đổi phiên bản JS theo thời gian sửa file).

## Thanh liên hệ nổi và mũi tên banner
- Thanh icon bên phải neo ở góc dưới phải (chỉnh khoảng cách đáy bằng biến --bw-dock-bottom trong assets/css/beauty-woo.css, mục 8).
- Mũi tên banner trang chủ vẽ bằng CSS, căn giữa chính xác trong hình tròn (mục 9).

## Banner responsive + trang thanh toán (giỏ hàng tích hợp)
- Banner "Chọn liệu trình Spa" (front-page.php): desktop giữ ảnh; dưới 900px ảnh crop vào khuôn mặt, chữ + 4 icon hiện bằng HTML (lưới 2x2, tablet 4 cột). CSS ở mục 10-11 của assets/css/beauty-woo.css.
- Thanh toán (inc/shop.php): phương thức thanh toán dạng card có icon, chọn = viền nâu + dấu tick; nút "Đặt hàng" bo tròn đặt dưới tổng tiền ở cột "Đơn hàng của bạn" (nút gắn vào form bằng thuộc tính form="bv-checkout-form"); mobile xếp 1 cột, nút full-width. CSS mục 12.
