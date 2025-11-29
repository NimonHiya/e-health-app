<?php
// loader.php
// Central authentication / authorization gateway to be required at the
// top of every page. It will start session (if not started), enforce
// login for protected pages, and enforce admin area access.

// Start session safely and set secure cookie params when possible.
if (session_status() === PHP_SESSION_NONE) {
  $cookieParams = session_get_cookie_params();
  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  // PHP < 7.3 doesn't support array in session_set_cookie_params fully,
  // so fall back when needed. We'll try the modern signature first.
  if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
      'lifetime' => $cookieParams['lifetime'],
      'path' => $cookieParams['path'],
      'domain' => $cookieParams['domain'],
      'secure' => $secure,
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
  } else {
    session_set_cookie_params(
      $cookieParams['lifetime'],
      $cookieParams['path'] . '; samesite=Lax',
      $cookieParams['domain'],
      $secure,
      true
    );
  }
  session_start();
}

// Define which pages are public (no login required).
$PUBLIC_PAGES = [
  'login.php',
  'register.php',
  'index.php',
  'logout.php',
];

$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$script_base = basename($script_name);

// Helper: is page in uploads (static) dir
function is_static_uploads()
{
  $s = $_SERVER['SCRIPT_NAME'] ?? '';
  return strpos($s, '/uploads/') !== false || strpos($s, '/uploads') !== false;
}

// Check: if user not logged in and page is not public -> redirect to login
if (!isset($_SESSION['user_id'])) {
  $isPublic = in_array($script_base, $PUBLIC_PAGES, true) || is_static_uploads();
  if (!$isPublic) {
    $redirect = 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? $_SERVER['PHP_SELF']);
    header('Location: ' . $redirect);
    exit;
  }
} else {
  // User is logged in. Enforce admin area restriction.
  $isAdminArea = strpos($script_name, '/admin/') !== false || strpos($script_name, '/admin') === 0;
  $role = $_SESSION['user_role'] ?? '';
  if ($isAdminArea && $role !== 'admin') {
    http_response_code(403);
    // show friendly 403 page
    if (file_exists(__DIR__ . '/403.php')) {
        include __DIR__ . '/403.php';
    } else {
        echo '403 Forbidden - Anda tidak memiliki akses ke halaman ini.';
    }
    exit;
  }
}

// Helper for pages to require specific roles explicitly.
function require_role($allowed_roles)
{
  if (!is_array($allowed_roles)) {
    $allowed_roles = [$allowed_roles];
  }
  if (!isset($_SESSION['user_role'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    exit;
  }
  if (!in_array($_SESSION['user_role'], $allowed_roles, true)) {
    http_response_code(403);
    if (file_exists(__DIR__ . '/403.php')) {
        include __DIR__ . '/403.php';
    } else {
        echo '403 Forbidden - Anda tidak memiliki hak yang cukup untuk melihat halaman ini.';
    }
    exit;
  }
}

// Usage notes (no output): include this file at the very top of your PHP
// scripts (before any HTML). For pages that need stronger checks, call
// `require_role('admin')` or `require_role(['admin','staff'])`.

return; // no accidental output