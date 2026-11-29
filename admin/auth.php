<?php
require_once __DIR__ . '/../includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('umutadmin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/admin',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_admin(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    return [
        'id' => $_SESSION['admin_id'],
        'email' => $_SESSION['admin_email'] ?? '',
        'name' => $_SESSION['admin_name'] ?? '',
    ];
}

function require_admin(): void {
    if (!current_admin()) {
        header('Location: login.php');
        exit;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): bool {
    $t = $_POST['csrf'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function turnstile_check(string $token): bool {
    if (!defined('TURNSTILE_ENABLED') || !TURNSTILE_ENABLED) return true;
    if ($token === '' || !defined('TURNSTILE_SECRET_KEY') || TURNSTILE_SECRET_KEY === '' || TURNSTILE_SECRET_KEY === 'BURAYA_SECRET_KEY') return false;

    $data = ['secret' => TURNSTILE_SECRET_KEY, 'response' => $token];
    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($remoteIp !== '') $data['remoteip'] = $remoteIp;
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $body = http_build_query($data, '', '&');

    try {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$body, CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded'], CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>10]);
            $raw = curl_exec($ch);
            curl_close($ch);
        } else {
            $ctx = stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/x-www-form-urlencoded\r\n",'content'=>$body,'timeout'=>10]]);
            $raw = @file_get_contents($url, false, $ctx);
        }
        if (!is_string($raw) || $raw === '') return false;
        $result = json_decode($raw, true);
        return is_array($result) && !empty($result['success']);
    } catch (Throwable $e) {
        return false;
    }
}

function redirect_admin(string $tab = 'genel', bool $ok = true, string $msg = ''): void {
    $q = 'tab=' . rawurlencode($tab) . ($ok ? '&ok=1' : '&err=1');
    if ($msg !== '') $q .= '&msg=' . rawurlencode($msg);
    header('Location: content.php?' . $q);
    exit;
}
