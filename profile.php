<?php
require_once __DIR__ . '/auth.php';
ariva_require_page_login('profile.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
$boot = ['user' => ariva_current_user(), 'csrf' => ariva_csrf()];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profile | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
  <style>
    .status-badge.cancelled { background:#fce8e6; color:var(--danger); }
    .status-badge.packed, .status-badge.shipped, .status-badge.delivered { background:#e8f0fe; color:#1967d2; }
  </style>
</head>
<body>
  <header class="site-nav" id="site-nav"></header>
  <main class="container">
    <div class="page-head"><div><h1>My Profile</h1><p class="sub" id="accountLine" style="margin:4px 0 0;"></p></div></div>
    <div class="tabs">
      <button class="tab active" data-tab="details">Details</button>
      <button class="tab" data-tab="orders">My Orders</button>
      <button class="tab" data-tab="wishlist">Wishlist</button>
    </div>

    <div class="tab-panel active" id="tab-details">
      <div class="profile-card" style="margin-top:0;">
        <form id="profileForm" novalidate>
          <div class="field"><label for="name">Full name</label><input id="name" type="text"><span class="err" id="nameErr"></span></div>
          <div class="field"><label for="phone">Phone number (10 digits)</label><input id="phone" type="tel" inputmode="numeric" maxlength="10" pattern="[0-9]{10}"><span class="err" id="phoneErr"></span></div>
          <div class="field"><label for="address">Address</label><textarea id="address" rows="3"></textarea></div>
          <div class="actions"><button class="btn" id="saveBtn" type="submit">Save Profile</button><button class="btn dark" id="logoutBtn" type="button">Logout</button></div>
        </form>
      </div>
    </div>

    <div class="tab-panel" id="tab-orders"><div id="profileOrders"></div></div>
    <div class="tab-panel" id="tab-wishlist"><div id="profileWishlist"></div></div>
  </main>
  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    ARIVA.mountNav('profile');
    const user = ARIVA.getSession();
    document.getElementById('accountLine').textContent = 'Signed in as ' + (user.email || user.name);
    document.getElementById('phone').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g,'').slice(0,10); });

    document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => {
      document.querySelectorAll('.tab').forEach(x => x.classList.toggle('active', x === t));
      document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('active', p.id === 'tab-' + t.dataset.tab));
    }));

    ARIVA.profile().then(p => {
      document.getElementById('name').value = p.name || user.name || '';
      document.getElementById('phone').value = String(p.phone || '').replace(/\D/g,'').slice(0,10);
      document.getElementById('address').value = p.address || '';
    });

    document.getElementById('profileForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const data = {
        name: document.getElementById('name').value.trim(),
        phone: document.getElementById('phone').value.replace(/\D/g,'').slice(0,10),
        address: document.getElementById('address').value.trim()
      };
      document.getElementById('nameErr').textContent = data.name ? '' : 'Please enter your name.';
      document.getElementById('phoneErr').textContent = (!data.phone || /^\d{10}$/.test(data.phone)) ? '' : 'Phone must be exactly 10 digits.';
      if (!data.name || (data.phone && !/^\d{10}$/.test(data.phone))) {
        ARIVA.toast('Please fix the highlighted fields.', 'error');
        return;
      }
      try {
        await ARIVA.saveProfile(data);
        ARIVA.toast('Profile saved successfully', 'success');
      } catch (err) { ARIVA.toast(err.message, 'error'); }
    });
    document.getElementById('logoutBtn').addEventListener('click', () => ARIVA.logout());

    function orderCard(o) {
      const cancelled = (o.status || 'Placed') === 'Cancelled';
      const canCancel = (o.status || 'Placed') === 'Placed';
      return `<div class="order-card">
        <div class="order-head">
          <div class="order-id">Order #${ARIVA.esc(o.id)}<span class="status-badge ${cancelled ? 'cancelled' : (o.status||'').toLowerCase()}">${ARIVA.esc(o.status || 'Placed')}</span></div>
          <div class="order-date">${ARIVA.esc(o.date || '')}</div>
        </div>
        <div class="order-items">
          ${(o.items||[]).map(it => `<div class="order-item">
            <img src="${ARIVA.esc(it.image || '')}" alt="${ARIVA.esc(it.name||'')}" onerror="this.style.opacity=.35">
            <div><div class="oi-name">${ARIVA.esc(it.name)} ${it.qty ? '× ' + Number(it.qty) : ''}</div>
            <div class="oi-price">${ARIVA.money((Number(it.price)||0)*(Number(it.qty)||1))}</div></div>
          </div>`).join('')}
        </div>
        ${o.payment ? `<div class="order-meta">Payment: ${ARIVA.esc(o.payment)}${o.address ? ' · ' + ARIVA.esc(o.address) : ''}</div>` : ''}
        <div class="order-footer"><div class="order-total" style="margin:0;">Total: ${ARIVA.money(o.total)}</div>
          <div class="order-btns">${canCancel ? `<button class="btn-cancel" onclick="cancelOrder('${ARIVA.esc(o.id)}')">Cancel Order</button>` : ''}</div>
        </div>
      </div>`;
    }
    async function loadOrders() {
      const orders = await ARIVA.orders();
      document.getElementById('profileOrders').innerHTML = orders.length
        ? `<div class="section-head" style="padding:0;"><div><h2 style="font-size:24px;">My Ordered Products <a class="section-link" href="orders.php">View all →</a></h2></div></div>` + orders.slice(0,5).map(orderCard).join('')
        : '<div class="empty"><span class="icon">📦</span><p>You have not placed any orders yet.</p><p><a class="btn" href="shop.php">Start shopping</a></p></div>';
    }
    function loadWishlist() {
      const w = ARIVA.wishlist();
      document.getElementById('profileWishlist').innerHTML = w.length
        ? w.map(p => `<div class="order-card" style="max-width:900px;display:flex;align-items:center;gap:14px;">
            <img src="${ARIVA.esc(p.image||'')}" alt="${ARIVA.esc(p.name||'')}" style="width:64px;height:64px;object-fit:cover;border-radius:8px;">
            <div style="flex:1;"><div style="font-weight:700;">${ARIVA.esc(p.name)}</div><div style="color:#555;">${ARIVA.money(p.price)}</div></div>
            <a class="btn sm" href="wishlist.php">View Wishlist</a>
          </div>`).join('')
        : '<div class="empty"><span class="icon">♡</span><p>Your wishlist is empty.</p><p><a class="btn" href="shop.php">Explore products</a></p></div>';
    }
    async function cancelOrder(id) {
      const ok = await ARIVA.confirm('Cancel order #' + id + '?', 'Cancel Order');
      if (!ok) return;
      try { await ARIVA.cancelOrder(id); ARIVA.toast('Order #' + id + ' cancelled', 'success'); loadOrders(); }
      catch (err) { ARIVA.toast(err.message, 'error'); }
    }
    window.cancelOrder = cancelOrder;
    loadOrders().catch(err => ARIVA.toast(err.message, 'error'));
    loadWishlist();
  </script>
</body>
</html>
