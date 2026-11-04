/* [FIX 3] NÚT GIỎ HÀNG - thêm vào giỏ bằng AJAX cho giỏ hàng tích hợp của theme.
 * Hỗ trợ 2 kiểu nút:
 *   1) <a class="ajax_add_to_cart" data-product_id="ID" data-quantity="1" href="?add-to-cart=ID">
 *   2) <form class="bv-addcart"> (trang chi tiết sản phẩm, nút "Thêm vào giỏ")
 * Nếu AJAX lỗi, tự quay về cách cũ (tải trang) nên khách luôn thêm được hàng.
 */
(function () {
  'use strict';
  var cfg = window.beautyCart;
  if (!cfg || !cfg.ajaxUrl || !window.fetch || !window.URLSearchParams) return;

  function setCount(n) {
    document.querySelectorAll('.cart-count').forEach(function (el) {
      el.textContent = n;
      el.classList.toggle('is-zero', n < 1);
    });
  }

  function toast(message, data) {
    var old = document.querySelector('.bv-toast[data-js]');
    if (old) old.remove();
    var box = document.createElement('div');
    box.className = 'bv-toast';
    box.setAttribute('data-js', '1');
    box.setAttribute('role', 'status');
    var text = document.createElement('span');
    text.textContent = message;
    box.appendChild(text);
    if (data && data.cart_url) {
      var a1 = document.createElement('a');
      a1.href = data.cart_url;
      a1.textContent = 'Xem giỏ hàng';
      box.appendChild(document.createTextNode(' '));
      box.appendChild(a1);
      if (data.checkout_url) {
        var a2 = document.createElement('a');
        a2.href = data.checkout_url;
        a2.textContent = 'Thanh toán';
        box.appendChild(document.createTextNode(' '));
        box.appendChild(a2);
      }
    }
    document.body.appendChild(box);
    setTimeout(function () { if (box.parentNode) box.remove(); }, 6000);
  }

  /** Gửi yêu cầu thêm giỏ. onFail() được gọi khi lỗi mạng/máy chủ để dùng cách dự phòng. */
  function addToCart(productId, quantity, button, onFail) {
    var label = button ? button.textContent : '';
    if (button) { button.classList.add('loading'); button.setAttribute('aria-busy', 'true'); }

    var body = new URLSearchParams();
    body.set('action', 'beauty_add_to_cart');
    body.set('product_id', productId);
    body.set('quantity', quantity || 1);

    fetch(cfg.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    })
      .then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
      .then(function (res) {
        if (button) { button.classList.remove('loading'); button.removeAttribute('aria-busy'); }
        if (res && res.success) {
          setCount(res.data.count);
          toast(res.data.message, res.data);
          if (button) {
            button.classList.add('added');
            button.textContent = 'Đã thêm ✓';
            setTimeout(function () { button.classList.remove('added'); button.textContent = label; }, 2000);
          }
        } else {
          toast((res && res.data && res.data.message) || 'Chưa thêm được sản phẩm. Vui lòng thử lại.');
        }
      })
      .catch(function () {
        if (button) { button.classList.remove('loading'); button.removeAttribute('aria-busy'); }
        if (typeof onFail === 'function') onFail();
      });
  }

  // Kiểu 1: thẻ <a class="ajax_add_to_cart">
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a.ajax_add_to_cart[data-product_id]') : null;
    if (!a) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    if (a.classList.contains('loading')) return;
    addToCart(a.getAttribute('data-product_id'), a.getAttribute('data-quantity') || 1, a, function () {
      window.location.href = a.href; // dự phòng: ?add-to-cart=ID
    });
  });

  // Kiểu 2: form ở trang chi tiết (chỉ chặn nút "Thêm vào giỏ", để "Mua ngay" gửi form như cũ)
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.classList || !form.classList.contains('bv-addcart')) return;
    var submitter = e.submitter || null;
    var op = submitter && submitter.value ? submitter.value : (form.querySelector('button[name="op"]') ? '' : 'add');
    if (op !== 'add') return; // buynow hoặc không xác định được -> gửi form bình thường
    var idField = form.querySelector('[name="product_id"]');
    var qtyField = form.querySelector('[name="qty"]');
    if (!idField) return;
    e.preventDefault();
    var btn = submitter || form.querySelector('button[type="submit"]');
    if (btn && btn.classList.contains('loading')) return;
    addToCart(idField.value, qtyField ? qtyField.value : 1, btn, function () {
      var hidden = document.createElement('input');
      hidden.type = 'hidden'; hidden.name = 'op'; hidden.value = 'add';
      form.appendChild(hidden);
      form.submit(); // dự phòng: gửi form như cũ
    });
  });

  /* ===== Trang giỏ hàng: đổi số lượng -> tự cập nhật giá tiền, không cần bấm "Cập nhật giỏ hàng" ===== */
  (function liveCart() {
    var form = document.querySelector('.bv-cart-lines');
    if (!form) return;
    var seq = 0, timer = null;

    // Thêm nút - / + quanh ô số lượng.
    form.querySelectorAll('.bv-qty').forEach(function (label) {
      var input = label.querySelector('input[type="number"]');
      if (!input || label.classList.contains('is-stepper')) return;
      label.classList.add('is-stepper');
      [['-1', '\u2212', 'Giảm số lượng'], ['1', '+', 'Tăng số lượng']].forEach(function (d, i) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'bw-qty__btn'; b.setAttribute('data-dir', d[0]);
        b.setAttribute('aria-label', d[2]); b.textContent = d[1];
        if (i === 0) label.insertBefore(b, input); else label.appendChild(b);
      });
    });

    function rowId(el) { var r = el.closest('.bv-cart-row'); return r ? r.getAttribute('data-id') : ''; }
    function setText(sel, v) { var el = document.querySelector(sel); if (el && v != null) el.textContent = v; }
    function busy(on) { var s = document.querySelector('.bv-cart-summary'); if (s) s.style.opacity = on ? '.55' : ''; }

    function send(id, qty, op) {
      var my = ++seq;
      busy(true);
      var body = new URLSearchParams();
      body.set('action', 'beauty_cart_update');
      body.set('product_id', id);
      body.set('qty', qty);
      body.set('op', op || 'set');
      fetch(cfg.ajaxUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      }).then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
        .then(function (res) {
          if (my !== seq) return; // đã có yêu cầu mới hơn
          if (!res || !res.success) throw new Error('bad');
          var d = res.data;
          if (d.empty) { window.location.reload(); return; }
          var present = {};
          d.lines.forEach(function (l) {
            present[l.id] = 1;
            var row = form.querySelector('.bv-cart-row[data-id="' + l.id + '"]');
            if (!row) return;
            var tot = row.querySelector('.bv-cart-total'); if (tot) tot.textContent = l.total;
            var inp = row.querySelector('input[type="number"]');
            if (inp && document.activeElement !== inp) inp.value = l.qty;
          });
          form.querySelectorAll('.bv-cart-row').forEach(function (row) {
            if (!present[row.getAttribute('data-id')]) row.remove();
          });
          setText('[data-bv="subtotal"]', d.subtotal);
          setText('[data-bv="shipping"]', d.shipping);
          setText('[data-bv="grand"]', d.grand);
          setCount(d.count);
          busy(false);
        })
        .catch(function () { if (my === seq) { busy(false); form.submit(); } }); // dự phòng: gửi form như cũ
    }

    function schedule(input) {
      clearTimeout(timer);
      var id = rowId(input);
      var v = Math.max(1, Math.min(99, parseInt(input.value, 10) || 1));
      timer = setTimeout(function () { send(id, v, 'set'); }, 350);
    }

    form.addEventListener('click', function (e) {
      var b = e.target.closest('.bw-qty__btn');
      if (b) {
        var input = b.parentNode.querySelector('input[type="number"]');
        var v = (parseInt(input.value, 10) || 1) + parseInt(b.getAttribute('data-dir'), 10);
        v = Math.max(1, Math.min(99, v));
        input.value = v;
        schedule(input);
        return;
      }
      var rm = e.target.closest('.bv-cart-remove');
      if (rm) { e.preventDefault(); clearTimeout(timer); send(rowId(rm), 0, 'remove'); }
    });
    form.addEventListener('input', function (e) {
      if (e.target.matches('input[type="number"]')) schedule(e.target);
    });
    form.addEventListener('submit', function (e) { // Enter trong ô số lượng: cập nhật ngay, không tải lại trang
      if (e.submitter && e.submitter.classList.contains('bv-cart-remove')) return;
      e.preventDefault();
    });
  })();
})();
