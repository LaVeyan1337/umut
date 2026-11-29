<?php
require_once __DIR__ . '/includes/cms.php';
$slug=trim((string)($_GET['slug']??''));$post=$slug!==''?cms_get_blog_post($slug):null;
if(!$post){http_response_code(404);$pageTitle='Yazı bulunamadı';$pageDesc='Aradığınız yazı yayında değil veya bulunamadı.';require __DIR__.'/includes/header.php';echo '<section class="section-block"><div class="section-container"><h1>Yazı bulunamadı.</h1><p>Yazı kaldırılmış veya henüz yayınlanmamış olabilir.</p><a class="btn-ghost-gold" href="'.e(url('blog.php')).'">Blog sayfasına dön</a></div></section>';require __DIR__.'/includes/footer.php';exit;}
$meta=cms_get_page_meta('blog-yazi.php');$pageTitle=trim((string)($post['meta_title']??''))?:trim((string)($meta['title']??''))?:$post['title'].' | Blog';$pageDesc=trim((string)($post['meta_description']??''))?:trim((string)($post['excerpt']??''));
$ogImage=trim((string)($post['cover_url']??''));
$pageNoindex=!empty($post['noindex']);
require __DIR__.'/includes/header.php';
?>
<article class="section-block"><div class="section-container narrow">
<p class="eyebrow"><?php echo e($post['category_name']??'Blog'); ?> · <?php echo e(trDate($post['published_at']?:$post['created_at'])); ?></p>
<h1 class="font-display" style="font-size:clamp(2rem,5vw,3.8rem);line-height:1.1;margin:12px 0 22px"><?php echo e($post['title']); ?></h1>
<?php if(!empty($post['cover_url'])): ?><img src="<?php echo e($post['cover_url']); ?>" alt="<?php echo e($post['title']); ?>" style="width:100%;max-height:560px;object-fit:cover;border-radius:12px;margin-bottom:25px"><?php endif; ?>
<?php if(!empty($post['excerpt'])): ?><p class="hero-subtitle"><?php echo e($post['excerpt']); ?></p><?php endif; ?>
<div class="rich-content" style="line-height:1.85"><?php echo sanitize_rich_html((string)$post['content']); ?></div>
<p style="margin-top:35px"><a class="btn-ghost-gold" href="<?php echo e(url('blog.php')); ?>">← Tüm yazılara dön</a></p>
</div></article>
<?php require __DIR__ . '/includes/footer.php'; ?>
