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
foreach ($visitorDaily as $dayRow) {
    $visitorMax = max($visitorMax, (int)($dayRow['views'] ?? 0), (int)($dayRow['visitors'] ?? 0));
}
$visitorBars = [];
$visitorPeakDay = null;
foreach ($visitorDaily as $dayRow) {
    $views = (int)($dayRow['views'] ?? 0);
    $visitors = (int)($dayRow['visitors'] ?? 0);
    $visitorBars[] = [
        'day' => (string)($dayRow['day'] ?? ''),
        'views' => $views,
        'visitors' => $visitors,
        'views_height' => max(2, (int)round(($views / $visitorMax) * 100)),
        'visitors_height' => max(2, (int)round(($visitors / $visitorMax) * 100)),
    ];
    if ($visitorPeakDay === null || $visitors > (int)$visitorPeakDay['visitors']) $visitorPeakDay = ['day'=>(string)($dayRow['day'] ?? ''),'visitors'=>$visitors,'views'=>$views];
}
$visitorTopPage = $visitorReport['pages'][0] ?? null;
$visitorTopReferrer = $visitorReport['referrers'][0] ?? null;
$visitorViewsPerSession = (int)($visitorStats['sessions'] ?? 0) > 0
    ? (float)$visitorStats['views'] / (int)$visitorStats['sessions'] : null;
$contentTotal = $projects + $theater + $academic + $awards + $youtube;

cp_layout_start('Kontrol Paneli','dashboard','Site içeriklerini, sayfalarını ve yönetim işlemlerini buradan takip edin.');
?>
<div class="cp-stats">
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('layers'); ?></div><div><small>İçerik kaydı</small><strong><?php echo number_format($contentTotal,0,',','.'); ?></strong></div></div>
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('file'); ?></div><div><small>Özel sayfa</small><strong><?php echo number_format($customPages,0,',','.'); ?></strong></div></div>
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('image'); ?></div><div><small>Medya dosyası</small><strong><?php echo number_format($mediaFiles,0,',','.'); ?></strong></div></div>
  <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('users'); ?></div><div><small>Yönetici hesabı</small><strong><?php echo number_format($adminUsers,0,',','.'); ?></strong></div></div>
</div>

<?php
$activityRows = [];
if (cms_table_exists('cms_activity_logs')) {
    try {
        $activityRows = db()->query('SELECT action,entity,detail,user_email,created_at FROM cms_activity_logs ORDER BY created_at DESC,id DESC LIMIT 6')->fetchAll();
    } catch (Throwable $e) { $activityRows = []; }
}
$dbHealth = false;
try { db()->query('SELECT 1')->fetchColumn(); $dbHealth = true; } catch (Throwable $e) {}
$uploadsPath = dirname(__DIR__) . '/uploads';
$uploadsWritable = is_dir($uploadsPath) && is_writable($uploadsPath);
$httpsOn = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$diskFree = @disk_free_space(__DIR__);
$diskTotal = @disk_total_space(__DIR__);
?>
<section class="cp-dashboard-insights">
  <div class="cp-card cp-dashboard-activity">
    <div class="cp-card-head"><div><h2>Son işlemler</h2><small class="cp-help">Yönetim merkezindeki son kayıt ve değişiklikler</small></div><a class="cp-btn" href="activity.php">Tüm geçmişi gör <?php echo cp_icon('chevron'); ?></a></div>
    <div class="cp-card-body">
      <?php if (!$activityRows): ?>
        <div class="cp-empty">Henüz işlem günlüğü bulunmuyor.</div>
      <?php else: ?>
        <div class="cp-activity-list">
        <?php foreach ($activityRows as $a): ?>
          <div class="cp-activity-row">
            <span class="cp-activity-icon"><?php echo cp_icon('activity'); ?></span>
            <div class="cp-activity-copy"><strong><?php echo e($a['detail'] ?: ($a['entity'].' '.$a['action'])); ?></strong><small><?php echo e($a['user_email']); ?> · <?php echo e(date('d.m.Y H:i', strtotime($a['created_at']))); ?></small></div>
            <span class="cp-badge"><?php echo e($a['action']); ?></span>
          </div>
        <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="cp-card cp-dashboard-health">
    <div class="cp-card-head"><div><h2>Site sağlığı</h2><small class="cp-help">Sunucudan okunabilen gerçek durumlar</small></div><span class="cp-badge ok">Canlı</span></div>
    <div class="cp-card-body">
      <div class="cp-health-grid">
        <div><span>PHP</span><strong><?php echo e(PHP_VERSION); ?></strong></div>
        <div><span>Veritabanı</span><strong class="<?php echo $dbHealth?'health-ok':'health-bad'; ?>"><?php echo $dbHealth?'Bağlı':'Hata'; ?></strong></div>
        <div><span>Uploads</span><strong class="<?php echo $uploadsWritable?'health-ok':'health-bad'; ?>"><?php echo $uploadsWritable?'Yazılabilir':'Kontrol et'; ?></strong></div>
        <div><span>HTTPS</span><strong class="<?php echo $httpsOn?'health-ok':'health-bad'; ?>"><?php echo $httpsOn?'Aktif':'Aktif değil'; ?></strong></div>
        <div><span>Disk</span><strong><?php echo ($diskFree!==false&&$diskTotal!==false)?e(cms_format_bytes((int)$diskFree)).' boş':'Okunamadı'; ?></strong></div>
      </div>
    </div>
  </div>
</section>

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
      <div class="cp-visitor-metric"><small>Son 5 dk. aktif oturum</small><strong><i class="cp-live-dot" aria-hidden="true"></i><?php echo number_format((int)$visitorStats['active'],0,',','.'); ?></strong></div>
      <div class="cp-visitor-metric"><small>Bugün tekil ziyaretçi</small><strong><?php echo number_format((int)($visitorStats['today_visitors'] ?? 0),0,',','.'); ?></strong></div>
    </div>
    <div class="cp-visitor-sparkline">
      <div class="cp-visitor-sparkline-head">
        <span>Günlük ziyaretçi ve görüntüleme</span>
        <span class="cp-visitor-legend"><i class="views"></i> Görüntüleme <i class="visitors"></i> Tekil ziyaretçi</span>
      </div>
      <div class="cp-visitor-bars" role="img" aria-label="Son 30 gün günlük tekil ziyaretçi ve sayfa görüntüleme sütun grafiği">
        <?php foreach ($visitorBars as $i => $bar): ?>
          <div class="cp-visitor-bar-slot" title="<?php echo e($bar['day']); ?> · <?php echo number_format($bar['visitors'],0,',','.'); ?> tekil ziyaretçi · <?php echo number_format($bar['views'],0,',','.'); ?> görüntüleme">
            <span class="cp-visitor-bar-pair">
              <span class="cp-visitor-bar views" style="--bar-height:<?php echo $bar['views_height']; ?>%"></span>
              <span class="cp-visitor-bar visitors" style="--bar-height:<?php echo $bar['visitors_height']; ?>%"></span>
            </span>
            <?php if ($i % 5 === 0 || $i === count($visitorBars) - 1): ?><small><?php echo e($bar['day'] !== '' ? date('d.m', strtotime($bar['day'])) : ''); ?></small><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$visitorBars): ?><span class="cp-help">Henüz günlük ziyaret kaydı yok.</span><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="cp-visitor-highlights">
    <div><small>En yoğun gün</small><strong><?php echo $visitorPeakDay && $visitorPeakDay['visitors'] > 0 ? e(date('d.m.Y',strtotime($visitorPeakDay['day']))) . ' · ' . number_format($visitorPeakDay['visitors'],0,',','.') . ' kişi' : 'Henüz veri yok'; ?></strong></div>
    <div><small>En çok görüntülenen sayfa</small><strong><?php echo $visitorTopPage ? e($visitorTopPage['page_title'] ?: $visitorTopPage['page_path']) : 'Henüz veri yok'; ?></strong></div>
    <div><small>Oturum başına görüntüleme</small><strong><?php echo $visitorViewsPerSession !== null ? number_format($visitorViewsPerSession,1,',','.') : 'Henüz veri yok'; ?></strong></div>
    <div><small>Öne çıkan yönlendirme</small><strong><?php echo $visitorTopReferrer ? e($visitorTopReferrer['referrer_host']) : 'Doğrudan / kayıt yok'; ?></strong></div>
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
<style>
.cp-dashboard-insights{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(320px,.75fr);gap:18px;margin:18px 0}
.cp-activity-list{display:grid;gap:5px}
.cp-activity-row{display:flex;align-items:center;gap:11px;min-width:0;padding:10px 0;border-bottom:1px solid var(--lg-line)}
.cp-activity-row:last-child{border-bottom:0}
.cp-activity-icon{width:30px;height:30px;flex:0 0 30px;display:grid;place-items:center;border-radius:10px;background:var(--lg-accent-soft);color:var(--lg-accent)}
.cp-activity-icon svg{width:15px;height:15px}
.cp-activity-copy{min-width:0;flex:1}
.cp-activity-copy strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;color:var(--lg-text)}
.cp-activity-copy small{display:block;margin-top:3px;color:var(--lg-muted);font-size:9px}
.cp-health-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.cp-health-grid>div{padding:11px 12px;border:1px solid var(--lg-line);border-radius:13px;background:var(--lg-surface-soft)}
.cp-health-grid span{display:block;color:var(--lg-muted);font-size:9px}
.cp-health-grid strong{display:block;margin-top:4px;color:var(--lg-text);font-size:11px}
.cp-health-grid .health-ok{color:var(--cg-green)}
.cp-health-grid .health-bad{color:var(--cg-red)}
@media(max-width:980px){.cp-dashboard-insights{grid-template-columns:minmax(0,1fr)}}
@media(max-width:560px){.cp-health-grid{grid-template-columns:1fr}.cp-activity-row{align-items:flex-start}.cp-activity-row .cp-badge{display:none}}
</style>
<?php cp_layout_end(); ?>
