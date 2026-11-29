<?php
require_once __DIR__ . '/includes/cms.php';
if (!cms_table_exists('cms_blog_posts')) { http_response_code(404); $pageTitle='Blog bulunamadı'; $pageDesc=''; require __DIR__.'/includes/header.php'; echo '<section class="section-block"><div class="section-container"><h1>Blog şu anda yayında değil.</h1></div></section>'; require __DIR__.'/includes/footer.php'; exit; }
$categoryId = isset($_GET['category']) ? max(0,(int)$_GET['category']) : null;
$posts = cms_get_blog_posts(30, $categoryId ?: null);
$categories = cms_get_blog_categories();
$meta = cms_get_page_meta('blog.php');
$blogHeading = trim(cms_get_option('blog_title', 'Yazılar ve Paylaşımlar'));
$pageTitle = trim((string)($meta['title'] ?? '')) ?: (($blogHeading !== '' ? $blogHeading : 'Blog') . ' | ' . rich_text_plain((string)(getSettings()['hero_title'] ?? 'Umut Sarıarslan')));
$pageDesc = trim((string)($meta['description'] ?? '')) ?: rich_text_plain(cms_get_option('blog_description', ''));
require __DIR__ . '/includes/header.php';
echo page_hero(cms_get_option('blog_eyebrow', 'Blog'),cms_get_option('blog_title', 'Yazılar ve Paylaşımlar'),$pageDesc);
?>
<section class="section-block"><div class="section-container">
<?php if($categories): ?><div style="display:flex;gap:9px;flex-wrap:wrap;margin-bottom:28px"><a class="btn-ghost-gold" href="<?php echo e(url('blog.php')); ?>">Tümü</a><?php foreach($categories as $c): ?><a class="btn-ghost-gold" href="<?php echo e(url('blog.php?category='.(int)$c['id'])); ?>"><?php echo e($c['name']); ?></a><?php endforeach; ?></div><?php endif; ?>
<div class="explore-grid">
<?php if(!$posts): ?><p>Bu kategoride henüz yayınlanmış yazı bulunmuyor.</p><?php endif; ?>
<?php foreach($posts as $post): ?><article class="card-premium reveal" style="overflow:hidden;display:flex;flex-direction:column"><a href="<?php echo e(url('blog-yazi.php?slug='.rawurlencode($post['slug']))); ?>" style="display:block"><?php if(!empty($post['cover_url'])): ?><img src="<?php echo e($post['cover_url']); ?>" alt="<?php echo e($post['title']); ?>" loading="lazy" style="width:100%;aspect-ratio:16/9;object-fit:cover"><?php endif; ?></a><div style="padding:22px"><p class="eyebrow"><?php echo e($post['category_name']??'Blog'); ?> · <?php echo e(trDate($post['published_at']?:$post['created_at'])); ?></p><h2 class="font-display"><a href="<?php echo e(url('blog-yazi.php?slug='.rawurlencode($post['slug']))); ?>"><?php echo e($post['title']); ?></a></h2><p><?php echo e($post['excerpt']); ?></p><a class="btn-ghost-gold" href="<?php echo e(url('blog-yazi.php?slug='.rawurlencode($post['slug']))); ?>">Devamını oku <?php echo icon('ArrowRight'); ?></a></div></article><?php endforeach; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
