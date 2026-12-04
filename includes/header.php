<?php
require_once __DIR__ . '/cms.php';
require_once __DIR__ . '/analytics.php';
$__s = getSettings();
$__siteName = trim(cms_get_option('site_name', (string)($__s['hero_title'] ?? 'Umut Sarıarslan'))) ?: 'Umut Sarıarslan';
$__logoUrl = cms_asset_url(cms_get_option('logo_url', 'assets/logo.png'), 'assets/logo.png');
$__faviconUrl = cms_asset_url(cms_get_option('favicon_url', 'assets/favicon.svg'), 'assets/favicon.svg');
$__defaultOgImage = cms_asset_url(cms_get_option('default_og_image', 'assets/og-image.png'), 'assets/og-image.png');
$__ctaLabel = trim(cms_get_option('header_cta_label', 'Bana Ulaşın')) ?: 'Bana Ulaşın';
$__ctaPath = trim(cms_get_option('header_cta_url', 'iletisim.php')) ?: 'iletisim.php';
$__ctaHref = preg_match('~^(https?://|mailto:|tel:|#)~i', $__ctaPath) ? $__ctaPath : url($__ctaPath);
$__pageKey = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
if ($__pageKey === 'sayfa.php') $__metaKey = 'sayfa:'.preg_replace('/[^a-z0-9-]/','',(string)($_GET['slug'] ?? ''));
else $__metaKey = $__pageKey;
$__seo = $__pageKey === 'blog-yazi.php' ? [] : cms_get_page_meta($__metaKey);
$__pageTitle = trim((string)($__seo['title'] ?? '')) !== '' ? (string)$__seo['title'] : ($pageTitle ?? $__siteName);
site_analytics_track_page_view($__pageTitle, $__pageKey);
$__pageDesc  = trim((string)($__seo['description'] ?? '')) !== '' ? (string)$__seo['description'] : rich_text_plain((string)($pageDesc ?? ($__s['hero_subtitle'] ?? '')));
$__ogImage = trim((string)($__seo['og_image'] ?? '')) ?: (isset($ogImage) && $ogImage !== '' ? (string)$ogImage : $__defaultOgImage);
$__canonical = url($__pageKey);
if (in_array($__pageKey,['sayfa.php','blog-yazi.php'],true) && !empty($_GET['slug'])) $__canonical .= '?slug='.rawurlencode((string)$_GET['slug']);
$__asset = url('assets');
$__assetVersion = '20261129-glass-v32';
?><!DOCTYPE html>
<html lang="tr" class="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($__pageTitle); ?></title>
<meta name="description" content="<?php echo e($__pageDesc); ?>">
<?php if (!empty($__seo['noindex']) || !empty($pageNoindex)): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<meta property="og:type" content="website">
<link rel="canonical" href="<?php echo e($__canonical); ?>">
<link rel="icon" href="<?php echo e($__faviconUrl); ?>">
<meta property="og:title" content="<?php echo e($__pageTitle); ?>">
<meta property="og:description" content="<?php echo e($__pageDesc); ?>">
<meta property="og:image" content="<?php echo e($__ogImage); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo e($__asset); ?>/css/style.css?v=<?php echo e($__assetVersion); ?>">
</head>
<body>
<?php $__home = isActive('index.php'); ?>
<header class="site-header<?php echo $__home ? '' : ' solid'; ?>" id="siteHeader">
  <div class="section-container header-inner">
    <div class="nav-desktop nav-desktop-left" aria-label="Sol ana menü">
      <?php
        $__nav = cms_get_menu_items('header');
        $__href = static function(string $path): string { return preg_match('~^(https?://|mailto:|tel:|#)~i', $path) ? $path : url($path); };
        $__navMid = (int)ceil(count($__nav) / 2);
        $__navLeft = array_slice($__nav, 0, $__navMid);
        $__navRight = array_slice($__nav, $__navMid);
        foreach ($__navLeft as $it): $act = isActive($it[1]);
      ?>
        <a href="<?php echo e($__href($it[1])); ?>" target="<?php echo e($it[2] ?? '_self'); ?>"<?php echo ($it[2] ?? '_self') === '_blank' ? ' rel="noopener noreferrer"' : ''; ?> class="nav-link<?php echo $act ? ' active' : ''; ?>"><?php echo e($it[0]); ?></a>
      <?php endforeach; ?>
    </div>

    <a href="<?php echo e(url('index.php')); ?>" class="logo desktop-centered-logo" aria-label="Ana sayfaya dön">
      <img src="<?php echo e($__logoUrl); ?>" alt="Umut Sarıarslan logosu">
    </a>

    <div class="nav-desktop nav-desktop-right" aria-label="Sağ ana menü">
      <?php foreach ($__navRight as $it): $act = isActive($it[1]); ?>
        <a href="<?php echo e($__href($it[1])); ?>" target="<?php echo e($it[2] ?? '_self'); ?>"<?php echo ($it[2] ?? '_self') === '_blank' ? ' rel="noopener noreferrer"' : ''; ?> class="nav-link<?php echo $act ? ' active' : ''; ?>"><?php echo e($it[0]); ?></a>
      <?php endforeach; ?>
      <button type="button" class="nav-search-toggle" id="siteSearchToggle" aria-label="Ara" aria-expanded="false" aria-controls="siteSearchPanel">
        <?php echo icon('Search'); ?><span>Ara</span>
      </button>
      <a href="<?php echo e($__ctaHref); ?>" class="nav-cta"><?php echo e($__ctaLabel); ?></a>
    </div>

    <div class="mobile-header" aria-label="Mobil menü">
      <a href="<?php echo e(url('index.php')); ?>" class="mobile-centered-logo" aria-label="Ana sayfaya dön">
        <img src="<?php echo e($__logoUrl); ?>" alt="Umut Sarıarslan logosu">
      </a>
      <div class="mobile-nav-wrap">
        <nav class="mobile-nav-scroller" aria-label="Mobil ana menü">
          <?php foreach ($__nav as $it): $act = isActive($it[1]); ?>
            <a href="<?php echo e($__href($it[1])); ?>" target="<?php echo e($it[2] ?? '_self'); ?>"<?php echo ($it[2] ?? '_self') === '_blank' ? ' rel="noopener noreferrer"' : ''; ?> class="mobile-nav-link<?php echo $act ? ' active' : ''; ?>"><?php echo e($it[0]); ?></a>
          <?php endforeach; ?>
          <button type="button" class="mobile-nav-link mobile-search-link" id="mobileSiteSearchToggle" aria-label="Ara"><?php echo icon('Search'); ?><span>Ara</span></button>
        </nav>
        <span class="mobile-nav-hint" aria-hidden="true">›</span>
      </div>
    </div>

  <div class="site-search-panel" id="siteSearchPanel" data-search-endpoint="<?php echo e(url('search_api.php')); ?>" aria-hidden="true">
  <div class="site-search-backdrop" data-site-search-close></div>
  <div class="site-search-dialog" role="dialog" aria-modal="true" aria-label="Site araması">
    <form class="site-search-form" id="siteSearchForm" role="search" autocomplete="off">
      <span class="site-search-icon"><?php echo icon('Search'); ?></span>
      <input type="search" id="siteSearchInput" name="q" placeholder="Ara" aria-label="Ara" spellcheck="false">
      <button type="button" class="site-search-close" id="siteSearchClose" aria-label="Aramayı kapat"><?php echo icon('X'); ?></button>
    </form>
    <div class="site-search-results" id="siteSearchResults" aria-live="polite"></div>
  </div>
</div>
</header>
<main>
