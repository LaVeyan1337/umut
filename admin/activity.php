<?php
require_once __DIR__ . '/cms_common.php';
cms_require_table('cms_activity_logs');
$rows=db()->query('SELECT * FROM cms_activity_logs ORDER BY created_at DESC,id DESC LIMIT 200')->fetchAll();
cp_layout_start('İşlem Geçmişi','activity','Yeni yönetim modüllerinde gerçekleştirilen kayıt, silme ve yedekleme işlemleri.');
?>
<section class="cp-card"><div class="cp-card-head"><h2>Son 200 işlem</h2><span class="cp-badge"><?php echo count($rows); ?> kayıt</span></div><div class="cp-table-wrap"><table class="cp-table"><thead><tr><th>Tarih</th><th>Kullanıcı</th><th>İşlem</th><th>İçerik</th><th>IP adresi</th></tr></thead><tbody><?php if(!$rows): ?><tr><td colspan="5" class="cp-empty">Henüz kayıt bulunmuyor.</td></tr><?php endif; ?><?php foreach($rows as $r): ?><tr><td><?php echo e(date('d.m.Y H:i:s',strtotime($r['created_at']))); ?></td><td><?php echo e($r['user_email']); ?></td><td><span class="cp-badge"><?php echo e($r['action']); ?></span></td><td><strong><?php echo e($r['entity']); ?></strong><?php if($r['entity_id']): ?> #<?php echo (int)$r['entity_id']; ?><?php endif; ?><br><small class="cp-help"><?php echo e($r['detail']); ?></small></td><td><?php echo e($r['ip_address']); ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php cp_layout_end(); ?>
