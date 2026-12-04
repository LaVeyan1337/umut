<?php
require_once __DIR__ . '/cms_common.php';
if (!cms_table_exists('contact_messages')) {
 cp_layout_start('Gelen Mesajlar','messages','İletişim formundan gönderilen mesajlar.');
 echo '<section class="cp-card"><div class="cp-card-body"><div class="cp-note"><strong>Mesaj kutusu kurulmadı.</strong><br><code>admin/migrations/003_contact_messages.sql</code> dosyasını phpMyAdmin üzerinden mevcut veritabanına içe aktarın.</div></div></section>';
 cp_layout_end(); exit;
}
$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 cms_require_csrf(); $id=(int)($_POST['id']??0); $action=(string)($_POST['action']??'');
 try {
  if($id<1) throw new RuntimeException();
  if($action==='toggle_read'){$st=$pdo->prepare('UPDATE contact_messages SET is_read=1-is_read WHERE id=?');$st->execute([$id]);}
  elseif($action==='delete'){$st=$pdo->prepare('DELETE FROM contact_messages WHERE id=?');$st->execute([$id]);}
  else throw new RuntimeException();
  header('Location: messages.php?ok=1&msg='.rawurlencode($action==='delete'?'Mesaj silindi.':'Mesaj durumu güncellendi.'));exit;
 } catch(Throwable $e){header('Location: messages.php?err=1&msg='.rawurlencode('İşlem tamamlanamadı.'));exit;}
}
$filter=(string)($_GET['filter']??'all'); if(!in_array($filter,['all','unread','read'],true))$filter='all';
$where=$filter==='unread'?'WHERE is_read=0':($filter==='read'?'WHERE is_read=1':'');
$st=$pdo->query('SELECT id,first_name,last_name,email,phone,message,is_read,created_at FROM contact_messages '.$where.' ORDER BY created_at DESC,id DESC LIMIT 200');
$messages=$st->fetchAll(); $id=max(0,(int)($_GET['id']??0)); $selected=null;
if($id){$q=$pdo->prepare('SELECT * FROM contact_messages WHERE id=? LIMIT 1');$q->execute([$id]);$selected=$q->fetch()?:null;if($selected && !(int)$selected['is_read']){$pdo->prepare('UPDATE contact_messages SET is_read=1 WHERE id=?')->execute([$id]);$selected['is_read']=1;foreach($messages as &$row){if((int)$row['id']===$id)$row['is_read']=1;}unset($row);}}
$unread=(int)$pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read=0')->fetchColumn();
cp_layout_start('Gelen Mesajlar','messages','İletişim formundan gelen mesajlar ve okunma durumları.');
?>
<section class="cp-stats" style="grid-template-columns:repeat(2,minmax(0,1fr));max-width:560px">
 <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('file'); ?></div><div><small>Listelenen mesaj</small><strong><?php echo number_format(count($messages)); ?></strong></div></div>
 <div class="cp-card cp-stat"><div class="cp-stat-icon"><?php echo cp_icon('activity'); ?></div><div><small>Okunmamış</small><strong><?php echo number_format($unread); ?></strong></div></div>
</section>
<div class="cp-message-layout">
 <section class="cp-card"><div class="cp-card-head"><h2>Gelen kutusu</h2><div class="cp-message-filters">
  <a class="cp-btn <?php echo $filter==='all'?'gold':''; ?>" href="messages.php">Tümü</a><a class="cp-btn <?php echo $filter==='unread'?'gold':''; ?>" href="messages.php?filter=unread">Okunmamış</a><a class="cp-btn <?php echo $filter==='read'?'gold':''; ?>" href="messages.php?filter=read">Okunmuş</a>
 </div></div><div class="cp-message-list">
 <?php if(!$messages): ?><div class="cp-empty">Bu filtrede mesaj bulunmuyor.</div><?php endif; ?>
 <?php foreach($messages as $m): ?><a class="cp-message-row <?php echo !(int)$m['is_read']?'unread':''; ?> <?php echo $id===(int)$m['id']?'selected':''; ?>" href="messages.php?filter=<?php echo e($filter); ?>&id=<?php echo (int)$m['id']; ?>">
 <span class="cp-message-dot"></span><span class="cp-message-copy"><strong><?php echo e($m['first_name'].' '.$m['last_name']); ?></strong><small><?php echo e($m['email']); ?></small><span><?php echo e(mb_strimwidth(preg_replace('/\s+/u',' ',(string)$m['message']),0,100,'…','UTF-8')); ?></span></span><time><?php echo e(date('d.m.Y H:i',strtotime((string)$m['created_at']))); ?></time></a><?php endforeach; ?>
 </div></section>
 <section class="cp-card cp-message-detail">
 <?php if($selected): ?><div class="cp-card-head"><div><h2><?php echo e($selected['first_name'].' '.$selected['last_name']); ?></h2><small><?php echo e(date('d.m.Y H:i',strtotime((string)$selected['created_at']))); ?></small></div><span class="cp-badge ok">Okundu</span></div>
 <div class="cp-card-body"><dl class="cp-message-meta"><div><dt>E-posta</dt><dd><a href="mailto:<?php echo e($selected['email']); ?>"><?php echo e($selected['email']); ?></a></dd></div><?php if(!empty($selected['phone'])): ?><div><dt>Telefon</dt><dd><a href="tel:<?php echo e($selected['phone']); ?>"><?php echo e($selected['phone']); ?></a></dd></div><?php endif; ?></dl>
 <div class="cp-message-body"><?php echo nl2br(e($selected['message'])); ?></div><div class="cp-message-actions">
 <form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int)$selected['id']; ?>"><input type="hidden" name="action" value="toggle_read"><button class="cp-btn gold" type="submit">Okunmadı olarak işaretle</button></form>
 <form method="post" onsubmit="return confirm('Bu mesaj kalıcı olarak silinsin mi?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int)$selected['id']; ?>"><input type="hidden" name="action" value="delete"><button class="cp-btn" type="submit">Mesajı sil</button></form>
 </div></div><?php else: ?><div class="cp-empty cp-empty-detail"><strong>Bir mesaj seçin</strong><small>Mesaj ayrıntıları burada görüntülenecek.</small></div><?php endif; ?>
 </section>
</div>
<style>
.cp-message-layout{display:grid;grid-template-columns:minmax(300px,.92fr) minmax(360px,1.08fr);gap:16px;align-items:start}.cp-message-filters{display:flex;gap:6px;flex-wrap:wrap}.cp-message-filters .cp-btn{padding:7px 9px;font-size:11px}.cp-message-list{max-height:690px;overflow:auto}.cp-message-row{display:flex;align-items:flex-start;gap:11px;padding:15px 17px;border-bottom:1px solid var(--line);transition:background .16s}.cp-message-row:hover,.cp-message-row.selected{background:var(--bg)}.cp-message-row.unread .cp-message-copy strong{font-weight:800}.cp-message-dot{width:7px;height:7px;border-radius:50%;background:transparent;margin-top:6px;flex:0 0 auto}.cp-message-row.unread .cp-message-dot{background:var(--gold)}.cp-message-copy{min-width:0;display:grid;gap:4px;flex:1}.cp-message-copy strong{font-size:12px}.cp-message-copy small,.cp-message-copy>span{font-size:11px;color:var(--muted);overflow-wrap:anywhere}.cp-message-copy>span{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.cp-message-row time{font-size:10px;color:var(--muted);white-space:nowrap}.cp-message-meta{display:grid;gap:12px;margin:0 0 20px}.cp-message-meta dt{font-size:10px;color:var(--muted);margin-bottom:3px}.cp-message-meta dd{margin:0;font-size:13px;font-weight:600;overflow-wrap:anywhere}.cp-message-body{padding:18px;border:1px solid var(--line);border-radius:10px;background:var(--bg);font-size:13px;line-height:1.8;overflow-wrap:anywhere}.cp-message-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:20px}.cp-message-actions form{margin:0}.cp-empty{text-align:center;padding:28px 18px;color:var(--muted);font-size:12px}.cp-empty-detail{min-height:300px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px}.cp-empty-detail strong{color:var(--ink);font-size:14px}.cp-empty-detail small{font-size:11px}@media(max-width:980px){.cp-message-layout{grid-template-columns:1fr}.cp-message-list{max-height:420px}}@media(max-width:560px){.cp-message-row{padding:13px 12px}.cp-message-row time{font-size:9px}}
</style>
<?php cp_layout_end(); ?>
