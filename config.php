<?php
/**
 * Site ve veritabanı yapılandırması
 * -------------------------------------------------
 * Sunucunuza yükledikten sonra aşağıdaki veritabanı
 * bilgilerini kendi sunucunuza göre düzenleyin.
 */

// ---- Veritabanı Ayarları (MySQL) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'u2970640_umutsari');
define('DB_USER', 'u2970640_siteuser');
define('DB_PASS', 'BurakcaN287251.');
define('DB_CHARSET', 'utf8mb4');

// ---- Genel Site Ayarları ----
// Sitenin kök adresi (sonunda / OLMADAN). Örn: https://umutsariarslan.com
// Boş bırakılırsa otomatik algılanır.
define('SITE_BASE_URL', '');

// Oturum güvenliği için rastgele bir anahtar (istediğiniz gibi değiştirebilirsiniz)
define('APP_SECRET', 'umut-sariarslan-portfolyo-2026-degistirin');

// Hata gösterimi (canlıda false yapın)
define('APP_DEBUG', false);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

date_default_timezone_set('Europe/Istanbul');
