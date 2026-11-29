<?php
// Deployment package validation checkpoint.
// Runner step isolation.
// Runtime validation checkpoint.
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../includes/cms.php';

function cp_menu_text(string $key, string $default): string {
    if (!function_exists('cms_get_option')) return $default;
    $value = trim(cms_get_option($key, $default));
    return $value !== '' ? $value : $default;
}

/**
 * Uses the visitor-facing header menu as the source of truth for built-in
 * page labels in the admin sidebar. This prevents names such as
 * 'Teşekkür & Takdir' from drifting away from the public menu label.
 */
function cp_public_page_label(string $pagePath, string $fallback): string {
    if (!function_exists('cms_get_menu_items')) return $fallback;

    $wanted = parse_url(trim($pagePath));
    if (!is_array($wanted)) return $fallback;
    $wantedBase = strtolower(basename(rtrim((string)($wanted['path'] ?? ''), '/')));
    if ($wantedBase === '') return $fallback;
    $wantedQuery = [];
    if (!empty($wanted['query'])) parse_str((string)$wanted['query'], $wantedQuery);
    $wantedSlug = isset($wantedQuery['slug']) ? (string)$wantedQuery['slug'] : null;

    $currentHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $currentHost = preg_replace('/:\d+$/', '', $currentHost);
    $currentHost = preg_replace('/^www\./', '', $currentHost);

    try {
        foreach (cms_get_menu_items('header') as $item) {
            $label = trim((string)($item[0] ?? ''));
            $url = trim((string)($item[1] ?? ''));
            if ($label === '' || $url === '') continue;
            $parts = parse_url($url);
            if (!is_array($parts)) continue;
            if (!empty($parts['host'])) {
                $host = strtolower((string)$parts['host']);
                $host = preg_replace('/^www\./', '', $host);
                if ($currentHost !== '' && $host !== $currentHost) continue;
            }
            $base = strtolower(basename(rtrim((string)($parts['path'] ?? ''), '/')));
            if ($base !== $wantedBase) continue;
            $query = [];
            if (!empty($parts['query'])) parse_str((string)$parts['query'], $query);
            $slug = isset($query['slug']) ? (string)$query['slug'] : null;
            if ($wantedBase === 'sayfa.php' && $slug !== $wantedSlug) continue;
            if ($wantedBase !== 'sayfa.php' && $wantedSlug !== null && $slug !== $wantedSlug) continue;
            return $label;
        }
    } catch (Throwable $e) {
        return $fallback;
    }
    return $fallback;
}

function cp_icon(string $name): string {
    $paths = [
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1.3"/><rect x="14" y="3" width="7" height="7" rx="1.3"/><rect x="3" y="14" width="7" height="7" rx="1.3"/><rect x="14" y="14" width="7" height="7" rx="1.3"/>',
        'file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'layers'=>'<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'image'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
        'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'database'=>'<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5M3 12a9 3 0 0 0 18 0"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9L16 20.7h-8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9L8 3.7h8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 1.8Z" transform="translate(0 0) scale(.9) translate(1.3 1.3)"/>',
        'external'=>'<path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/>',
        'shield'=>'<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
        'edit'=>'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'eye'=>'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'chevron'=>'<path d="m9 18 6-6-6-6"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'activity'=>'<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'chart'=>'<path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 6-7"/>',
    ];
    $body = $paths[$name] ?? $paths['grid'];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.$body.'</svg>';
}

function cp_nav_item(string $href, string $label, string $icon, string $activeKey, string $key, int $badge = 0): void {
    $active = $activeKey === $key ? ' active' : '';
    echo '<a class="cp-nav-link'.$active.'" href="'.e($href).'">'.cp_icon($icon).'<span>'.e($label).'</span>';
    if ($badge > 0) echo '<span class="cp-nav-count">'.($badge > 99 ? '99+' : (string)$badge).'</span>';
    echo '</a>';
}

function cp_layout_start(string $title, string $activeKey, string $description = ''): void {
    $me = current_admin();
    $initial = mb_strtoupper(mb_substr((string)($me['name'] ?: $me['email'] ?: 'A'), 0, 1, 'UTF-8'), 'UTF-8');
    $message = trim((string)($_GET['msg'] ?? ''));
    $ok = isset($_GET['ok']);
    $err = isset($_GET['err']);
    $unreadMessages = 0;
    if (cms_table_exists('contact_messages')) {
        try { $unreadMessages = (int)db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn(); }
        catch (Throwable $e) { $unreadMessages = 0; }
    }
    ?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($title); ?> · Yönetim Merkezi</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700;800&family=Roboto:wght@400;500;700&family=Open+Sans:wght@400;600;700&family=Lato:wght@400;700&family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<script>try{document.documentElement.dataset.cpTheme=localStorage.getItem('cp-admin-theme')||'dark';}catch(e){document.documentElement.dataset.cpTheme='dark';}</script>
<style>
:root{--nav:#111c2b;--nav2:#19283a;--navline:#2b3a4e;--bg:#f4f6fa;--panel:#fff;--line:#e4e9f0;--ink:#182230;--muted:#748092;--gold:#c99a38;--gold-soft:#fbf5e8;--green:#16845d;--red:#c33d48;--blue:#3478c8;--shadow:0 9px 26px rgba(22,34,51,.055)}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:'DM Sans',sans-serif;font-size:14px}a{color:inherit;text-decoration:none}button,input,textarea,select{font:inherit}.cp-app{min-height:100vh}.cp-sidebar{position:fixed;inset:0 auto 0 0;width:258px;background:linear-gradient(180deg,#142235 0%,#101a28 100%);color:#d8e0ea;display:flex;flex-direction:column;z-index:30;border-right:1px solid #253449}.cp-brand{height:78px;display:flex;align-items:center;gap:12px;padding:0 23px;border-bottom:1px solid rgba(255,255,255,.08)}.cp-brand-mark{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:linear-gradient(135deg,#e0b75e,#a9751e);color:#182333;font-family:'Plus Jakarta Sans';font-weight:800;font-size:16px;box-shadow:0 4px 12px #0003}.cp-brand-copy{min-width:0}.cp-brand-copy strong{display:block;color:#fff;font:800 12px 'Plus Jakarta Sans';letter-spacing:.11em;white-space:nowrap}.cp-brand-copy small{display:block;margin-top:3px;color:#8fa0b4;font-size:10px;letter-spacing:.13em;text-transform:uppercase}.cp-sidebar-scroll{overflow:auto;padding:17px 13px 24px;flex:1}.cp-nav-label{padding:13px 11px 7px;color:#71839a;font-weight:700;font-size:10px;text-transform:uppercase;letter-spacing:.12em}.cp-nav-link{display:flex;align-items:center;gap:12px;padding:10px 12px;margin:2px 0;border-radius:8px;color:#b6c3d2;font-size:13px;font-weight:600;transition:background .16s,color .16s,border-color .16s;border:1px solid transparent}.cp-nav-link svg{width:17px;height:17px;flex:0 0 17px;color:#8295ad}.cp-nav-link:hover{background:#ffffff0c;color:#fff}.cp-nav-link.active{background:linear-gradient(90deg,#c99a3826,#c99a380a);border-color:#c99a3845;color:#fff}.cp-nav-link.active svg{color:#e5b958}.cp-sidebar-foot{padding:13px;border-top:1px solid rgba(255,255,255,.08)}.cp-sidebar-foot .cp-nav-link{margin:0}.cp-main{margin-left:258px;min-height:100vh}.cp-topbar{height:78px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 34px;position:sticky;top:0;z-index:20}.cp-breadcrumb{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:12px}.cp-breadcrumb strong{color:var(--ink);font-size:14px}.cp-user{display:flex;align-items:center;gap:11px}.cp-avatar{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#f7edda;color:#8c641d;font-weight:800}.cp-user-copy strong{display:block;font-size:12px}.cp-user-copy small{display:block;color:var(--muted);font-size:11px;margin-top:2px}.cp-top-actions{display:flex;align-items:center;gap:10px;margin-left:22px}.cp-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:9px 13px;border:1px solid var(--line);border-radius:7px;background:#fff;color:#334155;font-weight:700;font-size:12px;cursor:pointer;transition:.15s}.cp-btn:hover{border-color:#c9d2df;background:#f8fafc}.cp-btn svg{width:15px;height:15px}.cp-btn.primary{background:#18283b;color:#fff;border-color:#18283b}.cp-btn.primary:hover{background:#243950}.cp-btn.gold{background:var(--gold-soft);border-color:#ebd7ad;color:#805a16}.cp-content{max-width:1500px;margin:0 auto;padding:31px 34px 50px}.cp-page-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:25px}.cp-eyebrow{color:#a87925;font-weight:800;text-transform:uppercase;letter-spacing:.12em;font-size:10px;margin:0 0 7px}.cp-page-head h1{font:800 25px 'Plus Jakarta Sans';letter-spacing:-.035em;margin:0;color:#152235}.cp-page-head p{margin:8px 0 0;color:var(--muted);font-size:13px;line-height:1.6}.cp-card{background:var(--panel);border:1px solid var(--line);border-radius:11px;box-shadow:var(--shadow)}.cp-card-head{padding:17px 20px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:15px}.cp-card-head h2{font:700 14px 'Plus Jakarta Sans';margin:0}.cp-card-body{padding:19px 20px}.cp-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin-bottom:21px}.cp-stat{padding:18px 19px;display:flex;align-items:center;gap:14px}.cp-stat-icon{width:42px;height:42px;border-radius:10px;display:grid;place-items:center;background:#f5f0e6;color:#a67b2a;flex:0 0 auto}.cp-stat-icon svg{width:20px;height:20px}.cp-stat small{display:block;color:var(--muted);font-size:11px;font-weight:600}.cp-stat strong{display:block;margin-top:5px;font:800 22px 'Plus Jakarta Sans';letter-spacing:-.04em}.cp-grid-2{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,.8fr);gap:18px}.cp-page-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.cp-page-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 14px;border:1px solid var(--line);border-radius:8px;background:#fff;transition:.15s}.cp-page-item:hover{border-color:#d3b36f;background:#fffdf8}.cp-page-item-copy{min-width:0}.cp-page-item strong{display:block;font-size:12px}.cp-page-item small{display:block;color:var(--muted);font-size:11px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.cp-page-item .cp-arrow{width:28px;height:28px;border-radius:7px;background:#f5f7fa;color:#8793a2;display:grid;place-items:center;flex:0 0 auto}.cp-page-item .cp-arrow svg{width:15px;height:15px}.cp-quick{display:grid;grid-template-columns:1fr 1fr;gap:9px}.cp-quick a{padding:13px;border:1px solid var(--line);border-radius:8px;display:flex;align-items:center;gap:10px;font-size:12px;font-weight:700}.cp-quick a:hover{border-color:#d5b76f;background:#fffdf8}.cp-quick svg{width:17px;height:17px;color:#9b742b}.cp-note{padding:14px 15px;border:1px solid #ead9b8;background:#fffaf0;border-radius:8px;color:#6d552a;font-size:12px;line-height:1.6}.cp-alert{padding:12px 15px;border-radius:8px;font-size:12px;margin-bottom:18px}.cp-alert.ok{background:#edf9f3;border:1px solid #c9edda;color:#176b4c}.cp-alert.err{background:#fff1f1;border:1px solid #f2cdcd;color:#9e2f3b}.cp-table-wrap{overflow:auto}.cp-table{width:100%;border-collapse:collapse;min-width:650px}.cp-table th,.cp-table td{text-align:left;padding:12px 14px;border-bottom:1px solid var(--line);font-size:12px;vertical-align:middle}.cp-table th{color:#667386;font-size:10px;text-transform:uppercase;letter-spacing:.08em;background:#fafbfd}.cp-table tr:last-child td{border-bottom:0}.cp-badge{display:inline-flex;align-items:center;padding:4px 8px;border-radius:20px;font-size:10px;font-weight:800;background:#edf3fb;color:#426b9e}.cp-badge.ok{background:#eaf7f0;color:#1a7954}.cp-badge.off{background:#f1f3f6;color:#748092}.cp-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.cp-field{display:flex;flex-direction:column;gap:7px}.cp-field.full{grid-column:1/-1}.cp-field label{font-size:11px;font-weight:800;color:#425066}.cp-field input,.cp-field textarea,.cp-field select{width:100%;border:1px solid #dce3ec;border-radius:7px;padding:10px 11px;background:#fff;color:#243244;outline:none;font-size:12px}.cp-field textarea{min-height:105px;resize:vertical;line-height:1.55}.cp-field input:focus,.cp-field textarea:focus,.cp-field select:focus{border-color:#c99a38;box-shadow:0 0 0 3px #c99a381b}.cp-help{color:var(--muted);font-size:11px;line-height:1.5}.cp-form-actions{display:flex;justify-content:flex-end;gap:9px;padding-top:18px;margin-top:18px;border-top:1px solid var(--line)}.cp-empty{padding:30px;text-align:center;color:var(--muted);font-size:12px}.cp-mobile-toggle{display:none}.cp-overlay{display:none}.cp-footer{padding:20px 0 0;color:#95a0ae;font-size:10px;text-align:center}.cp-thumb{width:54px;height:42px;object-fit:cover;border-radius:6px;border:1px solid var(--line)}@media(max-width:1120px){.cp-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.cp-grid-2{grid-template-columns:1fr}}@media(max-width:780px){.cp-sidebar{transform:translateX(-100%);transition:transform .2s}.cp-app.sidebar-open .cp-sidebar{transform:translateX(0)}.cp-overlay{position:fixed;inset:0;background:#0d1724a8;z-index:25}.cp-app.sidebar-open .cp-overlay{display:block}.cp-main{margin-left:0}.cp-topbar{padding:0 17px;height:66px}.cp-content{padding:23px 16px 40px}.cp-page-head{display:block}.cp-page-head>.cp-head-action{margin-top:15px}.cp-user-copy{display:none}.cp-top-actions{margin-left:12px}.cp-mobile-toggle{display:inline-flex;padding:8px}.cp-stats{gap:10px}.cp-stat{padding:13px}.cp-page-list{grid-template-columns:1fr}.cp-quick{grid-template-columns:1fr 1fr}.cp-form-grid{grid-template-columns:1fr}.cp-field.full{grid-column:auto}}@media(max-width:460px){.cp-stats{grid-template-columns:1fr 1fr}.cp-stat-icon{width:35px;height:35px}.cp-stat strong{font-size:19px}.cp-btn{padding:8px 10px}.cp-top-actions .cp-site-link span{display:none}}
.cp-nav-count{margin-left:auto;min-width:20px;height:20px;padding:0 6px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;background:#c94b52;color:#fff;font-size:10px;font-weight:800;line-height:1;box-shadow:0 2px 8px #0003}
</style>
<link rel="stylesheet" href="glass-theme.css?v=3.4.0">
</head>
<body class="cp-admin-shell">
<svg class="cp-glass-defs" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
  <filter id="cp-glass-refraction" x="-8%" y="-8%" width="116%" height="116%">
    <feGaussianBlur in="SourceGraphic" stdDeviation=".35" result="soft"/>
    <feTurbulence type="fractalNoise" baseFrequency=".018" numOctaves="1" seed="7" result="grain"/>
    <feDisplacementMap in="soft" in2="grain" scale="1.25" xChannelSelector="R" yChannelSelector="G"/>
  </filter>
</svg><div class="cp-app" id="cpApp">
<aside class="cp-sidebar" id="cpSidebar">
  <a class="cp-brand" href="index.php"><span class="cp-brand-mark">U</span><span class="cp-brand-copy"><strong>UMUT SARIARSLAN</strong><small>Control Panel</small></span></a>
  <div class="cp-sidebar-scroll">
    <div class="cp-nav-label"><?php echo e(cp_menu_text('admin_group_general', 'Genel')); ?></div>
    <?php cp_nav_item('index.php',cp_menu_text('admin_nav_dashboard','Kontrol Paneli'),'grid',$activeKey,'dashboard'); ?>
    <div class="cp-nav-label"><?php echo e(cp_menu_text('admin_group_content', 'İçerik Yönetimi')); ?></div>
    <?php cp_nav_item('content.php?tab=genel',cp_public_page_label('index.php',cp_menu_text('admin_nav_home','Ana Sayfa & Genel')),'file',$activeKey,'home'); ?>
    <?php cp_nav_item('content.php?tab=hakkimda',cp_public_page_label('hakkimda.php',cp_menu_text('admin_nav_about','Hakkımda')),'file',$activeKey,'about'); ?>
    <?php cp_nav_item('content.php?tab=radyo',cp_public_page_label('radyo-programlari.php',cp_menu_text('admin_nav_radio','Radyo Programları')),'layers',$activeKey,'radio'); ?>
    <?php cp_nav_item('content.php?tab=tiyatro',cp_public_page_label('tiyatro-calismalari.php',cp_menu_text('admin_nav_theater','Tiyatro Çalışmaları')),'layers',$activeKey,'theater'); ?>
    <?php cp_nav_item('content.php?tab=akademik',cp_public_page_label('akademik-calismalar.php',cp_menu_text('admin_nav_academic','Akademik Çalışmalar')),'layers',$activeKey,'academic'); ?>
    <?php cp_nav_item('content.php?tab=etkinlikler',cp_public_page_label('etkinlikler.php',cp_menu_text('admin_nav_awards','Teşekkür & Takdir')),'file',$activeKey,'awards'); ?>
    <?php cp_nav_item('content.php?tab=youtube',cp_menu_text('admin_nav_youtube','YouTube'),'external',$activeKey,'youtube'); ?>
    <?php cp_nav_item('pages.php',cp_menu_text('admin_nav_pages','Özel Sayfalar'),'file',$activeKey,'pages'); ?>
    <?php cp_nav_item('blog.php',cp_public_page_label('blog.php',cp_menu_text('admin_nav_blog','Blog Yönetimi')),'file',$activeKey,'blog'); ?>
    <div class="cp-nav-label"><?php echo e(cp_menu_text('admin_group_settings', 'Site Ayarları')); ?></div>
    <?php cp_nav_item('settings.php',cp_menu_text('admin_nav_settings','Site Görünümü & Sosyal'),'settings',$activeKey,'settings'); ?>
    <?php cp_nav_item('menu.php',cp_menu_text('admin_nav_menu','Menü & Navigasyon'),'menu',$activeKey,'menu'); ?>
    <?php cp_nav_item('seo.php',cp_menu_text('admin_nav_seo','SEO & Sosyal Görünüm'),'search',$activeKey,'seo'); ?>
    <?php cp_nav_item('media.php',cp_menu_text('admin_nav_media','Medya Kütüphanesi'),'image',$activeKey,'media'); ?>
    <div class="cp-nav-label"><?php echo e(cp_menu_text('admin_group_system', 'Sistem')); ?></div>
    <?php cp_nav_item('users.php',cp_menu_text('admin_nav_users','Yönetici Hesapları'),'users',$activeKey,'users'); ?>
    <?php cp_nav_item('messages.php','Gelen Mesajlar','file',$activeKey,'messages',$unreadMessages); ?>
    <?php cp_nav_item('analytics.php',cp_menu_text('admin_nav_analytics','Ziyaretçi İstatistikleri'),'chart',$activeKey,'analytics'); ?>
    <?php cp_nav_item('backup.php',cp_menu_text('admin_nav_backup','Yedekleme'),'database',$activeKey,'backup'); ?>
    <?php cp_nav_item('activity.php',cp_menu_text('admin_nav_activity','İşlem Geçmişi'),'clock',$activeKey,'activity'); ?>
    <?php cp_nav_item('content.php?tab=hesap',cp_menu_text('admin_nav_account','Hesap & Güvenlik'),'shield',$activeKey,'account'); ?>
  </div>
  <div class="cp-sidebar-foot"><?php cp_nav_item('logout.php',cp_menu_text('admin_nav_logout','Güvenli Çıkış'),'logout',$activeKey,'logout'); ?></div>
</aside>
<div class="cp-overlay" id="cpOverlay"></div>
<div class="cp-main">
<header class="cp-topbar">
  <div style="display:flex;align-items:center;gap:13px;min-width:0">
    <button class="cp-btn cp-mobile-toggle" id="cpMenuToggle" type="button" aria-label="Menüyü aç">☰</button>
    <div class="cp-breadcrumb"><span>Yönetim Merkezi</span><?php echo cp_icon('chevron'); ?><strong><?php echo e($title); ?></strong></div>
  </div>
  <div class="cp-user"><button class="cp-theme-toggle" type="button" data-cp-theme-toggle aria-label="Gündüz moduna geç" title="Gündüz / Gece modu"><svg class="cp-theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg><svg class="cp-theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.1A8.5 8.5 0 0 1 9.9 3.5 8.7 8.7 0 1 0 20.5 14.1Z"/></svg><span class="cp-theme-label">Tema</span></button><div class="cp-avatar"><?php echo e($initial); ?></div><div class="cp-user-copy"><strong><?php echo e($me['name'] ?: $me['email']); ?></strong><small>Yönetici</small></div><div class="cp-top-actions"><a class="cp-btn cp-site-link" href="../index.php" target="_blank" rel="noopener"><?php echo cp_icon('eye'); ?><span>Siteyi Gör</span></a></div></div>
</header>
<main class="cp-content">
  <div class="cp-page-head"><div><div class="cp-eyebrow">Umut Sarıarslan · Yönetim</div><h1><?php echo e($title); ?></h1><?php if($description!==''): ?><p><?php echo e($description); ?></p><?php endif; ?></div></div>
  <?php if ($message !== ''): ?><div class="cp-alert <?php echo $err ? 'err' : ($ok ? 'ok' : ''); ?>"><?php echo e($message); ?></div><?php endif; ?>
<?php
}

function cp_layout_end(): void { ?>
<div class="cp-footer">UMUT SARIARSLAN · YÖNETİM MERKEZİ</div>
</main></div></div>
<script src="glass-theme.js?v=3.4.0" defer></script>
<script>
(function(){var app=document.getElementById('cpApp'),toggle=document.getElementById('cpMenuToggle'),overlay=document.getElementById('cpOverlay');function close(){app&&app.classList.remove('sidebar-open')}if(toggle)toggle.addEventListener('click',function(){app.classList.toggle('sidebar-open')});if(overlay)overlay.addEventListener('click',close);document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});})();
</script></body></html>
<?php }
