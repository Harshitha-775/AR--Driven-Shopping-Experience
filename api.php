<?php
require_once __DIR__ . '/auth.php';

$action = $_GET['action'] ?? '';
$user = ariva_current_user();

if ($action === 'csrf') {
  ariva_json(['csrf' => ariva_csrf(), 'user' => $user]);
}
if ($action === 'me') {
  ariva_json(['loggedIn' => !!$user, 'user' => $user, 'csrf' => ariva_csrf()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!ariva_verify_csrf()) ariva_json(['error' => 'Invalid CSRF token. Please refresh.'], 403);
  $body = ariva_body();

  if ($action === 'register') {
    $name = ariva_clean($body['name'] ?? '', 80);
    $email = strtolower(ariva_clean($body['email'] ?? '', 120));
    $pass = (string)($body['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
      ariva_json(['error' => 'Enter a name, valid email, and password of at least 6 characters.'], 400);
    }
    $users = ariva_read_json('users.json');
    foreach ($users as $u) {
      if (($u['email'] ?? '') === $email) ariva_json(['error' => 'An account with this email already exists.'], 409);
    }
    $new = [
      'id' => bin2hex(random_bytes(12)),
      'name' => $name,
      'email' => $email,
      'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
      'created' => date('c')
    ];
    $users[] = $new;
    ariva_write_json('users.json', $users);
    session_regenerate_id(true);
    $_SESSION['user_id'] = $new['id'];
    unset($new['password_hash']);
    ariva_json(['user' => $new, 'csrf' => ariva_csrf()]);
  }

  if ($action === 'login') {
    $email = strtolower(ariva_clean($body['email'] ?? '', 120));
    $pass = (string)($body['password'] ?? '');
    foreach (ariva_read_json('users.json') as $u) {
      if (($u['email'] ?? '') === $email && password_verify($pass, $u['password_hash'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        unset($u['password_hash']);
        ariva_json(['user' => $u, 'csrf' => ariva_csrf()]);
      }
    }
    ariva_json(['error' => 'Invalid email or password.'], 401);
  }

  if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
      $p = session_get_cookie_params();
      setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    ariva_json(['ok' => true]);
  }
}

if (!$user) ariva_json(['error' => 'Unauthorized'], 401);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if ($action === 'products') {
    $file = __DIR__ . '/products.json';
    $products = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
    ariva_json(['products' => is_array($products) ? $products : []]);
  }
  if ($action === 'orders') {
    $mine = array_values(array_filter(ariva_read_json('orders.json'), function ($o) use ($user) {
      return strtolower($o['customer']['email'] ?? '') === strtolower($user['email']);
    }));
    ariva_json(['orders' => array_reverse($mine)]);
  }
  if ($action === 'allOrders') {
    if (!ariva_is_admin($user)) ariva_json(['error' => 'Admin access required'], 403);
    ariva_json(['orders' => array_reverse(ariva_read_json('orders.json'))]);
  }
  if ($action === 'profile') {
    $profiles = ariva_read_json('profiles.json');
    ariva_json(['profile' => $profiles[strtolower($user['email'])] ?? [
      'name' => $user['name'] ?? '',
      'phone' => '',
      'address' => ''
    ]]);
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($action === 'profile') {
    $name = ariva_clean($body['name'] ?? '', 80);
    $phone = preg_replace('/\D/', '', (string)($body['phone'] ?? ''));
    $address = ariva_clean($body['address'] ?? '', 400);
    if ($phone !== '' && strlen($phone) !== 10) ariva_json(['error' => 'Phone number must be exactly 10 digits.'], 400);
    $profiles = ariva_read_json('profiles.json');
    $profiles[strtolower($user['email'])] = ['name' => $name, 'phone' => $phone, 'address' => $address];
    ariva_write_json('profiles.json', $profiles);
    ariva_json(['ok' => true, 'profile' => $profiles[strtolower($user['email'])]]);
  }

  if ($action === 'order') {
    $name = ariva_clean($body['name'] ?? '', 80);
    $phone = preg_replace('/\D/', '', (string)($body['phone'] ?? ''));
    $address = ariva_clean($body['address'] ?? '', 400);
    $payment = ariva_clean($body['payment'] ?? 'Cash on Delivery', 60);
    $items = is_array($body['items'] ?? null) ? $body['items'] : [];
    if ($name === '' || strlen($phone) !== 10 || $address === '' || !$items) {
      ariva_json(['error' => 'Fill in name, 10-digit phone, address, and cart items.'], 400);
    }
    $total = 0;
    $cleanItems = [];
    foreach ($items as $it) {
      $qty = max(1, min(99, (int)($it['qty'] ?? 1)));
      $price = max(0, (float)($it['price'] ?? 0));
      $cleanItems[] = [
        'name' => ariva_clean($it['name'] ?? '', 120),
        'price' => $price,
        'qty' => $qty,
        'image' => ariva_clean($it['image'] ?? '', 200),
        'model' => ariva_clean($it['model'] ?? '', 200)
      ];
      $total += $price * $qty;
    }
    $discount = max(0, min((float)($body['discount'] ?? 0), $total * 0.2));
    $delivery = max(0, min((float)($body['delivery'] ?? 0), 500));
    $total = max(0, $total - $discount + $delivery);
    $profiles = ariva_read_json('profiles.json');
    $profiles[strtolower($user['email'])] = ['name' => $name, 'phone' => $phone, 'address' => $address];
    ariva_write_json('profiles.json', $profiles);
    $order = [
      'id' => (string)(time() * 1000 + random_int(0, 999)),
      'date' => date('d M Y, h:i A'),
      'status' => 'Placed',
      'stage' => 0,
      'customer' => ['name' => $name, 'email' => $user['email'], 'phone' => $phone],
      'address' => $address,
      'payment' => $payment,
      'discount' => $discount,
      'delivery' => $delivery,
      'items' => $cleanItems,
      'total' => $total
    ];
    $orders = ariva_read_json('orders.json');
    $orders[] = $order;
    ariva_write_json('orders.json', $orders);
    ariva_json(['ok' => true, 'order' => $order]);
  }

  if ($action === 'cancelOrder') {
    $id = (string)($body['id'] ?? '');
    $orders = ariva_read_json('orders.json');
    foreach ($orders as &$o) {
      if ((string)($o['id'] ?? '') === $id && strtolower($o['customer']['email'] ?? '') === strtolower($user['email'])) {
        if (($o['status'] ?? 'Placed') !== 'Placed') ariva_json(['error' => 'Only orders with status Placed can be cancelled.'], 400);
        $o['status'] = 'Cancelled';
        ariva_write_json('orders.json', $orders);
        ariva_json(['ok' => true, 'order' => $o]);
      }
    }
    ariva_json(['error' => 'Order not found.'], 404);
  }

  if ($action === 'updateOrderStatus') {
    if (!ariva_is_admin($user)) ariva_json(['error' => 'Admin access required'], 403);
    $id = (string)($body['id'] ?? '');
    $status = ariva_clean($body['status'] ?? '', 30);
    $stages = ['Placed' => 0, 'Confirmed' => 1, 'Packed' => 2, 'Shipped' => 3, 'Delivered' => 4, 'Cancelled' => 0];
    if (!array_key_exists($status, $stages)) ariva_json(['error' => 'Invalid status.'], 400);
    $orders = ariva_read_json('orders.json');
    foreach ($orders as &$o) {
      if ((string)($o['id'] ?? '') === $id) {
        $o['status'] = $status;
        $o['stage'] = $stages[$status];
        ariva_write_json('orders.json', $orders);
        ariva_json(['ok' => true, 'order' => $o]);
      }
    }
    ariva_json(['error' => 'Order not found.'], 404);
  }
}

ariva_json(['error' => 'Unknown action.'], 400);
