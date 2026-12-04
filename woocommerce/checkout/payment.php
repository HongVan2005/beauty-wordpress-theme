<?php
/**
 * Beauty Spa - override checkout/payment.php: chỉ hiển thị danh sách phương thức thanh toán.
 * Nút "Đặt hàng" được in riêng bởi bw_render_place_order() (inc/woocommerce.php) dưới tóm tắt đơn hàng.
 * @version 7.0.1
 */
if (!defined('ABSPATH')) exit;

if (!wp_doing_ajax()) {
    do_action('woocommerce_review_order_before_payment');
}
?>
<div id="payment" class="woocommerce-checkout-payment bw-payment">
  <?php if (WC()->cart->needs_payment()) : ?>
    <ul class="wc_payment_methods payment_methods methods">
      <?php
      if (!empty($available_gateways)) {
          foreach ($available_gateways as $gateway) {
              wc_get_template('checkout/payment-method.php', array('gateway' => $gateway));
          }
      } else {
          echo '<li class="woocommerce-notice woocommerce-notice--info woocommerce-info">' . esc_html(WC()->customer->get_billing_country() ? 'Hiện chưa có phương thức thanh toán khả dụng. Vui lòng liên hệ Beauty Spa để được hỗ trợ.' : 'Vui lòng điền thông tin nhận hàng để xem phương thức thanh toán.') . '</li>';
      }
      ?>
    </ul>
  <?php endif; ?>
</div>
