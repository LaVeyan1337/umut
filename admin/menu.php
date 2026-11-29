<?php
require_once __DIR__ . '/cms_common.php';
cms_require_table('cms_menu_items');
cms_require_table('cms_site_options');
$pdo = db();

$adminNavFields = [
    'admin_group_general' => ['Genel bölüm başlığı', 'Genel'],
    'admin_group_content' => ['İçerik bölümü başlığı', 'İçerik Yönetimi'],
    'admin_group_settings' => ['Site ayarları bölüm başlığı', 'Site Ayarları'],
    'admin_group_system' => ['Sistem bölüm başlığı', 'Sistem'],
    'admin_nav_dashboard' => ['Kontrol Paneli', 'Kontrol Paneli'],
    'admin_nav_youtube' => ['YouTube', 'YouTube'],
    'admin_nav_pages' => ['Özel Sayfalar', 'Özel Sayfalar'],
    'admin_nav_blog' => ['Blog Yönetimi', 'Blog Yönetimi'],
    'admin_nav_settings' => ['Site Görünümü & Sosyal', 'Site Görünümü & Sosyal'],
    'admin_nav_menu' => ['Menü & Navigasyon', 'Menü & Navigasyon'],
    'admin_nav_seo' => ['SEO & Sosyal Görünüm', 'SEO & Sosyal Görünüm'],
    'admin_nav_media' => ['Medya Kütüphanesi', 'Medya Kütüphanesi'],
    'admin_nav_users' => ['Yönetici Hesapları', 'Yönetici Hesapları'],
    'admin_nav_analytics' => ['Ziyaretçi İstatistikleri', 'Ziyaretçi İstatistikleri'],
    'admin_nav_backup' => ['Yedekleme', 'Yedekleme'],
    'admin_nav_activity' => ['İşlem Geçmişi', 'İşlem Geçmişi'],
    'admin_nav_account' => ['Hesap & Güvenlik', 'Hesap & Güvenlik'],
    'admin_nav_logout' => ['Güvenli Çıkış', 'Güvenli Çıkış'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_require_csrf();
    $action = (string)($_POST['action'] ?? 'save');
    try {
        if ($action === 'save_header_cta') {
            $ctaLabel = trim((string)($_POST['header_cta_label'] ?? 'Bana Ulaşın'));
            $ctaUrl = trim((string)($_POST['header_cta_url'] ?? 'iletisim.php'));
            if ($ctaLabel === '' || mb_strlen($ctaLabel, 'UTF-8') > 60) throw new RuntimeException('Üst menü buton metni 1–60 karakter olmalıdır.');
            if (mb_strlen($ctaUrl, 'UTF-8') > 500 || !cms_safe_url($ctaUrl, true)) throw new RuntimeException('Üst menü butonu için geçerli bir site yolu veya http/https bağlantısı girin.');
            $st = $pdo->prepare('INSERT INTO cms_site_options (option_key, option_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)');
            $st->execute(['header_cta_label', $ctaLabel]);
            $st->execute(['header_cta_url', $ctaUrl]);
            cms_log('save', 'header_cta', null, 'Üst menü butonu güncellendi.');
            cms_flash_redirect('menu.php', true, 'Üst menü butonu güncellendi.');
        }

        if ($action === 'save_admin_nav') {
            $pdo->beginTransaction();
            $st = $pdo->prepare('INSERT INTO cms_site_options (option_key, option_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)');
            foreach ($adminNavFields as $key => [$label, $default]) {
                $value = trim((string)($_POST[$key] ?? ''));
                if ($value === '') $value = $default;
                if (mb_strlen($value, 'UTF-8') > 90) throw new RuntimeException($label . ' 90 karakteri aşamaz.');
                $st->execute([$key, $value]);
            }
            $pdo->commit();
            cms_log('save', 'admin_navigation', null, 'Sol yönetim menüsü başlıkları ve bağlantı adları güncellendi.');
            cms_flash_redirect('menu.php', true, 'Yönetim paneli sol menüsü güncellendi.');
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare('DELETE FROM cms_menu_items WHERE id = ?');
            $st->execute([$id]);
            cms_log('delete', 'menu', $id, 'Menü bağlantısı silindi.');
            cms_flash_redirect('menu.php', true, 'Menü bağlantısı silindi.');
        }

        $id = (int)($_POST['id'] ?? 0);
        $area = ($_POST['menu_area'] ?? 'header') === 'footer' ? 'footer' : 'header';
        $label = trim((string)($_POST['label'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $target = ($_POST['target'] ?? '_self') === '_blank' ? '_blank' : '_self';
        $order = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($label === '' || mb_strlen($label, 'UTF-8') > 120) throw new RuntimeException('Menü başlığı zorunludur ve 120 karakteri aşamaz.');
        if (mb_strlen($url, 'UTF-8') > 500 || !cms_safe_url($url, true)) throw new RuntimeException('Geçerli bir site yolu veya http/https bağlantısı girin.');
        if ($id) {
            $st = $pdo->prepare('UPDATE cms_menu_items SET menu_area=?, label=?, url=?, target=?, sort_order=?, is_active=? WHERE id=?');
            $st->execute([$area, $label, $url, $target, $order, $active, $id]);
        } else {
            $st = $pdo->prepare('INSERT INTO cms_menu_items (menu_area,label,url,target,sort_order,is_active) VALUES (?,?,?,?,?,?)');
            $st->execute([$area, $label, $url, $target, $order, $active]);
            $id = (int)$pdo->lastInsertId();
        }
        cms_log('save', 'menu', $id, $label . ' · ' . $area);
        cms_flash_redirect('menu.php', true, 'Menü bağlantısı kaydedildi.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        cms_flash_redirect('menu.php', false, 'Kaydedilemedi: ' . $e->getMessage());
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = ['id'=>0,'menu_area'=>'header','label'=>'','url'=>'','target'=>'_self','sort_order'=>0,'is_active'=>1];
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM cms_menu_items WHERE id=? LIMIT 1');
    $st->execute([$editId]);
    $r = $st->fetch();
    if ($r) $edit = $r;
}
$rows = $pdo->query("SELECT * FROM cms_menu_items ORDER BY menu_area ASC,sort_order ASC,id ASC")->fetchAll();
$adminNavValues = [];
foreach ($adminNavFields as $key => [$label, $default]) $adminNavValues[$key] = cms_get_option($key, $default);
$ctaLabelValue = cms_get_option('header_cta_label', 'Bana Ulaşın');
$ctaUrlValue = cms_get_option('header_cta_url', 'iletisim.php');

cp_layout_start('Menü & Navigasyon','menu','Ziyaretçi sitesinin üst/alt menülerini ve yönetim panelinin sol menü başlıklarını ayrı ayrı yönetin.');
?>
<div class="cp-menu-page-stack">
<section class="cp-card"><div class="cp-card-head"><h2><?php echo $edit['id']?'Bağlantıyı düzenle':'Site menüsüne bağlantı ekle'; ?></h2><?php if($edit['id']): ?><a class="cp-btn" href="menu.php">Yeni bağlantı</a><?php endif; ?></div><div class="cp-card-body">
<form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int)$edit['id']; ?>"><input type="hidden" name="action" value="save">
<div class="cp-form-grid">
<div class="cp-field"><label>Menü alanı</label><select name="menu_area"><option value="header" <?php echo $edit['menu_area']==='header'?'selected':''; ?>>Üst menü</option><option value="footer" <?php echo $edit['menu_area']==='footer'?'selected':''; ?>>Alt menü</option></select></div>
<div class="cp-field"><label>Sıralama</label><input type="number" name="sort_order" value="<?php echo (int)$edit['sort_order']; ?>"></div>
<div class="cp-field full"><label>Bağlantı metni</label><input name="label" maxlength="120" required value="<?php echo e($edit['label']); ?>"></div>
<div class="cp-field full"><label>Bağlantı adresi</label><input name="url" maxlength="500" required value="<?php echo e($edit['url']); ?>" placeholder="hakkimda.php veya https://..."><small class="cp-help">Site içi sayfa, özel sayfa (sayfa.php?slug=...) veya harici http/https adresi kullanabilirsiniz.</small></div>
<div class="cp-field"><label>Bağlantı hedefi</label><select name="target"><option value="_self" <?php echo $edit['target']==='_self'?'selected':''; ?>>Aynı sekme</option><option value="_blank" <?php echo $edit['target']==='_blank'?'selected':''; ?>>Yeni sekme</option></select></div>
<div class="cp-field" style="justify-content:end"><label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="is_active" value="1" <?php echo !empty($edit['is_active'])?'checked':''; ?>> Menüde yayınla</label></div>
</div><div class="cp-form-actions"><a class="cp-btn" href="menu.php">Vazgeç</a><button class="cp-btn primary" type="submit">Kaydet</button></div></form>
</div></section>
<section class="cp-card"><div class="cp-card-head"><h2>Site menüsü bağlantıları</h2><span class="cp-badge"><?php echo count($rows); ?> kayıt</span></div><div class="cp-table-wrap cp-menu-table-wrap"><table class="cp-table cp-menu-table"><thead><tr><th>Alan</th><th>Bağlantı</th><th>Durum</th><th>Sıra</th><th>İşlem</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="5" class="cp-empty">Menü öğesi bulunamadı.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td data-label="Alan"><?php echo $r['menu_area']==='header'?'Üst menü':'Alt menü'; ?></td><td data-label="Bağlantı"><strong><?php echo e($r['label']); ?></strong><br><small class="cp-help"><?php echo e($r['url']); ?></small></td><td data-label="Durum"><span class="cp-badge <?php echo $r['is_active']?'ok':'off'; ?>"><?php echo $r['is_active']?'Aktif':'Gizli'; ?></span></td><td data-label="Sıra"><?php echo (int)$r['sort_order']; ?></td><td data-label="İşlem"><div class="cp-menu-actions"><a class="cp-btn" href="menu.php?edit=<?php echo (int)$r['id']; ?>">Düzenle</a><form method="post" onsubmit="return confirm('Bağlantı silinsin mi?');"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><button class="cp-btn" type="submit">Sil</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>

<section class="cp-card" style="margin-top:18px"><div class="cp-card-head"><div><h2>Yönetim paneli sol menüsü</h2><small class="cp-help">Bu alandaki genel yönetim bağlantıları ayrıca düzenlenir. Ana sayfa, Hakkımda, Radyo, Tiyatro, Akademik ve Sertifika/Ödül modüllerinin adları ise ziyaretçi sitesinin üst menüsündeki ilgili bağlantıdan otomatik alınır.</small></div></div><div class="cp-card-body">
<form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save_admin_nav">
<div class="cp-note" style="margin-bottom:16px">Sayfa modüllerinin adını değiştirmek için üstteki <strong>Site menüsü bağlantıları</strong> bölümünde ilgili sayfanın bağlantı metnini düzenleyin. Aynı ad ziyaretçi sitesinde, yönetim panelinin sol menüsünde ve içerik sekmesinde kullanılır.</div>
<div class="cp-grid-2">
<div class="cp-field"><label>Birinci bölüm başlığı</label><input name="admin_group_general" maxlength="90" value="<?php echo e($adminNavValues['admin_group_general']); ?>"></div>
<div class="cp-field"><label>İkinci bölüm başlığı</label><input name="admin_group_content" maxlength="90" value="<?php echo e($adminNavValues['admin_group_content']); ?>"></div>
<div class="cp-field"><label>Üçüncü bölüm başlığı</label><input name="admin_group_settings" maxlength="90" value="<?php echo e($adminNavValues['admin_group_settings']); ?>"></div>
<div class="cp-field"><label>Dördüncü bölüm başlığı</label><input name="admin_group_system" maxlength="90" value="<?php echo e($adminNavValues['admin_group_system']); ?>"></div>
</div>
<div class="cp-grid-2" style="margin-top:18px">
<section><h3 style="font:700 13px 'Plus Jakarta Sans';margin:0 0 12px">Genel ve içerik bağlantıları</h3><div class="cp-form-grid">
<?php foreach(['admin_nav_dashboard','admin_nav_youtube','admin_nav_pages','admin_nav_blog'] as $key): ?><div class="cp-field"><label><?php echo e($adminNavFields[$key][0]); ?></label><input name="<?php echo e($key); ?>" maxlength="90" value="<?php echo e($adminNavValues[$key]); ?>"></div><?php endforeach; ?>
</div></section>
<section><h3 style="font:700 13px 'Plus Jakarta Sans';margin:0 0 12px">Ayarlar ve sistem bağlantıları</h3><div class="cp-form-grid">
<?php foreach(['admin_nav_settings','admin_nav_menu','admin_nav_seo','admin_nav_media','admin_nav_users','admin_nav_analytics','admin_nav_backup','admin_nav_activity','admin_nav_account','admin_nav_logout'] as $key): ?><div class="cp-field"><label><?php echo e($adminNavFields[$key][0]); ?></label><input name="<?php echo e($key); ?>" maxlength="90" value="<?php echo e($adminNavValues[$key]); ?>"></div><?php endforeach; ?>
</div></section>
</div>
<div class="cp-form-actions"><button class="cp-btn primary" type="submit">Sol menü adlarını kaydet</button></div>
</form></div></section>

<section class="cp-card" style="margin-top:18px"><div class="cp-card-head"><h2>Üst menüdeki sağ buton</h2></div><div class="cp-card-body"><form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save_header_cta">
<div class="cp-form-grid"><div class="cp-field"><label>Buton metni</label><input name="header_cta_label" maxlength="60" value="<?php echo e($ctaLabelValue); ?>" required></div><div class="cp-field"><label>Buton bağlantısı</label><input name="header_cta_url" maxlength="500" value="<?php echo e($ctaUrlValue); ?>" required><small class="cp-help">Örnek: iletisim.php veya https://ornek.com</small></div></div>
<p class="cp-help">Bu buton, ziyaretçi sitesinin üst menüsündeki “Bana Ulaşın” bağlantısının metnini ve hedefini değiştirir.</p><div class="cp-form-actions"><button class="cp-btn primary" type="submit">Üst butonu kaydet</button></div>
</form></div></section>
</div>
<?php cp_layout_end(); ?>
