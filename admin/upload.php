<?php
/**
 * Yeni site yerel upload endpoint'i.
 * Konum: /admin/upload.php
 * Dosyalar: /uploads/
 * Eski analizyap.net'e HICBIR upload gondermez.
 */

require_once __DIR__ . '/auth.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');

function upload_fail(string $message, int $status = 400): void {
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    upload_fail('Geçersiz istek.', 405);
}

if (!csrf_check()) {
    upload_fail('Oturum doğrulaması başarısız.', 403);
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
    upload_fail('Dosya alınamadı.');
}

$file = $_FILES['file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    $messages = [
        UPLOAD_ERR_INI_SIZE   => 'Dosya sunucu yükleme sınırını aşıyor.',
        UPLOAD_ERR_FORM_SIZE  => 'Dosya form sınırını aşıyor.',
        UPLOAD_ERR_PARTIAL    => 'Dosya kısmen yüklendi.',
        UPLOAD_ERR_NO_FILE    => 'Dosya seçilmedi.',
        UPLOAD_ERR_NO_TMP_DIR => 'Sunucuda geçici klasör bulunamadı.',
        UPLOAD_ERR_CANT_WRITE => 'Dosya diske yazılamadı.',
        UPLOAD_ERR_EXTENSION  => 'Bir PHP eklentisi yüklemeyi durdurdu.',
    ];
    upload_fail($messages[$err] ?? 'Dosya yükleme hatası.');
}

$maxBytes = 25 * 1024 * 1024;
$size = (int)($file['size'] ?? 0);
if ($size <= 0) {
    upload_fail('Boş dosya yüklenemez.');
}
if ($size > $maxBytes) {
    upload_fail('Dosya 25 MB sınırını aşıyor.');
}

$tmp = (string)($file['tmp_name'] ?? '');
$original = basename((string)($file['name'] ?? ''));
if ($tmp === '' || $original === '') {
    upload_fail('Dosya bilgisi geçersiz.');
}

$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
$imageExt = [
    'jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'avif',
    'bmp', 'ico', 'tif', 'tiff', 'heic', 'heif', 'svg'
];
$documentExt = ['pdf', 'doc', 'docx'];
$allowedExt = array_merge($imageExt, $documentExt);

if (!in_array($ext, $allowedExt, true)) {
    upload_fail('Bu dosya türüne izin verilmiyor. Görseller: JPG, JPEG, PNG, GIF, WebP, AVIF, BMP, ICO, TIFF, HEIC, HEIF veya güvenli SVG.');
}

if ($ext === 'svg') {
    // SVG, aktif içerik taşıyabildiğinden yüklemeden önce tehlikeli düğüm/özniteliklerden arındırılır.
    if (!class_exists('DOMDocument')) {
        upload_fail('SVG için sunucuda XML temizleyicisi bulunamadı. PNG, JPG veya WebP kullanabilirsiniz.');
    }
    $svgRaw = @file_get_contents($tmp);
    if (!is_string($svgRaw) || trim($svgRaw) === '' || preg_match('/<!DOCTYPE|<!ENTITY/i', $svgRaw)) {
        upload_fail('SVG dosyası geçersiz veya güvenli değil.');
    }
    $dom = new DOMDocument();
    $previousErrors = libxml_use_internal_errors(true);
    $loaded = $dom->loadXML($svgRaw, LIBXML_NONET | LIBXML_NOBLANKS);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrors);
    if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
        upload_fail('Geçerli bir SVG görseli seçin.');
    }
    $removeTags = ['script','foreignobject','iframe','object','embed','audio','video'];
    foreach ($removeTags as $tag) {
        $nodes = $dom->getElementsByTagName($tag);
        for ($i = $nodes->length - 1; $i >= 0; $i--) {
            $node = $nodes->item($i);
            if ($node && $node->parentNode) $node->parentNode->removeChild($node);
        }
    }
    $allNodes = $dom->getElementsByTagName('*');
    for ($i = $allNodes->length - 1; $i >= 0; $i--) {
        $node = $allNodes->item($i);
        if (!$node || !$node->hasAttributes()) continue;
        for ($j = $node->attributes->length - 1; $j >= 0; $j--) {
            $attr = $node->attributes->item($j);
            if (!$attr) continue;
            $name = strtolower($attr->nodeName);
            $value = trim($attr->nodeValue ?? '');
            if (strpos($name, 'on') === 0) {
                $node->removeAttributeNode($attr);
                continue;
            }
            if (in_array($name, ['href','xlink:href'], true) && $value !== '' && $value[0] !== '#') {
                $node->removeAttributeNode($attr);
                continue;
            }
            if ($name === 'style' && preg_match('/url\s*\(|@import|expression\s*\(|javascript:|data:/i', $value)) {
                $node->removeAttributeNode($attr);
                continue;
            }
            if (preg_match('/javascript:|vbscript:|data:text\/html|file:\/\//i', $value)) {
                $node->removeAttributeNode($attr);
            }
        }
    }
    $svgClean = $dom->saveXML($dom->documentElement);
    if (!is_string($svgClean) || stripos($svgClean, '<script') !== false || @file_put_contents($tmp, $svgClean) === false) {
        upload_fail('SVG dosyası güvenli biçimde işlenemedi.');
    }
} elseif (!in_array($ext, $documentExt, true)) {
    // Geniş format desteği: MIME veya görüntü başlığı geçerli olmalı.
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string)finfo_file($finfo, $tmp);
            finfo_close($finfo);
        }
    }
    $imageInfo = @getimagesize($tmp);
    $knownImageMime = (strpos($mime, 'image/') === 0)
        || in_array($mime, ['application/octet-stream','application/x-ole-storage'], true);
    if (!$knownImageMime || ($imageInfo === false && !in_array($ext, ['heic','heif','tif','tiff'], true))) {
        upload_fail('Dosya seçilen görsel türüyle eşleşmiyor veya geçerli bir görsel değil.');
    }
}

$uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true)) {
    upload_fail('uploads klasörü oluşturulamadı.', 500);
}
if (!is_writable($uploadDir)) {
    upload_fail('uploads klasörüne yazma izni yok.', 500);
}

// Dosya adına güvenli bir prefix ekle; eski URL'lerdeki isimlere dokunmuyoruz.
$stem = pathinfo($original, PATHINFO_FILENAME);
$stem = preg_replace('/[^A-Za-z0-9._-]+/u', '-', $stem);
$stem = trim((string)$stem, '.-_');
if ($stem === '') {
    $stem = 'dosya';
}
$stem = substr($stem, 0, 90);

try {
    $prefix = time() . '-' . bin2hex(random_bytes(4));
} catch (Throwable $e) {
    $prefix = time() . '-' . mt_rand(100000, 999999);
}

$filename = $prefix . '-' . $stem . ($ext !== '' ? '.' . $ext : '');
$target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

if (!is_uploaded_file($tmp)) {
    upload_fail('Geçerli bir HTTP yüklemesi doğrulanamadı.');
}

if (!@move_uploaded_file($tmp, $target)) {
    upload_fail('Dosya uploads klasörüne taşınamadı.', 500);
}

@chmod($target, 0644);

$url = 'https://umutsariarslan.com/uploads/' . rawurlencode($filename);

echo json_encode([
    'ok'   => true,
    'url'  => $url,
    'name' => $original,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
