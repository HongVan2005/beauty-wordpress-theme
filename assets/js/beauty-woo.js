/* Beauty Spa - WooCommerce: badge giỏ hàng, thông báo "đã thêm", nút +/- và tự cập nhật giỏ hàng bằng AJAX. */
jQuery(function ($) {
  'use strict';
  var timer, toastTimer;

  /* ---------- Badge + thông báo khi thêm hàng ---------- */
  function setBadge(html) {
    if (!html) return;
    var $n = $(html), count = parseInt($n.text(), 10) || 0;
    $('.cart-count').each(function () {
      $(this).text(count).toggleClass('is-zero', count < 1);
    });
  }

  function toast(fragments) {
    var sub = fragments && fragments['span.bw-cart-subtotal'] ? $('<div>').html(fragments['span.bw-cart-subtotal']).text() : '';
    $('.bw-toast').remove();
    var $t = $('<div class="bw-toast" role="status"></div>');
    $('<span></span>').text('Đã thêm vào giỏ hàng' + (sub ? ' · Tạm tính: ' + sub : '')).appendTo($t);
    var cart = $('.header-cart').attr('href');
    if (cart) $('<a></a>').attr('href', cart).text('Xem giỏ hàng').appendTo($t);
    $('body').append($t);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { $t.remove(); }, 6000);
  }

  // Nút ở thẻ sản phẩm (WooCommerce AJAX): cập nhật badge ngay + hiện thông báo.
  $(document.body).on('added_to_cart', function (e, fragments) {
    if (fragments) setBadge(fragments['span.cart-count']);
    toast(fragments);
  });
  $(document.body).on('removed_from_cart updated_wc_div updated_cart_totals', function () {
    $(document.body).trigger('wc_fragment_refresh');
  });

  // Trang chi tiết sản phẩm: thêm giỏ bằng AJAX (nếu lỗi tự quay về cách gửi form thường).
  $(document).on('submit', 'form.bw-addcart', function (e) {
    var $f = $(this), ev = e.originalEvent, sub = ev && ev.submitter;
    if ((sub && sub.name === 'bw_buynow') || typeof wc_add_to_cart_params === 'undefined') return;
    var url = String(wc_add_to_cart_params.wc_ajax_url || '').replace('%%endpoint%%', 'add_to_cart');
    if (!url) return;
    e.preventDefault();
    var $btn = $f.find('button[type=submit]').first().prop('disabled', true);
    $.post(url, { product_id: $f.find('[name=add-to-cart]').val(), quantity: $f.find('[name=quantity]').val() || 1 })
      .done(function (res) {
        if (!res || res.error || !res.fragments) { $f.off('submit'); $f.get(0).submit(); return; }
        $(document.body).trigger('added_to_cart', [res.fragments, res.cart_hash, $btn]);
      })
      .fail(function () { $f.off('submit'); $f.get(0).submit(); })
      .always(function () { $btn.prop('disabled', false); });
  });

  /* ---------- Giỏ hàng: nút +/- và tự cập nhật ---------- */
  function enhance() {
    $('.woocommerce-cart-form .quantity').each(function () {
      var $q = $(this), $i = $q.find('input.qty');
      if (!$i.length || $q.data('bw')) return;
      $q.data('bw', 1).addClass('bw-qty');
      $('<button type="button" class="bw-qty__btn" data-dir="-1" aria-label="Giảm số lượng">\u2212</button>').insertBefore($i);
      $('<button type="button" class="bw-qty__btn" data-dir="1" aria-label="Tăng số lượng">+</button>').insertAfter($i);
    });
  }

  function scheduleUpdate() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      $('[name="update_cart"]').prop('disabled', false).attr('aria-disabled', 'false').trigger('click');
    }, 600);
  }

  $(document).on('click', '.bw-qty__btn', function () {
    var $i = $(this).siblings('input.qty');
    var step = parseFloat($i.attr('step')) || 1;
    var min = Math.max(1, parseFloat($i.attr('min')) || 1);
    var max = parseFloat($i.attr('max'));
    var v = (parseFloat($i.val()) || min) + step * parseInt($(this).data('dir'), 10);
    v = Math.max(min, isNaN(max) ? v : Math.min(max, v));
    if (String(v) === String($i.val())) return;
    $i.val(v).trigger('change');
  });

  $(document).on('change', '.woocommerce-cart-form input.qty', scheduleUpdate);
  $(document.body).on('updated_wc_div updated_cart_totals', enhance);
  enhance();
});
