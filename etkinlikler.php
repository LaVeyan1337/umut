<?php
require_once __DIR__ . '/includes/cms.php';
$s = getSettings();
$events = getEvents();
$categories = certificate_award_categories();
$groupedEvents = array_fill_keys(array_values($categories), []);
foreach ($events as $event) {
    $category = certificate_award_category((string)($event['type'] ?? ''));
    $groupedEvents[$category][] = $event;
}
$eventsPageHeading = trim(rich_text_plain(certificate_awards_setting($s, 'events_title')));
$pageTitle = ($eventsPageHeading !== '' ? $eventsPageHeading : 'Belgeler ve Ödüller') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc = rich_text_plain((string)($s['events_description'] ?? ''));
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(
  certificate_awards_setting($s, 'events_eyebrow'),
  certificate_awards_setting($s, 'events_title'),
  (string)($s['events_description'] ?? '')
); ?>

<section class="section-block projects-full certificate-awards-page" id="etkinlikler">
  <div class="section-container">
    <?php if (!$events): ?><p class="empty-note reveal">Yakında paylaşılacak.</p><?php endif; ?>
    <div class="certificate-award-groups">
      <?php foreach ($categories as $categoryKey => $categoryLabel): $categoryEvents = $groupedEvents[$categoryLabel] ?? []; if (!$categoryEvents) continue; ?>
        <section class="certificate-award-section" aria-labelledby="award-category-<?php echo e($categoryKey); ?>">
          <div class="certificate-award-section-heading">
            <h2 id="award-category-<?php echo e($categoryKey); ?>" class="font-display"><?php echo e($categoryLabel); ?></h2>
            <span class="certificate-award-divider" aria-hidden="true"></span>
          </div>
          <div class="cards-3 certificate-award-grid">
            <?php foreach ($categoryEvents as $ev):
              $images = jarr($ev['images'] ?? '');
              if (!empty($ev['image_url'])) array_unshift($images, (string)$ev['image_url']);
              $images = array_values(array_unique(array_filter(array_map('trim', $images), static fn($x) => $x !== '')));
            ?>
              <article id="event-<?php echo (int)($ev['id'] ?? 0); ?>" class="card-premium event-card certificate-award-card reveal search-targetable">
                <?php if ($images): ?><div class="certificate-award-gallery"><?php echo render_gallery($images); ?></div><?php endif; ?>
                <div class="event-body">
                  <span class="project-badge-inline"><?php echo icon('Award'); ?><?php echo e($categoryLabel); ?></span>
                  <h3 class="font-display"><?php echo rich_text_inline((string)($ev['title'] ?? '')); ?></h3>
                  <?php if (!empty($ev['date_text']) || !empty($ev['location'])): ?>
                    <div class="event-meta">
                      <?php if (!empty($ev['date_text'])): ?><span><?php echo icon('Calendar'); ?><?php echo e($ev['date_text']); ?></span><?php endif; ?>
                      <?php if (!empty($ev['location'])): ?><span><?php echo icon('MapPin'); ?><?php echo e($ev['location']); ?></span><?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($ev['description'])): ?><?php echo rich_collapsible((string)$ev['description'], 'event-description'); ?><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
