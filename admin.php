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
$imgDir = __DIR__ . '/uploads/images/';
$modelDir = __DIR__ . '/uploads/models/';
if (!is_dir($imgDir)) mkdir($imgDir, 0775, true);
if (!is_dir($modelDir)) mkdir($modelDir, 0775, true);
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!ariva_verify_csrf()) { $err = 'Invalid CSRF token. Please refresh.'; }
  else {
    $name = ariva_clean($_POST['name'] ?? '', 120);
    $price = (float)($_POST['price'] ?? 0);
    $category = ariva_clean($_POST['category'] ?? 'furniture', 40);
    $desc = ariva_clean($_POST['desc'] ?? '', 400);
    if (!$name || $price <= 0) $err = 'Please enter a product name and price.';
    else {
      $imgPath = '';
      if (!empty($_FILES['image']['name'])) {
        $imgName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['image']['name']));
        if (move_uploaded_file($_FILES['image']['tmp_name'], $imgDir . $imgName)) $imgPath = 'uploads/images/' . $imgName;
      }
      $modelPath = '';
      if (!empty($_FILES['model']['name'])) {
        $modelName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['model']['name']));
        if (move_uploaded_file($_FILES['model']['tmp_name'], $modelDir . $modelName)) $modelPath = 'uploads/models/' . $modelName;
      }
      $file = __DIR__ . '/products.json';
      $products = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
      if (!is_array($products)) $products = [];
      $products[] = [
        'name' => $name, 'price' => $price, 'category' => $category, 'image' => $imgPath,
        'model' => $modelPath, 'desc' => $desc, 'specs' => ['Category: ' . ucfirst($category), 'AR placement: Floor']
      ];
      file_put_contents($file, json_encode($products, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
      $msg = 'Product "' . $name . '" uploaded successfully!';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin | ARIVA Product Upload</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="site.css">
</head>
<body>
<header class="site-nav" id="site-nav"></header>
<main class="container">
  <div class="profile-card">
    <h1>Upload New Product</h1>
    <p class="sub">Signed in as <?= htmlspecialchars($admin['email'], ENT_QUOTES) ?> · Products appear on the Shop page immediately.</p>
    <?php if ($msg) echo "<p class='form-msg success'>" . htmlspecialchars($msg, ENT_QUOTES) . "</p>"; ?>
    <?php if ($err) echo "<p class='form-msg error'>" . htmlspecialchars($err, ENT_QUOTES) . "</p>"; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(ariva_csrf(), ENT_QUOTES) ?>">
      <div class="field"><label>Product Name</label><input type="text" name="name" required></div>
      <div class="field"><label>Price (Rs.)</label><input type="number" name="price" step="0.01" min="1" required></div>
      <div class="field"><label>Category</label><select name="category"><option value="furniture">Furniture</option><option value="bedroom">Bedroom</option><option value="beauty">Beauty</option><option value="accessories">Accessories</option></select></div>
      <div class="field"><label>Description</label><textarea name="desc" rows="2"></textarea></div>
      <div class="field"><label>Product Image (.jpg, .png)</label><input type="file" name="image" accept="image/*" required></div>
      <div class="field"><label>3D Model (.glb, .gltf)</label><input type="file" name="model" accept=".glb,.gltf" required></div>
      <button class="btn" type="submit">Upload Product</button>
    </form>
    <p style="margin-top:16px;"><a class="link-btn" href="admin_orders.php">Manage Orders →</a> · <a class="link-btn" href="shop.php">← Back to Shop</a></p>
  </div>
</main>
<footer class="footer"><p>&copy; 2026 ARIVA</p></footer>
<script>window.ARIVA_BOOT = <?= json_encode(['user' => $admin, 'csrf' => ariva_csrf(), 'isAdmin' => true], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="app.js"></script>
<script>ARIVA.mountNav('');</script>
</body>
</html>
