<?php
require_once __DIR__ . '/config.php';

/**
 * PDO veritabanı bağlantısını döndürür (tekil).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        if (APP_DEBUG) {
            die('Veritabanı bağlantı hatası: ' . htmlspecialchars($e->getMessage()));
        }
        die('Veritabanına bağlanılamadı. Lütfen config.php ayarlarını kontrol edin.');
    }

    return $pdo;
}
