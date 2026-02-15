<?php
declare(strict_types=1);

ini_set('log_errors',  '1');
ini_set('error_log',   '/tmp/errors.log');
error_reporting(E_ALL);

ini_set('session.save_path',    '/tmp');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
session_name('PHPSESSID');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── User store (/tmp/users.json) ───────────────────────────────────────────
define('USERS_FILE', '/tmp/users.json');

function load_users(): array {
    if (!file_exists(USERS_FILE)) return [];
    $raw = file_get_contents(USERS_FILE);
    return $raw ? (json_decode($raw, true) ?? []) : [];
}
function save_users(array $users): void {
    file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT), LOCK_EX);
}
function find_by_username(string $u): ?array {
    foreach (load_users() as $r) if ($r['username'] === $u) return $r;
    return null;
}
function find_by_email(string $e): ?array {
    foreach (load_users() as $r) if ($r['email'] === $e) return $r;
    return null;
}
function update_password(string $username, string $hash): void {
    $users = load_users();
    foreach ($users as &$u) if ($u['username'] === $username) { $u['password'] = $hash; break; }
    save_users($users);
}

// ── Security helpers ───────────────────────────────────────────────────────
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function clean(string $s): string { return strip_tags(trim($s)); }

function csrf_token(): string {
    if (empty($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_verify(): bool {
    return isset($_SESSION['csrf_token'], $_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function require_auth(): void {
    if (empty($_SESSION['username'])) { redirect('/login'); }
}
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ── Layout ─────────────────────────────────────────────────────────────────
function layout_head(string $title): string {
    $t = h($title);
    return <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{$t} — PHP Sessions</title>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Segoe UI',system-ui,sans-serif;background:#f0f2f5;
         min-height:100vh;display:flex;flex-direction:column;align-items:center;
         justify-content:center;padding:5rem 1rem 2rem}
    nav{position:fixed;top:0;left:0;right:0;background:#1a1a2e;
        padding:.75rem 2rem;display:flex;gap:1.5rem;align-items:center}
    nav a{color:#e0e0ff;text-decoration:none;font-size:.9rem}
    nav a:hover{color:#fff;text-decoration:underline}
    .card{background:#fff;border-radius:12px;box-shadow:0 4px 24px rgba(0,0,0,.1);
          padding:2.5rem 2rem;width:100%;max-width:440px}
    h1{font-size:1.5rem;color:#1a1a2e;margin-bottom:1.5rem}
    label{display:block;font-size:.85rem;color:#555;margin:.9rem 0 .3rem}
    input[type=text],input[type=email],input[type=password]{
      width:100%;padding:.6rem .8rem;border:1px solid #ccc;border-radius:6px;
      font-size:1rem;transition:border-color .2s}
    input:focus{outline:none;border-color:#5c6bc0}
    button,.btn{display:inline-block;margin-top:1.4rem;width:100%;padding:.75rem;
      background:#5c6bc0;color:#fff;border:none;border-radius:6px;
      font-size:1rem;cursor:pointer;text-decoration:none;text-align:center;
      transition:background .2s}
    button:hover,.btn:hover{background:#3949ab}
    .btn-danger{background:#e53935}.btn-danger:hover{background:#b71c1c}
    .btn-green{background:#43a047;margin-top:.6rem}.btn-green:hover{background:#2e7d32}
    .alert{padding:.8rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.9rem}
    .alert-error{background:#ffebee;color:#c62828;border:1px solid #ef9a9a}
    .alert-success{background:#e8f5e9;color:#2e7d32;border:1px solid #a5d6a7}
    .info-row{display:flex;justify-content:space-between;padding:.5rem 0;
              border-bottom:1px solid #eee;font-size:.95rem}
    .info-row span:first-child{color:#777}
    p.link{margin-top:1rem;font-size:.85rem;text-align:center;color:#555}
    p.link a{color:#5c6bc0}
    hr{border:none;border-top:1px solid #eee;margin:1.5rem 0}
  </style>
</head><body>
HTML;
}

function layout_nav(bool $auth): string {
    if ($auth) return <<<HTML
<nav>
  <a href="/">Главная</a>
  <a href="/profile">Профиль</a>
</nav>
HTML;
    return <<<HTML
<nav>
  <a href="/">Главная</a>
  <a href="/login">Вход</a>
  <a href="/register">Регистрация</a>
</nav>
HTML;
}

function layout_foot(): string { return '</body></html>'; }
