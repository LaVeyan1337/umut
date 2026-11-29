<?php
require_once __DIR__ . '/cms_common.php';
cms_require_table('cms_site_options');
$fields = [
    'site_name' => ['Site adı', 'text', 190],
    'logo_url' => ['Logo dosyası veya URL', 'asset', 500],
    'favicon_url' => ['Favicon dosyası veya URL', 'asset', 500],
    'default_og_image' => ['Varsayılan paylaşım görseli', 'asset', 500],
    'social_instagram' => ['Instagram bağlantısı', 'url', 500],
    'social_youtube' => ['YouTube bağlantısı', 'url', 500],
    'social_linkedin' => ['LinkedIn bağlantısı', 'url', 500],
    'social_facebook' => ['Facebook bağlantısı', 'url', 500],
    'social_x' => ['X bağlantısı', 'url', 500],
];
$defaults = ['site_name'=>'Umut Sarıarslan','logo_url'=>'assets/logo.png','favicon_url'=>'assets/favicon.svg','default_og_image'=>'assets/og-image.png'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_require_csrf();
    try {
        $pdo = db();
        $st = $pdo->prepare('INSERT INTO cms_site_options (option_key,option_value) VALUES (?,?) ON DUPLICATE KEY UPDATE option_value=VALUES(option_value)');
        foreach ($fields as $key => [$label,$type,$max]) {
            $value = trim((string)($_POST[$key] ?? ''));
            if (mb_strlen($value,'UTF-8') > $max) throw new RuntimeException($label.' alanı çok uzun.');
            if ($type === 'url' && $value !== '' && !cms_safe_url($value,false)) throw new RuntimeException($label.' için http veya https adresi girin.');
            if ($type === 'asset' && $value !== '') {
                $local = preg_match('~^(?:/?(?:assets|uploads)/)[A-Za-z0-9._/-]+$~', $value) && !str_contains($value,'..');
                if (!$local && !cms_safe_url($value,false)) throw new RuntimeException($label.' için uploads/assets yolu veya http/https adresi girin.');
            }
            $st->execute([$key,$value]);
        }
        cms_log('save','site_settings',null,'Site kimliği, logo, favicon ve sosyal bağlantılar güncellendi.');
        cms_flash_redirect('settings.php',true,'Site görünümü ve bağlantıları kaydedildi.');
    } catch (Throwable $e) {
        cms_flash_redirect('settings.php',false,'Kaydedilemedi: '.$e->getMessage());
    }
}
$values=[];foreach($fields as $key=>$f)$values[$key]=cms_get_option($key,$defaults[$key]??'');
cp_layout_start('Site Görünümü & Sosyal','settings','Marka adı, logo, favicon, paylaşım görseli ve sosyal medya bağlantılarını yönetin.');
?>
<form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
<div class="cp-grid-2">
<section class="cp-card"><div class="cp-card-head"><h2>Site kimliği</h2></div><div class="cp-card-body"><div class="cp-form-grid">
<div class="cp-field full"><label>Site adı</label><input name="site_name" maxlength="190" value="<?php echo e($values['site_name']); ?>"><small class="cp-help">Meta başlıklarında ve site markasının varsayılan metninde kullanılır.</small></div>
<div class="cp-field full"><label>Logo yolu veya URL</label><input name="logo_url" maxlength="500" value="<?php echo e($values['logo_url']); ?>" placeholder="assets/logo.png veya uploads/logo.png"><small class="cp-help">Medya Kütüphanesi'nden yüklediğiniz dosyanın yolu kullanılabilir.</small></div>
<div class="cp-field full"><label>Favicon yolu veya URL</label><input name="favicon_url" maxlength="500" value="<?php echo e($values['favicon_url']); ?>" placeholder="assets/favicon.svg veya uploads/favicon.png"></div>
<div class="cp-field full"><label>Varsayılan sosyal paylaşım görseli</label><input name="default_og_image" maxlength="500" value="<?php echo e($values['default_og_image']); ?>" placeholder="assets/og-image.png veya uploads/paylasim.png"></div>
</div>
<div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin-top:15px"><div><small class="cp-help">Logo önizleme</small><br><img src="<?php echo e(cms_asset_url($values['logo_url'],'assets/logo.png')); ?>" alt="Logo önizleme" style="max-width:190px;max-height:90px;object-fit:contain;background:#f7f8fa;border:1px solid var(--line);border-radius:8px;padding:10px"></div><div><small class="cp-help">Favicon önizleme</small><br><img src="<?php echo e(cms_asset_url($values['favicon_url'],'assets/favicon.svg')); ?>" alt="Favicon önizleme" style="width:40px;height:40px;object-fit:contain"></div></div>
</div></section>
<section class="cp-card"><div class="cp-card-head"><h2>Sosyal medya profilleri</h2></div><div class="cp-card-body"><div class="cp-form-grid">
<?php foreach(['social_instagram'=>'Instagram','social_youtube'=>'YouTube','social_linkedin'=>'LinkedIn','social_facebook'=>'Facebook','social_x'=>'X'] as $key=>$label): ?><div class="cp-field full"><label><?php echo e($label); ?> URL</label><input type="url" name="<?php echo e($key); ?>" maxlength="500" value="<?php echo e($values[$key]); ?>" placeholder="https://"></div><?php endforeach; ?>
</div><div class="cp-note" style="margin-top:14px">Doldurulan sosyal profil bağlantıları ziyaretçi sitesinin alt bölümünde açılır. Boş bırakılan profiller gösterilmez.</div></div></section>
</div>
<div class="cp-form-actions"><button class="cp-btn primary" type="submit">Değişiklikleri kaydet</button></div>
</form>
<?php cp_layout_end(); ?>
