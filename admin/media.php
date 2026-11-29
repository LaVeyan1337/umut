<?php
require_once __DIR__ . '/cms_common.php';
$dir=dirname(__DIR__).'/uploads';
if(!is_dir($dir))@mkdir($dir,0755,true);
if($_SERVER['REQUEST_METHOD']==='POST'){
 cms_require_csrf();$name=basename((string)($_POST['filename']??''));
 $allowedDelete=['jpg','jpeg','jfif','png','gif','webp','avif','bmp','ico','tif','tiff','heic','heif','svg','pdf','doc','docx'];
 $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
 if($name===''||$name!==($_POST['filename']??'')||str_contains($name,'..')||$name[0]==='.'||!in_array($ext,$allowedDelete,true))cms_flash_redirect('media.php',false,'Geçersiz dosya adı veya dosya türü.');
 $path=$dir.DIRECTORY_SEPARATOR.$name;
 if(!is_file($path)||is_link($path))cms_flash_redirect('media.php',false,'Dosya bulunamadı veya güvenli değil.');
 if(!@unlink($path))cms_flash_redirect('media.php',false,'Dosya silinemedi. Klasör izinlerini kontrol edin.');
 cms_log('delete','media',null,$name);cms_flash_redirect('media.php',true,'Dosya silindi.');
}
$files=[];$allowed=['jpg','jpeg','png','gif','webp','avif','bmp','ico','tif','tiff','heic','heif','svg','pdf','doc','docx'];
try{$it=new DirectoryIterator($dir);foreach($it as $f){if($f->isDot()||!$f->isFile()||$f->isLink())continue;$ext=strtolower($f->getExtension());if(!in_array($ext,$allowed,true))continue;$files[]=['name'=>$f->getFilename(),'ext'=>$ext,'size'=>$f->getSize(),'mtime'=>$f->getMTime(),'url'=>'../uploads/'.rawurlencode($f->getFilename())];}}catch(Throwable $e){}
usort($files,static fn($a,$b)=>$b['mtime']<=>$a['mtime']);
$csrf=csrf_token();
cp_layout_start('Medya Kütüphanesi','media','Siteye yüklenen görsel ve belgeleri inceleyin, bağlantılarını kopyalayın veya artık kullanılmayan dosyaları kaldırın.');
?>
<section class="cp-card" style="margin-bottom:18px"><div class="cp-card-head"><h2>Dosya yükle</h2><span class="cp-badge">Maksimum 25 MB</span></div><div class="cp-card-body"><div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center"><input type="file" id="mediaFile" accept="image/*,.pdf,.doc,.docx" style="max-width:360px"><button class="cp-btn primary" type="button" id="mediaUpload">Yükle</button><span class="cp-help" id="mediaStatus">Görsel veya PDF/Word belgesi seçin.</span></div><small class="cp-help" style="display:block;margin-top:9px">Yalnızca izin verilen dosya türleri yüklenir. SVG dosyaları sunucu tarafında temizlenir.</small></div></section>
<section class="cp-card"><div class="cp-card-head"><div><h2>Yüklenen dosyalar</h2><small class="cp-help"><?php echo count($files); ?> dosya · En yeni önce</small></div><input id="mediaSearch" type="search" placeholder="Dosya adı ara..." style="border:1px solid var(--line);padding:9px 11px;border-radius:7px;max-width:230px"></div>
<?php if(!$files): ?><div class="cp-empty">Uploads klasöründe listelenecek dosya bulunamadı. Yeni dosya yükleyebilirsiniz.</div><?php else: ?>
<div class="cp-table-wrap"><table class="cp-table" id="mediaTable"><thead><tr><th>Önizleme</th><th>Dosya adı</th><th>Tür / Boyut</th><th>Yüklenme</th><th>İşlem</th></tr></thead><tbody>
<?php foreach($files as $f): $isImage=in_array($f['ext'],['jpg','jpeg','png','gif','webp','avif','bmp','ico','tif','tiff','heic','heif','svg'],true); ?><tr data-file-row data-name="<?php echo e(mb_strtolower($f['name'],'UTF-8')); ?>"><td><?php if($isImage): ?><a href="<?php echo e($f['url']); ?>" target="_blank" rel="noopener"><img class="cp-thumb" data-admin-image-viewer src="<?php echo e($f['url']); ?>" alt=""></a><?php else: ?><span class="cp-badge">DOC</span><?php endif; ?></td><td><strong><?php echo e($f['name']); ?></strong></td><td><?php echo e(strtoupper($f['ext'])); ?><br><small class="cp-help"><?php echo e(cms_format_bytes((int)$f['size'])); ?></small></td><td><?php echo e(date('d.m.Y H:i',$f['mtime'])); ?></td><td><div style="display:flex;gap:6px;flex-wrap:wrap"><button class="cp-btn" type="button" data-copy-url="<?php echo e($f['url']); ?>">URL kopyala</button><a class="cp-btn" href="<?php echo e($f['url']); ?>" target="_blank" rel="noopener">Aç</a><form method="post" onsubmit="return confirm('Bu dosya kalıcı olarak silinsin mi? Dosyayı kullanan sayfalardaki görseller de bozulabilir.');"><input type="hidden" name="csrf" value="<?php echo e($csrf); ?>"><input type="hidden" name="filename" value="<?php echo e($f['name']); ?>"><button class="cp-btn" type="submit">Sil</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<script>
(function(){var input=document.getElementById('mediaSearch'),rows=[].slice.call(document.querySelectorAll('[data-file-row]'));if(input)input.addEventListener('input',function(){var q=input.value.trim().toLocaleLowerCase('tr');rows.forEach(function(r){r.hidden=q&&!r.dataset.name.includes(q)})});document.querySelectorAll('[data-copy-url]').forEach(function(b){b.addEventListener('click',function(){var full=new URL(b.dataset.copyUrl,location.href).href;if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(full).then(function(){b.textContent='Kopyalandı'}).catch(function(){window.prompt('URL',full)})}else window.prompt('URL',full)})});var file=document.getElementById('mediaFile'),btn=document.getElementById('mediaUpload'),status=document.getElementById('mediaStatus');if(btn)btn.addEventListener('click',function(){if(!file.files||!file.files[0]){status.textContent='Önce dosya seçin.';return}var fd=new FormData();fd.append('file',file.files[0]);fd.append('csrf',<?php echo json_encode($csrf); ?>);btn.disabled=true;status.textContent='Yükleniyor...';fetch('upload.php',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(d){if(!d.ok)throw new Error(d.error||'Yükleme başarısız.');status.textContent='Yüklendi: '+d.name;setTimeout(function(){location.reload()},500)}).catch(function(e){status.textContent=e.message||'Yükleme hatası'}).finally(function(){btn.disabled=false})})})();
</script>
<?php cp_layout_end(); ?>
