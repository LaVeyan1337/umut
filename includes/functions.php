<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/security.php';

/** HTML kaçış (XSS koruması) */
function e($v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Yönetim panelindeki zengin metin alanları için sınırlı HTML temizleyici.
 * Yalnızca tipografi ve temel bağlantı etiketlerine izin verilir.
 */
function sanitize_rich_html(string $html): string {
    $html = trim($html);
    if ($html === '') return '';

    $allowedTags = '<p><br><strong><b><em><i><u><s><del><ul><ol><li><blockquote><a><span><font><div><h1><h2><h3><sup><sub><hr>';
    $html = strip_tags($html, $allowedTags);

    // Script/event handler benzeri öznitelikleri tamamen kaldır.
    $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/iu', '', $html);
    $html = preg_replace('/\s+(?:src|srcdoc|formaction)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/iu', '', $html);

    // style alanında yalnızca tipografik kurallara izin ver.
    $html = preg_replace_callback('/\sstyle\s*=\s*(["\'])(.*?)\1/isu', static function ($m) {
        $style = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        $rules = [];
        foreach (preg_split('/\s*;\s*/', $style) as $rule) {
            if (strpos($rule, ':') === false) continue;
            [$prop, $value] = array_map('trim', explode(':', $rule, 2));
            $prop = strtolower($prop);
            if ($prop === 'text-align' && preg_match('/^(left|right|center|justify)$/i', $value)) {
                $rules[] = 'text-align:' . strtolower($value);
            } elseif ($prop === 'font-family' && preg_match('/^[a-z0-9 ,\'"-]+$/i', $value)) {
                $rules[] = 'font-family:' . $value;
            } elseif ($prop === 'font-size' && preg_match('/^(?:[0-9]+(?:\.[0-9]+)?)(px|pt|em|rem|%)$/i', $value)) {
                $rules[] = 'font-size:' . strtolower($value);
            } elseif ($prop === 'font-weight' && preg_match('/^(normal|bold|[1-9]00)$/i', $value)) {
                $rules[] = 'font-weight:' . strtolower($value);
            } elseif ($prop === 'font-style' && preg_match('/^(normal|italic|oblique)$/i', $value)) {
                $rules[] = 'font-style:' . strtolower($value);
            } elseif ($prop === 'text-decoration' && preg_match('/^(none|underline|line-through)$/i', $value)) {
                $rules[] = 'text-decoration:' . strtolower($value);
            } elseif (in_array($prop, ['color','background-color'], true) && preg_match('/^(?:#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})|rgb\(\s*(?:25[0-5]|2[0-4]\d|1?\d?\d)\s*,\s*(?:25[0-5]|2[0-4]\d|1?\d?\d)\s*,\s*(?:25[0-5]|2[0-4]\d|1?\d?\d)\s*\))$/i', $value)) {
                $rules[] = $prop . ':' . strtolower($value);
            }
        }
        return $rules ? ' style="' . e(implode(';', $rules)) . '"' : '';
    }, $html);

    // Bağlantıları https/http/mailto ile sınırla ve güvenli hedef ekle.
    $html = preg_replace_callback('/<a\b([^>]*)>/iu', static function ($m) {
        $attrs = $m[1];
        $href = '';
        if (preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/isu', $attrs, $hm)) {
            $href = html_entity_decode(trim($hm[2]), ENT_QUOTES, 'UTF-8');
        } elseif (preg_match('/\bhref\s*=\s*([^\s>]+)/iu', $attrs, $hm)) {
            $href = html_entity_decode(trim($hm[1], " \t\n\r\0\x0B\"'"), ENT_QUOTES, 'UTF-8');
        }
        if ($href === '' || !preg_match('#^(?:https?://|mailto:)#i', $href)) {
            return '<a>';
        }
        return '<a href="' . e($href) . '" target="_blank" rel="noopener noreferrer">';
    }, $html);

    // Geri kalan öznitelikleri sınırlı tut. editor içeriğinde class/id taşıma.
    $html = preg_replace_callback('/<(p|br|strong|b|em|i|u|s|del|ul|ol|li|blockquote|span|font|div|h1|h2|h3|sup|sub|hr)\b([^>]*)>/iu', static function ($m) {
        $tag = strtolower($m[1]);
        $attrs = '';
        $raw = $m[2];
        if (in_array($tag, ['span','div','p','blockquote','h1','h2','h3'], true) && preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/isu', $raw, $sm)) {
            $attrs = $sm[0];
        } elseif ($tag === 'font') {
            if (preg_match('/\bface\s*=\s*(["\'])(.*?)\1/isu', $raw, $fm) && preg_match('/^[a-z0-9 ,\'"-]+$/i', $fm[2])) {
                $attrs .= ' face="' . e($fm[2]) . '"';
            }
            if (preg_match('/\bsize\s*=\s*(["\'])([1-7])\1/isu', $raw, $fsm)) {
                $attrs .= ' size="' . $fsm[2] . '"';
            }
            if (preg_match('/\bcolor\s*=\s*(["\'])(#[0-9a-f]{3}|#[0-9a-f]{6}|#[0-9a-f]{8})\1/isu', $raw, $cm)) {
                $attrs .= ' color="' . strtolower($cm[2]) . '"';
            }
        }
        return '<' . $tag . ($attrs !== '' ? ' ' . ltrim($attrs) : '') . '>';
    }, $html);

    // Kullanıcı içeriğinin etrafındaki gereksiz boşlukları bırakma.
    return trim($html);
}

/** Düz metni zengin metin HTML'ine dönüştürür. */
function rich_text_html(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('/<\/?(?:p|br|strong|b|em|i|u|s|del|ul|ol|li|blockquote|a|span|font|div|h1|h2|h3|sup|sub|hr)\b/i', $value)) {
        return sanitize_rich_html($value);
    }
    $blocks = preg_split('/\R{2,}/', $value) ?: [$value];
    $out = '';
    foreach ($blocks as $block) {
        $block = trim((string)$block);
        if ($block === '') continue;
        $out .= '<p>' . nl2br(e($block), false) . '</p>';
    }
    return $out;
}

/** Mevcut metin sarmalayıcılarının görünümünü koruyarak rich HTML döndürür. */
function rich_text_fragment(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('/<\/?(?:p|br|strong|b|em|i|u|s|del|ul|ol|li|blockquote|a|span|font|div|h1|h2|h3|sup|sub|hr)\b/i', $value)) {
        return sanitize_rich_html($value);
    }
    return nl2br(e($value), false);
}

/** Başlık/etiket gibi tek satırlık alanlar için güvenli inline HTML. */
function rich_text_inline(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (!preg_match('/<\/?(?:strong|b|em|i|u|s|del|a|span|font|sup|sub|br)\b/i', $value)) {
        return nl2br(e($value), false);
    }
    $html = sanitize_rich_html($value);
    // Tek satırlık alanlarda blok etiketleri, başlıkların içine yerleşmelerini önlemek için kaldır.
    $html = preg_replace('/<\/?(?:p|div|h1|h2|h3|blockquote|ul|ol|li|hr)\b[^>]*>/iu', '', $html);
    $html = preg_replace('/<br\s*\/?\s*>/iu', ' ', (string)$html);
    return trim((string)$html);
}

/** Rich text içeriğinin yalnızca düz metin karşılığını döndürür. */
function rich_text_plain(string $value): string {
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/<br\s*\/?>/i', "\n", $value);
    $value = preg_replace('/<\/p>|<\/div>|<\/li>|<\/blockquote>/i', "\n", $value);
    $value = strip_tags($value);
    $value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
    $value = preg_replace("/\n{3,}/", "\n\n", $value);
    return trim((string)$value);
}

/** Uzun rich text alanları için aç/kapat bileşeni. */

/** Bölüm başlıkları kullanıcı tarafından girildiği gibi döndürülür. Boş değer bilerek boştur. */
function certificate_awards_setting(array $settings, string $key): string {
    $value = (string)($settings[$key] ?? '');
    // Önceki editör sürümlerinden kalan &amp;nbsp; gibi çift kodlanmış boşlukları düzelt.
    for ($i = 0; $i < 2; $i++) {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === $value) break;
        $value = $decoded;
    }
    return trim(str_replace(["\xC2\xA0", "\xA0"], ' ', $value));
}

function rich_collapsible(string $value, string $class = ''): string {
    $html = rich_text_html($value);
    if ($html === '') return '';
    return '<div class="rich-collapsible ' . e(trim($class)) . '" data-collapsible>'
        . '<div class="rich-collapsible-body">' . $html . '</div>'
        . '<button type="button" class="collapsible-toggle" data-collapsible-toggle hidden>Devamını Oku <span aria-hidden="true">↓</span></button>'
        . '</div>';
}


/** Ana görsel kadraj konumu için DB destekli yardımcılar. */
function ensure_media_positions_table(): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try {
        $pdo = db();
        $pdo->exec("CREATE TABLE IF NOT EXISTS media_positions (
            media_key CHAR(40) NOT NULL,
            media_url TEXT NOT NULL,
            position_x TINYINT UNSIGNED NOT NULL DEFAULT 50,
            position_y TINYINT UNSIGNED NOT NULL DEFAULT 50,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (media_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        // Kadraj ayarı çalışmasa da site varsayılan merkez kadrajla çalışmaya devam eder.
    }
}

function normalize_media_position($value): array {
    if (is_array($value)) {
        $x = $value['x'] ?? 50;
        $y = $value['y'] ?? 50;
    } else {
        $decoded = json_decode((string)$value, true);
        $x = is_array($decoded) ? ($decoded['x'] ?? 50) : 50;
        $y = is_array($decoded) ? ($decoded['y'] ?? 50) : 50;
    }
    return [
        'x' => max(0, min(100, (int)round((float)$x))),
        'y' => max(0, min(100, (int)round((float)$y))),
    ];
}

function media_position_key(string $url): string {
    return sha1(trim($url));
}

function getMediaPosition(string $url): array {
    $url = trim($url);
    if ($url === '') return ['x' => 50, 'y' => 50];
    ensure_media_positions_table();
    try {
        $st = db()->prepare('SELECT position_x, position_y FROM media_positions WHERE media_key = ? LIMIT 1');
        $st->execute([media_position_key($url)]);
        $row = $st->fetch();
        if ($row) return normalize_media_position(['x' => $row['position_x'], 'y' => $row['position_y']]);
    } catch (Throwable $e) {
    }
    return ['x' => 50, 'y' => 50];
}

function saveMediaPosition(string $url, $position): void {
    $url = trim($url);
    if ($url === '') return;
    $pos = normalize_media_position($position);
    ensure_media_positions_table();
    try {
        $st = db()->prepare('INSERT INTO media_positions (media_key, media_url, position_x, position_y) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE media_url = VALUES(media_url), position_x = VALUES(position_x), position_y = VALUES(position_y)');
        $st->execute([media_position_key($url), $url, $pos['x'], $pos['y']]);
    } catch (Throwable $e) {
    }
}

function media_object_position_style(string $url): string {
    $pos = getMediaPosition($url);
    return ' style="object-position:' . (int)$pos['x'] . '% ' . (int)$pos['y'] . '%"';
}

/** JSON dizi kolonunu diziye çevir */
function jarr($v): array {
    if (is_array($v)) return $v;
    $d = json_decode((string)$v, true);
    return is_array($d) ? $d : [];
}

/** Site kök adresi (config boşsa otomatik) */
function base_url(): string {
    if (defined('SITE_BASE_URL') && SITE_BASE_URL !== '') {
        return rtrim(SITE_BASE_URL, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // uygulama alt dizinde olabilir
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim($dir, '/');
    // admin klasöründeysek bir üstüe çık
    if (substr($dir, -6) === '/admin') { $dir = substr($dir, 0, -6); }
    return $scheme . '://' . $host . $dir;
}

/** Verilen sayfa yoluna tam URL */
function url(string $path = ''): string {
    return base_url() . '/' . ltrim($path, '/');
}

/** Site ayarları (tekil) */
function getSettings(): array {
    static $s = null;
    if ($s !== null) return $s;
    $row = db()->query('SELECT * FROM site_settings WHERE id = 1')->fetch();
    $s = $row ?: [];
    return $s;
}

function getAboutParagraphs(): array {
    return db()->query('SELECT * FROM about_paragraphs ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getHighlights(): array {
    return db()->query('SELECT * FROM highlights ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getProjects(): array {
    return db()->query('SELECT * FROM projects ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getPortfolioCategories(): array {
    return db()->query('SELECT * FROM portfolio_categories ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getEvents(): array {
    return db()->query('SELECT * FROM events ORDER BY sort_order ASC, id ASC')->fetchAll();
}

/** Kategori anahtarları sabittir; görünen adları CMS ayarlarından değiştirilebilir. */
function certificate_award_default_categories(): array {
    return [
        'certificates' => 'Sertifikalar',
        'attendance' => 'Katılım Belgeleri',
        'thanks' => 'Teşekkür ve Takdirnameler',
        'other' => 'Ödüller ve Plaketler',
    ];
}

function certificate_award_categories(): array {
    $defaults = certificate_award_default_categories();
    if (!function_exists('cms_get_option')) return $defaults;
    $labels = [];
    foreach ($defaults as $key => $defaultLabel) {
        $saved = trim(cms_get_option('award_category_' . $key, $defaultLabel));
        $labels[$key] = $saved !== '' ? $saved : $defaultLabel;
    }
    return $labels;
}

/** Eski kategori kayıtlarını, yönetici tarafından belirlenen görünür kategori adına eşler. */
function certificate_award_category(string $type): string {
    $raw = trim($type);
    $defaults = certificate_award_default_categories();
    $visible = certificate_award_categories();
    foreach ($visible as $key => $label) {
        if (mb_strtolower($raw, 'UTF-8') === mb_strtolower($label, 'UTF-8')
            || mb_strtolower($raw, 'UTF-8') === mb_strtolower($defaults[$key], 'UTF-8')) return $label;
    }
    $normalized = mb_strtolower(strtr($raw, [
        'ı'=>'i','İ'=>'i','ğ'=>'g','Ğ'=>'g','ü'=>'u','Ü'=>'u','ş'=>'s','Ş'=>'s','ö'=>'o','Ö'=>'o','ç'=>'c','Ç'=>'c'
    ]), 'UTF-8');
    if (strpos($normalized, 'sertifika') !== false) return $visible['certificates'];
    if (strpos($normalized, 'katilim') !== false || strpos($normalized, 'attendance') !== false) return $visible['attendance'];
    if (strpos($normalized, 'tesekkur') !== false || strpos($normalized, 'takdir') !== false || strpos($normalized, 'appreciation') !== false) return $visible['thanks'];
    // Eşleşmeyen eski etkinlikler kaybolmaz; son kategori altında görünür.
    return $visible['other'];
}

function certificate_award_category_key(string $label): string {
    foreach (certificate_award_categories() as $key => $category) {
        if ($category === certificate_award_category($label)) return $key;
    }
    return 'other';
}
function getBlogCategories(): array {
    return db()->query('SELECT * FROM blog_categories ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getBlogPosts(?string $category = null, bool $onlyPublished = true): array {
    $sql = 'SELECT * FROM blog_posts';
    $cond = [];
    $args = [];
    if ($onlyPublished) { $cond[] = 'published = 1'; }
    if ($category !== null && $category !== '') { $cond[] = 'category = ?'; $args[] = $category; }
    if ($cond) { $sql .= ' WHERE ' . implode(' AND ', $cond); }
    $sql .= ' ORDER BY created_at DESC, id DESC';
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->fetchAll();
}
function getBlogPost(string $slug): ?array {
    $st = db()->prepare('SELECT * FROM blog_posts WHERE slug = ? LIMIT 1');
    $st->execute([$slug]);
    $r = $st->fetch();
    return $r ?: null;
}
function getTheaterWorks(?string $kind = null): array {
    if ($kind !== null) {
        $st = db()->prepare('SELECT * FROM theater_works WHERE kind = ? ORDER BY sort_order ASC, id ASC');
        $st->execute([$kind]);
        return $st->fetchAll();
    }
    return db()->query('SELECT * FROM theater_works ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getAcademicWorks(?string $kind = null): array {
    if ($kind !== null) {
        $st = db()->prepare('SELECT * FROM academic_works WHERE kind = ? ORDER BY sort_order ASC, id ASC');
        $st->execute([$kind]);
        return $st->fetchAll();
    }
    return db()->query('SELECT * FROM academic_works ORDER BY sort_order ASC, id ASC')->fetchAll();
}
function getYoutubeVideos(): array {
    return db()->query('SELECT * FROM youtube_videos ORDER BY sort_order ASC, id ASC')->fetchAll();
}

/** YouTube bağlantısından 11 karakterlik video kimliğini çıkar */
function extractYoutubeId(string $url): string {
    $u = trim($url);
    if ($u === '') return '';
    if (preg_match('/^[0-9A-Za-z_-]{11}$/', $u)) return $u;
    $patterns = [
        '/[?&]v=([0-9A-Za-z_-]{11})/',
        '#youtu\.be/([0-9A-Za-z_-]{11})#',
        '#/shorts/([0-9A-Za-z_-]{11})#',
        '#/embed/([0-9A-Za-z_-]{11})#',
        '#/live/([0-9A-Za-z_-]{11})#',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $u, $m)) return $m[1];
    }
    return '';
}
function youtube_thumb(string $vid): string {
    $sch = 'ht' . 'tps';
    $host = implode('.', ['i', 'ytimg', 'com']);
    return $sch . '://' . $host . '/' . implode('/', ['vi', rawurlencode($vid), 'hqdefault.jpg']);
}

/** Google Maps konum araması için güvenli arama bağlantısı. Yol tarifi değil, doğrudan konum araması açar. */
function google_maps_search_url(string $place): string {
    $place = trim(preg_replace('/\s+/', ' ', $place));
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($place);
}

/** YouTube video metadatası (başlık) için hafif önbellekli oEmbed yardımcıları. */
function youtube_meta(string $vid): array {
    $vid = extractYoutubeId($vid);
    if ($vid === '') return [];
    $cacheDir = dirname(__DIR__) . '/cache';
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
    $cacheFile = $cacheDir . '/youtube_meta_' . preg_replace('/[^A-Za-z0-9_-]/', '', $vid) . '.json';
    if (is_file($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        $cached = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($cached) && !empty($cached['updated_at']) && (time() - (int)$cached['updated_at']) < 604800) {
            return $cached;
        }
    }
    $watch = 'https://www.youtube.com/watch?v=' . rawurlencode($vid);
    $endpoint = 'https://www.youtube.com/oembed?url=' . rawurlencode($watch) . '&format=json';
    $json = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; UmutSariarslanSite/2.0)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $json = curl_exec($ch);
        curl_close($ch);
    }
    $title = '';
    $author = '';
    if ($json) {
        $data = json_decode($json, true);
        if (is_array($data)) {
            $title = trim((string)($data['title'] ?? ''));
            $author = trim((string)($data['author_name'] ?? ''));
        }
    }
    $out = ['updated_at'=>time(),'title'=>$title,'author'=>$author];
    @file_put_contents($cacheFile, json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $out;
}

/** Tarihi Türkçe biçimle */
function trDate($dt): string {
    if (!$dt) return '';
    $ts = is_numeric($dt) ? (int)$dt : strtotime((string)$dt);
    if (!$ts) return '';
    $months = [1=>'Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
    return (int)date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Türkçe karakterlerden slug üret */
function slugify(string $text): string {
    $tr = ['ç'=>'c','Ç'=>'c','ğ'=>'g','Ğ'=>'g','ı'=>'i','İ'=>'i','ö'=>'o','Ö'=>'o','ş'=>'s','Ş'=>'s','ü'=>'u','Ü'=>'u'];
    $text = strtr($text, $tr);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : 'yazi';
}

/** Aktif menü kontrolü */
function isActive(string $page): bool {
    $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
    return $cur === $page;
}

/**
 * YouTube RSS'ten son videoları çeker (API anahtarı gerekmez).
 * @return array<int, array{id:string,title:string,publishedText:string,thumbnail:string,url:string}>
 */
function fetchYoutubeVideos(string $channelId, int $count = 6): array {
    $id = trim($channelId);
    if (!preg_match('/^UC[0-9A-Za-z_-]{22}$/', $id)) return [];
    $url = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode($id);
    $xml = @youtube_http_get($url);
    if (!$xml) return [];
    $prev = libxml_use_internal_errors(true);
    $doc = simplexml_load_string($xml);
    libxml_use_internal_errors($prev);
    if (!$doc) return [];
    $ns = $doc->getNamespaces(true);
    $videos = [];
    foreach ($doc->entry as $entry) {
        $yt = $entry->children($ns['yt'] ?? 'http://www.youtube.com/xml/schemas/2015');
        $vid = (string)($yt->videoId ?? '');
        if ($vid === '') continue;
        $thumb = youtube_thumb($vid);
        $published = (string)($entry->published ?? '');
        $videos[] = [
            'id' => $vid,
            'title' => trim((string)$entry->title),
            'publishedText' => trDate($published),
            'thumbnail' => $thumb,
            'url' => 'https://www.youtube.com/watch?v=' . rawurlencode($vid),
        ];
        if (count($videos) >= max(1, min(20, $count))) break;
    }
    return $videos;
}

/** Kanal adresi/handle -> UC... kanal kimliği */
function resolveChannelId(string $urlOrHandle): string {
    $raw = trim($urlOrHandle);
    if ($raw === '') return '';
    if (preg_match('/(UC[0-9A-Za-z_-]{22})/', $raw, $m)) return $m[1];
    $target = $raw;
    if (!preg_match('#^https?://#i', $target)) {
        $target = 'https://www.youtube.com/@' . ltrim($target, '@');
    }
    $html = @youtube_http_get($target);
    if (!$html) return '';
    if (preg_match('/"externalId":"(UC[0-9A-Za-z_-]{22})"/', $html, $m)) return $m[1];
    if (preg_match('/"channelId":"(UC[0-9A-Za-z_-]{22})"/', $html, $m)) return $m[1];
    if (preg_match('#channel/(UC[0-9A-Za-z_-]{22})#', $html, $m)) return $m[1];
    return '';
}

/**
 * Public YouTube listesi: önce RSS + cache, başarısızsa paneldeki manuel liste.
 */
function getYoutubePublicVideos(?int $count = null): array {
    $s = getSettings();
    $count = $count !== null ? max(1, min(20, $count)) : max(1, min(20, (int)($s['youtube_count'] ?? 6)));
    $cacheDir = dirname(__DIR__) . '/cache';
    $cacheFile = $cacheDir . '/youtube_v3.json';

    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }

    if (is_file($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        $cached = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($cached) && !empty($cached['updated_at']) && !empty($cached['videos'])) {
            if ((time() - (int)$cached['updated_at']) < 900) {
                $cachedVideos = is_array($cached['videos']) ? $cached['videos'] : [];
                if (count($cachedVideos) >= $count) {
                    return array_slice($cachedVideos, 0, $count);
                }
            }
        }
    }

    $channelId = trim((string)($s['youtube_channel_id'] ?? ''));
    if ($channelId === '' && !empty($s['youtube_channel_url'])) {
        $channelId = resolveChannelId((string)$s['youtube_channel_url']);
    }

    $fetchCount = 20;
    $videos = $channelId !== '' ? fetchYoutubeVideos($channelId, $fetchCount) : [];
    if (!$videos) {
        foreach (getYoutubeVideos() as $yv) {
            $vid = extractYoutubeId((string)($yv['url'] ?? ''));
            if ($vid === '') continue;
            $videos[] = [
                'id' => $vid,
                'title' => trim((string)($yv['title'] ?? '')),
                'publishedText' => '',
                'thumbnail' => youtube_thumb($vid),
                'url' => 'https://www.youtube.com/watch?v=' . rawurlencode($vid),
            ];
            if (count($videos) >= $fetchCount) break;
        }
    }

    @file_put_contents($cacheFile, json_encode([
        'updated_at' => time(),
        'channel_id' => $channelId,
        'videos' => $videos,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

    return array_slice($videos, 0, $count);
}

/** Basit HTTP GET (SSL doğrulamalı). */
function youtube_http_get(string $url): ?string {
    $ua = 'Mozilla/5.0 (compatible; UmutSariarslanSite/2.0)';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $res = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($res !== false && $http >= 200 && $http < 400) ? $res : null;
    }
    $ctx = stream_context_create([
        'http' => [
            'header' => 'User-Agent: ' . $ua . "\r\n",
            'timeout' => 10,
            'ignore_errors' => false,
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $res = @file_get_contents($url, false, $ctx);
    return $res !== false ? $res : null;
}

/** Basit site içi arama. */
function site_search(string $query, int $limit = 40): array {
    $q = trim($query);
    if ($q === '') return [];
    $limit = max(1, min(60, $limit));
    $like = '%' . $q . '%';
    $pdo = db();
    $results = [];

    $add = static function(array $rows, string $type, string $label, callable $map) use (&$results): void {
        foreach ($rows as $row) {
            $item = $map($row);
            if (!is_array($item) || empty($item['title'])) continue;
            $item['type'] = $type;
            $item['label'] = $label;
            $results[] = $item;
        }
    };

    $st = $pdo->prepare('SELECT * FROM about_paragraphs WHERE content LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'about', 'Hakkımda', static function($r) {
        return ['title' => 'Hakkımda', 'excerpt' => rich_text_plain((string)$r['content']), 'url' => url('hakkimda.php')];
    });

    $st = $pdo->prepare('SELECT * FROM highlights WHERE CONCAT_WS(" ", title, text) LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'highlight', 'Öne Çıkan', static function($r) {
        return ['title' => (string)$r['title'], 'excerpt' => rich_text_plain((string)$r['text']), 'url' => url('hakkimda.php')];
    });

    $st = $pdo->prepare('SELECT * FROM projects WHERE CONCAT_WS(" ", badge, title, description, award, locations) LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'project', 'Radyo Programı', static function($r) {
        return ['title' => (string)$r['title'], 'excerpt' => rich_text_plain((string)$r['description']), 'url' => url('radyo-programlari.php')];
    });

    $st = $pdo->prepare('SELECT * FROM theater_works WHERE CONCAT_WS(" ", title, description) LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'theater', 'Tiyatro', static function($r) {
        return ['title' => (string)$r['title'], 'excerpt' => rich_text_plain((string)$r['description']), 'url' => url('tiyatro-calismalari.php')];
    });

    $st = $pdo->prepare('SELECT * FROM academic_works WHERE CONCAT_WS(" ", title, description, links) LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'academic', 'Akademik', static function($r) {
        return ['title' => (string)$r['title'], 'excerpt' => rich_text_plain((string)$r['description']), 'url' => url('akademik-calismalar.php')];
    });

    $st = $pdo->prepare('SELECT * FROM events WHERE CONCAT_WS(" ", type, title, description, date_text, location) LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'event', 'Etkinlik', static function($r) {
        return ['title' => (string)$r['title'], 'excerpt' => rich_text_plain((string)$r['description']), 'url' => url('etkinlikler.php')];
    });

    $st = $pdo->prepare('SELECT * FROM youtube_videos WHERE CONCAT_WS(" ", title, url) LIKE ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$like]);
    $add($st->fetchAll(), 'youtube', 'YouTube', static function($r) {
        $vid = extractYoutubeId((string)($r['url'] ?? ''));
        return ['title' => trim((string)($r['title'] ?? '')) ?: 'YouTube videosu', 'excerpt' => (string)$r['url'], 'url' => url('index.php') . '#youtube', 'video_id' => $vid];
    });

    // Kanal akışı aktifse güncel videolar da aranabilir. Cache katmanı ağı korur.
    foreach (getYoutubePublicVideos(20) as $video) {
        $title = trim((string)($video['title'] ?? ''));
        if ($title === '' || mb_strpos(mb_strtolower($title, 'UTF-8'), mb_strtolower($q, 'UTF-8')) === false) continue;
        $results[] = [
            'title' => $title,
            'excerpt' => trim((string)($video['publishedText'] ?? '')),
            'url' => url('index.php') . '#youtube',
            'video_id' => (string)($video['id'] ?? ''),
            'type' => 'youtube-live',
            'label' => 'YouTube',
        ];
    }

    usort($results, static function($a, $b) use ($q) {
        $qa = mb_strtolower($q, 'UTF-8');
        $ta = mb_strtolower((string)$a['title'], 'UTF-8');
        $tb = mb_strtolower((string)$b['title'], 'UTF-8');
        $sa = (strncmp($ta, $qa, strlen($qa)) === 0) ? 0 : (mb_strpos($ta, $qa) !== false ? 1 : 2);
        $sb = (strncmp($tb, $qa, strlen($qa)) === 0) ? 0 : (mb_strpos($tb, $qa) !== false ? 1 : 2);
        return $sa <=> $sb;
    });
    return array_slice($results, 0, $limit);
}

/** Bölüm başlığı (eyebrow + çizgi + başlık + açıklama); boş alanlar hiç render edilmez. */
function section_heading(?string $eyebrow, ?string $title, ?string $desc = ''): string {
    $eyebrowValue = (string)$eyebrow;
    $titleValue = (string)$title;
    $descValue = (string)$desc;
    $eyebrowPlain = trim(rich_text_plain($eyebrowValue));
    $titlePlain = trim(rich_text_plain($titleValue));
    $showEyebrow = $eyebrowPlain !== '';
    $showTitle = $titlePlain !== '';
    $showDesc = rich_text_plain($descValue) !== '';
    // Üst etiket ve ana başlık aynıysa tekrar görüntülemeyerek başlık hiyerarşisini temiz tut.
    if ($showEyebrow && $showTitle && $eyebrowPlain === $titlePlain) $showEyebrow = false;
    if (!$showEyebrow && !$showTitle && !$showDesc) return '';

    $h = '<div class="section-heading reveal">';
    if ($showEyebrow) {
        $h .= '<div class="eyebrow-wrap"><span class="eyebrow">' . rich_text_inline($eyebrowValue) . '</span><span class="divider-gold" aria-hidden="true"></span></div>';
    }
    if ($showTitle) {
        $h .= '<h2 class="sh-title font-display">' . rich_text_inline($titleValue) . '</h2>';
    }
    if ($showDesc) {
        $h .= '<div class="sh-desc rich-content">' . rich_text_html($descValue) . '</div>';
    }
    $h .= '</div>';
    return $h;
}

/** İç sayfa üst başlığı; boş alanlar hiç render edilmez. */
function page_hero(?string $eyebrow, ?string $title, ?string $desc = ''): string {
    $eyebrowValue = (string)$eyebrow;
    $titleValue = (string)$title;
    $descValue = (string)$desc;
    $eyebrowPlain = trim(rich_text_plain($eyebrowValue));
    $titlePlain = trim(rich_text_plain($titleValue));
    $showEyebrow = $eyebrowPlain !== '';
    $showTitle = $titlePlain !== '';
    $showDesc = rich_text_plain($descValue) !== '';
    // Üst etiket ve ana başlık aynıysa üst etiket gizlenir; kullanıcı alanları yine ayrı yönetir.
    if ($showEyebrow && $showTitle && $eyebrowPlain === $titlePlain) $showEyebrow = false;
    if (!$showEyebrow && !$showTitle && !$showDesc) return '';

    $h = '<section class="page-hero"><div class="glow" aria-hidden="true"></div>';
    $h .= '<div class="section-container inner">';
    if ($showEyebrow) { $h .= '<p class="ph-eyebrow">' . rich_text_inline($eyebrowValue) . '</p>'; }
    if ($showTitle) { $h .= '<h1 class="ph-title font-display">' . rich_text_inline($titleValue) . '</h1>'; }
    if ($showDesc) { $h .= '<div class="ph-desc rich-content">' . rich_text_html($descValue) . '</div>'; }
    $h .= '</div></section>';
    return $h;
}

/** Görsel galerisi: 5 sn otomatik kayan, hover'da duran ve lightbox içinde tam galeriye açılan slider. */
function render_gallery($images): string {
    $imgs = jarr($images);
    $imgs = array_values(array_filter(array_map('trim', $imgs), fn($x) => $x !== ''));
    if (!$imgs) return '';

    if (count($imgs) === 1) {
        $src = $imgs[0];
        return '<div class="media-gallery-shell single-media-gallery" data-gallery>'
            . '<button type="button" class="gallery-item single-gallery-item" data-lightbox="' . e($src) . '" aria-label="Görseli büyüt">'
            . '<img src="' . e($src) . '" alt="Galeri görseli" loading="lazy" decoding="async">'
            . '</button></div>';
    }

    $h = '<div class="media-gallery-shell">'
       . '<div class="media-slider gallery-slider" data-slider data-gallery data-autoplay="5000">'
       . '<div class="media-slider-viewport">'
       . '<div class="media-slider-track" data-slider-track>';

    foreach ($imgs as $i => $src) {
        $h .= '<div class="media-slide" data-slider-slide>'
            . '<button type="button" class="gallery-item media-slide-trigger" data-lightbox="' . e($src) . '" aria-label="Görsel ' . ($i + 1) . ' / ' . count($imgs) . '">'
            . '<img src="' . e($src) . '" alt="Galeri görseli ' . ($i + 1) . '" loading="lazy" decoding="async">'
            . '</button></div>';
    }

    $h .= '</div></div>'
       . '<button type="button" class="media-slider-arrow prev" data-slider-prev aria-label="Önceki görsel">' . icon('ChevronLeft', '', 20) . '</button>'
       . '<button type="button" class="media-slider-arrow next" data-slider-next aria-label="Sonraki görsel">' . icon('ChevronRight', '', 20) . '</button>'
       . '<div class="media-slider-dots" data-slider-dots aria-hidden="true">';
    foreach ($imgs as $i => $_src) {
        $h .= '<button type="button" class="media-slider-dot' . ($i === 0 ? ' is-active' : '') . '" data-slider-dot="' . $i . '" aria-label="Görsel ' . ($i + 1) . '"></button>';
    }
    $h .= '</div><div class="slider-progress" data-slider-progress><span></span></div></div></div>';
    return $h;
}

/** YouTube videoları: tek kartlık, 5 sn otomatik kayan medya carousel. */
function render_videos($videos, string $heading = ''): string {
    $vids = jarr($videos);
    $items = [];
    foreach ($vids as $v) {
        $vid = extractYoutubeId((string)$v);
        if ($vid !== '') {
            $meta = youtube_meta($vid);
            $items[] = [
                'id' => $vid,
                'title' => trim((string)($meta['title'] ?? '')) ?: 'YouTube videosu',
                'author' => trim((string)($meta['author'] ?? '')),
            ];
        }
    }
    if (!$items) return '';
    $h = '<div class="media-videos-wrap">';
    if (trim($heading) !== '') {
        $h .= '<div class="media-videos-label"><span>' . e(trim($heading)) . ' Programından Videolar</span></div>';
    }
    if (count($items) === 1) {
        $v=$items[0];
        $h .= '<div class="media-video-carousel single" data-video-carousel data-autoplay="5000">';
        $h .= '<div class="media-video-viewport"><div class="media-video-track">';
        $h .= '<article class="media-video-slide is-active"><button type="button" class="video-card media-video-trigger" data-video-id="'.e($v['id']).'" data-video-title="'.e($v['title']).'" aria-label="Videoyu oynat">';
        $h .= '<span class="video-thumb"><img src="'.e(youtube_thumb($v['id'])).'" alt="'.e($v['title'].' video kapak görseli').'" loading="lazy" decoding="async" data-youtube-thumb><span class="video-play">'.icon('Play','play-ic',26).'</span></span>';
        $h .= '<span class="media-video-info"><strong>'.e($v['title']).'</strong>'.($v['author']!==''?'<small>'.e($v['author']).'</small>':'').'</span></button></article>';
        $h .= '</div></div></div></div>';
        return $h;
    }
    $h .= '<div class="media-video-carousel" data-video-carousel data-autoplay="5000" data-video-count="'.count($items).'">';
    $h .= '<div class="media-video-viewport"><div class="media-video-track">';
    foreach ($items as $i=>$v) {
        $h .= '<article class="media-video-slide'.($i===0?' is-active':'').'">';
        $h .= '<button type="button" class="video-card media-video-trigger" data-video-id="'.e($v['id']).'" data-video-title="'.e($v['title']).'" aria-label="Videoyu oynat">';
        $h .= '<span class="video-thumb"><img src="'.e(youtube_thumb($v['id'])).'" alt="'.e($v['title'].' video kapak görseli').'" loading="lazy" decoding="async" data-youtube-thumb><span class="video-play">'.icon('Play','play-ic',26).'</span></span>';
        $h .= '<span class="media-video-info"><strong>'.e($v['title']).'</strong>'.($v['author']!==''?'<small>'.e($v['author']).'</small>':'').'</span>';
        $h .= '</button></article>';
    }
    $h .= '</div></div>';
    $h .= '<button type="button" class="media-slider-arrow prev" data-video-prev aria-label="Önceki video">'.icon('ChevronLeft','',20).'</button>';
    $h .= '<button type="button" class="media-slider-arrow next" data-video-next aria-label="Sonraki video">'.icon('ChevronRight','',20).'</button>';
    $h .= '<div class="media-slider-dots" data-video-dots>';
    foreach ($items as $i=>$_v) $h .= '<button type="button" class="media-slider-dot'.($i===0?' is-active':'').'" data-video-dot="'.$i.'" aria-label="Video '.($i+1).'"></button>';
    $h .= '</div><div class="slider-progress" data-video-progress><span></span></div></div></div>';
    return $h;
}

/** İndirilebilir belge listesi */
function render_docs($documents, string $label = 'Metin ve Belgeler'): string {
    $docs = jarr($documents);
    $clean = [];
    foreach ($docs as $d) {
        if (!is_array($d)) continue;
        $u = trim((string)($d['url'] ?? ''));
        if ($u === '') continue;
        $n = trim((string)($d['name'] ?? '')) ?: 'Belge';
        $clean[] = ['name' => $n, 'url' => $u];
    }
    if (!$clean) return '';
    $h = '<div class="project-docs">';
    if ($label !== '') { $h .= '<p class="docs-label">' . e($label) . '</p>'; }
    $h .= '<div class="docs-download-list">';
    foreach ($clean as $d) {
        $h .= '<a class="doc-download" href="' . e($d['url']) . '" download target="_blank" rel="noopener">'
            . icon('FileText', 'doc-ic', 20) . '<span class="doc-name">' . e($d['name']) . '</span>'
            . icon('Download', 'dl-ic', 18) . '</a>';
    }
    $h .= '</div></div>';
    return $h;
}

/** Bağlantı rozetleri */
function render_links($links): string {
    $arr = jarr($links);
    $clean = [];
    foreach ($arr as $l) {
        if (!is_array($l)) continue;
        $u = trim((string)($l['url'] ?? ''));
        if ($u === '') continue;
        $lab = trim((string)($l['label'] ?? '')) ?: $u;
        $clean[] = ['label' => $lab, 'url' => $u];
    }
    if (!$clean) return '';
    $h = '<div class="link-chips">';
    foreach ($clean as $l) {
        $h .= '<a class="link-chip" href="' . e($l['url']) . '" target="_blank" rel="noopener">'
            . icon('Link2', 'chip-ic', 16) . '<span>' . e($l['label']) . '</span>'
            . icon('ExternalLink', 'chip-ic ext', 14) . '</a>';
    }
    $h .= '</div>';
    return $h;
}
