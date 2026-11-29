<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../includes/cms.php';
require_once __DIR__ . '/layout.php';

function cms_table_columns(string $table): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) return [];
    try { return db()->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_COLUMN); }
    catch (Throwable $e) { return []; }
}
function cms_flash_redirect(string $page, bool $ok, string $message): void {
    header('Location: '.$page.'?'.($ok?'ok=1':'err=1').'&msg='.rawurlencode($message));
    exit;
}
function cms_require_csrf(): void {
    if (!csrf_check()) { http_response_code(403); exit('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.'); }
}
function cms_slug(string $value): string {
    if (function_exists('slugify')) return slugify($value);
    $value = mb_strtolower(trim($value), 'UTF-8');
    $value = strtr($value, ['ı'=>'i','ğ'=>'g','ü'=>'u','ş'=>'s','ö'=>'o','ç'=>'c']);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim((string)$value, '-') ?: 'sayfa';
}
function cms_safe_url(string $url, bool $allowLocal = true): bool {
    $url = trim($url);
    if ($url === '') return false;
    if ($allowLocal && preg_match('/^(?:[a-zA-Z0-9_\-\/]+\.php(?:\?[a-zA-Z0-9_=&%+\-]*)?|sayfa\.php\?slug=[a-z0-9-]+|#.*)$/', $url)) return true;
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (in_array($scheme, ['mailto','tel'], true)) return (bool)preg_match('/^(mailto:[^\s<>]+|tel:[0-9+(). -]+)$/i', $url);
    return (bool)filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['https','http'], true);
}
function cms_require_table(string $table): void {
    if (!cms_table_exists($table)) {
        http_response_code(503);
        cp_layout_start('Kurulum gerekli','dashboard','Yeni yönetim modülü henüz veritabanına kurulmadı.');
        echo '<div class="cp-card"><div class="cp-card-body"><div class="cp-note"><strong>Kurulum adımı eksik.</strong><br>ZIP içindeki <code>admin/migrations/001_control_panel.sql</code> dosyasını cPanel → phpMyAdmin üzerinden doğru veritabanına bir kez içe aktarın. Mevcut tablolar değiştirilmez; yalnızca <code>cms_</code> önekli yeni tablolar eklenir.</div><p><a class="cp-btn" href="index.php">Kontrol paneline dön</a></p></div></div>';
        cp_layout_end();
        exit;
    }
}
function cms_log(string $action, string $entity, ?int $entityId = null, string $detail = ''): void {
    if (!cms_table_exists('cms_activity_logs')) return;
    try {
        $me = current_admin();
        $st = db()->prepare('INSERT INTO cms_activity_logs (user_id,user_email,action,entity,entity_id,detail,ip_address,created_at) VALUES (?,?,?,?,?,?,?,NOW())');
        $st->execute([$me['id'] ?? null, $me['email'] ?? '', $action, $entity, $entityId, mb_substr($detail,0,500,'UTF-8'), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''),0,45,'UTF-8')]);
    } catch (Throwable $e) {}
}
function cms_format_bytes(int $bytes): string {
    if ($bytes >= 1073741824) return number_format($bytes/1073741824,2,',','.').' GB';
    if ($bytes >= 1048576) return number_format($bytes/1048576,1,',','.').' MB';
    if ($bytes >= 1024) return number_format($bytes/1024,0,',','.').' KB';
    return $bytes.' B';
}
