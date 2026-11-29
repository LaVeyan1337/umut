<?php
require_once __DIR__ . '/includes/cms.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('umutcontact');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
if (empty($_SESSION['contact_csrf'])) $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $validToken = is_string($token) && !empty($_SESSION['contact_csrf']) && hash_equals($_SESSION['contact_csrf'], $token);
    $honeypot = trim((string)($_POST['website'] ?? ''));
    if (!$validToken) $status = 'error';
    elseif ($honeypot !== '') $status = 'sent';
    elseif (!empty($_SESSION['contact_last_submit']) && time() - (int)$_SESSION['contact_last_submit'] < 30) $status = 'wait';
    else {
        $first = trim((string)($_POST['first_name'] ?? ''));
        $last = trim((string)($_POST['last_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $body = trim((string)($_POST['message'] ?? ''));
        $valid = $first !== '' && mb_strlen($first,'UTF-8') <= 100
            && $last !== '' && mb_strlen($last,'UTF-8') <= 100
            && filter_var($email,FILTER_VALIDATE_EMAIL) && mb_strlen($email,'UTF-8') <= 190
            && ($phone === '' || mb_strlen($phone,'UTF-8') <= 40)
            && $body !== '' && mb_strlen($body,'UTF-8') <= 10000;
        if (!$valid) $status = 'invalid';
        elseif (!cms_table_exists('contact_messages')) $status = 'setup';
        else {
            try {
                $st = db()->prepare('INSERT INTO contact_messages (first_name,last_name,email,phone,message,is_read,created_at) VALUES (?,?,?,?,?,0,NOW())');
                $st->execute([$first,$last,$email,$phone !== '' ? $phone : null,$body]);
                $_SESSION['contact_last_submit'] = time();
                $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
                $status = 'sent';
            } catch (Throwable $e) {
                error_log('Contact form save failed: '.$e->getMessage());
                $status = 'error';
            }
        }
    }
    $query = $status === 'sent' ? 'sent=1' : ($status === 'wait' ? 'wait=1' : ($status === 'invalid' ? 'invalid=1' : ($status === 'setup' ? 'setup=1' : 'error=1')));
    header('Location: iletisim.php?'.$query.'#contact-form');
    exit;
}

$s = getSettings();
$email1 = $s['email1'] ?? 'bilgi@umutsariarslan.com';
$email2 = $s['email2'] ?? '';
$address = $s['address'] ?? 'Ankara / Türkiye';
$contactMetaTitle = trim(cms_get_option('contact_title', 'Bana Ulaşın'));
$pageTitle = ($contactMetaTitle !== '' ? $contactMetaTitle : 'İletişim') . ' | ' . rich_text_plain((string)($s['hero_title'] ?? 'Umut Sarıarslan'));
$pageDesc = $s['contact_description'] ?? '';
require __DIR__ . '/includes/header.php';
?>

<?php echo page_hero(cms_get_option('contact_eyebrow','İletişim'),cms_get_option('contact_title','Bana Ulaşın'),(string)($s['contact_description'] ?? '')); ?>

<section class="section-block" id="iletisim">
 <div class="section-container">
  <div class="contact-grid">
   <a href="mailto:<?php echo e($email1 ?: 'bilgi@umutsariarslan.com'); ?>" class="card-premium contact-card mail reveal">
    <span class="icon-box"><?php echo icon('Mail'); ?></span><h3 class="font-display">E-Posta</h3>
    <p class="primary-line"><?php echo e($email1 ?: 'bilgi@umutsariarslan.com'); ?></p>
    <?php if(!empty($email2)): ?><p><?php echo e($email2); ?></p><?php endif; ?>
   </a>
   <div class="card-premium contact-card reveal"><span class="icon-box"><?php echo icon('MapPin'); ?></span><h3 class="font-display">Adres</h3><p><?php echo e($address ?: 'Ankara / Türkiye'); ?></p></div>
  </div>

  <div id="contact-form" style="max-width:860px;margin:34px auto 0">
   <div class="card-premium" style="padding:clamp(22px,4vw,38px)">
    <div style="margin-bottom:22px"><h2 class="font-display" style="margin:0 0 8px">Mesaj Gönderin</h2><p style="margin:0;opacity:.75">Görüş, öneri veya sorularınız için formu doldurabilirsiniz.</p></div>
    <?php if(isset($_GET['sent'])): ?><div class="contact-notice success" role="status">Mesajınız başarıyla iletildi. Teşekkür ederiz.</div>
    <?php elseif(isset($_GET['wait'])): ?><div class="contact-notice" role="alert">Yeni bir mesaj göndermeden önce lütfen biraz bekleyin.</div>
    <?php elseif(isset($_GET['invalid'])): ?><div class="contact-notice error" role="alert">Bilgileri kontrol edin. Zorunlu alanları doğru şekilde doldurun.</div>
    <?php elseif(isset($_GET['setup'])): ?><div class="contact-notice error" role="alert">Mesaj formu henüz etkinleştirilmedi. Lütfen daha sonra tekrar deneyin.</div>
    <?php elseif(isset($_GET['error'])): ?><div class="contact-notice error" role="alert">Mesajınız şu anda kaydedilemedi. Lütfen tekrar deneyin.</div><?php endif; ?>
    <form method="post" action="iletisim.php#contact-form" class="contact-form">
     <input type="hidden" name="csrf" value="<?php echo e($_SESSION['contact_csrf']); ?>">
     <div class="contact-trap" aria-hidden="true"><label>Bu alanı boş bırakın<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
     <div class="contact-fields">
      <label class="contact-field"><span>Ad <b>*</b></span><input name="first_name" type="text" maxlength="100" autocomplete="given-name" required></label>
      <label class="contact-field"><span>Soyad <b>*</b></span><input name="last_name" type="text" maxlength="100" autocomplete="family-name" required></label>
      <label class="contact-field"><span>E-posta <b>*</b></span><input name="email" type="email" maxlength="190" autocomplete="email" required></label>
      <label class="contact-field"><span>Telefon <small>(İsteğe bağlı)</small></span><input name="phone" type="tel" maxlength="40" autocomplete="tel"></label>
      <label class="contact-field full"><span>Mesajınız <b>*</b></span><textarea name="message" rows="6" maxlength="10000" required></textarea></label>
     </div>
     <div class="contact-submit"><small>* işaretli alanların doldurulması zorunludur.</small><button type="submit" class="btn btn-primary">Mesajı Gönder</button></div>
    </form>
   </div>
  </div>
 </div>
</section>
<style>
.contact-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.contact-field{display:flex;flex-direction:column;gap:8px;min-width:0}.contact-field.full{grid-column:1/-1}.contact-field>span{font-size:13px;font-weight:700}.contact-field b{color:#d49b43}.contact-field small{font-weight:400;opacity:.7}.contact-field input,.contact-field textarea{width:100%;min-width:0;border:1px solid rgba(180,180,180,.28);border-radius:12px;padding:13px 15px;background:rgba(255,255,255,.045);color:inherit;font:inherit;outline:none;transition:border-color .18s,box-shadow .18s}.contact-field textarea{resize:vertical;min-height:145px}.contact-field input:focus,.contact-field textarea:focus{border-color:#c99a38;box-shadow:0 0 0 3px rgba(201,154,56,.16)}.contact-submit{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-top:20px;flex-wrap:wrap}.contact-submit small{opacity:.65}.contact-submit button{cursor:pointer;border:0}.contact-notice{padding:13px 15px;border:1px solid rgba(201,154,56,.4);border-radius:10px;margin-bottom:18px;font-size:13px}.contact-notice.success{border-color:rgba(35,160,110,.45);background:rgba(35,160,110,.1)}.contact-notice.error{border-color:rgba(205,75,75,.45);background:rgba(205,75,75,.1)}.contact-trap{position:absolute!important;left:-10000px!important;width:1px!important;height:1px!important;overflow:hidden!important}
@media(max-width:640px){.contact-fields{grid-template-columns:1fr}.contact-field.full{grid-column:auto}.contact-submit{align-items:stretch;flex-direction:column}.contact-submit button{width:100%}}
</style>
<?php require __DIR__ . '/includes/footer.php'; ?>
