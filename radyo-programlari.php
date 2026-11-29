<?php
require_once __DIR__ . '/includes/functions.php';
$s = getSettings();
$projects = getProjects();

$radioMetaTitle = rich_text_plain((string)($s['projects_title'] ?? ''));
$pageTitle = ($radioMetaTitle !== '' ? $radioMetaTitle : 'Radyo Programları') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc  = $s['projects_description'] ?? '';
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(
  (string)($s['projects_eyebrow'] ?? ''),
  (string)($s['projects_title'] ?? ''),
  (string)($s['projects_description'] ?? '')
); ?>

<section class="section-block projects-full" id="radyo-programlari">
  <div class="section-container">
    <?php if (!$projects): ?>
      <p class="empty-note reveal">Yakında paylaşılacak.</p>
    <?php endif; ?>
    <div class="project-stack">
      <?php foreach ($projects as $i => $p):
        $imageFirst = ($i % 2 === 0);
        $hasImg = !empty($p['image_url']);
        $locs = jarr($p['locations'] ?? '');
        $gridCls = $hasImg ? ($imageFirst ? 'img-left-lg' : 'img-right-lg') : '';
        $docs = jarr($p['documents'] ?? '');
      ?>
        <article id="project-<?php echo (int)$p['id']; ?>" class="card-premium project-card reveal search-targetable">
          <div class="project-grid <?php echo $gridCls; ?>">
            <?php if ($hasImg): ?>
              <div class="project-image <?php echo $imageFirst ? '' : 'order-last-lg'; ?>" data-lightbox="<?php echo e($p['image_url']); ?>" role="button" tabindex="0" aria-label="<?php echo e($p['title'] . ' görselini büyüt'); ?>">
                <img src="<?php echo e($p['image_url']); ?>" alt="<?php echo e($p['title'] . ' görseli'); ?>"<?php echo media_object_position_style((string)$p['image_url']); ?>>
                <div class="img-overlay"></div>
              </div>
            <?php endif; ?>
            <div class="project-body <?php echo (!$imageFirst && $hasImg) ? 'order-first-lg' : ''; ?>">
              <span class="project-badge-inline"><?php echo icon('Radio'); ?><?php echo e($p['badge']); ?></span>
              <h3 class="project-title lg font-display">&ldquo;<?php echo e($p['title']); ?>&rdquo;</h3>
              <?php echo rich_collapsible((string)$p['description'], 'project-desc'); ?>
              <?php if (!empty($p['award'])): ?>
                <div class="award-box strong"><?php echo icon('Award'); ?><div class="rich-content"><?php echo rich_text_html((string)$p['award']); ?></div></div>
              <?php endif; ?>
              <?php if ($locs): ?>
                <div style="margin-top:20px;">
                  <p class="locations-label">Yayın Noktaları</p>
                  <div class="location-pills">
                    <?php foreach ($locs as $loc): ?>
                      <a class="loc-pill loc-pill-map" href="<?php echo e(google_maps_search_url((string)$loc)); ?>" target="_blank" rel="noopener noreferrer" title="Google Maps'te konumu aç"><?php echo icon('MapPin'); ?><?php echo e($loc); ?></a>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
          <?php
            $gallery = render_gallery($p['images'] ?? '');
            $videos  = render_videos($p['videos'] ?? '', (string)($p['title'] ?? ''));
            $docsHtml = render_docs($docs, 'Makaleler ve Belgeler');
          ?>
          <?php if ($gallery || $videos || $docsHtml): ?>
            <div class="project-media-full">
              <?php echo $gallery; ?>
              <?php echo $videos; ?>
              <?php echo $docsHtml; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
