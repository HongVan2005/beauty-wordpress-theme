<?php
/**
 * Beauty Spa - Giỏ hàng tích hợp: tự cập nhật số lượng / giá tiền bằng AJAX (không cần bấm "Cập nhật giỏ hàng").
 * Chỉ dùng khi KHÔNG cài WooCommerce (giỏ hàng lưu trong cookie của theme).
 * File lưu UTF-8 (không BOM).
 */
if (!defined('ABSPATH')) exit;

/** Đổi số lượng / xóa 1 sản phẩm, trả về số liệu mới của giỏ hàng dạng JSON. */
function beauty_ajax_cart_update() {
    if (function_exists('beauty_use_woocommerce') && beauty_use_woocommerce()) {
        wp_send_json_error(array('message' => 'Giỏ hàng đang do WooCommerce quản lý.'));
    }
    $id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0; // phpcs:ignore
    $op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : 'set'; // phpcs:ignore

    $items = beauty_cart_get();
    if ($id && isset($items[$id])) {
        if ('remove' === $op) {
            unset($items[$id]);
        } else {
            $qty = isset($_POST['qty']) ? absint($_POST['qty']) : 1; // phpcs:ignore
            $items[$id] = max(1, min(99, $qty));
        }
        beauty_cart_save($items);
    }

    $d    = beauty_cart_data();
    $ship = beauty_shipping_fee($d['subtotal']);
    $lines = array();
    foreach ($d['lines'] as $l) {
        $lines[] = array('id' => (int) $l['id'], 'qty' => (int) $l['qty'], 'total' => beauty_money($l['total']));
    }
    wp_send_json_success(array(
        'lines'    => $lines,
        'count'    => (int) $d['count'],
        'subtotal' => beauty_money($d['subtotal']),
        'shipping' => $ship ? beauty_money($ship) : 'Miễn phí / spa báo khi xác nhận',
        'grand'    => beauty_money($d['subtotal'] + $ship),
        'empty'    => empty($d['lines']),
    ));
}
add_action('wp_ajax_nopriv_beauty_cart_update', 'beauty_ajax_cart_update');
add_action('wp_ajax_beauty_cart_update', 'beauty_ajax_cart_update');
