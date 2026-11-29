<?php
/**
 * Optional CMS tables. The public site continues to run with its original
 * navigation and metadata until the admin migration has been imported.
 */
require_once __DIR__ . '/functions.php';

function cms_table_exists(string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) return $cache[$table] = false;

    // Use INFORMATION_SCHEMA instead of SHOW TABLES LIKE with a bound value.
    // This avoids driver/server differences with prepared SHOW statements and
    // treats underscores as literal characters rather than LIKE wildcards.
    try {
        $st = db()->prepare(
            'SELECT 1 FROM information_schema.TABLES '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
        );
        $st->execute([$table]);
        return $cache[$table] = ($st->fetchColumn() !== false);
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function cms_get_menu_items(string $area = 'header'): array {
    $fallback = [
        'header' => [
            ['Ana Sayfa', 'index.php', '_self'],
            ['Hakkımda', 'hakkimda.php', '_self'],
            ['Radyo Programları', 'radyo-programlari.php', '_self'],
            ['Tiyatro Çalışmaları', 'tiyatro-calismalari.php', '_self'],
            ['Akademik Çalışmalar', 'akademik-calismalar.php', '_self'],
            ['Teşekkür ve Takdir Belgeleri', 'etkinlikler.php', '_self'],
            ['İletişim', 'iletisim.php', '_self'],
        ],
        'footer' => [
            ['Hakkımda', 'hakkimda.php', '_self'],
            ['Radyo Programları', 'radyo-programlari.php', '_self'],
            ['Tiyatro Çalışmaları', 'tiyatro-calismalari.php', '_self'],
            ['Akademik Çalışmalar', 'akademik-calismalar.php', '_self'],
            ['İletişim', 'iletisim.php', '_self'],
        ],
    ];
    if (!cms_table_exists('cms_menu_items')) return $fallback[$area] ?? [];
    try {
        $st = db()->prepare('SELECT label, url, target FROM cms_menu_items WHERE menu_area = ? AND is_active = 1 ORDER BY sort_order ASC, id ASC');
        $st->execute([$area]);
        $rows = [];
        foreach ($st->fetchAll() as $r) {
            $label = trim((string)($r['label'] ?? ''));
            $href = trim((string)($r['url'] ?? ''));
            if ($label === '' || $href === '') continue;
            $rows[] = [$label, $href, ($r['target'] ?? '_self') === '_blank' ? '_blank' : '_self'];
        }
        // Boş bir liste, yöneticinin tüm bağlantıları gizlemek istemesi olabilir.
        return $rows;
    } catch (Throwable $e) {
        return $fallback[$area] ?? [];
    }
}

/** Return the active public-menu label for a local PHP page, or its fallback. */
function cms_public_menu_label(string $pagePath, string $fallback = ''): string {
    $wanted = strtolower(basename((string)(parse_url($pagePath, PHP_URL_PATH) ?: $pagePath)));
    if ($wanted === '') return $fallback;
    foreach (cms_get_menu_items('header') as $item) {
        $label = trim((string)($item[0] ?? ''));
        $url = trim((string)($item[1] ?? ''));
        if ($label === '' || $url === '') continue;
        $path = parse_url($url, PHP_URL_PATH);
        $candidate = strtolower(basename((string)($path ?: $url)));
        if ($candidate === $wanted) return $label;
    }
    return $fallback;
}

function cms_get_page_meta(string $pageKey): array {
    if (!cms_table_exists('cms_page_meta')) return [];
    try {
        $st = db()->prepare('SELECT title, description, og_image, noindex FROM cms_page_meta WHERE page_key = ? LIMIT 1');
        $st->execute([$pageKey]);
        $r = $st->fetch();
        return is_array($r) ? $r : [];
    } catch (Throwable $e) {
        return [];
    }
}

function cms_get_published_page(string $slug): ?array {
    if (!cms_table_exists('cms_pages')) return null;
    try {
        $st = db()->prepare("SELECT * FROM cms_pages WHERE slug = ? AND status = 'published' LIMIT 1");
        $st->execute([$slug]);
        $r = $st->fetch();
        return is_array($r) ? $r : null;
    } catch (Throwable $e) {
        return null;
    }
}

function cms_get_blog_categories(): array {
    if (!cms_table_exists('cms_blog_categories')) return [];
    try { return db()->query('SELECT * FROM cms_blog_categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC')->fetchAll(); }
    catch (Throwable $e) { return []; }
}

function cms_get_blog_posts(int $limit = 12, ?int $categoryId = null): array {
    if (!cms_table_exists('cms_blog_posts')) return [];
    try {
        $limit = max(1, min(50, $limit));
        $sql = "SELECT p.*, c.name AS category_name FROM cms_blog_posts p LEFT JOIN cms_blog_categories c ON c.id = p.category_id WHERE p.status = 'published' AND (p.published_at IS NULL OR p.published_at <= NOW())";
        if ($categoryId !== null && $categoryId > 0) $sql .= ' AND p.category_id = ?';
        $sql .= ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT ?';
        $st = db()->prepare($sql);
        $i = 1; if ($categoryId !== null && $categoryId > 0) $st->bindValue($i++, $categoryId, PDO::PARAM_INT);
        $st->bindValue($i, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function cms_get_blog_post(string $slug): ?array {
    if (!cms_table_exists('cms_blog_posts')) return null;
    try {
        $st = db()->prepare("SELECT p.*, c.name AS category_name FROM cms_blog_posts p LEFT JOIN cms_blog_categories c ON c.id = p.category_id WHERE p.slug = ? AND p.status = 'published' AND (p.published_at IS NULL OR p.published_at <= NOW()) LIMIT 1");
        $st->execute([$slug]);
        $r = $st->fetch();
        return is_array($r) ? $r : null;
    } catch (Throwable $e) {
        return null;
    }
}


function cms_set_option(string $key, string $value): void {
    if (!preg_match('/^[a-z0-9_]{1,120}$/', $key)) {
        throw new InvalidArgumentException('Geçersiz site ayarı anahtarı.');
    }
    if (!cms_table_exists('cms_site_options')) {
        throw new RuntimeException('CMS ayar tablosu bulunamadı.');
    }
    $st = db()->prepare(
        'INSERT INTO cms_site_options (option_key, option_value) VALUES (?, ?) '
        . 'ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)'
    );
    $st->execute([$key, $value]);
}

/** Kategori adlarını teknik kategori değerlerini değiştirmeden özelleştirir. */
function cms_certificate_award_categories(): array {
    $defaults = certificate_award_categories();
    $labels = [];
    foreach ($defaults as $key => $defaultLabel) {
        $value = trim(cms_get_option('award_category_' . $key, $defaultLabel));
        $labels[$key] = $value !== '' ? $value : $defaultLabel;
    }
    return $labels;
}

function cms_get_option(string $key, string $default = ''): string {
    static $cache = [];
    if (array_key_exists($key, $cache)) return $cache[$key];
    if (!preg_match('/^[a-z0-9_]{1,120}$/', $key) || !cms_table_exists('cms_site_options')) return $cache[$key] = $default;
    try {
        $st = db()->prepare('SELECT option_value FROM cms_site_options WHERE option_key = ? LIMIT 1');
        $st->execute([$key]);
        $value = $st->fetchColumn();
        return $cache[$key] = ($value === false ? $default : (string)$value);
    } catch (Throwable $e) {
        return $cache[$key] = $default;
    }
}

function cms_asset_url(string $value, string $default = ''): string {
    $value = trim($value);
    if ($value === '') $value = $default;
    if ($value === '') return '';
    if (preg_match('~^https?://~i', $value)) return $value;
    $value = ltrim($value, '/');
    if (str_contains($value, '..') || !preg_match('~^(?:assets|uploads)/[A-Za-z0-9._/-]+$~', $value)) return $default !== '' ? cms_asset_url($default) : '';
    return url($value);
}

function cms_get_social_links(): array {
    $labels = [
        'social_instagram' => 'Instagram',
        'social_youtube' => 'YouTube',
        'social_linkedin' => 'LinkedIn',
        'social_facebook' => 'Facebook',
        'social_x' => 'X',
    ];
    $out = [];
    foreach ($labels as $key => $label) {
        $href = trim(cms_get_option($key, ''));
        if ($href !== '' && filter_var($href, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($href, PHP_URL_SCHEME)), ['http','https'], true)) {
            $out[] = ['label' => $label, 'url' => $href];
        }
    }
    return $out;
}
