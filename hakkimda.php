<?php
require_once __DIR__ . '/includes/functions.php';
$s = getSettings();
$paragraphs = getAboutParagraphs();
$highlights = getHighlights();

$aboutMetaTitle = rich_text_plain((string)($s['about_title'] ?? ''));
$pageTitle = ($aboutMetaTitle !== '' ? $aboutMetaTitle : 'Hakkımda') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc  = rich_text_plain((string)($s['about_description'] ?? ''));
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(
  (string)($s['about_eyebrow'] ?? ''),
  (string)($s['about_title'] ?? ''),
  (string)($s['about_description'] ?? '')
); ?>

<section class="section-block projects-full about-radio-layout" id="hakkimda">
  <div class="section-container">
    <?php if (!$paragraphs && !$highlights): ?>
      <p class="empty-note reveal">Yakında paylaşılacak.</p>
    <?php endif; ?>

    <div class="project-stack">
      <?php if ($paragraphs): ?>
        <article class="card-premium project-card reveal search-targetable">
          <div class="project-grid">
            <div class="project-body about-bio-body">
              <span class="project-badge-inline"><?php echo icon('UserRound'); ?> Biyografi</span>
              <h3 class="project-title lg font-display">Kişisel Hikâye</h3>
              <div class="rich-content about-bio-copy">
                <?php foreach ($paragraphs as $p): $content = trim((string)($p['content'] ?? '')); if ($content === '') continue; ?>
                  <div class="about-bio-paragraph" id="about-paragraph-<?php echo (int)($p['id'] ?? 0); ?>"><?php echo rich_text_html($content); ?></div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endif; ?>

      <?php foreach ($highlights as $i => $h):
        $allImages = jarr($h['images'] ?? '');
        $allImages = array_values(array_unique(array_filter(array_map('trim', $allImages), static fn($x) => $x !== '')));
        $mainImage = $allImages ? array_shift($allImages) : '';
        $imageFirst = ($i % 2 === 0);
        $hasImage = $mainImage !== '';
        $gridClass = $hasImage ? ($imageFirst ? 'img-left-lg' : 'img-right-lg') : '';
        $title = trim((string)($h['title'] ?? ''));
        $text = trim((string)($h['text'] ?? ''));
        if ($title === '' && $text === '' && !$hasImage && !$allImages) continue;
      ?>
        <article id="about-highlight-<?php echo (int)($h['id'] ?? ($i + 1)); ?>" class="card-premium project-card reveal search-targetable">
          <div class="project-grid <?php echo e($gridClass); ?>">
            <?php if ($hasImage): ?>
              <div class="project-image <?php echo (!$imageFirst) ? 'order-last-lg' : ''; ?>" data-lightbox="<?php echo e($mainImage); ?>" role="button" tabindex="0" aria-label="<?php echo e(($title ?: 'Öne çıkan çalışma') . ' görselini büyüt'); ?>">
                <img src="<?php echo e($mainImage); ?>" alt="<?php echo e(($title ?: 'Öne çıkan çalışma') . ' görseli'); ?>" loading="lazy" decoding="async"<?php echo media_object_position_style($mainImage); ?>>
                <div class="img-overlay"></div>
              </div>
            <?php endif; ?>
            <div class="project-body <?php echo (!$imageFirst && $hasImage) ? 'order-first-lg' : ''; ?>">
              <span class="project-badge-inline"><?php echo icon((string)($h['icon'] ?? 'Sparkles')); ?> Öne Çıkan</span>
              <?php if ($title !== ''): ?><h3 class="project-title lg font-display"><?php echo rich_text_inline($title); ?></h3><?php endif; ?>
              <?php if ($text !== ''): ?><?php echo rich_collapsible($text, 'project-desc'); ?><?php endif; ?>
            </div>
          </div>
          <?php if ($allImages): ?>
            <div class="project-media-full"><?php echo render_gallery($allImages); ?></div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
