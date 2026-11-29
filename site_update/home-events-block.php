<!-- ===================== ETKİNLİKLER: SERTİFİKA VE ÖDÜLLER ===================== -->
<?php if (!empty($s['events_enabled']) && $events):
  $awardHomeGroups = array_fill_keys(array_values(certificate_award_categories()), []);
  foreach ($events as $awardHomeEvent) {
    $awardHomeGroups[certificate_award_category((string)($awardHomeEvent['type'] ?? ''))][] = $awardHomeEvent;
  }
?>
<section class="section-block events-block certificate-awards-home" id="etkinlikler">
  <div class="section-container">
    <?php echo section_heading(
      certificate_awards_setting($s, 'events_eyebrow') ?: 'Teşekkür ve Takdir Belgeleri',
      certificate_awards_setting($s, 'events_title') ?: 'Teşekkür ve Takdir Belgeleri',
      $s['events_description'] ?? ''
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
    <div class="certificate-awards-more"><a class="btn-ghost-gold" href="<?php echo e(url('etkinlikler.php')); ?>">Tüm Teşekkür ve Takdir Belgelerini Gör <?php echo icon('ArrowRight'); ?></a></div>
  </div>
</section>
<?php endif; ?>

