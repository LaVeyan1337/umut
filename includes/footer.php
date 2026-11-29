<?php require_once __DIR__ . '/cms.php'; $__s = getSettings(); $__asset = url('assets'); $__footerNav = cms_get_menu_items('footer'); $__logoUrl = cms_asset_url(cms_get_option('logo_url', 'assets/logo.png'), 'assets/logo.png'); $__socialLinks = cms_get_social_links(); $__footerHref = static function(string $path): string { return preg_match('~^(https?://|mailto:|tel:|#)~i', $path) ? $path : url($path); }; ?>
</main>
<footer class="site-footer">
  <div class="footer-line" aria-hidden="true"></div>
  <div class="footer-glow" aria-hidden="true"></div>
  <div class="section-container footer-inner">
    <a href="<?php echo e(url('index.php')); ?>" class="footer-logo">
      <img src="<?php echo e($__logoUrl); ?>" alt="Umut Sarıarslan logosu">
    </a>
    <nav class="footer-nav" aria-label="Alt menü">
      <?php foreach ($__footerNav as $it): ?>
        <a href="<?php echo e($__footerHref($it[1])); ?>" target="<?php echo e($it[2] ?? '_self'); ?>"<?php echo ($it[2] ?? '_self') === '_blank' ? ' rel="noopener noreferrer"' : ''; ?>><?php echo e($it[0]); ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($__socialLinks): ?><nav class="footer-nav footer-social-nav" aria-label="Sosyal medya"><?php foreach ($__socialLinks as $__social): ?><a href="<?php echo e($__social['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($__social['label']); ?></a><?php endforeach; ?></nav><?php endif; ?>
    <span class="divider-gold" aria-hidden="true"></span>
    <p class="footer-copy"><?php echo e($__s['footer_text'] ?? '© 2026 Umut Sarıarslan — Medya Profesyoneli, Eğitmen ve Spiker. Tüm hakları saklıdır.'); ?></p>
  </div>
</footer>
<script src="<?php echo e($__asset); ?>/js/main.js?v=20261129-glass-v32"></script>
</body>
</html>
