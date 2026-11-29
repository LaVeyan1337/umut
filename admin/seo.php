<?php
require_once __DIR__ . '/cms_common.php';
cms_require_table('cms_page_meta');
$pdo=db();
$pages=[
 'index.php'=>'Ana Sayfa','hakkimda.php'=>'Hakkımda','radyo-programlari.php'=>'Radyo Programları','tiyatro-calismalari.php'=>'Tiyatro Çalışmaları','akademik-calismalar.php'=>'Akademik Çalışmalar','etkinlikler.php'=>'Teşekkür ve Takdir Belgeleri','iletisim.php'=>'İletişim','blog.php'=>'Blog'
];
foreach ($pages as $path => $label) {
 $pages[$path] = cp_public_page_label($path, $label);
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 cms_require_csrf();$key=(string)($_POST['page_key']??'');if(!isset($pages[$key]))cms_flash_redirect('seo.php',false,'Geçersiz sayfa seçimi.');
 $title=trim((string)($_POST['title']??''));$desc=trim((string)($_POST['description']??''));$og=trim((string)($_POST['og_image']??''));$noindex=isset($_POST['noindex'])?1:0;
 if(mb_strlen($title,'UTF-8')>255||mb_strlen($desc,'UTF-8')>320)cms_flash_redirect('seo.php',false,'Başlık 255, açıklama 320 karakteri aşamaz.');
 if($og!==''&&(!filter_var($og,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($og,PHP_URL_SCHEME)),['http','https'],true)))cms_flash_redirect('seo.php',false,'Sosyal görsel için geçerli http/https URL girin.');
 $st=$pdo->prepare('INSERT INTO cms_page_meta (page_key,title,description,og_image,noindex) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),og_image=VALUES(og_image),noindex=VALUES(noindex)');$st->execute([$key,$title,$desc,$og,$noindex]);cms_log('save','seo',null,$pages[$key]);cms_flash_redirect('seo.php',true,$pages[$key].' SEO ayarları kaydedildi.');
}
$st=$pdo->query('SELECT * FROM cms_page_meta ORDER BY page_key');$existing=[];foreach($st->fetchAll() as $r)$existing[$r['page_key']]=$r;
cp_layout_start('SEO & Sosyal Görünüm','seo','Arama motoru başlıklarını, açıklamaları ve sosyal medya paylaşım görsellerini sayfa bazında yönetin.');
?>
<div class="cp-note" style="margin-bottom:17px"><strong>Nasıl çalışır?</strong> Boş bıraktığınız alanlarda sayfanın mevcut başlık ve açıklaması kullanılır. Buradaki değişiklikler sayfa HTML başlıklarına, meta description ve Open Graph alanlarına uygulanır. Arama motorlarının yeniden tarama süresi size bağlı değildir.</div>
<div class="cp-grid-2">
<section class="cp-card"><div class="cp-card-head"><h2>Sayfa SEO ayarları</h2></div><div class="cp-card-body">
<?php foreach($pages as $key=>$label): $r=$existing[$key]??['title'=>'','description'=>'','og_image'=>'','noindex'=>0]; ?>
<details style="border:1px solid var(--line);border-radius:8px;margin-bottom:10px;background:#fff" <?php echo isset($_GET['page'])&&$_GET['page']===$key?'open':''; ?>><summary style="padding:13px 15px;cursor:pointer;font-weight:800;font-size:12px;list-style:none;display:flex;justify-content:space-between;gap:10px"><span><?php echo e($label); ?></span><span class="cp-badge <?php echo ($r['title']||$r['description']||$r['og_image']||$r['noindex'])?'ok':'off'; ?>"><?php echo ($r['title']||$r['description']||$r['og_image']||$r['noindex'])?'Özel ayar var':'Varsayılan'; ?></span></summary>
<form method="post" style="padding:0 15px 15px"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="page_key" value="<?php echo e($key); ?>">
<div class="cp-form-grid"><div class="cp-field full"><label>SEO başlığı</label><input name="title" maxlength="255" value="<?php echo e($r['title']); ?>" placeholder="Boşsa sayfanın başlığı kullanılır"></div><div class="cp-field full"><label>Meta açıklaması</label><textarea name="description" maxlength="320" rows="3" placeholder="Boşsa sayfanın açıklaması kullanılır"><?php echo e($r['description']); ?></textarea><small class="cp-help">Arama sonuçlarında kullanılabilecek kısa sayfa açıklaması.</small></div><div class="cp-field full"><label>Open Graph görsel URL'si</label><input name="og_image" value="<?php echo e($r['og_image']); ?>" placeholder="https://..."><small class="cp-help">Paylaşımlarda gösterilecek görsel; boşsa sitenin varsayılan görseli kullanılır.</small></div><div class="cp-field full"><label style="display:flex;align-items:center;gap:9px"><input type="checkbox" name="noindex" value="1" <?php echo !empty($r['noindex'])?'checked':''; ?>> Bu sayfaya noindex uygula</label><small class="cp-help">Arama motorlarına sayfayı dizine eklememelerini bildirir. Yayındaki sayfalarda dikkatli kullanın.</small></div></div>
<div class="cp-form-actions"><button class="cp-btn primary" type="submit">SEO ayarlarını kaydet</button></div></form></details>
<?php endforeach; ?>
</div></section>
<section class="cp-card"><div class="cp-card-head"><h2>SEO kontrol listesi</h2></div><div class="cp-card-body"><div style="display:grid;gap:13px;font-size:12px;line-height:1.6;color:#526174"><div><strong>1. Her sayfaya özgü başlık</strong><br>Sayfa başlıkları aynı olmamalı; sayfanın gerçek konusunu anlatmalı.</div><div><strong>2. Açıklama metni</strong><br>Sayfanın içeriğini doğru özetlemeli. Anahtar kelime doldurmak yerine doğal metin kullanın.</div><div><strong>3. Paylaşım görseli</strong><br>Yatay, yüksek çözünürlüklü ve ilgili sayfa ile tutarlı görsel tercih edin.</div><div><strong>4. Noindex</strong><br>Yalnızca arama sonuçlarında görünmemesi gereken sayfalarda etkinleştirin.</div><div><strong>5. Teknik doğrulama</strong><br>Kaydetme sonrası ilgili sayfanın kaynak kodundaki meta title, description ve og:image alanlarını kontrol edin.</div></div></div></section>
</div>
<?php cp_layout_end(); ?>
