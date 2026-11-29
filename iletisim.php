<?php
require_once __DIR__ . '/includes/cms.php';
$s = getSettings();
$email1 = $s['email1'] ?? 'bilgi@umutsariarslan.com';
$email2 = $s['email2'] ?? '';
$address = $s['address'] ?? 'Ankara / Türkiye';

$contactMetaTitle = trim(cms_get_option('contact_title', 'Bana Ulaşın'));
$pageTitle = ($contactMetaTitle !== '' ? $contactMetaTitle : 'İletişim') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc  = $s['contact_description'] ?? '';
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(
  cms_get_option('contact_eyebrow', 'İletişim'),
  cms_get_option('contact_title', 'Bana Ulaşın'),
  (string)($s['contact_description'] ?? '')
); ?>

<section class="section-block" id="iletisim">
  <div class="section-container">
    <div class="contact-grid">
      <a href="mailto:<?php echo e($email1 ?: 'bilgi@umutsariarslan.com'); ?>" class="card-premium contact-card mail reveal">
        <span class="icon-box"><?php echo icon('Mail'); ?></span>
        <h3 class="font-display">E-Posta</h3>
        <p class="primary-line"><?php echo e($email1 ?: 'bilgi@umutsariarslan.com'); ?></p>
        <?php if (!empty($email2)): ?><p><?php echo e($email2); ?></p><?php endif; ?>
      </a>
      <div class="card-premium contact-card reveal">
        <span class="icon-box"><?php echo icon('MapPin'); ?></span>
        <h3 class="font-display">Adres</h3>
        <p><?php echo e($address ?: 'Ankara / Türkiye'); ?></p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
