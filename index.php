<?php
require_once __DIR__ . '/includes/cms.php';
$s = getSettings();

$pageTitle = trim(rich_text_plain((string)($s['hero_title'] ?? ''))) !== '' ? rich_text_plain((string)$s['hero_title']) : 'Umut Sarıarslan';
$pageDesc  = $s['hero_subtitle'] ?? '';

$projects = getProjects();
$events   = getEvents();

// YouTube: kanalın güncel videoları (15 dk cache) + panel listesinden güvenli fallback.
$ytEnabled = !empty($s['youtube_enabled']);
$ytBatchSize = max(1, min(20, (int)($s['youtube_count'] ?? 6)));
$videos = $ytEnabled ? getYoutubePublicVideos(20) : [];

$badges = jarr($s['hero_badges'] ?? '');
$badgeIcons = ['Mic', 'GraduationCap', 'Radio'];
$heroImg = $s['hero_image_url'] ?? 'https://cdn.abacus.ai/images/a3bf67a3-6860-4fcf-a28f-f5c9f522ca77.png';

require __DIR__ . '/includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="hero" id="hero">
  <div class="hero-bg">
    <img src="<?php echo e($heroImg); ?>" alt="Umut Sarıarslan" decoding="async"<?php echo media_object_position_style((string)$heroImg); ?>>
    <div class="hero-overlay"></div>
  </div>
  <div class="hero-grid bg-grid" aria-hidden="true"></div>
  <div class="hero-blur-1" aria-hidden="true"></div>
  <div class="hero-blur-2" aria-hidden="true"></div>

  <div class="section-container hero-content">
    <div class="hero-logo">
      <img src="<?php echo e(url('assets/logo.png')); ?>" alt="Umut Sarıarslan logosu">
    </div>

    <?php if (!empty($s['hero_photo_url'])): ?>
      <div class="hero-photo" data-lightbox="<?php echo e($s['hero_photo_url']); ?>" role="button" tabindex="0" aria-label="Profil fotoğrafını büyüt">
        <div class="glow" aria-hidden="true"></div>
        <div class="frame">
          <img src="<?php echo e($s['hero_photo_url']); ?>" alt="<?php echo e(($s['hero_title'] ?? 'Umut Sarıarslan') . ' profil fotoğrafı'); ?>" loading="eager" decoding="async"<?php echo media_object_position_style((string)$s['hero_photo_url']); ?>>
        </div>
      </div>
    <?php endif; ?>

    <?php if (trim(rich_text_plain((string)($s['hero_title'] ?? ''))) !== ''): ?>
      <h1 class="hero-title font-display text-glow"><span class="gold-gradient-text"><?php echo rich_text_inline((string)$s['hero_title']); ?></span></h1>
    <?php endif; ?>

    <?php if (!empty($s['hero_subtitle'])): ?>
      <div class="hero-subtitle rich-content"><?php echo rich_text_html((string)$s['hero_subtitle']); ?></div>
    <?php endif; ?>

    <?php if (!empty($s['hero_about'])): ?>
      <div class="hero-about rich-content"><?php echo rich_text_html((string)$s['hero_about']); ?></div>
    <?php endif; ?>

    <?php if ($badges): ?>
      <div class="hero-badges">
        <?php foreach ($badges as $i => $label): $ic = $badgeIcons[$i % count($badgeIcons)]; ?>
          <span class="badge"><?php echo icon($ic); ?><?php echo e($label); ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="hero-actions">
      <a href="<?php echo e(url('hakkimda.php')); ?>" class="btn-gold">Beni Tanıyın <?php echo icon('ArrowRight'); ?></a>
      <a href="<?php echo e(url('radyo-programlari.php')); ?>" class="btn-ghost-gold">Çalışmalarım</a>
    </div>
  </div>

  <div class="scroll-indicator" aria-hidden="true"><?php echo icon('ChevronDown'); ?></div>
</section>

<!-- ===================== KEŞFEDİN ===================== -->
<?php
$explore = [
  ['User', 'Hakkımda', 'Sahneden stüdyoya, kürsüden akademiye uzanan çok yönlü kariyer yolculuğu.', 'hakkimda.php'],
  ['Radio', 'Radyo Programları', 'Ödüllü radyo programları ve Türkiye genelinde canlı yayın serileri.', 'radyo-programlari.php'],
  ['Drama', 'Tiyatro Çalışmaları', 'Yönettiği ve yazdığı oyunlar, sahne çalışmaları ve özgün metinler.', 'tiyatro-calismalari.php'],
  ['GraduationCap', 'Akademik Çalışmalar', 'Kitap, tez ve makalelerden oluşan akademik yayınlar ve araştırmalar.', 'akademik-calismalar.php'],
  ['Award', 'Teşekkür ve Takdir Belgeleri', 'Sertifikalar, katılım belgeleri, teşekkür ve takdir belgeleri ile plaketler.', 'etkinlikler.php'],
  ['Mail', 'İletişim', 'Eğitim, konferans, moderasyon ve iş birliği talepleri için ulaşın.', 'iletisim.php'],
];
// Ana sayfadaki keşif kartı adları üst menüdeki karşılıklarıyla aynı kaynaktan gelir.
foreach ($explore as &$exploreItem) {
  $exploreItem[1] = cms_public_menu_label($exploreItem[3], $exploreItem[1]);
}
unset($exploreItem);
?>
<section class="section-block">
  <div class="blur-accent explore-glow" aria-hidden="true"></div>
  <div class="section-container">
    <?php echo section_heading(cms_get_option('explore_eyebrow', 'Keşfedin'), cms_get_option('explore_title', 'Siteyi Keşfedin'), cms_get_option('explore_description', 'Kariyer yolculuğu, projeler, portföy ve iletişim bilgilerine aşağıdaki sayfalardan ulaşabilirsiniz.')); ?>
    <div class="explore-grid">
      <?php foreach ($explore as $i => $c): ?>
        <a href="<?php echo e(url($c[3])); ?>" class="card-premium explore-card reveal">
          <span class="card-number"><?php echo str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT); ?></span>
          <span class="icon-box"><?php echo icon($c[0]); ?></span>
          <h3 class="card-title"><?php echo e($c[1]); ?></h3>
          <p class="card-text"><?php echo e($c[2]); ?></p>
          <span class="card-link">İncele <?php echo icon('ArrowRight'); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===================== ÖNE ÇIKAN İŞLER ===================== -->
<?php if ($projects): $featured = array_slice($projects, 0, 3); ?>
<section class="section-block projects-featured">
  <div class="blur-accent pf-glow-1" aria-hidden="true"></div>
  <div class="blur-accent pf-glow-2" aria-hidden="true"></div>
  <div class="section-container">
    <?php echo section_heading(
      (string)($s['projects_eyebrow'] ?? ''),
      (string)($s['projects_title'] ?? ''),
      (string)($s['projects_description'] ?? '')
    ); ?>
    <div class="project-stack">
      <?php foreach ($featured as $i => $p):
        $isEven = ($i % 2 === 0);
        $locs = jarr($p['locations'] ?? '');
        $hasImg = !empty($p['image_url']);
        $gridCls = $hasImg ? ($isEven ? 'img-left-sm' : 'img-right-sm') : '';
      ?>
        <article class="card-premium project-card reveal">
          <div class="project-grid <?php echo $gridCls; ?>">
            <?php if ($hasImg): ?>
              <div class="project-image <?php echo $isEven ? '' : 'order-last-lg'; ?>" data-lightbox="<?php echo e($p['image_url']); ?>" role="button" tabindex="0" aria-label="<?php echo e($p['title'] . ' görselini büyüt'); ?>">
                <img src="<?php echo e($p['image_url']); ?>" alt="<?php echo e($p['title'] . ' görseli'); ?>"<?php echo media_object_position_style((string)$p['image_url']); ?>>
                <div class="img-overlay"></div>
                <span class="project-num"><?php echo str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT); ?></span>
              </div>
            <?php endif; ?>
            <div class="project-body <?php echo (!$isEven && $hasImg) ? 'order-first-lg' : ''; ?>">
              <span class="project-badge"><?php echo icon('Radio'); ?><?php echo e($p['badge']); ?></span>
              <h3 class="project-title font-display">&ldquo;<?php echo e($p['title']); ?>&rdquo;</h3>
              <?php echo rich_collapsible((string)$p['description'], 'project-desc'); ?>
              <?php if (!empty($p['award'])): ?>
                <div class="award-box"><?php echo icon('Award'); ?><div class="rich-content"><?php echo rich_text_html((string)$p['award']); ?></div></div>
              <?php endif; ?>
              <?php if ($locs): ?>
                <div class="location-pills">
                  <?php foreach (array_slice($locs, 0, 5) as $loc): ?>
                    <a class="loc-pill loc-pill-map" href="<?php echo e(google_maps_search_url((string)$loc)); ?>" target="_blank" rel="noopener noreferrer" title="Google Maps'te konumu aç"><?php echo icon('MapPin'); ?><?php echo e($loc); ?></a>
                  <?php endforeach; ?>
                  <?php if (count($locs) > 5): ?>
                    <details class="loc-more-details">
                      <summary class="loc-pill more loc-more-toggle" aria-label="Diğer yayın noktalarını göster">+<?php echo (count($locs) - 5); ?> <span>Diğer noktalar</span><?php echo icon('ChevronDown'); ?></summary>
                      <div class="loc-more-list">
                        <?php foreach (array_slice($locs, 5) as $extraLoc): ?>
                          <a class="loc-pill loc-pill-map" href="<?php echo e(google_maps_search_url((string)$extraLoc)); ?>" target="_blank" rel="noopener noreferrer" title="Google Maps'te konumu aç"><?php echo icon('MapPin'); ?><?php echo e($extraLoc); ?></a>
                        <?php endforeach; ?>
                      </div>
                    </details>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="center-cta reveal">
      <a href="<?php echo e(url('radyo-programlari.php')); ?>" class="btn-ghost-gold">Tüm Programları Görüntüle <?php echo icon('ArrowRight'); ?></a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== TEŞEKKÜR VE TAKDİR BELGELERİ ===================== -->
<?php if (!empty($s['events_enabled']) && $events):
  $awardHomeGroups = array_fill_keys(array_values(certificate_award_categories()), []);
  foreach ($events as $awardHomeEvent) {
    $awardHomeGroups[certificate_award_category((string)($awardHomeEvent['type'] ?? ''))][] = $awardHomeEvent;
  }
?>
<section class="section-block events-block certificate-awards-home" id="etkinlikler">
  <div class="section-container">
    <?php echo section_heading(
      certificate_awards_setting($s, 'events_eyebrow'),
      certificate_awards_setting($s, 'events_title'),
      (string)($s['events_description'] ?? '')
    ); ?>
    <div class="certificate-award-groups">
      <?php foreach (certificate_award_categories() as $awardHomeKey => $awardHomeLabel): $awardHomeItems = $awardHomeGroups[$awardHomeLabel] ?? []; if (!$awardHomeItems) continue; ?>
        <section class="certificate-award-section" aria-labelledby="home-award-category-<?php echo e($awardHomeKey); ?>">
          <div class="certificate-award-section-heading">
            <h3 id="home-award-category-<?php echo e($awardHomeKey); ?>" class="font-display"><?php echo e($awardHomeLabel); ?></h3>
            <span class="certificate-award-divider" aria-hidden="true"></span>
          </div>
          <div class="cards-3 certificate-award-grid">
            <?php foreach ($awardHomeItems as $awardHomeEvent):
              $awardHomeImages = jarr($awardHomeEvent['images'] ?? '');
              if (!empty($awardHomeEvent['image_url'])) array_unshift($awardHomeImages, (string)$awardHomeEvent['image_url']);
              $awardHomeImages = array_values(array_unique(array_filter(array_map('trim', $awardHomeImages), static fn($x) => $x !== '')));
            ?>
              <article class="card-premium event-card certificate-award-card reveal search-targetable">
                <?php if ($awardHomeImages): ?><div class="certificate-award-gallery"><?php echo render_gallery($awardHomeImages); ?></div><?php endif; ?>
                <div class="event-body">
                  <span class="project-badge-inline"><?php echo icon('Award'); ?><?php echo e($awardHomeLabel); ?></span>
                  <h3 class="font-display"><?php echo rich_text_inline((string)($awardHomeEvent['title'] ?? '')); ?></h3>
                  <?php if (!empty($awardHomeEvent['date_text']) || !empty($awardHomeEvent['location'])): ?>
                    <div class="event-meta">
                      <?php if (!empty($awardHomeEvent['date_text'])): ?><span><?php echo icon('Calendar'); ?><?php echo e($awardHomeEvent['date_text']); ?></span><?php endif; ?>
                      <?php if (!empty($awardHomeEvent['location'])): ?><span><?php echo icon('MapPin'); ?><?php echo e($awardHomeEvent['location']); ?></span><?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($awardHomeEvent['description'])): ?><?php echo rich_collapsible((string)$awardHomeEvent['description'], 'event-description'); ?><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
    <div class="certificate-awards-more"><a class="btn-ghost-gold" href="<?php echo e(url('etkinlikler.php')); ?>">Tüm <?php echo e(cms_public_menu_label('etkinlikler.php', 'belgeleri')); ?> Gör <?php echo icon('ArrowRight'); ?></a></div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== YOUTUBE ===================== -->
<?php if ($ytEnabled && $videos): ?>
<section class="section-block youtube-block" id="youtube">
  <div class="section-container">
    <?php echo section_heading(
      (string)($s['youtube_eyebrow'] ?? ''),
      (string)($s['youtube_title'] ?? ''),
      (string)($s['youtube_description'] ?? '')
    ); ?>

    <div class="media-videos-wrap v22-video-wrap">
      <div class="media-videos-label"><span><?php echo icon('Youtube'); ?> Video arşivi</span></div>
      <div class="media-video-carousel" data-video-carousel data-autoplay="5000">
        <div class="media-video-viewport">
          <div class="media-video-track">
            <?php foreach ($videos as $i => $v):
              $title = trim((string)($v['title'] ?? '')) ?: 'YouTube videosu';
              $date = trim((string)($v['publishedText'] ?? ''));
              $thumb = trim((string)($v['thumbnail'] ?? '')) ?: youtube_thumb((string)($v['id'] ?? ''));
            ?>
              <div class="media-video-slide<?php echo $i === 0 ? ' is-active' : ''; ?>">
                <button type="button" class="media-video-trigger" data-video-id="<?php echo e($v['id'] ?? ''); ?>" data-video-title="<?php echo e($title); ?>" aria-label="<?php echo e($title); ?> videosunu oynat">
                  <span class="video-thumb">
                    <img src="<?php echo e($thumb); ?>" alt="<?php echo e($title); ?> video önizlemesi" loading="lazy" decoding="async">
                    <span class="video-play"><?php echo icon('Play'); ?></span>
                  </span>
                  <span class="media-video-info">
                    <strong><?php echo e($title); ?></strong>
                    <?php if ($date): ?><small><?php echo e($date); ?></small><?php endif; ?>
                  </span>
                </button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if (count($videos) > 1): ?>
          <button type="button" class="media-slider-arrow prev" data-video-prev aria-label="Önceki video">‹</button>
          <button type="button" class="media-slider-arrow next" data-video-next aria-label="Sonraki video">›</button>
          <div class="media-slider-dots">
            <?php foreach ($videos as $i => $v): ?>
              <button type="button" class="media-slider-dot<?php echo $i === 0 ? ' is-active' : ''; ?>" data-video-dot="<?php echo $i; ?>" aria-label="Video <?php echo $i + 1; ?>"></button>
            <?php endforeach; ?>
          </div>
          <div class="slider-progress v22-video-progress" data-video-progress><span></span></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($s['youtube_channel_url'])): ?>
      <div class="center-cta">
        <a href="<?php echo e($s['youtube_channel_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn-ghost-gold"><?php echo icon('Youtube'); ?>Kanalı Ziyaret Et</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- YouTube modal -->
<div class="yt-modal" id="ytModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="yt-modal-inner">
    <div class="yt-modal-topbar">
      <div class="yt-modal-title" id="ytModalTitle">YouTube videosu</div>
      <div class="yt-modal-actions">
        <a id="ytModalExternal" href="#" target="_blank" rel="noopener noreferrer">YouTube'da Aç ↗</a>
        <button type="button" id="ytModalClose">Kapat</button>
      </div>
    </div>
    <div class="yt-frame" id="ytFrame"></div>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
