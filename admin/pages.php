<?php
require_once __DIR__ . '/cms_common.php';
cms_require_table('cms_pages');
$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
    cms_require_csrf();
    $action=(string)($_POST['action']??'save');
    try{
        if($action==='delete'){
            $id=(int)($_POST['id']??0);$st=$pdo->prepare('DELETE FROM cms_pages WHERE id=?');$st->execute([$id]);cms_log('delete','page',$id,'Özel sayfa silindi.');cms_flash_redirect('pages.php',true,'Sayfa silindi.');
        }
        $id=(int)($_POST['id']??0);
        $title=trim((string)($_POST['title']??''));
        $slug=cms_slug((string)($_POST['slug']??$title));
        $eyebrow=trim((string)($_POST['eyebrow']??''));
        $summary=trim((string)($_POST['summary']??''));
        $content=(string)($_POST['content']??'');
        $content=rich_text_html($content);
        $status=($_POST['status']??'draft')==='published'?'published':'draft';
        $sort=(int)($_POST['sort_order']??0);
        $metaTitle=trim((string)($_POST['meta_title']??''));
        $metaDesc=trim((string)($_POST['meta_description']??''));
        $og=trim((string)($_POST['og_image']??''));
        $noindex=isset($_POST['noindex'])?1:0;
        if($title==='')throw new RuntimeException('Sayfa başlığı zorunludur.');
        if(mb_strlen($title,'UTF-8')>190)throw new RuntimeException('Sayfa başlığı 190 karakteri aşamaz.');
        if(mb_strlen($slug,'UTF-8')>190)throw new RuntimeException('URL kısa adı 190 karakteri aşamaz.');
        if($og!==''&&!cms_safe_url($og,false))throw new RuntimeException('Paylaşım görseli http veya https adresi olmalıdır.');
        if($status==='published'){
            if($id>0){$st=$pdo->prepare("UPDATE cms_pages SET title=?,slug=?,eyebrow=?,summary=?,content=?,status=?,sort_order=?,meta_title=?,meta_description=?,og_image=?,published_at=COALESCE(published_at,NOW()) WHERE id=?");$st->execute([$title,$slug,$eyebrow,$summary,$content,$status,$sort,$metaTitle,$metaDesc,$og,$id]);}
            else{$st=$pdo->prepare("INSERT INTO cms_pages (title,slug,eyebrow,summary,content,status,sort_order,meta_title,meta_description,og_image,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");$st->execute([$title,$slug,$eyebrow,$summary,$content,$status,$sort,$metaTitle,$metaDesc,$og]);$id=(int)$pdo->lastInsertId();}
        }else{
            if($id>0){$st=$pdo->prepare("UPDATE cms_pages SET title=?,slug=?,eyebrow=?,summary=?,content=?,status=?,sort_order=?,meta_title=?,meta_description=?,og_image=? WHERE id=?");$st->execute([$title,$slug,$eyebrow,$summary,$content,$status,$sort,$metaTitle,$metaDesc,$og,$id]);}
            else{$st=$pdo->prepare("INSERT INTO cms_pages (title,slug,eyebrow,summary,content,status,sort_order,meta_title,meta_description,og_image) VALUES (?,?,?,?,?,?,?,?,?,?)");$st->execute([$title,$slug,$eyebrow,$summary,$content,$status,$sort,$metaTitle,$metaDesc,$og]);$id=(int)$pdo->lastInsertId();}
        }
        $meta = $pdo->prepare('INSERT INTO cms_page_meta (page_key,title,description,og_image,noindex) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),og_image=VALUES(og_image),noindex=VALUES(noindex)');
        $meta->execute(['sayfa:'.$slug,$metaTitle,$metaDesc,$og,$noindex]);
        cms_log('save','page',$id,$title.' · '.$status);
        cms_flash_redirect('pages.php',true,'Sayfa kaydedildi.');
    }catch(Throwable $e){header('Location: pages.php?edit='.(int)($_POST['id']??0).'&err=1&msg='.rawurlencode('Kaydedilemedi: '.$e->getMessage()));exit;}
}
$editId=(int)($_GET['edit']??0);$page=['id'=>0,'title'=>'','slug'=>'','eyebrow'=>'','summary'=>'','content'=>'','status'=>'draft','sort_order'=>0,'meta_title'=>'','meta_description'=>'','og_image'=>''];
if($editId){$st=$pdo->prepare('SELECT * FROM cms_pages WHERE id=? LIMIT 1');$st->execute([$editId]);$found=$st->fetch();if($found)$page=$found;}
$rows=$pdo->query('SELECT * FROM cms_pages ORDER BY sort_order ASC,updated_at DESC,id DESC')->fetchAll();
cp_layout_start('Özel Sayfalar','pages','Mevcut sayfalardan bağımsız yeni içerik sayfaları oluşturun; taslak veya yayın durumunu yönetin.');
?>
<div class="cp-grid-2">
<section class="cp-card"><div class="cp-card-head"><h2><?php echo $page['id']?'Sayfayı düzenle':'Yeni sayfa'; ?></h2><?php if($page['id']): ?><a class="cp-btn" href="pages.php">Yeni sayfa</a><?php endif; ?></div><div class="cp-card-body">
<form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int)$page['id']; ?>">
<div class="cp-form-grid">
<div class="cp-field full"><label>Sayfa başlığı *</label><input name="title" required maxlength="190" value="<?php echo e($page['title']); ?>"></div>
<div class="cp-field"><label>URL kısa adı</label><input name="slug" maxlength="190" value="<?php echo e($page['slug']); ?>" placeholder="otomatik-olusturulur"><small class="cp-help">Küçük harf ve tire kullanılır.</small></div>
<div class="cp-field"><label>Üst etiket</label><input name="eyebrow" maxlength="190" value="<?php echo e($page['eyebrow']); ?>"></div>
<div class="cp-field full"><label>Kısa açıklama</label><textarea name="summary" rows="2"><?php echo e($page['summary']); ?></textarea></div>
<div class="cp-field full"><label>Sayfa içeriği</label><textarea name="content" rows="13" placeholder="İçeriği buraya yazın. Temel HTML biçimleri kaydedilir."><?php echo e($page['content']); ?></textarea><small class="cp-help">İzin verilen HTML etiketleri kaydedilir; script ve tehlikeli öznitelikler temizlenir.</small></div>
<div class="cp-field"><label>Yayın durumu</label><select name="status"><option value="draft" <?php echo $page['status']==='draft'?'selected':''; ?>>Taslak</option><option value="published" <?php echo $page['status']==='published'?'selected':''; ?>>Yayında</option></select></div>
<div class="cp-field"><label>Sıralama</label><input type="number" name="sort_order" value="<?php echo (int)$page['sort_order']; ?>"></div>
<div class="cp-field full"><label>SEO başlığı</label><input name="meta_title" maxlength="255" value="<?php echo e($page['meta_title']); ?>"></div>
<div class="cp-field full"><label>SEO açıklaması</label><textarea name="meta_description" rows="2" maxlength="320"><?php echo e($page['meta_description']); ?></textarea></div>
<div class="cp-field full"><label>Sosyal paylaşım görseli URL'si</label><input name="og_image" value="<?php echo e($page['og_image']); ?>" placeholder="https://..."></div>
<div class="cp-field full"><label style="display:flex;align-items:center;gap:9px"><input type="checkbox" name="noindex" value="1" <?php echo !empty(cms_get_page_meta('sayfa:'.$page['slug'])['noindex'])?'checked':''; ?>> Arama motorlarına bu sayfayı dizine eklememelerini bildir</label></div>
</div><div class="cp-form-actions"><a class="cp-btn" href="pages.php">Vazgeç</a><button class="cp-btn primary" type="submit">Kaydet</button></div>
</form></div></section>
<section class="cp-card"><div class="cp-card-head"><h2>Sayfa kayıtları</h2><span class="cp-badge"><?php echo count($rows); ?> sayfa</span></div><div class="cp-table-wrap"><table class="cp-table"><thead><tr><th>Sayfa</th><th>Durum</th><th>Son güncelleme</th><th>İşlem</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="4" class="cp-empty">Henüz özel sayfa oluşturulmamış.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td><strong><?php echo e($r['title']); ?></strong><br><small class="cp-help">/sayfa.php?slug=<?php echo e($r['slug']); ?></small></td><td><span class="cp-badge <?php echo $r['status']==='published'?'ok':'off'; ?>"><?php echo $r['status']==='published'?'Yayında':'Taslak'; ?></span></td><td><?php echo e(date('d.m.Y H:i',strtotime($r['updated_at']))); ?></td><td><div style="display:flex;gap:6px;align-items:center"><a class="cp-btn" href="pages.php?edit=<?php echo (int)$r['id']; ?>">Düzenle</a><?php if($r['status']==='published'): ?><a class="cp-btn" href="../sayfa.php?slug=<?php echo rawurlencode($r['slug']); ?>" target="_blank" rel="noopener">Gör</a><?php endif; ?><form method="post" onsubmit="return confirm('Bu sayfa silinsin mi?');"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><button class="cp-btn" type="submit">Sil</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>
<?php cp_layout_end(); ?>
