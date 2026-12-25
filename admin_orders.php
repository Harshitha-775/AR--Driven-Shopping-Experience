<?php
require_once __DIR__ . '/auth.php';
$admin = ariva_current_user();
if (!$admin) {
  header('Location: login.php?next=shop.php');
  exit;
}
if (!ariva_is_admin($admin)) {
  http_response_code(403);
  exit('Forbidden: admin account required.');
}
$boot = ['user' => $admin, 'csrf' => ariva_csrf(), 'isAdmin' => true];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Orders | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
  <style>
    .stat-row { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
    .stat { background:#fff; border-radius:10px; padding:10px 16px; box-shadow:var(--shadow); font-size:13px; }
    .stat strong { color:#a67c00; font-size:18px; display:block; }
    .admin-order { max-width:1000px; margin:14px auto; background:#fff; border-radius:12px; padding:18px; box-shadow:var(--shadow); }
    .status-select { padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-family:inherit; font-size:13px; font-weight:700; }
    .status-badge { display:inline-block; background:#e6f4ea; color:var(--success); padding:2px 10px; border-radius:12px; font-size:12px; font-weight:700; margin-left:8px; }
    .status-badge.cancelled { background:#fce8e6; color:var(--danger); }
  </style>
</head>
<body>
  <header class="site-nav" id="site-nav"></header>
  <main class="container">
    <div class="page-head">
      <div><h1>Manage Orders</h1><p class="sub" style="margin:4px 0 0;">Update order status so customer timelines stay in sync.</p></div>
      <a class="btn outline" href="admin.php">Upload Product</a>
    </div>
    <div class="stat-row" id="statRow"></div>
    <div id="adminOrders"></div>
  </main>
  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    ARIVA.mountNav('');
    const STATUSES = ['Placed','Confirmed','Packed','Shipped','Delivered','Cancelled'];

    async function load() {
      const data = await ARIVA.api('allOrders');
      const orders = data.orders || [];
      const counts = {};
      STATUSES.forEach(s => counts[s] = 0);
      orders.forEach(o => { if (counts[o.status] !== undefined) counts[o.status]++; });
      document.getElementById('statRow').innerHTML = STATUSES.map(s =>
        `<div class="stat"><strong>${counts[s]}</strong>${s}</div>`).join('');

      const el = document.getElementById('adminOrders');
      if (!orders.length) {
        el.innerHTML = '<div class="empty"><span class="icon">📦</span><p>No orders yet.</p></div>';
        return;
      }
      el.innerHTML = orders.map(o => `<div class="admin-order">
        <div class="order-head">
          <div class="order-id">Order #${ARIVA.esc(o.id)}<span class="status-badge ${o.status === 'Cancelled' ? 'cancelled' : ''}">${ARIVA.esc(o.status || 'Placed')}</span></div>
          <div class="order-date">${ARIVA.esc(o.date || '')} · ${ARIVA.esc(o.customer?.name || '')} (${ARIVA.esc(o.customer?.email || '')})</div>
        </div>
        <div class="order-items">
          ${(o.items||[]).map(it => `<div class="order-item">
            <img src="${ARIVA.esc(it.image||'')}" alt="${ARIVA.esc(it.name||'')}" onerror="this.style.opacity=.35">
            <div><div class="oi-name">${ARIVA.esc(it.name)} ${it.qty ? '× ' + Number(it.qty) : ''}</div>
            <div class="oi-price">${ARIVA.money((Number(it.price)||0)*(Number(it.qty)||1))}</div></div>
          </div>`).join('')}
        </div>
        <div class="order-meta">Phone: ${ARIVA.esc(o.customer?.phone || '—')} · Payment: ${ARIVA.esc(o.payment || '—')} · Address: ${ARIVA.esc(o.address || '—')}</div>
        <div class="order-footer">
          <div class="order-total" style="margin:0;">Total: ${ARIVA.money(o.total)}</div>
          <div style="display:flex;gap:8px;align-items:center;">
            <select class="status-select" id="st-${ARIVA.esc(o.id)}">
              ${STATUSES.map(s => `<option value="${s}" ${(o.status||'Placed') === s ? 'selected' : ''}>${s}</option>`).join('')}
            </select>
            <button class="btn sm" onclick="setStatus('${ARIVA.esc(o.id)}')">Update</button>
          </div>
        </div>
      </div>`).join('');
    }
    async function setStatus(id) {
      const status = document.getElementById('st-' + id).value;
      try {
        await ARIVA.api('updateOrderStatus', 'POST', { id, status });
        ARIVA.toast('Order #' + id + ' set to ' + status, 'success');
        load();
      } catch (err) { ARIVA.toast(err.message, 'error'); }
    }
    window.setStatus = setStatus;
    load().catch(err => ARIVA.toast(err.message, 'error'));
  </script>
</body>
</html>
