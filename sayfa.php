<?php
require_once __DIR__ . '/includes/cms.php';
$slug=trim((string)($_GET['slug']??''));
$page=$slug!==''?cms_get_published_page($slug):null;
if(!$page){http_response_code(404);$pageTitle='Sayfa bulunamadı';$pageDesc='Aradığınız sayfa bulunamadı veya henüz yayınlanmadı.';require __DIR__.'/includes/header.php';echo '<section class="section-block"><div class="section-container"><h1>Sayfa bulunamadı.</h1><p>Bu sayfa kaldırılmış veya henüz yayınlanmamış olabilir.</p><a class="btn-ghost-gold" href="'.e(url('index.php')).'">Ana sayfaya dön</a></div></section>';require __DIR__.'/includes/footer.php';exit;}
$pageMenuLabel=cms_menu_label_for_path('sayfa.php?slug='.rawurlencode($slug),(string)$page['title']);
$pageTitle=trim((string)($page['meta_title']??''))?:$pageMenuLabel.' | '.rich_text_plain((string)(getSettings()['hero_title']??'Umut Sarıarslan'));
$pageDesc=trim((string)($page['meta_description']??''))?:trim((string)($page['summary']??''));
$ogImage=trim((string)($page['og_image']??''));
require __DIR__.'/includes/header.php';
echo page_hero((string)($page['eyebrow']??''),$pageMenuLabel,(string)($page['summary']??''));
?>
<section class="section-block"><div class="section-container narrow"><div class="rich-content" style="line-height:1.85"><?php echo sanitize_rich_html((string)$page['content']); ?></div></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
