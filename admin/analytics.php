<?php
require_once __DIR__ . '/cms_common.php';
require_once __DIR__ . '/../includes/analytics.php';

$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, [7,30,90], true)) $days = 30;
$report = site_analytics_report($days);
$summary = $report['summary'];

cp_layout_start('Ziyaretçi İstatistikleri','analytics','Ziyaretçi trafiğini ve sayfa performansını inceleyin.');
if (empty($summary['ready'])): ?>
<section class="cp-card"><div class="cp-card-body">
  <div class="cp-note"><strong>Analitik kurulumu gerekli.</strong><br>ZIP içindeki <code>admin/migrations/002_analytics.sql</code> dosyasını phpMyAdmin üzerinden sitenin mevcut veritabanına bir kez içe aktarın. Yeni bir veritabanı oluşturulmaz; yalnızca <code>cms_analytics_views</code> tablosu eklenir.</div>
  <p class="cp-help" style="margin-top:14px">Kurulumdan sonra ziyaretçi ölçümü başlar. Geçmiş trafik dahil değildir.</p>
</div></section>
<?php else:
$daily = $report['daily'] ?? [];
$maxViews = 1;
foreach ($daily as $d) $maxViews = max($maxViews, (int)($d['views'] ?? 0));
$maxVisitors = 1;
foreach ($daily as $d) $maxVisitors = max($maxVisitors, (int)($d['visitors'] ?? 0));
$chartW = 1000; $chartH = 216; $left = 28; $right = 18; $top = 18; $bottom = 42;
$plotW = $chartW - $left - $right; $plotH = $chartH - $top - $bottom;
$count = max(1, count($daily));
$viewPts = []; $visitorPts = []; $xLabels = [];
foreach ($daily as $i => $d) {
    $x = $left + ($count > 1 ? ($i / ($count - 1)) * $plotW : $plotW / 2);
    $views = (int)($d['views'] ?? 0); $visitors = (int)($d['visitors'] ?? 0);
    $yV = $top + $plotH - (($views / $maxViews) * ($plotH - 8));
    $yU = $top + $plotH - (($visitors / $maxViews) * ($plotH - 8));
    $viewPts[] = ['x'=>$x,'y'=>$yV,'value'=>$views,'day'=>(string)($d['day'] ?? '')];
    $visitorPts[] = ['x'=>$x,'y'=>$yU,'value'=>$visitors,'day'=>(string)($d['day'] ?? '')];
}
$toPath = static function(array $pts): string {
    $parts=[];
    foreach ($pts as $i=>$p) $parts[] = ($i===0?'M':'L').number_format($p['x'],2,'.',' ').' '.number_format($p['y'],2,'.',' ');
    return implode(' ', $parts);
};
$viewsPath = $toPath($viewPts);
$visitorsPath = $toPath($visitorPts);
$areaPath = $viewsPath;
if ($viewPts) $areaPath .= ' L'.number_format($viewPts[count($viewPts)-1]['x'],2,'.',' ').' '.number_format($top+$plotH,2,'.',' ').' L'.number_format($viewPts[0]['x'],2,'.',' ').' '.number_format($top+$plotH,2,'.',' ').' Z';
$labelEvery = max(1, (int)ceil($count / 7));
?>
<div class="cp-analytics-toolbar">
  <div class="cp-analytics-live"><span class="cp-live-dot"></span><span><strong><?php echo number_format((int)$summary['active'],0,',','.'); ?></strong> son 5 dakikada aktif oturum</span></div>
  <div class="cp-range-switch" aria-label="Tarih aralığı">
    <?php foreach ([7=>'7 gün',30=>'30 gün',90=>'90 gün'] as $d=>$label): ?><a class="<?php echo $days===$d?'active':''; ?>" href="analytics.php?days=<?php echo $d; ?>"><?php echo e($label); ?></a><?php endforeach; ?>
  </div>
</div>

<div class="cp-stats cp-analytics-stats">
  <div class="cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('eye'); ?></div><div><small>Sayfa görüntüleme</small><strong><?php echo number_format((int)$summary['views'],0,',','.'); ?></strong><span class="cp-stat-foot">Seçilen dönem</span></div></div>
  <div class="cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('users'); ?></div><div><small>Tekil ziyaretçi</small><strong><?php echo number_format((int)$summary['visitors'],0,',','.'); ?></strong><span class="cp-stat-foot">Tarayıcı çerezi bazında</span></div></div>
  <div class="cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('activity'); ?></div><div><small>Oturum</small><strong><?php echo number_format((int)$summary['sessions'],0,',','.'); ?></strong><span class="cp-stat-foot">30 dk hareketsizlikte yenilenir</span></div></div>
  <div class="cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('clock'); ?></div><div><small>Bugünkü ziyaretçi</small><strong><?php echo number_format((int)$summary['today_visitors'],0,',','.'); ?></strong><span class="cp-stat-foot"><?php echo number_format((int)$summary['today_views'],0,',','.'); ?> görüntüleme</span></div></div>
</div>

<section class="cp-card cp-analytics-chart-card">
  <div class="cp-card-head">
    <div><h2>Ziyaretçi hareketi</h2><span class="cp-help">Günlük sayfa görüntüleme ve tekil ziyaretçi eğilimi</span></div>
    <div class="cp-analytics-legend"><span><i></i>Görüntüleme</span><span><i></i>Ziyaretçi</span></div>
  </div>
  <div class="cp-card-body">
    <div class="cp-analytics-chart" role="img" aria-label="Son <?php echo $days; ?> günlük sayfa görüntüleme ve tekil ziyaretçi grafiği">
      <svg class="cp-analytics-svg" viewBox="0 0 <?php echo $chartW; ?> <?php echo $chartH; ?>" preserveAspectRatio="none" aria-hidden="true">
        <defs>
          <linearGradient id="viewsArea" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#efb15f" stop-opacity=".28"/><stop offset="1" stop-color="#efb15f" stop-opacity="0"/></linearGradient>
          <linearGradient id="viewsStroke" x1="0" x2="1"><stop offset="0" stop-color="#f1c17b"/><stop offset="1" stop-color="#d88e43"/></linearGradient>
        </defs>
        <?php for($g=0;$g<5;$g++): $gy=$top+($plotH*$g/4); $tick=(int)round($maxViews*(1-$g/4)); ?>
          <line class="cp-analytics-gridline" x1="<?php echo $left; ?>" y1="<?php echo $gy; ?>" x2="<?php echo $chartW-$right; ?>" y2="<?php echo $gy; ?>"/>
          <text class="cp-analytics-axis-label" x="<?php echo $left-9; ?>" y="<?php echo $gy+4; ?>" text-anchor="end"><?php echo number_format($tick,0,',','.'); ?></text>
        <?php endfor; ?>
        <?php if($viewPts): ?><path d="<?php echo e($areaPath); ?>" fill="url(#viewsArea)"/><path class="cp-analytics-line-views" d="<?php echo e($viewsPath); ?>"/><path class="cp-analytics-line-visitors" d="<?php echo e($visitorsPath); ?>"/><?php endif; ?>
        <?php foreach($viewPts as $i=>$p): if($i % $labelEvery===0 || $i===count($viewPts)-1): ?>
          <text class="cp-analytics-axis-label" x="<?php echo $p['x']; ?>" y="<?php echo $chartH-12; ?>" text-anchor="middle"><?php echo e(date('d.m',strtotime($p['day']))); ?></text>
        <?php endif; endforeach; ?>
        <?php if($viewPts): $last=$viewPts[count($viewPts)-1]; ?><circle class="cp-analytics-point" cx="<?php echo $last['x']; ?>" cy="<?php echo $last['y']; ?>" r="5" fill="#f0b15d"/><?php endif; ?>
      </svg>
    </div>
  </div>
</section>

<div class="cp-grid-2 cp-analytics-lists">
  <section class="cp-card"><div class="cp-card-head"><div><h2>En çok görüntülenen sayfalar</h2><span class="cp-help">Ziyaretçilerin en çok ilgilendiği içerikler</span></div></div><div class="cp-card-body"><div class="cp-table-wrap"><table class="cp-table"><thead><tr><th>Sayfa</th><th>Görüntüleme</th><th>Ziyaretçi</th></tr></thead><tbody>
  <?php if (!$report['pages']): ?><tr><td colspan="3" class="cp-empty">Henüz ziyaret kaydı yok.</td></tr><?php endif; ?>
  <?php foreach ($report['pages'] as $row): ?><tr><td><strong><?php echo e($row['page_title'] ?: $row['page_path']); ?></strong><br><small class="cp-help"><?php echo e($row['page_path']); ?></small></td><td><?php echo number_format((int)$row['views'],0,',','.'); ?></td><td><?php echo number_format((int)$row['visitors'],0,',','.'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></section>
  <section class="cp-card"><div class="cp-card-head"><div><h2>Ziyaret kaynakları</h2><span class="cp-help">Harici yönlendirmelerin alan adları</span></div></div><div class="cp-card-body"><div class="cp-table-wrap"><table class="cp-table"><thead><tr><th>Kaynak alan adı</th><th>Görüntüleme</th></tr></thead><tbody>
  <?php if (!$report['referrers']): ?><tr><td colspan="2" class="cp-empty">Harici yönlendirme kaydı henüz yok.</td></tr><?php endif; ?>
  <?php foreach ($report['referrers'] as $row): ?><tr><td><?php echo e($row['referrer_host']); ?></td><td><?php echo number_format((int)$row['views'],0,',','.'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></section>
</div>
<div class="cp-note cp-analytics-privacy"><strong>Ölçüm yöntemi:</strong> Birinci taraf çerezleriyle yaklaşık tekil ziyaretçi ve oturum sayılır. IP adresi, tam yönlendiren URL ve tarayıcı kimliği saklanmaz. Çerezleri silen veya farklı cihaz kullanan ziyaretçiler ayrı sayılabilir. Veriler kurulumdan itibaren birikir; geçmiş trafik dahil değildir.</div>
<?php endif; cp_layout_end(); ?>
