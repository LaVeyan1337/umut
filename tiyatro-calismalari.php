<?php
require_once __DIR__ . '/includes/functions.php';
$s = getSettings();
$directed = getTheaterWorks('directed');
$written  = getTheaterWorks('written');

$theaterMetaTitle = rich_text_plain((string)($s['theater_title'] ?? ''));
$pageTitle = ($theaterMetaTitle !== '' ? $theaterMetaTitle : 'Tiyatro Çalışmaları') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc  = $s['theater_description'] ?? '';
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(
  (string)($s['theater_eyebrow'] ?? ''),
  (string)($s['theater_title'] ?? ''),
  (string)($s['theater_description'] ?? '')
); ?>

<section class="section-block" id="tiyatro-calismalari">
  <div class="section-container">

    <div class="work-group reveal">
      <div class="work-group-head">
        <span class="icon-box"><?php echo icon('Drama'); ?></span>
        <h2 class="font-display">Yönettiği Oyunlar</h2>
      </div>
      <?php if (!$directed): ?>
        <p class="empty-note">Yakında paylaşılacak.</p>
      <?php else: ?>
        <div class="work-stack">
          <?php foreach ($directed as $w): ?>
            <article id="theater-<?php echo (int)$w['id']; ?>" class="card-premium work-card reveal search-targetable">
              <h3 class="work-title font-display"><?php echo e($w['title']); ?></h3>
              <?php if (!empty($w['description'])): ?>
                <?php echo rich_collapsible((string)$w['description'], 'work-desc'); ?>
              <?php endif; ?>
              <?php echo render_gallery($w['images'] ?? ''); ?>
              <?php echo render_videos($w['videos'] ?? ''); ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="work-group reveal">
      <div class="work-group-head">
        <span class="icon-box"><?php echo icon('PenLine'); ?></span>
        <h2 class="font-display">Yazdığı Oyunlar</h2>
      </div>
      <?php if (!$written): ?>
        <p class="empty-note">Yakında paylaşılacak.</p>
      <?php else: ?>
        <div class="work-stack">
          <?php foreach ($written as $w): ?>
            <article id="theater-<?php echo (int)$w['id']; ?>" class="card-premium work-card reveal search-targetable">
              <h3 class="work-title font-display"><?php echo e($w['title']); ?></h3>
              <?php if (!empty($w['description'])): ?>
                <?php echo rich_collapsible((string)$w['description'], 'work-desc'); ?>
              <?php endif; ?>
              <?php echo render_gallery($w['images'] ?? ''); ?>
              <?php echo render_docs($w['documents'] ?? '', 'Oyun Metni ve Belgeler'); ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
