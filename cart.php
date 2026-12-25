<?php
require_once __DIR__ . '/auth.php';
ariva_require_page_login('cart.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
$boot = ['user' => ariva_current_user(), 'csrf' => ariva_csrf()];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cart | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
  <style>
    .grid-2 { display:grid; grid-template-columns:1.5fr 1fr; gap:24px; align-items:start; }
    .panel { background:#fff; border-radius:12px; padding:20px; box-shadow:var(--shadow); }
    .cart-item { display:flex; gap:14px; align-items:center; padding:12px 0; border-bottom:1px solid #eee; }
    .cart-item img { width:84px; height:84px; object-fit:cover; border-radius:8px; }
    .ci-info { flex:1; }
    .ci-name { font-weight:700; }
    .ci-sub { color:var(--muted); font-size:13px; }
    .free-ship { background:#fffbe6; border:1px solid #f0dfa0; border-radius:8px; padding:10px 14px; font-size:13px; margin-bottom:14px; }
    .free-ship .bar { height:6px; background:#eee; border-radius:4px; overflow:hidden; margin-top:8px; }
    .free-ship .bar span { display:block; height:100%; background:var(--accent); transition:width .3s; }
    .pay-opts { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; }
    .pay-opt { border:1px solid #ddd; border-radius:8px; padding:10px; text-align:center; cursor:pointer; font-size:13px; font-weight:600; }
    .pay-opt.selected { border-color:var(--accent); background:#fffbe6; }
    .sum-row { display:flex; justify-content:space-between; padding:6px 0; font-size:14px; }
    .sum-total { border-top:1px solid #eee; margin-top:8px; padding-top:12px; font-weight:800; font-size:17px; }
    @media (max-width:760px) { .grid-2 { grid-template-columns:1fr; } .pay-opts { grid-template-columns:1fr; } }
  </style>
</head>
<body>
  <header class="site-nav" id="site-nav"></header>
  <main class="container">
    <div class="page-head"><h1>Your Cart</h1><a class="btn outline" href="shop.php">Continue Shopping</a></div>
    <div class="checkout-steps"><span class="on">1 · Cart</span><span id="step2">2 · Details</span><span id="step3">3 · Confirmation</span></div>

    <div class="grid-2">
      <div class="panel" id="cartPanel"><div id="cartContainer"></div></div>
      <div class="panel" id="summaryPanel">
        <div id="cartSummary"></div>
        <div id="checkoutPanel" style="display:none;">
          <h3 style="margin:0 0 14px;">Delivery Details</h3>
          <form id="checkoutForm" novalidate>
            <div class="field"><label for="coName">Full name</label><input id="coName" type="text" autocomplete="name"><span class="err" id="coNameErr"></span></div>
            <div class="field"><label for="coPhone">Phone number (10 digits)</label><input id="coPhone" type="tel" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" autocomplete="tel"><span class="err" id="coPhoneErr"></span></div>
            <div class="field"><label for="coAddress">Delivery address</label><textarea id="coAddress" rows="3"></textarea><span class="err" id="coAddressErr"></span></div>
            <div class="field"><label>Payment method</label>
              <div class="pay-opts">
                <div class="pay-opt selected" data-pay="Cash on Delivery">Cash on Delivery</div>
                <div class="pay-opt" data-pay="UPI">UPI</div>
                <div class="pay-opt" data-pay="Card">Card</div>
              </div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <button class="btn" id="placeOrderBtn" type="submit" style="flex:1;">Place Order</button>
              <button class="btn outline" id="cancelCheckoutBtn" type="button">Back</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    ARIVA.mountNav('cart');
    let payment = 'Cash on Delivery';
    let discount = 0;
    const FREE_AT = 15000;
    const DELIVERY = 199;
    const COUPONS = { ARIVA10: 0.1, WELCOME5: 0.05 };

    function shipping() { return ARIVA.cart().length && ARIVA.cartTotal() < FREE_AT ? DELIVERY : 0; }
    function grandTotal() { return Math.max(0, ARIVA.cartTotal() - discount + shipping()); }

    function render() {
      const cart = ARIVA.cart();
      const container = document.getElementById('cartContainer');
      const summary = document.getElementById('cartSummary');
      if (!cart.length) {
        container.innerHTML = '<div class="empty"><span class="icon">🛒</span><p>Your cart is empty.</p><p><a class="btn" href="shop.php">Browse products</a></p></div>';
        summary.innerHTML = '';
        document.getElementById('checkoutPanel').style.display = 'none';
        return;
      }
      const remaining = Math.max(0, FREE_AT - ARIVA.cartTotal());
      const pct = Math.min(100, Math.round(ARIVA.cartTotal() / FREE_AT * 100));
      container.innerHTML = `
        <div class="free-ship">${remaining > 0 ? `Add <strong>${ARIVA.money(remaining)}</strong> more for FREE delivery` : '🎉 You unlocked FREE delivery!'}
          <div class="bar"><span style="width:${pct}%"></span></div>
        </div>
        ${cart.map((p, i) => `
          <div class="cart-item">
            <img src="${ARIVA.esc(p.image || '')}" alt="${ARIVA.esc(p.name||'')}" onerror="this.style.opacity=.35">
            <div class="ci-info"><div class="ci-name">${ARIVA.esc(p.name)}</div><div class="ci-sub">${ARIVA.money(p.price)} each</div>
              <div class="qty-stepper"><button onclick="changeQty(${i},-1)" aria-label="Decrease">−</button><span>${Number(p.qty)||1}</span><button onclick="changeQty(${i},1)" aria-label="Increase">+</button></div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:800;">${ARIVA.money((Number(p.price)||0)*(Number(p.qty)||1))}</div>
              <button class="link-btn" onclick="removeItem(${i})" style="margin-top:6px;">Remove</button>
            </div>
          </div>`).join('')}
        <div style="margin-top:14px;"><button class="link-btn" onclick="clearCart()">Clear Cart</button></div>`;

      summary.innerHTML = `
        <h3 style="margin:0 0 10px;">Order Summary</h3>
        <div class="sum-row"><span>Subtotal (${ARIVA.cartCount()} items)</span><span>${ARIVA.money(ARIVA.cartTotal())}</span></div>
        ${discount ? `<div class="sum-row" style="color:var(--success);"><span>Coupon discount</span><span>− ${ARIVA.money(discount)}</span></div>` : ''}
        <div class="sum-row"><span>Delivery</span><span>${shipping() ? ARIVA.money(shipping()) : 'FREE'}</span></div>
        <div class="sum-row sum-total"><span>Total</span><span>${ARIVA.money(grandTotal())}</span></div>
        <div class="coupon-row"><input id="couponInput" placeholder="Coupon code (try ARIVA10)" style="text-transform:uppercase;"><button class="btn sm" onclick="applyCoupon()">Apply</button></div>
        <button class="btn" id="checkoutToggleBtn" style="width:100%;margin-top:14px;">Proceed to Checkout</button>`;
      document.getElementById('checkoutToggleBtn').addEventListener('click', openCheckout);
      const ci = document.getElementById('couponInput');
      if (ci) ci.addEventListener('keydown', (e) => { if (e.key === 'Enter') applyCoupon(); });
      if (document.getElementById('checkoutPanel').style.display === 'block') updateCheckoutSummary();
    }
    function applyCoupon() {
      const code = (document.getElementById('couponInput')?.value || '').trim().toUpperCase();
      if (!COUPONS[code]) { discount = 0; ARIVA.toast('Invalid coupon code.', 'error'); render(); return; }
      discount = Math.round(ARIVA.cartTotal() * COUPONS[code]);
      localStorage.setItem('ariva_coupon', code);
      ARIVA.toast('Coupon ' + code + ' applied!', 'success');
      render();
    }
    function changeQty(i, delta) {
      const c = ARIVA.cart();
      if (!c[i]) return;
      c[i].qty = (Number(c[i].qty) || 1) + delta;
      if (c[i].qty <= 0) return removeItem(i);
      ARIVA.setCart(c); render();
    }
    function removeItem(i) {
      const name = ARIVA.removeFromCart(i);
      ARIVA.toast(name + ' removed from cart', 'info');
      if (!ARIVA.cart().length) ARIVA.closeMiniCart();
      render();
    }
    function clearCart() {
      ARIVA.setCart([]);
      discount = 0;
      localStorage.removeItem('ariva_coupon');
      ARIVA.toast('Cart cleared', 'info');
      render();
    }
    function updateCheckoutSummary() {
      const el = document.getElementById('coSummary');
      if (el) el.textContent = 'Total to pay: ' + ARIVA.money(grandTotal());
    }
    async function openCheckout() {
      const profile = await ARIVA.profile();
      const session = ARIVA.getSession();
      document.getElementById('coName').value = profile.name || session.name || '';
      document.getElementById('coPhone').value = String(profile.phone || '').replace(/\D/g,'').slice(0,10);
      document.getElementById('coAddress').value = profile.address || '';
      document.getElementById('cartSummary').style.display = 'none';
      document.getElementById('checkoutPanel').style.display = 'block';
      document.getElementById('step2').classList.add('on');
      updateCheckoutSummary();
    }
    function cancelCheckout() {
      document.getElementById('checkoutPanel').style.display = 'none';
      document.getElementById('cartSummary').style.display = 'block';
      document.getElementById('step2').classList.remove('on');
      render();
    }
    function setErr(id, msg) { document.getElementById(id).textContent = msg || ''; }
    async function placeOrder(e) {
      e.preventDefault();
      const name = document.getElementById('coName').value.trim();
      const phone = document.getElementById('coPhone').value.replace(/\D/g,'').slice(0,10);
      const address = document.getElementById('coAddress').value.trim();
      setErr('coNameErr', name ? '' : 'Please enter your name.');
      setErr('coPhoneErr', /^\d{10}$/.test(phone) ? '' : 'Phone must be exactly 10 digits.');
      setErr('coAddressErr', address ? '' : 'Please enter your delivery address.');
      if (!name || !/^\d{10}$/.test(phone) || !address) {
        ARIVA.toast('Please fix the highlighted fields.', 'error');
        return;
      }
      const btn = document.getElementById('placeOrderBtn');
      btn.disabled = true; btn.textContent = 'Placing order…';
      try {
        await ARIVA.addOrder({
          name, phone, address, payment, discount, delivery: shipping(),
          items: ARIVA.cart().map(x => ({ ...x }))
        });
        ARIVA.setCart([]);
        localStorage.removeItem('ariva_coupon');
        ARIVA.toast('Order placed! Thank you for shopping.', 'success');
        window.location.href = 'orders.php?placed=1';
      } catch (err) {
        ARIVA.toast(err.message, 'error');
        btn.disabled = false; btn.textContent = 'Place Order';
      }
    }
    document.getElementById('coPhone').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g,'').slice(0,10); });
    document.querySelectorAll('.pay-opt').forEach(el => el.addEventListener('click', () => {
      payment = el.dataset.pay;
      document.querySelectorAll('.pay-opt').forEach(x => x.classList.toggle('selected', x === el));
    }));
    document.getElementById('cancelCheckoutBtn').addEventListener('click', cancelCheckout);
    document.getElementById('checkoutForm').addEventListener('submit', placeOrder);
    const savedCoupon = localStorage.getItem('ariva_coupon');
    if (savedCoupon && COUPONS[savedCoupon]) discount = Math.round(ARIVA.cartTotal() * COUPONS[savedCoupon]);
    render();
    window.changeQty = changeQty;
    window.removeItem = removeItem;
    window.clearCart = clearCart;
    window.applyCoupon = applyCoupon;
  </script>
</body>
</html>
