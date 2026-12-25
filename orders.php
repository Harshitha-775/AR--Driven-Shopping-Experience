<?php
require_once __DIR__ . '/auth.php';
ariva_require_page_login('orders.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
$boot = ['user' => ariva_current_user(), 'csrf' => ariva_csrf()];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Orders | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
  <style>
    .order-label { color:var(--muted); font-size:13px; margin:0 0 12px; }
  </style>
</head>
<body>
  <header class="site-nav" id="site-nav"></header>
  <main class="container">
    <div class="page-head">
      <div><h1>Your Orders</h1><p class="order-label" id="orderCount"></p></div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="btn outline" onclick="window.print()">🖨️ Print Invoice</button>
        <a class="btn" href="shop.php">Continue Shopping</a>
      </div>
    </div>
    <div id="placedBanner" class="banner">Order placed successfully! Thank you for shopping with ARIVA.</div>
    <div id="ordersContainer"></div>
  </main>
  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    ARIVA.mountNav('orders');
    const STEPS = ['Placed','Confirmed','Packed','Shipped','Delivered'];
    if (new URLSearchParams(location.search).get('placed')) {
      document.getElementById('placedBanner').style.display = 'block';
      ARIVA.toast('Order placed successfully!', 'success');
    }

    function timeline(order) {
      const stage = Number(order.stage || 0);
      return `<div class="timeline">${STEPS.map((s, i) => `<div class="timeline-step ${i <= stage ? 'done' : ''} ${i === stage ? 'active' : ''}">${s}</div>`).join('')}</div>`;
    }

    async function renderOrders() {
      const orders = await ARIVA.orders();
      const el = document.getElementById('ordersContainer');
      document.getElementById('orderCount').textContent = orders.length + ' order' + (orders.length === 1 ? '' : 's') + ' placed by ' + (ARIVA.getSession()?.email || '');
      if (!orders.length) {
        el.innerHTML = '<div class="empty"><span class="icon">📦</span><p>No orders yet.</p><p><a class="btn" href="shop.php">Start shopping</a></p></div>';
        return;
      }
      el.innerHTML = orders.map(o => {
        const cancelled = (o.status || 'Placed') === 'Cancelled';
        const canCancel = (o.status || 'Placed') === 'Placed';
        return `<div class="order">
          <div class="order-head">
            <div class="order-id">Order #${ARIVA.esc(o.id)}<span class="status-badge ${cancelled ? 'cancelled' : (o.status||'').toLowerCase()}">${ARIVA.esc(o.status || 'Placed')}</span></div>
            <div class="order-date">${ARIVA.esc(o.date || '')}${o.customer ? ' · ' + ARIVA.esc(o.customer.name || o.customer.email || '') : ''}</div>
          </div>
          ${cancelled ? '' : timeline(o)}
          <div class="order-items">
            ${(o.items||[]).map(it => `
              <div class="order-item">
                <img src="${ARIVA.esc(it.image || '')}" alt="${ARIVA.esc(it.name||'Product')}" onerror="this.style.opacity=.35">
                <div>
                  <div class="oi-name">${ARIVA.esc(it.name)} ${it.qty ? '× ' + Number(it.qty) : ''}</div>
                  <div class="oi-price">${ARIVA.money((Number(it.price)||0) * (Number(it.qty)||1))}</div>
                </div>
              </div>`).join('')}
          </div>
          ${o.payment || o.address || o.customer?.phone ? `<div class="order-meta">${o.payment ? 'Payment: ' + ARIVA.esc(o.payment) : ''}${o.customer?.phone ? ' · Phone: ' + ARIVA.esc(o.customer.phone) : ''}${o.address ? ' · ' + ARIVA.esc(o.address) : ''}</div>` : ''}
          ${o.discount ? `<div class="order-meta">Coupon discount: − ${ARIVA.money(o.discount)}${o.delivery ? ' · Delivery: ' + ARIVA.money(o.delivery) : ' · Delivery: FREE'}</div>` : ''}
          <div class="order-footer">
            <div class="order-total" style="margin:0;">Total: ${ARIVA.money(o.total)}</div>
            <div class="order-btns">
              <button class="btn-invoice" onclick="window.print()">Invoice</button>
              <button class="btn-reorder" onclick="reorder('${ARIVA.esc(o.id)}')">Reorder</button>
              ${canCancel ? `<button class="btn-cancel" onclick="cancelOrder('${ARIVA.esc(o.id)}')">Cancel Order</button>` : ''}
            </div>
          </div>
        </div>`;
      }).join('');
    }

    async function cancelOrder(id) {
      const ok = await ARIVA.confirm('Cancel order #' + id + '? This cannot be undone.', 'Cancel Order');
      if (!ok) return;
      try {
        await ARIVA.cancelOrder(id);
        ARIVA.toast('Order #' + id + ' cancelled', 'success');
        renderOrders();
      } catch (err) { ARIVA.toast(err.message, 'error'); }
    }

    async function reorder(id) {
      const orders = await ARIVA.orders();
      const order = orders.find(o => String(o.id) === String(id));
      if (!order || !order.items) return ARIVA.toast('Order not found.', 'error');
      order.items.forEach(it => ARIVA.addToCart(it, Number(it.qty) || 1));
      ARIVA.toast('Items added to your cart', 'cart', { href:'cart.php', label:'View Cart' });
    }

    window.cancelOrder = cancelOrder;
    window.reorder = reorder;
    renderOrders().catch(err => ARIVA.toast(err.message, 'error'));
  </script>
</body>
</html>
