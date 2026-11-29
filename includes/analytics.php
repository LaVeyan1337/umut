<?php
/**
 * First-party, privacy-minimised visitor analytics.
 * Stores random cookie identifiers, page paths and referrer host only.
 * It does not store IP addresses, full referrer URLs or user-agent strings.
 */
require_once __DIR__ . '/functions.php';

function site_analytics_table_ready(): bool {
    if (function_exists('cms_table_exists')) return cms_table_exists('cms_analytics_views');
    try {
        $st = db()->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_analytics_views' LIMIT 1");
        return $st->fetchColumn() !== false;
    } catch (Throwable $e) { return false; }
}

function site_analytics_cookie(string $name, int $ttl, bool $secure): string {
    $value = (string)($_COOKIE[$name] ?? '');
    if (!preg_match('/^[a-f0-9]{48,96}$/', $value)) {
        try { $value = bin2hex(random_bytes(24)); }
        catch (Throwable $e) { return ''; }
    }
    if (!headers_sent()) {
        setcookie($name, $value, [
            'expires' => time() + $ttl,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    return $value;
}

function site_analytics_track_page_view(string $pageTitle, string $pageKey): void {
    if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    if (!site_analytics_table_ready()) return;
    $allowed = ['index.php','hakkimda.php','radyo-programlari.php','tiyatro-calismalari.php','akademik-calismalar.php','etkinlikler.php','iletisim.php','blog.php','blog-yazi.php','sayfa.php'];
    $pageKey = strtolower(basename($pageKey));
    if (!in_array($pageKey, $allowed, true)) return;
    $agent = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if ($agent !== '' && preg_match('/bot|crawler|spider|preview|monitoring|uptime|headless|lighthouse|pagespeed/i', $agent)) return;
    if (headers_sent()) return;

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $visitor = site_analytics_cookie('us_cms_visitor', 31536000, $secure);
    $session = site_analytics_cookie('us_cms_session', 1800, $secure);
    if ($visitor === '' || $session === '') return;

    $path = $pageKey;
    $slug = trim((string)($_GET['slug'] ?? ''));
    if (($pageKey === 'sayfa.php' || $pageKey === 'blog-yazi.php') && $slug !== '') {
        $slug = mb_substr(preg_replace('/[^a-zA-Z0-9\-_]/', '', $slug), 0, 160, 'UTF-8');
        if ($slug !== '') $path .= '/' . $slug;
    }
    $title = trim(strip_tags($pageTitle));
    if ($title === '') $title = $pageKey;
    $title = mb_substr($title, 0, 255, 'UTF-8');

    $refHost = '';
    $referrer = (string)($_SERVER['HTTP_REFERER'] ?? '');
    if ($referrer !== '') {
        $host = strtolower((string)parse_url($referrer, PHP_URL_HOST));
        $currentHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $currentHost = preg_replace('/:\d+$/', '', $currentHost);
        $host = preg_replace('/^www\./', '', $host);
        $currentHost = preg_replace('/^www\./', '', $currentHost);
        if ($host !== '' && $host !== $currentHost && preg_match('/^[a-z0-9.-]{1,190}$/', $host)) $refHost = $host;
    }

    try {
        $st = db()->prepare('INSERT INTO cms_analytics_views (visitor_hash, session_hash, page_path, page_title, referrer_host, viewed_at) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([
            hash('sha256', $visitor),
            hash('sha256', $session),
            mb_substr($path, 0, 190, 'UTF-8'),
            $title,
            $refHost,
            date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        // Analytics must never break the public website.
    }
}

function site_analytics_summary(int $days = 30): array {
    $days = max(1, min(365, $days));
    $empty = ['ready'=>false,'views'=>0,'visitors'=>0,'sessions'=>0,'active'=>0,'today_views'=>0,'today_visitors'=>0];
    if (!site_analytics_table_ready()) return $empty;
    $from = date('Y-m-d H:i:s', time() - ($days * 86400));
    $today = date('Y-m-d 00:00:00');
    $activeFrom = date('Y-m-d H:i:s', time() - 300);
    try {
        $st = db()->prepare('SELECT COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors, COUNT(DISTINCT session_hash) AS sessions, COUNT(DISTINCT CASE WHEN viewed_at >= ? THEN visitor_hash END) AS today_visitors, SUM(CASE WHEN viewed_at >= ? THEN 1 ELSE 0 END) AS today_views FROM cms_analytics_views WHERE viewed_at >= ?');
        $st->execute([$today, $today, $from]);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $ac = db()->prepare('SELECT COUNT(DISTINCT session_hash) FROM cms_analytics_views WHERE viewed_at >= ?');
        $ac->execute([$activeFrom]);
        return [
            'ready'=>true,
            'views'=>(int)($r['views'] ?? 0),
            'visitors'=>(int)($r['visitors'] ?? 0),
            'sessions'=>(int)($r['sessions'] ?? 0),
            'active'=>(int)$ac->fetchColumn(),
            'today_views'=>(int)($r['today_views'] ?? 0),
            'today_visitors'=>(int)($r['today_visitors'] ?? 0),
        ];
    } catch (Throwable $e) { return $empty; }
}

function site_analytics_report(int $days = 30): array {
    $days = max(7, min(90, $days));
    $from = date('Y-m-d H:i:s', time() - ($days * 86400));
    $data = ['summary'=>site_analytics_summary($days),'daily'=>[],'pages'=>[],'referrers'=>[]];
    if (empty($data['summary']['ready'])) return $data;
    try {
        $st = db()->prepare('SELECT DATE(viewed_at) AS day, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM cms_analytics_views WHERE viewed_at >= ? GROUP BY DATE(viewed_at) ORDER BY day ASC');
        $st->execute([$from]);
        $daily = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $daily[(string)$r['day']] = ['day'=>(string)$r['day'],'views'=>(int)$r['views'],'visitors'=>(int)$r['visitors']];
        for ($i=$days-1; $i>=0; $i--) {
            $day = date('Y-m-d', time() - ($i*86400));
            $data['daily'][] = $daily[$day] ?? ['day'=>$day,'views'=>0,'visitors'=>0];
        }
        $st = db()->prepare('SELECT page_path, page_title, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM cms_analytics_views WHERE viewed_at >= ? GROUP BY page_path, page_title ORDER BY views DESC LIMIT 12');
        $st->execute([$from]);
        $data['pages'] = $st->fetchAll(PDO::FETCH_ASSOC);
        $st = db()->prepare("SELECT referrer_host, COUNT(*) AS views FROM cms_analytics_views WHERE viewed_at >= ? AND referrer_host <> '' GROUP BY referrer_host ORDER BY views DESC LIMIT 10");
        $st->execute([$from]);
        $data['referrers'] = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
    return $data;
}
