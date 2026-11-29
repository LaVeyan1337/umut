<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$q = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
$q = mb_substr($q, 0, 120, 'UTF-8');

try {
    $results = $q !== '' ? site_search($q, 50) : [];
    echo json_encode([
        'ok' => true,
        'query' => $q,
        'count' => count($results),
        'results' => $results,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'query' => $q,
        'count' => 0,
        'results' => [],
        'error' => 'Arama şu anda kullanılamıyor.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
