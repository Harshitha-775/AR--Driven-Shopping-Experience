<?php
require_once __DIR__ . '/auth.php';
$boot = ['user' => ariva_current_user(), 'csrf' => ariva_csrf()];
$next = $_GET['next'] ?? 'shop.php';
$allowed = ['shop.php','cart.php','wishlist.php','orders.php','profile.php'];
$next = in_array($next, $allowed, true) ? $next : 'shop.php';
if ($boot['user']) {
  header('Location: ' . $next);
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | ARIVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
</head>
<body>
  <header class="site-nav" id="site-nav"></header>

  <div class="auth-wrap">
    <div class="auth-card">
      <h1 id="formTitle">Welcome back</h1>
      <p class="sub" id="formSub">Log in to manage your cart, wishlist, and orders.</p>

      <div id="loginView">
        <form id="loginForm" novalidate>
          <div class="field">
            <label for="loginEmail">Email</label>
            <input id="loginEmail" type="email" autocomplete="email" placeholder="you@example.com" required>
          </div>
          <div class="field">
            <label for="loginPassword">Password</label>
            <input id="loginPassword" type="password" autocomplete="current-password" placeholder="Your password" required>
          </div>
          <button class="btn" type="submit">Log In</button>
          <div id="loginMsg" class="form-msg"></div>
        </form>
        <p class="auth-alt">Don't have an account? <a href="#" id="showSignup">Sign up</a></p>
      </div>

      <div id="signupView" style="display:none;">
        <form id="signupForm" novalidate>
          <div class="field">
            <label for="signupName">Full name</label>
            <input id="signupName" type="text" autocomplete="name" placeholder="Your name" required>
          </div>
          <div class="field">
            <label for="signupEmail">Email</label>
            <input id="signupEmail" type="email" autocomplete="email" placeholder="you@example.com" required>
          </div>
          <div class="field">
            <label for="signupPassword">Password</label>
            <input id="signupPassword" type="password" autocomplete="new-password" placeholder="At least 6 characters" required>
          </div>
          <div class="field">
            <label for="signupConfirm">Confirm password</label>
            <input id="signupConfirm" type="password" autocomplete="new-password" placeholder="Re-enter password" required>
          </div>
          <button class="btn" type="submit">Create Account</button>
          <div id="signupMsg" class="form-msg"></div>
        </form>
        <p class="auth-alt">Already have an account? <a href="#" id="showLogin">Log in</a></p>
      </div>
    </div>
  </div>

  <footer class="footer"><p>&copy; 2026 ARIVA</p></footer>

  <script>window.ARIVA_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="app.js"></script>
  <script>
    ARIVA.mountNav('');
    const next = <?= json_encode($next) ?>;

    function showMsg(id, text, type) {
      const el = document.getElementById(id);
      el.textContent = text;
      el.className = 'form-msg ' + (type || '');
      ARIVA.toast(text, type === 'error' ? 'error' : 'success');
    }
    function showSignup(e){ e && e.preventDefault(); document.getElementById('loginView').style.display='none'; document.getElementById('signupView').style.display='block'; document.getElementById('formTitle').textContent='Create your account'; document.getElementById('formSub').textContent='Sign up to start shopping with ARIVA.'; }
    function showLogin(e){ e && e.preventDefault(); document.getElementById('signupView').style.display='none'; document.getElementById('loginView').style.display='block'; document.getElementById('formTitle').textContent='Welcome back'; document.getElementById('formSub').textContent='Log in to manage your cart, wishlist, and orders.'; }
    document.getElementById('showSignup')?.addEventListener('click', showSignup);
    document.getElementById('showLogin')?.addEventListener('click', showLogin);
    if (location.hash === '#signup') showSignup();

    document.getElementById('signupForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const name = document.getElementById('signupName').value.trim();
      const email = document.getElementById('signupEmail').value.trim().toLowerCase();
      const pass = document.getElementById('signupPassword').value;
      const confirm = document.getElementById('signupConfirm').value;
      if (!name || !email || !pass) return showMsg('signupMsg', 'Please fill in all fields.', 'error');
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showMsg('signupMsg', 'Please enter a valid email address.', 'error');
      if (pass.length < 6) return showMsg('signupMsg', 'Password must be at least 6 characters.', 'error');
      if (pass !== confirm) return showMsg('signupMsg', 'Passwords do not match.', 'error');
      try {
        await ARIVA.api('register', 'POST', { name, email, password: pass });
        showMsg('signupMsg', 'Account created! Redirecting...', 'success');
        setTimeout(() => { window.location.href = next; }, 500);
      } catch (err) { showMsg('signupMsg', err.message, 'error'); }
    });

    document.getElementById('loginForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = document.getElementById('loginEmail').value.trim().toLowerCase();
      const pass = document.getElementById('loginPassword').value;
      if (!email || !pass) return showMsg('loginMsg', 'Please enter your email and password.', 'error');
      try {
        await ARIVA.api('login', 'POST', { email, password: pass });
        showMsg('loginMsg', 'Login successful! Redirecting...', 'success');
        setTimeout(() => { window.location.href = next; }, 400);
      } catch (err) { showMsg('loginMsg', err.message, 'error'); }
    });
  </script>
</body>
</html>
