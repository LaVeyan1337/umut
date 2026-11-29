<?php
require_once __DIR__ . '/includes/functions.php';

$q = trim((string)($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 120, 'UTF-8');
$results = $q !== '' ? site_search($q, 50) : [];

if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $payload = array_map(static function(array $r): array {
        return [
            'title' => (string)($r['title'] ?? ''),
            'label' => (string)($r['label'] ?? ''),
            'excerpt' => (string)($r['excerpt'] ?? ''),
            'url' => (string)($r['url'] ?? '#'),
            'target' => (string)($r['target'] ?? ''),
            'video_id' => (string)($r['video_id'] ?? ''),
            'type' => (string)($r['type'] ?? ''),
        ];
    }, $results);
    echo json_encode(['ok' => true, 'q' => $q, 'results' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$pageTitle = $q !== '' ? 'Arama: ' . $q : 'Sitede Ara';
$pageDesc = 'Umut Sarıarslan web sitesindeki çalışmalar, etkinlikler ve içerikler arasında arama yapın.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero search-page-hero">
  <div class="glow" aria-hidden="true"></div>
  <div class="section-container inner">
    <p class="ph-eyebrow">Arama</p>
    <h1 class="ph-title font-display">Sitede Ara</h1>
    <p class="ph-desc">Çalışmalar, tiyatro, akademik içerikler, etkinlikler ve YouTube kayıtları içinde arama yapın.</p>
  </div>
</section>

<section class="section-block search-results-block">
  <div class="section-container narrow">
    <form class="search-page-form" action="search.php" method="get" role="search">
      <?php echo icon('Search'); ?>
      <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Örneğin: radyo, tiyatro, akademik..." autofocus>
      <button type="submit" class="btn-gold">Ara <?php echo icon('ArrowRight'); ?></button>
    </form>

    <?php if ($q === ''): ?>
      <div class="search-empty card-premium">
        <span class="icon-box"><?php echo icon('Search'); ?></span>
        <h2 class="font-display">Aramanızı yazın</h2>
        <p>Site içeriğini tek noktadan aramak için yukarıdaki alanı kullanabilirsiniz.</p>
      </div>
    <?php elseif (!$results): ?>
      <div class="search-empty card-premium">
        <span class="icon-box"><?php echo icon('SearchX'); ?></span>
        <h2 class="font-display">Sonuç bulunamadı</h2>
        <p><strong><?php echo e($q); ?></strong> için kayıtlı bir sonuç bulunamadı.</p>
      </div>
    <?php else: ?>
      <div class="search-summary"><strong><?php echo count($results); ?></strong> sonuç bulundu</div>
      <div class="search-results-grid">
        <?php foreach ($results as $r): ?>
          <a class="card-premium search-result-card reveal in" href="<?php echo e($r['url']); ?>">
            <span class="search-result-type"><?php echo e($r['label']); ?></span>
            <h2 class="font-display"><?php echo e($r['title']); ?></h2>
            <?php if (!empty($r['excerpt'])): ?><p><?php echo e(mb_strimwidth(preg_replace('/\s+/u', ' ', $r['excerpt']), 0, 260, '…', 'UTF-8')); ?></p><?php endif; ?>
            <span class="card-link">İçeriğe git <?php echo icon('ArrowUpRight'); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
