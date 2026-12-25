<?php
require_once __DIR__ . '/auth.php';
ariva_require_page_login('wishlist.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
$boot = ['user' => ariva_current_user(), 'csrf' => ariva_csrf()];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Wishlist | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
  <style>
    .item { display:flex; align-items:center; gap:14px; background:#fff; border-radius:12px; padding:14px; margin:14px auto; max-width:900px; box-shadow:var(--shadow); }
    .item img { width:96px; height:96px; object-fit:cover; border-radius:10px; background:#f3f3f3; }
    .info { flex:1; }
    .name { font-weight:700; margin-bottom:4px; }
    .price { color:#555; }
    .actions { display:flex; gap:8px; flex-wrap:wrap; }
  </style>
</head>
<body>
  <header class="site-nav" id="site-nav"></header>
  <main class="container">
    <div class="page-head"><h1>Your Wishlist</h1><a class="btn outline" href="shop.php">Continue Shopping</a></div>
    <div id="wishlistContainer"></div>
  </main>
  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    ARIVA.mountNav('wishlist');
    function render() {
      const wishlist = ARIVA.wishlist();
      const container = document.getElementById('wishlistContainer');
      if (!wishlist.length) {
        container.innerHTML = '<div class="empty"><span class="icon">♡</span><p>Your wishlist is empty.</p><p><a class="btn" href="shop.php">Find something you love</a></p></div>';
        return;
      }
      container.innerHTML = wishlist.map((p, i) => `
        <div class="item">
          <img src="${ARIVA.esc(p.image || '')}" alt="${ARIVA.esc(p.name||'Product')}" onerror="this.style.opacity=.35">
          <div class="info"><div class="name">${ARIVA.esc(p.name)}</div><div class="price">${ARIVA.money(p.price)}</div></div>
          <div class="actions">
            <button class="btn sm" onclick="moveToCart(${i})">Add to Cart</button>
            <button class="btn outline sm" onclick="removeItem(${i})">Remove</button>
          </div>
        </div>`).join('');
    }
    function removeItem(index) {
      const w = ARIVA.wishlist();
      const name = w[index] ? w[index].name : 'Item';
      w.splice(index, 1);
      ARIVA.setWishlist(w);
      ARIVA.toast(name + ' removed from wishlist', 'info');
      render();
    }
    function moveToCart(index) {
      const w = ARIVA.wishlist();
      const item = w[index];
      if (!item) return;
      ARIVA.addToCart(item);
      w.splice(index, 1);
      ARIVA.setWishlist(w);
      ARIVA.toast(item.name + ' moved to cart', 'cart', { href:'cart.php', label:'View Cart' });
      render();
    }
    window.removeItem = removeItem;
    window.moveToCart = moveToCart;
    render();
  </script>
</body>
</html>
