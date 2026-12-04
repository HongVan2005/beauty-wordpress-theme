<?php
/**
 * Beauty Spa - Giao diện Giỏ hàng & Thanh toán cho WooCommerce.
 * Chỉ tác động khi WooCommerce được cài; không đụng giỏ hàng tích hợp của theme (inc/shop.php).
 * Lưu UTF-8 (không BOM).
 */
if (!defined('ABSPATH')) exit;

/** Đang ở trang Giỏ hàng / Thanh toán của WooCommerce? */
function bw_is_woo_page() {
    return function_exists('is_cart') && (is_cart() || is_checkout());
}

/** Class riêng trên <body> để CSS không ảnh hưởng trang khác. */
function bw_body_class($classes) {
    if (bw_is_woo_page()) $classes[] = 'bw-woo';
    return $classes;
}
add_filter('body_class', 'bw_body_class');

/** Nạp CSS (mọi trang: sửa badge) + JS (chỉ trang giỏ hàng/thanh toán) + wc-cart-fragments (mọi trang). */
function bw_enqueue_assets() {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $css = $dir . '/assets/css/beauty-woo.css';
    wp_enqueue_style('beauty-woo', $uri . '/assets/css/beauty-woo.css', array('beaute-spa-style'), file_exists($css) ? (string) filemtime($css) : '1.0');

    if (!class_exists('WooCommerce')) return;

    // Badge tự cập nhật bằng AJAX ở mọi trang (header có ở mọi trang).
    if (wp_script_is('wc-cart-fragments', 'registered')) wp_enqueue_script('wc-cart-fragments');

    // JS: nút +/- ở giỏ hàng, thêm giỏ bằng AJAX ở trang chi tiết, thông báo "đã thêm" và cập nhật badge (mọi trang).
    $js = $dir . '/assets/js/beauty-woo.js';
    wp_enqueue_script('beauty-woo', $uri . '/assets/js/beauty-woo.js', array('jquery'), file_exists($js) ? (string) filemtime($js) : '1.0', true);
}
add_action('wp_enqueue_scripts', 'bw_enqueue_assets', 100);

/** Fragment số lượng giỏ hàng: giữ class is-zero để ẩn badge khi giỏ trống. */
function bw_cart_count_fragment($fragments) {
    $n = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
    $fragments['span.cart-count'] = '<span class="cart-count' . ($n > 0 ? '' : ' is-zero') . '">' . $n . '</span>';
    return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'bw_cart_count_fragment', 20);

/** Chỉ áp dụng phần dưới khi WooCommerce hoạt động. */
function bw_woo_init() {
    if (!class_exists('WooCommerce')) return;

    // Bỏ "sản phẩm bán kèm" khỏi cột phải trang giỏ hàng.
    remove_action('woocommerce_cart_collaterals', 'woocommerce_cross_sell_display');

    // Không dùng form địa chỉ giao hàng riêng.
    add_filter('woocommerce_cart_needs_shipping_address', '__return_false');
    add_filter('woocommerce_order_button_text', function () { return 'Đặt hàng'; });

    // Thumbnail sản phẩm trong bảng "Đơn hàng của bạn".
    add_filter('woocommerce_cart_item_name', function ($name, $cart_item) {
        if (!is_checkout() || empty($cart_item['data']) || !is_object($cart_item['data'])) return $name;
        return '<span class="bw-item"><span class="bw-item__img">' . $cart_item['data']->get_image('thumbnail') . '</span><span class="bw-item__name">' . $name . '</span></span>';
    }, 10, 2);

    // Việt hóa cố định theo chuỗi gốc, không phụ thuộc ngôn ngữ site.
    add_filter('gettext', function ($translated, $text, $domain) {
        if ('woocommerce' !== $domain || !bw_is_woo_page()) return $translated;
        static $map = array(
            'Cart totals' => 'Tổng đơn hàng', 'Your order' => 'Đơn hàng của bạn',
            'Proceed to checkout' => 'Tiến hành thanh toán', 'Subtotal' => 'Tạm tính',
            'Shipping' => 'Vận chuyển', 'Total' => 'Tổng cộng', 'Free shipping' => 'Miễn phí', 'Free!' => 'Miễn phí',
        );
        return isset($map[$text]) ? $map[$text] : $translated;
    }, 10, 3);
}
add_action('init', 'bw_woo_init');

/** Form thanh toán gọn: Họ tên, SĐT, Email (không bắt buộc), Địa chỉ, Ghi chú. */
function bw_checkout_fields($f) {
    foreach (array('billing_company', 'billing_last_name', 'billing_address_2', 'billing_postcode', 'billing_city', 'billing_state') as $k) {
        unset($f['billing'][$k]);
    }
    $f['billing']['billing_first_name'] = array_merge($f['billing']['billing_first_name'], array(
        'label' => 'Họ tên', 'placeholder' => 'Nhập họ tên của bạn', 'class' => array('form-row-wide'), 'priority' => 10,
    ));
    $f['billing']['billing_phone'] = array_merge($f['billing']['billing_phone'], array(
        'label' => 'Số điện thoại', 'placeholder' => 'Nhập số điện thoại', 'required' => true, 'class' => array('form-row-first'), 'priority' => 20,
    ));
    $f['billing']['billing_email'] = array_merge($f['billing']['billing_email'], array(
        'label' => 'Email (không bắt buộc)', 'placeholder' => 'Nhập email', 'required' => false, 'class' => array('form-row-last'), 'priority' => 30,
    ));
    $f['billing']['billing_address_1'] = array_merge($f['billing']['billing_address_1'], array(
        'label' => 'Địa chỉ nhận hàng', 'placeholder' => 'Nhập địa chỉ đầy đủ', 'type' => 'textarea', 'class' => array('form-row-first'), 'priority' => 40,
    ));
    if (isset($f['billing']['billing_country'])) {
        $f['billing']['billing_country']['type']    = 'hidden';
        $f['billing']['billing_country']['default'] = 'VN';
        $f['billing']['billing_country']['class']   = array('form-row-wide', 'bw-hidden');
    }
    // Ghi chú đưa lên cạnh địa chỉ (vẫn lưu thành "ghi chú đơn hàng" của WooCommerce).
    unset($f['order']['order_comments']);
    $f['billing']['order_comments'] = array(
        'type' => 'textarea', 'label' => 'Ghi chú', 'placeholder' => 'Ghi chú (nếu có)', 'required' => false,
        'class' => array('form-row-last'), 'priority' => 50,
    );
    return $f;
}
add_filter('woocommerce_checkout_fields', 'bw_checkout_fields', 20);

/** Khối nút "Đặt hàng" (nằm ngoài vùng AJAX của phương thức thanh toán, đặt dưới tóm tắt đơn hàng). */
function bw_render_place_order() {
    $text = apply_filters('woocommerce_order_button_text', 'Đặt hàng');
    echo '<div class="form-row place-order bw-place-order">';
    wc_get_template('checkout/terms.php');
    do_action('woocommerce_review_order_before_submit');
    echo apply_filters('woocommerce_order_button_html', '<button type="submit" class="button alt bw-btn-place" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr($text) . '" data-value="' . esc_attr($text) . '">' . esc_html($text) . '</button>'); // phpcs:ignore
    do_action('woocommerce_review_order_after_submit');
    wp_nonce_field('woocommerce-process_checkout', 'woocommerce-process-checkout-nonce');
    echo '</div>';
}
