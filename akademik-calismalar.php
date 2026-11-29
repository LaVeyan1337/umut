<?php
require_once __DIR__ . '/includes/functions.php';
$s = getSettings();
$groups = [
  ['kind' => 'book',    'icon' => 'BookOpen',       'label' => 'Kitap'],
  ['kind' => 'thesis',  'icon' => 'GraduationCap',  'label' => 'Tez'],
  ['kind' => 'article', 'icon' => 'FileText',       'label' => 'Makaleler'],
];

$academicMetaTitle = rich_text_plain((string)($s['academic_title'] ?? ''));
$pageTitle = ($academicMetaTitle !== '' ? $academicMetaTitle : 'Akademik Çalışmalar') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc  = $s['academic_description'] ?? '';
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(
  (string)($s['academic_eyebrow'] ?? ''),
  (string)($s['academic_title'] ?? ''),
  (string)($s['academic_description'] ?? '')
); ?>

<section class="section-block" id="akademik-calismalar">
  <div class="section-container">
    <?php foreach ($groups as $g): $works = getAcademicWorks($g['kind']); ?>
      <div class="work-group reveal">
        <div class="work-group-head">
          <span class="icon-box"><?php echo icon($g['icon']); ?></span>
          <h2 class="font-display"><?php echo e($g['label']); ?></h2>
        </div>
        <?php if (!$works): ?>
          <p class="empty-note">Yakında paylaşılacak.</p>
        <?php else: ?>
          <div class="work-stack">
            <?php foreach ($works as $w): ?>
              <article id="academic-<?php echo (int)$w['id']; ?>" class="card-premium work-card reveal search-targetable">
                <h3 class="work-title font-display"><?php echo e($w['title']); ?></h3>
                <?php if (!empty($w['description'])): ?>
                  <?php echo rich_collapsible((string)$w['description'], 'work-desc'); ?>
                <?php endif; ?>
                <?php echo render_gallery($w['images'] ?? ''); ?>
                <?php echo render_links($w['links'] ?? ''); ?>
                <?php echo render_docs($w['documents'] ?? '', 'Belgeler ve PDF'); ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
