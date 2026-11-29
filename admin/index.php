<?php
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/cms_common.php';
require_once __DIR__ . '/../includes/analytics.php';

function cp_count_table(string $table, string $where = ''): int {
    if (!cms_table_exists($table)) return 0;
    try { return (int)db()->query('SELECT COUNT(*) FROM `'.$table.'`'.($where !== '' ? ' WHERE '.$where : ''))->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}
function cp_count_files(string $dir): int {
    if (!is_dir($dir)) return 0;
    $n=0; try { $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)); foreach($it as $f) if($f->isFile() && !$f->isLink()) $n++; } catch(Throwable $e) {} return $n;
}

$projects = cp_count_table('projects');
$theater = cp_count_table('theater_works');
$academic = cp_count_table('academic_works');
$awards = cp_count_table('events');
$youtube = cp_count_table('youtube_videos');
$paragraphs = cp_count_table('about_paragraphs');
$customPages = cp_count_table('cms_pages');
$adminUsers = cp_count_table('users','is_admin = 1');
$mediaFiles = cp_count_files(dirname(__DIR__).'/uploads');
$menuCount = cp_count_table('cms_menu_items','is_active = 1');
$visitorReport = site_analytics_report(30);
$visitorStats = $visitorReport['summary'] ?? site_analytics_summary(30);
$visitorDaily = $visitorReport['daily'] ?? [];
$visitorMax = 1;
foreach ($visitorDaily as $dayRow) $visitorMax = max($visitorMax, (int)($dayRow['views'] ?? 0));
$visitorBars = [];
foreach ($visitorDaily as $dayRow) {
    $views = (int)($dayRow['views'] ?? 0);
    $visitorBars[] = [
        'day' => (string)($dayRow['day'] ?? ''),
        'views' => $views,
        'height' => max(2, (int)round(($views / $visitorMax) * 100)),
    ];
}
$contentTotal = $projects + $theater + $academic + $awards + $youtube;

cp_layout_start('Kontrol Paneli','dashboard','Sitenin içeriklerini, sayfalarını ve sistem ayarlarını tek merkezden yönetin.');
?>
<div class="cp-stats">
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('layers'); ?></div><div><small>İçerik kaydı</small><strong><?php echo number_format($contentTotal,0,',','.'); ?></strong></div></div>
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('file'); ?></div><div><small>Özel sayfa</small><strong><?php echo number_format($customPages,0,',','.'); ?></strong></div></div>
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('image'); ?></div><div><small>Medya dosyası</small><strong><?php echo number_format($mediaFiles,0,',','.'); ?></strong></div></div>
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('users'); ?></div><div><small>Yönetici hesabı</small><strong><?php echo number_format($adminUsers,0,',','.'); ?></strong></div></div>
</div>
<?php if (!empty($visitorStats['ready'])): ?>
<section class="cp-visitor-overview" aria-label="Son 30 günlük ziyaretçi özeti">
  <div class="cp-visitor-overview-head">
    <div><span class="cp-visitor-kicker">SON 30 GÜN</span><h2>Site trafiği</h2><p>Son 30 günlük ziyaretçi hareketi, kontrol paneli açılır açılmaz görünür.</p></div>
    <a class="cp-visitor-detail-link" href="analytics.php">Ayrıntılı rapor <span aria-hidden="true">↗</span></a>
  </div>
  <div class="cp-visitor-overview-body">
    <div class="cp-visitor-metrics">
      <div class="cp-visitor-metric"><small>Sayfa görüntüleme</small><strong><?php echo number_format((int)$visitorStats['views'],0,',','.'); ?></strong></div>
      <div class="cp-visitor-metric"><small>Tekil ziyaretçi</small><strong><?php echo number_format((int)$visitorStats['visitors'],0,',','.'); ?></strong></div>
      <div class="cp-visitor-metric"><small>Oturum</small><strong><?php echo number_format((int)$visitorStats['sessions'],0,',','.'); ?></strong></div>
      <div class="cp-visitor-metric"><small>Şu an aktif</small><strong><i class="cp-live-dot" aria-hidden="true"></i><?php echo number_format((int)$visitorStats['active'],0,',','.'); ?></strong></div>
    </div>
    <div class="cp-visitor-sparkline">
      <div class="cp-visitor-sparkline-head"><span>Günlük görüntüleme</span><small>30 gün</small></div>
      <div class="cp-visitor-bars" role="img" aria-label="Son 30 gün günlük sayfa görüntüleme sütun grafiği">
        <?php foreach ($visitorBars as $i => $bar): ?>
          <div class="cp-visitor-bar-slot" title="<?php echo e($bar['day']); ?> · <?php echo number_format($bar['views'],0,',','.'); ?> görüntüleme">
            <span class="cp-visitor-bar" style="--bar-height:<?php echo $bar['height']; ?>%"></span>
            <?php if ($i % 5 === 0 || $i === count($visitorBars) - 1): ?><small><?php echo e($bar['day'] !== '' ? date('d.m', strtotime($bar['day'])) : ''); ?></small><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$visitorBars): ?><span class="cp-help">Henüz günlük ziyaret kaydı yok.</span><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php else: ?>
<div class="cp-note cp-analytics-install-note"><strong>Ziyaretçi istatistikleri henüz hazır değil.</strong> Analitik tablosunu kurduktan sonra trafik verileri burada görünür. <a href="analytics.php">Kurulum adımına git</a>.</div>
<?php endif; ?>
<div class="cp-grid-2">
  <section class="cp-card">
    <div class="cp-card-head"><h2>Site sayfaları</h2><a class="cp-btn" href="pages.php">Özel sayfaları yönet <?php echo cp_icon('chevron'); ?></a></div>
    <div class="cp-card-body"><div class="cp-page-list">
      <a class="cp-page-item" href="content.php?tab=genel"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('index.php', 'Ana Sayfa')); ?></strong><small>Hero, tanıtım, iletişim ve alt bilgi</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=hakkimda"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('hakkimda.php', 'Hakkımda')); ?></strong><small><?php echo $paragraphs; ?> paragraf · öne çıkanlar</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=radyo"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('radyo-programlari.php', 'Radyo Programları')); ?></strong><small><?php echo $projects; ?> kayıt</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=tiyatro"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('tiyatro-calismalari.php', 'Tiyatro Çalışmaları')); ?></strong><small><?php echo $theater; ?> kayıt</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=akademik"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('akademik-calismalar.php', 'Akademik Çalışmalar')); ?></strong><small><?php echo $academic; ?> kayıt</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=etkinlikler"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('etkinlikler.php', 'Teşekkür & Takdir Belgeleri')); ?></strong><small><?php echo $awards; ?> kayıt</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=youtube"><span class="cp-page-item-copy"><strong>YouTube</strong><small><?php echo $youtube; ?> video kaydı</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="blog.php"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('blog.php', 'Blog')); ?></strong><small>Yazılar, kategoriler ve yayın durumu</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
      <a class="cp-page-item" href="content.php?tab=genel"><span class="cp-page-item-copy"><strong><?php echo e(cp_public_page_label('iletisim.php', 'İletişim')); ?></strong><small>E-posta, adres ve açıklama alanları</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
    </div></div>
  </section>
  <section class="cp-card">
    <div class="cp-card-head"><h2>Hızlı işlemler</h2></div>
    <div class="cp-card-body">
      <div class="cp-quick">
        <a href="content.php?tab=genel"><?php echo cp_icon('edit'); ?>Ana sayfayı düzenle</a>
        <a href="pages.php"><?php echo cp_icon('plus'); ?>Yeni sayfa oluştur</a>
        <a href="blog.php"><?php echo cp_icon('file'); ?>Blog yazısı ekle</a>
        <a href="settings.php"><?php echo cp_icon('settings'); ?>Site görünümünü düzenle</a>
        <a href="menu.php"><?php echo cp_icon('menu'); ?>Menüyü düzenle</a>
        <a href="analytics.php"><?php echo cp_icon('chart'); ?>Ziyaretçi istatistikleri</a>
        <a href="seo.php"><?php echo cp_icon('search'); ?>SEO ayarları</a>
        <a href="media.php"><?php echo cp_icon('image'); ?>Medya yükle</a>
        <a href="backup.php"><?php echo cp_icon('database'); ?>Yedek oluştur</a>
        <a href="users.php"><?php echo cp_icon('users'); ?>Yönetici ekle</a>
        <a href="content.php?tab=hesap"><?php echo cp_icon('shield'); ?>Şifreyi değiştir</a>
      </div>
      <div style="height:15px"></div>
      <div class="cp-note"><strong>Yayın kontrolü:</strong> İçerik kaydettiğinizde mevcut sayfalar kendi veri tablolarından güncellenir. Özel sayfalar taslak olarak saklanabilir; yalnızca yayınlanan sayfalar ziyaretçilere açılır.</div>
    </div>
  </section>
</div>
<div style="height:18px"></div>
<section class="cp-card">
  <div class="cp-card-head"><h2>Site yönetim araçları</h2><span class="cp-badge ok">Panel erişimi aktif</span></div>
  <div class="cp-card-body"><div class="cp-page-list">
    <a class="cp-page-item" href="settings.php"><span class="cp-page-item-copy"><strong>Site Görünümü & Sosyal</strong><small>Logo, favicon ve profil bağlantıları</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
    <a class="cp-page-item" href="menu.php"><span class="cp-page-item-copy"><strong>Menü & Navigasyon</strong><small><?php echo $menuCount ? $menuCount.' aktif menü bağlantısı' : 'Varsayılan menü kullanılıyor'; ?></small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
    <a class="cp-page-item" href="seo.php"><span class="cp-page-item-copy"><strong>SEO & Sosyal Görünüm</strong><small>Sayfa başlığı, açıklama, paylaşım görseli</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
    <a class="cp-page-item" href="media.php"><span class="cp-page-item-copy"><strong>Medya Kütüphanesi</strong><small>Yüklenen dosyaları incele ve yönet</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
    <a class="cp-page-item" href="backup.php"><span class="cp-page-item-copy"><strong>Yedekleme</strong><small>Veritabanı ve yüklenen dosyaların yedeği</small></span><span class="cp-arrow"><?php echo cp_icon('chevron'); ?></span></a>
  </div></div>
</section>
<?php cp_layout_end(); ?>
