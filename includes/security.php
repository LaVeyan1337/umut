<?php
/**
 * Basit ve güvenli HTTP başlıkları.
 * functions.php tarafından erken aşamada yüklenir.
 */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    if ($https) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}
