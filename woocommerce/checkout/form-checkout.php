<?php
/**
 * Beauty Spa - override checkout/form-checkout.php (dựa trên WooCommerce 3.5.0).
 * @version 3.5.0
 */
if (!defined('ABSPATH')) exit;

do_action('woocommerce_before_checkout_form', $checkout);

if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
    echo esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', __('You must be logged in to checkout.', 'woocommerce')));
    return;
}
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout bw-checkout" action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data">

  <div class="bw-checkout__main">
    <?php if ($checkout->get_checkout_fields()) : ?>
      <section class="bw-step bw-step--info">
        <h2 class="bw-step__title"><span class="bw-step__num">1</span>Thông tin nhận hàng</h2>
        <?php do_action('woocommerce_checkout_before_customer_details'); ?>
        <div class="col2-set" id="customer_details">
          <div class="col-1"><?php do_action('woocommerce_checkout_billing'); ?></div>
          <div class="col-2"><?php do_action('woocommerce_checkout_shipping'); ?></div>
        </div>
        <?php do_action('woocommerce_checkout_after_customer_details'); ?>
      </section>
    <?php endif; ?>

    <section class="bw-step bw-step--pay">
      <h2 class="bw-step__title"><span class="bw-step__num">2</span>Phương thức thanh toán</h2>
      <?php woocommerce_checkout_payment(); ?>
    </section>
  </div>

  <aside class="bw-checkout__side">
    <?php do_action('woocommerce_checkout_before_order_review_heading'); ?>
    <h3 id="order_review_heading"><?php esc_html_e('Your order', 'woocommerce'); ?></h3>
    <?php do_action('woocommerce_checkout_before_order_review'); ?>
    <div id="order_review" class="woocommerce-checkout-review-order">
      <?php woocommerce_order_review(); ?>
    </div>
    <?php do_action('woocommerce_checkout_after_order_review'); ?>
  </aside>

  <div class="bw-checkout__place"><?php bw_render_place_order(); ?></div>

</form>

<?php do_action('woocommerce_after_checkout_form', $checkout); ?>
