<?php
/**
 * Beauty Spa - Cầu nối sản phẩm của theme (spa_product) với giỏ hàng WooCommerce.
 * Mỗi spa_product được đồng bộ sang 1 sản phẩm WooCommerce ẩn (giá, tên, ảnh, tồn kho),
 * nên nút "Thêm vào giỏ" ở thẻ sản phẩm / trang chi tiết thêm được vào giỏ WooCommerce,
 * số lượng ở header và giá ở giỏ hàng luôn cập nhật theo giá hiện tại của sản phẩm.
 * Chỉ chạy khi WooCommerce được cài. File lưu UTF-8 (không BOM).
 */
if (!defined('ABSPATH')) exit;

/** Lấy (hoặc tạo/đồng bộ) ID sản phẩm WooCommerce tương ứng với spa_product. Trả 0 nếu không được. */
function bw_wc_product_id($spa_id) {
    $spa_id = (int) $spa_id;
    if (!$spa_id || !function_exists('beauty_use_woocommerce') || !beauty_use_woocommerce() || !class_exists('WC_Product_Simple')) return 0;
    if ('spa_product' !== get_post_type($spa_id)) return 0;

    $price = (int) get_post_meta($spa_id, '_p_price', true);
    $sale  = (int) get_post_meta($spa_id, '_p_sale', true);
    if ($price <= 0) return 0;
    $sale  = ($sale > 0 && $sale < $price) ? $sale : 0;
    $stock = get_post_meta($spa_id, '_p_stock', true);
    $title = get_the_title($spa_id);
    $thumb = (int) get_post_thumbnail_id($spa_id);
    $hash  = md5(implode('|', array($price, $sale, $stock, $title, $thumb)));

    $wc_id   = (int) get_post_meta($spa_id, '_bw_wc_id', true);
    $product = $wc_id ? wc_get_product($wc_id) : false;
    if ($product && 'trash' !== get_post_status($wc_id) && get_post_meta($spa_id, '_bw_wc_hash', true) === $hash) {
        return $wc_id; // đã đồng bộ, không cần ghi lại
    }
    if (!$product || 'trash' === get_post_status($wc_id)) {
        $product = new WC_Product_Simple();
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden'); // không hiện trong cửa hàng WooCommerce, chỉ dùng cho giỏ hàng
    }
    try {
        $product->set_name($title);
        $product->set_regular_price((string) $price);
        $product->set_sale_price($sale ? (string) $sale : '');
        $product->set_stock_status('het-hang' === $stock ? 'outofstock' : 'instock');
        if ($thumb) $product->set_image_id($thumb);
        $product->update_meta_data('_bw_spa_id', $spa_id);
        $new_id = (int) $product->save();
    } catch (Exception $e) {
        return 0;
    }
    if ($new_id) {
        update_post_meta($spa_id, '_bw_wc_id', $new_id);
        update_post_meta($spa_id, '_bw_wc_hash', $hash);
    }
    return $new_id;
}

/** Lưu spa_product trong admin -> đồng bộ giá/tên/ảnh sang WooCommerce ngay. */
function bw_wc_sync_on_save($post_id) {
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if (function_exists('beauty_use_woocommerce') && beauty_use_woocommerce()) bw_wc_product_id($post_id);
}
add_action('save_post_spa_product', 'bw_wc_sync_on_save', 30);

/** HTML nút thêm vào giỏ (dùng bởi beauty_add_to_cart_form() khi bật WooCommerce). */
function bw_wc_add_to_cart_html($id, $detail = false) {
    if ('het-hang' === get_post_meta($id, '_p_stock', true)) return '<span class="bv-soldout">Hết hàng</span>';
    if (!function_exists('beauty_product_purchasable') || !beauty_product_purchasable($id)) {
        return '<a class="btn" href="' . esc_url(home_url('/lien-he/')) . '">Liên hệ đặt mua</a>';
    }
    $wc = bw_wc_product_id($id);
    if (!$wc) return '<a class="btn" href="' . esc_url(home_url('/lien-he/')) . '">Liên hệ đặt mua</a>';

    if (!$detail) {
        return '<a href="' . esc_url(add_query_arg('add-to-cart', $wc)) . '" data-quantity="1" class="btn button add_to_cart_button ajax_add_to_cart product_type_simple" data-product_id="' . (int) $wc . '" data-product_sku="" aria-label="Thêm vào giỏ" rel="nofollow">Thêm vào giỏ</a>';
    }
    return '<form class="bv-addcart bw-addcart" method="post" action="' . esc_url(get_permalink($id)) . '">'
        . '<input type="hidden" name="add-to-cart" value="' . (int) $wc . '">'
        . '<label class="bv-qty"><span>Số lượng</span><input type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric"></label>'
        . '<div class="bv-actions"><button class="btn" type="submit">Thêm vào giỏ</button>'
        . '<button class="btn btn-outline" type="submit" name="bw_buynow" value="1">Mua ngay</button></div></form>';
}

/** "Mua ngay": thêm xong chuyển thẳng sang thanh toán. */
function bw_wc_buynow_redirect($url) {
    if (!empty($_REQUEST['bw_buynow']) && function_exists('wc_get_checkout_url')) return wc_get_checkout_url(); // phpcs:ignore
    return $url;
}
add_filter('woocommerce_add_to_cart_redirect', 'bw_wc_buynow_redirect');

/** Tên sản phẩm trong giỏ trỏ về trang sản phẩm của theme. */
function bw_wc_cart_item_permalink($link, $cart_item) {
    $spa = !empty($cart_item['product_id']) ? (int) get_post_meta($cart_item['product_id'], '_bw_spa_id', true) : 0;
    return $spa ? get_permalink($spa) : $link;
}
add_filter('woocommerce_cart_item_permalink', 'bw_wc_cart_item_permalink', 10, 2);

/** Fragment tạm tính (dùng cho thông báo "đã thêm vào giỏ"). */
function bw_wc_subtotal_fragment($fragments) {
    if (function_exists('WC') && WC()->cart) {
        $fragments['span.bw-cart-subtotal'] = '<span class="bw-cart-subtotal">' . WC()->cart->get_cart_subtotal() . '</span>';
    }
    return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'bw_wc_subtotal_fragment', 25);
