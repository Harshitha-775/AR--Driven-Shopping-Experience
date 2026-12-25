const ARIVA = {
  boot: window.ARIVA_BOOT || { user: null, csrf: '' },
  csrfToken: (window.ARIVA_BOOT && window.ARIVA_BOOT.csrf) || '',
  user() { return this.boot.user || null; },
  getSession() {
    const u = this.user();
    return u ? { name: u.name, email: u.email } : null;
  },
  isLoggedIn() { return !!this.user(); },
  logout() {
    this.api('logout', 'POST').catch(() => {});
    ['cart','wishlist','profileData','recentlyViewed','ariva_coupon'].forEach(k => localStorage.removeItem(k));
    window.location.replace('login.php');
  },
  requireAuth() {
    if (this.isLoggedIn()) return true;
    const page = location.pathname.split('/').pop() || 'shop.php';
    const allowed = ['shop.php','cart.php','wishlist.php','orders.php','profile.php'];
    const next = allowed.includes(page) ? page + location.search : 'shop.php';
    window.location.replace('login.php?next=' + encodeURIComponent(next));
    return false;
  },
  async api(action, method = 'GET', body = null) {
    const opts = {
      method,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    };
    if (method !== 'GET') {
      opts.headers['Content-Type'] = 'application/json';
      opts.headers['X-CSRF-Token'] = this.csrfToken;
      opts.body = JSON.stringify(body || {});
    }
    const res = await fetch('api.php?action=' + encodeURIComponent(action), opts);
    let data;
    try { data = await res.json(); } catch { data = {}; }
    if (data.csrf) this.csrfToken = data.csrf;
    if (!res.ok) throw new Error(data.error || 'Request failed (' + res.status + ')');
    return data;
  },
  get(key) { try { return JSON.parse(localStorage.getItem(key) || '[]'); } catch { return []; } },
  set(key, val) { localStorage.setItem(key, JSON.stringify(val)); this.updateBadges(); },
  cart() { return this.get('cart'); },
  setCart(c) { this.set('cart', c); },
  addToCart(item, qty = 1) {
    const c = this.cart();
    const existing = c.find(x => x.name === item.name);
    if (existing) existing.qty = (Number(existing.qty) || 1) + qty;
    else c.push({ ...item, qty });
    this.setCart(c);
    return c;
  },
  removeFromCart(index) {
    const c = this.cart();
    const name = c[index] ? c[index].name : 'Item';
    c.splice(index, 1);
    this.setCart(c);
    return name;
  },
  cartCount() { return this.cart().reduce((s, x) => s + (Number(x.qty) || 1), 0); },
  cartTotal() { return this.cart().reduce((s, x) => s + (Number(x.price) || 0) * (Number(x.qty) || 1), 0); },
  wishlist() { return this.get('wishlist'); },
  setWishlist(w) { this.set('wishlist', w); },
  inWishlist(name) { return !!this.wishlist().find(w => w.name === name); },
  toggleWishlist(item) {
    const w = this.wishlist();
    const idx = w.findIndex(x => x.name === item.name);
    let added;
    if (idx === -1) { w.push(item); added = true; }
    else { w.splice(idx, 1); added = false; }
    this.setWishlist(w);
    return added;
  },
  recentlyViewed() { return this.get('recentlyViewed'); },
  markViewed(name) {
    let list = this.recentlyViewed().filter(x => x !== name);
    list.unshift(name);
    localStorage.setItem('recentlyViewed', JSON.stringify(list.slice(0, 6)));
  },
  async products() {
    const data = await this.api('products');
    return data.products || [];
  },
  async orders() {
    const data = await this.api('orders');
    return data.orders || [];
  },
  async addOrder(order) {
    const data = await this.api('order', 'POST', order);
    return data.order;
  },
  async cancelOrder(id) {
    const data = await this.api('cancelOrder', 'POST', { id });
    return data.order;
  },
  async profile() {
    try {
      const data = await this.api('profile');
      return data.profile || {};
    } catch { return {}; }
  },
  async saveProfile(data) {
    const res = await this.api('profile', 'POST', data);
    return res.profile;
  },
  esc(s) { return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); },
  money(n) { return 'Rs. ' + (Number(n) || 0).toLocaleString('en-IN'); },
  updateBadges() {
    const c = document.getElementById('cartCount');
    const w = document.getElementById('wishCount');
    if (c) c.textContent = this.cartCount();
    if (w) w.textContent = this.wishlist().length;
    const drawer = document.getElementById('miniCart');
    if (drawer && drawer.classList.contains('open')) this.renderMiniCart();
  },
  mountToasts() {
    if (document.getElementById('toastContainer')) return;
    const el = document.createElement('div');
    el.id = 'toastContainer';
    el.className = 'toast-container';
    el.setAttribute('aria-live', 'polite');
    document.body.appendChild(el);
  },
  toast(message, type, action) {
    this.mountToasts();
    const container = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = 'toast ' + (type || 'info');
    const icons = { success: '✓', error: '✕', info: 'ℹ', cart: '🛒' };
    const icon = document.createElement('span');
    icon.className = 'toast-icon';
    icon.textContent = icons[type] || icons.info;
    const text = document.createElement('span');
    text.className = 'toast-text';
    text.textContent = message;
    t.appendChild(icon);
    t.appendChild(text);
    if (action && action.href) {
      const a = document.createElement('a');
      a.className = 'toast-action';
      a.href = action.href;
      a.textContent = action.label || 'View';
      t.appendChild(a);
    }
    const close = document.createElement('button');
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Dismiss');
    close.textContent = '×';
    t.appendChild(close);
    let dismissed = false;
    const dismiss = () => {
      if (dismissed) return;
      dismissed = true;
      t.classList.add('leaving');
      setTimeout(() => t.remove(), 250);
    };
    close.addEventListener('click', dismiss);
    container.appendChild(t);
    setTimeout(dismiss, 3400);
    while (container.children.length > 4) container.firstChild.remove();
  },
  mountNav(active) {
    const user = this.user();
    const nav = document.getElementById('site-nav');
    if (!nav) return;
    const name = user ? (user.name || user.email || 'Account') : '';
    const initials = name.split(/\s+/).map(x => x[0] || '').join('').slice(0, 2).toUpperCase() || 'A';
    const isAdmin = !!(this.boot && this.boot.isAdmin);
    nav.innerHTML = `
      <div class="nav-inner">
        <a class="brand" href="index.html"><span class="brand-mark">A</span>ARIVA</a>
        <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false">☰</button>
        <div class="nav-links" id="navLinks">
          <a href="index.html" class="${active==='home'?'active':''}">Home</a>
          <a href="shop.php" class="${active==='shop'?'active':''}">Shop</a>
          <a href="orders.php" class="${active==='orders'?'active':''}">Orders</a>
          <a href="wishlist.php" class="${active==='wishlist'?'active':''}">Wishlist <span id="wishCount" class="badge">${this.wishlist().length}</span></a>
          <a href="cart.php" class="${active==='cart'?'active':''}" id="navCartLink">Cart <span id="cartCount" class="badge">${this.cartCount()}</span></a>
          ${user ? `<div class="account-wrap">
            <button class="account-btn" id="accountBtn" aria-expanded="false"><span class="avatar">${this.esc(initials)}</span><span class="account-name">${this.esc(name.split(' ')[0])}</span></button>
            <div class="account-menu" id="accountMenu">
              <div class="account-email">${this.esc(user.email)}</div>
              <a href="profile.php">My Profile</a>
              <a href="orders.php">My Orders</a>
              <a href="wishlist.php">Wishlist</a>
              ${isAdmin ? `<a href="admin.php">Upload Product</a><a href="admin_orders.php">Manage Orders</a>` : ''}
              <button id="logoutBtn">Logout</button>
            </div>
          </div>` : `<a class="btn-nav solid" href="login.php">Login</a>`}
        </div>
      </div>`;
    const toggle = document.getElementById('navToggle');
    const links = document.getElementById('navLinks');
    if (toggle && links) toggle.addEventListener('click', () => {
      const open = links.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
    const acct = document.getElementById('accountBtn');
    const menu = document.getElementById('accountMenu');
    if (acct && menu) acct.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = menu.classList.toggle('open');
      acct.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', () => { if (menu) menu.classList.remove('open'); });
    const lb = document.getElementById('logoutBtn');
    if (lb) lb.addEventListener('click', () => this.logout());
    const cartLink = document.getElementById('navCartLink');
    if (cartLink && active !== 'cart') {
      cartLink.addEventListener('click', (e) => {
        if (window.innerWidth > 800) { e.preventDefault(); this.openMiniCart(); }
      });
    }
    this.mountToasts();
    this.mountMiniCart();
    this.mountConfirmDialog();
  },
  mountMiniCart() {
    if (document.getElementById('miniCart')) return;
    const el = document.createElement('div');
    el.id = 'miniCart';
    el.className = 'mini-cart';
    el.setAttribute('aria-label', 'Cart preview');
    document.body.appendChild(el);
    el.addEventListener('click', (e) => { if (e.target === el) this.closeMiniCart(); });
  },
  renderMiniCart() {
    const el = document.getElementById('miniCart');
    if (!el) return;
    const cart = this.cart();
    el.innerHTML = `
      <div class="drawer-head"><h3>Your Cart <span class="badge">${this.cartCount()}</span></h3><button class="close-x" onclick="ARIVA.closeMiniCart()" aria-label="Close">&times;</button></div>
      <div class="drawer-body">
        ${cart.length ? cart.map((p, i) => `
          <div class="drawer-item">
            <img src="${this.esc(p.image || '')}" alt="${this.esc(p.name||'')}" onerror="this.style.opacity=.35">
            <div class="drawer-info"><div class="drawer-name">${this.esc(p.name)}</div><div class="drawer-price">${this.money(p.price)}</div>
              <div class="qty-stepper"><button onclick="ARIVA.drawerQty(${i},-1)" aria-label="Decrease">−</button><span>${Number(p.qty)||1}</span><button onclick="ARIVA.drawerQty(${i},1)" aria-label="Increase">+</button></div>
            </div>
            <button class="drawer-remove" onclick="ARIVA.drawerRemove(${i})" aria-label="Remove">×</button>
          </div>`).join('') : '<div class="empty"><p>Your cart is empty.</p><a class="btn" href="shop.php">Browse products</a></div>'}
      </div>
      ${cart.length ? `<div class="drawer-foot">
        <div class="drawer-total">Subtotal: <strong>${this.money(this.cartTotal())}</strong></div>
        <a class="btn" href="cart.php" style="width:100%;">View Cart &amp; Checkout</a>
      </div>` : ''}`;
  },
  drawerQty(i, delta) {
    const c = this.cart();
    if (!c[i]) return;
    c[i].qty = (Number(c[i].qty) || 1) + delta;
    if (c[i].qty <= 0) return this.drawerRemove(i);
    this.setCart(c);
  },
  drawerRemove(i) {
    const name = this.removeFromCart(i);
    this.toast(name + ' removed from cart', 'info');
    if (!this.cart().length) this.closeMiniCart();
  },
  openMiniCart() {
    this.renderMiniCart();
    document.getElementById('miniCart').classList.add('open');
    document.body.classList.add('drawer-open');
  },
  closeMiniCart() {
    const el = document.getElementById('miniCart');
    if (el) el.classList.remove('open');
    document.body.classList.remove('drawer-open');
  },
  mountConfirmDialog() {
    if (document.getElementById('confirmDialog')) return;
    const el = document.createElement('div');
    el.id = 'confirmDialog';
    el.className = 'modal-bg confirm-bg';
    el.innerHTML = `<div class="modal confirm-modal" role="alertdialog" aria-modal="true">
      <h3 id="confirmTitle">Are you sure?</h3><p id="confirmText"></p>
      <div class="confirm-actions"><button class="btn outline" id="confirmNo">Cancel</button><button class="btn danger" id="confirmYes">Confirm</button></div>
    </div>`;
    document.body.appendChild(el);
  },
  confirm(message, title = 'Please confirm') {
    return new Promise(resolve => {
      const el = document.getElementById('confirmDialog');
      document.getElementById('confirmTitle').textContent = title;
      document.getElementById('confirmText').textContent = message;
      el.classList.add('open');
      const done = (val) => {
        el.classList.remove('open');
        document.getElementById('confirmYes').removeEventListener('click', yes);
        document.getElementById('confirmNo').removeEventListener('click', no);
        resolve(val);
      };
      const yes = () => done(true);
      const no = () => done(false);
      document.getElementById('confirmYes').addEventListener('click', yes);
      document.getElementById('confirmNo').addEventListener('click', no);
    });
  },
  openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('open');
    document.body.classList.add('modal-open');
    const focusable = el.querySelector('button, [href], input, select, textarea, model-viewer');
    if (focusable) focusable.focus();
  },
  closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('open');
    document.body.classList.remove('modal-open');
  }
};

document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  ARIVA.closeMiniCart();
  const open = document.querySelector('.modal-bg.open');
  if (open && open.id !== 'confirmDialog') ARIVA.closeModal(open.id);
  const menu = document.getElementById('accountMenu');
  if (menu) menu.classList.remove('open');
});
