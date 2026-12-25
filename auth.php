<?php
if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
  ]);
  session_start();
}

define('ARIVA_ADMIN_EMAILS', ['mharshitha775@gmail.com']);
define('ARIVA_DATA', __DIR__ . '/data');
if (!is_dir(ARIVA_DATA)) mkdir(ARIVA_DATA, 0775, true);

function ariva_read_json($name, $default = []) {
  $file = ARIVA_DATA . '/' . $name;
  if (!file_exists($file)) return $default;
  $fp = fopen($file, 'r');
  if (!$fp) return $default;
  flock($fp, LOCK_SH);
  $raw = stream_get_contents($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  $data = json_decode($raw, true);
  return is_array($data) ? $data : $default;
}

function ariva_write_json($name, $data) {
  $file = ARIVA_DATA . '/' . $name;
  $fp = fopen($file, 'c+');
  if (!$fp) return false;
  flock($fp, LOCK_EX);
  ftruncate($fp, 0);
  rewind($fp);
  fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return true;
}

function ariva_csrf() {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}

function ariva_verify_csrf() {
  $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
  return is_string($token) && hash_equals(ariva_csrf(), $token);
}

function ariva_current_user() {
  if (empty($_SESSION['user_id'])) return null;
  foreach (ariva_read_json('users.json') as $u) {
    if (($u['id'] ?? '') === $_SESSION['user_id']) {
      unset($u['password_hash']);
      return $u;
    }
  }
  return null;
}

function ariva_is_admin($user = null) {
  $user = $user ?: ariva_current_user();
  return $user && in_array(strtolower($user['email'] ?? ''), array_map('strtolower', ARIVA_ADMIN_EMAILS), true);
}

function ariva_require_page_login($next) {
  if (!ariva_current_user()) {
    header('Location: login.php?next=' . rawurlencode($next));
    exit;
  }
}

function ariva_json($data, $status = 200) {
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

function ariva_body() {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function ariva_clean($value, $max = 500) {
  $s = trim((string)$value);
  if (function_exists('mb_substr')) return mb_substr($s, 0, $max, 'UTF-8');
  $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
  return $chars === false ? substr($s, 0, $max) : implode('', array_slice($chars, 0, $max));
}
