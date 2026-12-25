<?php
require_once __DIR__ . '/auth.php';
ariva_require_page_login('shop.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
$boot = ['user' => ariva_current_user(), 'csrf' => ariva_csrf()];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Shop | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
</head>
<body>
  <header class="site-nav" id="site-nav"></header>
  <main class="container">
    <div class="section-head" style="padding:0;">
      <div><h2>Explore the Collection</h2><p>Preview any product in 3D or place it in your room with AR.</p></div>
      <span id="resultCount" class="badge" style="font-size:13px;padding:5px 12px;">Loading…</span>
    </div>

    <div class="toolbar">
      <div class="search-wrap">
        <input id="searchInput" type="search" placeholder="Search products, categories…" autocomplete="off" aria-label="Search products">
        <div class="autocomplete" id="autocomplete" role="listbox"></div>
      </div>
      <select id="sortFilter" aria-label="Sort products">
        <option value="featured">Sort: Featured</option>
        <option value="low">Price: Low to High</option>
        <option value="high">Price: High to Low</option>
        <option value="name">Name: A to Z</option>
      </select>
      <div>
        <label for="priceRange" style="font-size:13px;font-weight:700;display:flex;justify-content:space-between;">Max price <span id="priceLabel" style="color:#a67c00;">Any</span></label>
        <input id="priceRange" type="range" min="1000" max="30000" step="1000" value="30000" style="width:100%;accent-color:#ffd600;">
      </div>
    </div>

    <div class="chips" id="categoryChips"></div>
    <div class="filter-status" id="filterStatus"></div>
    <div class="voice-hint" style="color:var(--muted);font-size:13px;margin-top:12px;">Tip: Open a 3D model and tap <strong>🎤 Voice control</strong> — try “open cart”, “add sofa to cart”, “zoom in”, or “show lipstick”.</div>

    <section class="section" style="padding-top:24px;">
      <div class="product-grid" id="productGrid"></div>
      <div id="recentlyViewedWrap"></div>
    </section>
  </main>

  <!-- Product Detail Modal -->
  <div id="detailModal" class="modal-bg" role="dialog" aria-modal="true" aria-label="Product details">
    <div class="modal">
      <button class="close-x" onclick="ARIVA.closeModal('detailModal')" aria-label="Close">&times;</button>
      <div class="detail-grid">
        <img id="detailImage" src="" alt="">
        <div>
          <h2 id="detailName" style="margin:0 0 6px; font-size:26px;"></h2>
          <div id="detailPrice" style="font-size:22px; font-weight:800; color:#333;"></div>
          <p id="detailDesc" style="color:#555; margin:12px 0;"></p>
          <ul class="detail-specs" id="detailSpecs"></ul>
          <div id="detailArTip" style="background:#fff8dc;border-left:3px solid var(--accent);padding:8px 12px;font-size:13px;color:#6b5300;border-radius:6px;"></div>
          <div class="detail-actions">
            <button class="btn" id="detailCartBtn">Add to Cart</button>
            <button class="btn dark" id="detailArBtn">View in 3D / AR</button>
            <button class="icon-heart" id="detailHeartBtn" title="Add to wishlist">♡</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- 3D Modal -->
  <div id="modelModal" class="modal-bg" role="dialog" aria-modal="true" aria-label="3D viewer">
    <div class="modal">
      <button class="close-x" onclick="closeModelView()" aria-label="Close">&times;</button>
      <h2 id="modelTitle" style="margin:0 0 10px; font-size:22px; padding-right:30px;"></h2>
      <div id="modelLoading" class="model-loading">Loading 3D model… <div class="model-progress"><span id="modelBar"></span></div></div>
      <div id="modelError" class="model-error" style="display:none;"></div>
      <div class="model-viewer-wrap">
        <model-viewer id="modelViewer" camera-controls auto-rotate ar ar-modes="webxr scene-viewer quick-look" ar-scale="auto" ar-placement="floor" shadow-intensity="1" exposure="1" tone-mapping="neutral" environment-image="neutral" alt="3D model">
          <button slot="ar-button" class="ar-button">📱 View in your room (AR)</button>
        </model-viewer>
      </div>
      <div class="viewer-actions">
        <button id="arLaunchBtn" class="btn" style="display:none;" title="Place this product in your room using AR">📱 View in Your Room</button>
        <button id="popupMic" class="btn outline" title="Voice Control">🎤 Voice control</button>
        <span class="status" id="viewerStatus" style="color:var(--muted);font-size:13px;">Drag to rotate · Pinch to zoom · Voice commands available</span>
      </div>
      <details style="margin-top:12px;font-size:13px;color:var(--muted);">
        <summary style="cursor:pointer;font-weight:700;">AR help &amp; voice commands</summary>
        <p style="margin:8px 0 0;">AR works on Android Chrome and iPhone Safari over HTTPS. Point your camera at the floor, then tap to place. Try saying: “zoom in”, “turn left”, “open cart”, “add sofa to cart”, “show lipstick”.</p>
      </details>
    </div>
  </div>

  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/1.12.1/model-viewer.min.js"></script>
  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    let products = [];
    const categories = ['all','furniture','bedroom','beauty','accessories'];
    let category = 'all';

    function escapeQuotes(str) { return String(str).replace(/\\/g, '\\\\').replace(/'/g, "\\'"); }
    function speak(text) {
      if (!window.speechSynthesis) return;
      window.speechSynthesis.cancel();
      const utter = new SpeechSynthesisUtterance(text);
      utter.lang = 'en-IN';
      window.speechSynthesis.speak(utter);
    }
    function findProduct(name) {
      const n = String(name || '').toLowerCase().trim();
      return products.find(p => p.name.toLowerCase() === n) || products.find(p => p.name.toLowerCase().includes(n));
    }
    function cssId(name) { return name.replace(/[^a-z0-9]/gi,'_'); }

    function renderChips() {
      const el = document.getElementById('categoryChips');
      el.innerHTML = categories.map(c => {
        const count = c === 'all' ? products.length : products.filter(p => p.category === c).length;
        return `<button class="chip ${category===c?'active':''}" data-cat="${c}">${c==='all'?'All':c.charAt(0).toUpperCase()+c.slice(1)} <span style="opacity:.65;">${count}</span></button>`;
      }).join('');
      el.querySelectorAll('.chip').forEach(b => b.addEventListener('click', () => {
        category = b.dataset.cat;
        renderChips(); renderProducts();
      }));
    }

    function getFiltered() {
      const q = document.getElementById('searchInput').value.trim().toLowerCase();
      const max = Number(document.getElementById('priceRange').value);
      const sort = document.getElementById('sortFilter').value;
      let list = products.filter(p => {
        const matchQ = !q || p.name.toLowerCase().includes(q) || (p.category||'').toLowerCase().includes(q) || (p.desc||'').toLowerCase().includes(q);
        const matchCat = category === 'all' || p.category === category;
        const matchPrice = max >= 30000 || Number(p.price) <= max;
        return matchQ && matchCat && matchPrice;
      });
      if (sort === 'low') list.sort((a,b)=>a.price-b.price);
      if (sort === 'high') list.sort((a,b)=>b.price-a.price);
      if (sort === 'name') list.sort((a,b)=>a.name.localeCompare(b.name));
      return list;
    }

    function renderFilterStatus() {
      const q = document.getElementById('searchInput').value.trim();
      const max = Number(document.getElementById('priceRange').value);
      const pills = [];
      if (category !== 'all') pills.push(`Category: ${category}`);
      if (q) pills.push(`Search: ${ARIVA.esc(q)}`);
      if (max < 30000) pills.push(`Under ${ARIVA.money(max)}`);
      document.getElementById('priceLabel').textContent = max >= 30000 ? 'Any' : ARIVA.money(max);
      document.getElementById('filterStatus').innerHTML = pills.length
        ? `${pills.map(p => `<span class="active-pill">${p}</span>`).join('')}<button class="link-btn" onclick="resetFilters()">Clear all</button>`
        : '';
    }

    function renderAutocomplete() {
      const box = document.getElementById('autocomplete');
      const q = document.getElementById('searchInput').value.trim().toLowerCase();
      if (!q) { box.classList.remove('open'); return; }
      const matches = products.filter(p => p.name.toLowerCase().includes(q)).slice(0, 6);
      if (!matches.length) { box.classList.remove('open'); return; }
      box.innerHTML = matches.map(p => `<button type="button" data-name="${ARIVA.esc(p.name)}"><img src="${ARIVA.esc(p.image)}" alt=""><span>${ARIVA.esc(p.name)}</span><span style="margin-left:auto;color:#888;">${ARIVA.money(p.price)}</span></button>`).join('');
      box.classList.add('open');
      box.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
        document.getElementById('searchInput').value = b.dataset.name;
        box.classList.remove('open');
        renderProducts();
      }));
    }

    function renderRecentlyViewed() {
      const views = ARIVA.recentlyViewed();
      const wrap = document.getElementById('recentlyViewedWrap');
      const items = views.map(n => findProduct(n)).filter(Boolean).slice(0, 5);
      if (!items.length) { wrap.innerHTML = ''; return; }
      wrap.innerHTML = `<div class="section-head" style="margin-top:34px;"><div><h2 style="font-size:24px;">Recently Viewed</h2></div></div>
        <div class="chips">${items.map(p => `<button class="chip" onclick="openDetail('${escapeQuotes(p.name)}')">${ARIVA.esc(p.name)}</button>`).join('')}</div>`;
    }

    function renderProducts() {
      const list = getFiltered();
      const grid = document.getElementById('productGrid');
      document.getElementById('resultCount').textContent = list.length + ' product' + (list.length === 1 ? '' : 's');
      renderFilterStatus();
      grid.innerHTML = list.map(p => {
        const inWish = ARIVA.inWishlist(p.name);
        return `<div class="product-card">
          <div class="product-img-wrap">
            <img src="${ARIVA.esc(p.image)}" alt="${ARIVA.esc(p.name)}" loading="lazy" onerror="this.style.opacity=.35">
            <span class="pill ar">AR</span>
            <button class="heart-overlay ${inWish ? 'active' : ''}" id="heart-${cssId(p.name)}" onclick="toggleWishlist('${escapeQuotes(p.name)}')" title="${inWish ? 'Remove from wishlist' : 'Add to wishlist'}" aria-label="Wishlist">${inWish ? '♥' : '♡'}</button>
          </div>
          <div class="product-name">${ARIVA.esc(p.name)}</div>
          <div class="product-price">${ARIVA.money(p.price)}</div>
          <div class="product-actions">
            <button class="btn" onclick="addToCart('${escapeQuotes(p.name)}')">Add to Cart</button>
            <button class="btn outline" onclick="openDetail('${escapeQuotes(p.name)}')">Details</button>
          </div>
        </div>`;
      }).join('');
      if (!list.length && products.length) {
        const suggestion = products[Math.floor(Math.random()*products.length)].name;
        grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;color:#666;padding:30px;">
          <span class="icon" style="font-size:44px;">🔍</span>
          <p style="font-size:18px;font-weight:700;margin-bottom:6px;">No products found</p>
          <p>Try clearing your filters, or explore a popular pick:</p>
          <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;"><button class="btn" onclick="resetFilters()">Show all products</button><button class="btn outline" onclick="quickShow('${escapeQuotes(suggestion)}')">${ARIVA.esc(suggestion)}</button></div>
        </div>`;
      }
    }

    function resetFilters() {
      category = 'all';
      document.getElementById('searchInput').value = '';
      document.getElementById('priceRange').value = 30000;
      document.getElementById('sortFilter').value = 'featured';
      document.getElementById('autocomplete').classList.remove('open');
      renderChips(); renderProducts();
    }
    function quickShow(name) {
      document.getElementById('searchInput').value = name;
      renderProducts();
    }
    function addToCart(name) {
      const item = findProduct(name);
      if (!item) { ARIVA.toast('Could not find that product.', 'error'); speak('Product not found'); return; }
      ARIVA.addToCart(item);
      ARIVA.toast(item.name + ' added to cart', 'cart', { href:'cart.php', label:'View Cart' });
      speak(item.name + ' added to cart');
    }
    function syncHearts() {
      products.forEach(p => {
        const heart = document.getElementById('heart-' + cssId(p.name));
        if (!heart) return;
        const inWish = ARIVA.inWishlist(p.name);
        heart.classList.toggle('active', inWish);
        heart.textContent = inWish ? '♥' : '♡';
        heart.title = inWish ? 'Remove from wishlist' : 'Add to wishlist';
      });
      const d = document.getElementById('detailHeartBtn');
      if (d && currentDetail) {
        const inWish = ARIVA.inWishlist(currentDetail.name);
        d.classList.toggle('active', inWish);
        d.textContent = inWish ? '♥' : '♡';
      }
      ARIVA.updateBadges();
    }
    function toggleWishlist(name) {
      const item = findProduct(name);
      if (!item) { ARIVA.toast('Could not find that product.', 'error'); return; }
      const added = ARIVA.toggleWishlist(item);
      syncHearts();
      ARIVA.toast(item.name + (added ? ' added to wishlist' : ' removed from wishlist'), added ? 'success' : 'info',
        added ? { href:'wishlist.php', label:'View Wishlist' } : null);
      speak(item.name + (added ? ' added to wishlist' : ' removed from wishlist'));
    }
    function buyNow(name) {
      const item = findProduct(name);
      if (!item) { ARIVA.toast('Could not find that product.', 'error'); return; }
      ARIVA.addToCart(item);
      ARIVA.toast('Proceeding to checkout', 'cart');
      window.location.href = 'cart.php';
    }

    let currentDetail = null;
    function openDetail(name) {
      const item = findProduct(name);
      if (!item) return;
      currentDetail = item;
      ARIVA.markViewed(item.name);
      document.getElementById('detailImage').src = item.image;
      document.getElementById('detailImage').alt = item.name;
      document.getElementById('detailName').textContent = item.name;
      document.getElementById('detailPrice').textContent = ARIVA.money(item.price);
      document.getElementById('detailDesc').textContent = item.desc || '';
      document.getElementById('detailSpecs').innerHTML = (item.specs || []).map(s => `<li>${ARIVA.esc(s)}</li>`).join('');
      const heavy = /modern_sofa|ring_with_turtle|armchair\.glb/i.test(item.model || '');
      document.getElementById('detailArTip').textContent = heavy
        ? 'Tip: This 3D model is detailed and may take a few seconds to load on mobile data.'
        : 'AR tip: On mobile, tap “View in 3D / AR” then “View in Your Room” and point your camera at the floor.';
      syncHearts();
      ARIVA.openModal('detailModal');
      renderRecentlyViewed();
    }
    function closeDetail() { ARIVA.closeModal('detailModal'); currentDetail = null; }
    document.getElementById('detailModal').addEventListener('click', (e) => { if (e.target.id === 'detailModal') closeDetail(); });
    document.getElementById('detailCartBtn').addEventListener('click', () => { if (currentDetail) addToCart(currentDetail.name); });
    document.getElementById('detailArBtn').addEventListener('click', () => { if (currentDetail) { closeDetail(); openModelView(currentDetail.name, currentDetail.model); } });
    document.getElementById('detailHeartBtn').addEventListener('click', () => { if (currentDetail) toggleWishlist(currentDetail.name); });

    const viewer = document.getElementById('modelViewer');
    const loadingEl = document.getElementById('modelLoading');
    const barEl = document.getElementById('modelBar');
    const errorEl = document.getElementById('modelError');
    const arBtn = document.getElementById('arLaunchBtn');
    const statusEl = document.getElementById('viewerStatus');
    function setStatus(msg) { if (statusEl) statusEl.textContent = msg; }
    function openModelView(name, modelUrl) {
      document.getElementById('modelTitle').textContent = name;
      loadingEl.style.display = 'block';
      barEl.style.width = '0%';
      errorEl.style.display = 'none';
      setStatus('Loading ' + name + '…');
      viewer.setAttribute('src', modelUrl);
      viewer.setAttribute('alt', name + ' 3D model');
      ARIVA.openModal('modelModal');
    }
    function closeModelView() {
      ARIVA.closeModal('modelModal');
      viewer.removeAttribute('src');
      loadingEl.style.display = 'none';
      errorEl.style.display = 'none';
    }
    viewer.addEventListener('load', () => {
      loadingEl.style.display = 'none';
      barEl.style.width = '100%';
      errorEl.style.display = 'none';
      setStatus('Drag to rotate · Pinch to zoom · Tap AR to place in your room');
      updateArAvailability();
    });
    viewer.addEventListener('error', () => {
      loadingEl.style.display = 'none';
      errorEl.style.display = 'block';
      errorEl.textContent = 'Could not load this 3D model. Check your connection and try again.';
      ARIVA.toast('Could not load the 3D model.', 'error');
    });
    viewer.addEventListener('progress', (e) => {
      const pct = Math.round((e.detail.totalProgress || 0) * 100);
      barEl.style.width = pct + '%';
      loadingEl.firstChild.textContent = 'Loading 3D model… ' + pct + '% ';
    });
    viewer.addEventListener('ar-status', (e) => setStatus('AR status: ' + (e.detail.status || 'active')));
    function updateArAvailability() {
      const canAr = !!viewer.canActivateAR;
      arBtn.style.display = canAr ? 'inline-block' : 'none';
      if (!canAr) setStatus(window.isSecureContext
        ? '3D ready. AR is available on supported phones (Android Chrome / iPhone Safari).'
        : '3D ready. For AR on your phone, open this site over HTTPS.');
    }
    viewer.addEventListener('can-activate-ar', updateArAvailability);
    arBtn.addEventListener('click', () => {
      if (viewer.canActivateAR) viewer.activateAR();
      else ARIVA.toast('AR is not available on this device/browser.', 'info');
    });
    document.getElementById('modelModal').addEventListener('click', (e) => { if (e.target.id === 'modelModal') closeModelView(); });

    document.getElementById('searchInput').addEventListener('input', () => { renderAutocomplete(); renderProducts(); });
    document.getElementById('searchInput').addEventListener('blur', () => setTimeout(() => document.getElementById('autocomplete').classList.remove('open'), 180));
    document.getElementById('priceRange').addEventListener('input', renderProducts);
    document.getElementById('sortFilter').addEventListener('change', renderProducts);

    function setupSpeechRecognition() {
      const micBtn = document.getElementById('popupMic');
      const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!SR) { micBtn.style.display = 'none'; return; }
      const recognition = new SR();
      recognition.lang = 'en-IN';
      recognition.continuous = false;
      recognition.interimResults = false;
      let listening = false;
      micBtn.addEventListener('click', () => {
        if (listening) { recognition.stop(); return; }
        try { recognition.start(); } catch(e) { console.log(e); }
      });
      recognition.onstart = () => { listening = true; micBtn.textContent = 'Listening…'; };
      recognition.onend = () => { listening = false; micBtn.textContent = '🎤 Voice control'; };
      recognition.onerror = (e) => { ARIVA.toast('Voice error: ' + e.error, 'error'); };
      recognition.onresult = (event) => handleVoiceCommand(event.results[0][0].transcript.toLowerCase().trim());
    }
    function cleanCommand(cmd) { return cmd.replace(/\b(please|now|the|a|an|uh|um)\b/g, ' ').replace(/\s+/g,' ').trim(); }
    function navigateTo(page, label) { ARIVA.toast('Opening ' + (label||page), 'info'); speak('Opening ' + (label||page)); setTimeout(() => { window.location.href = page; }, 450); }
    function openProductIn3D(name) {
      const item = findProduct(name);
      if (item) { openModelView(item.name, item.model); ARIVA.toast('Opening ' + item.name + ' in 3D', 'info'); speak('Opening ' + item.name); }
      else { ARIVA.toast('No product found for ' + name, 'error'); speak('No product found'); }
    }
    function handleVoiceCommand(raw) {
      const cmd = cleanCommand(raw);
      if (document.getElementById('modelModal').classList.contains('open')) {
        if (cmd.includes('close')) { closeModelView(); speak('Closing viewer'); return; }
        if (cmd.includes('left')) { viewer.cameraOrbit = '45deg 75deg 105%'; speak('Turning left'); return; }
        if (cmd.includes('right')) { viewer.cameraOrbit = '-45deg 75deg 105%'; speak('Turning right'); return; }
        if (cmd.includes('up')) { viewer.cameraOrbit = '0deg 45deg 105%'; speak('Moving up'); return; }
        if (cmd.includes('down')) { viewer.cameraOrbit = '0deg 135deg 105%'; speak('Moving down'); return; }
        if (cmd.includes('zoom in')) { viewer.cameraOrbit = '0deg 75deg 80%'; speak('Zooming in'); return; }
        if (cmd.includes('zoom out')) { viewer.cameraOrbit = '0deg 75deg 130%'; speak('Zooming out'); return; }
      }
      if (cmd.includes('open cart') || cmd.includes('go to cart')) return navigateTo('cart.php', 'cart');
      if (cmd.includes('wishlist') && (cmd.includes('open')||cmd.includes('go')||cmd.includes('show')||cmd.includes('my'))) return navigateTo('wishlist.php','wishlist');
      if (cmd.includes('open profile') || cmd.includes('my profile')) return navigateTo('profile.php','profile');
      if (cmd.includes('open orders') || cmd.includes('my orders')) return navigateTo('orders.php','orders');
      if (cmd.includes('home')) return navigateTo('index.html','home');
      if ((cmd.includes('open') || cmd.includes('view') || cmd.includes('show')) && (cmd.includes('3d') || cmd.includes('ar'))) {
        const item = cmd.replace(/open|view|show|in|3d|ar/g,'').trim();
        if (item) return openProductIn3D(item);
      }
      if (cmd.startsWith('buy ')) return buyNow(cmd.replace(/^buy\s+/,'').trim());
      if (cmd.includes('wishlist') || cmd.includes('favorite')) {
        const item = cmd.replace(/add|to|wishlist|favorite|favourites|heart|remove|from/g,'').trim();
        if (item) return toggleWishlist(item);
      }
      if (cmd.includes('add') && cmd.includes('cart')) {
        const item = cmd.replace(/add|to|cart/g,'').trim();
        if (item) return addToCart(item);
      }
      if (cmd.startsWith('add ')) return addToCart(cmd.replace(/^add\s+/, '').trim());
      if (cmd.startsWith('search ') || cmd.startsWith('find ') || cmd.startsWith('show ')) {
        const q = cmd.replace(/^(search|find|show)\s+/,'').trim();
        document.getElementById('searchInput').value = q; renderProducts();
        ARIVA.toast('Showing results for ' + q, 'info'); speak('Showing results for ' + q); return;
      }
      ARIVA.toast("Sorry, I didn't understand that command.", 'error');
      speak("Sorry, I didn't understand that.");
    }

    ARIVA.mountNav('shop');
    setupSpeechRecognition();
    ARIVA.products().then(list => {
      products = list;
      renderChips();
      renderProducts();
      renderRecentlyViewed();
    }).catch(err => {
      document.getElementById('resultCount').textContent = 'Unavailable';
      ARIVA.toast('Could not load products: ' + err.message, 'error');
    });

    window.openModelView = openModelView;
    window.closeModelView = closeModelView;
    window.addToCart = addToCart;
    window.toggleWishlist = toggleWishlist;
    window.buyNow = buyNow;
    window.openDetail = openDetail;
    window.closeDetail = closeDetail;
    window.resetFilters = resetFilters;
    window.quickShow = quickShow;
  </script>
</body>
</html>
