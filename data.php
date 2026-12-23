<?php
// storage.json live serve kore, jate Vercel public site PHP hosting theke data nite pare.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }
$file = __DIR__ . '/storage.json';
if (!is_file($file)) {
    http_response_code(404);
    echo json_encode(['error' => 'storage.json pawa jayni']);
    exit;
}
$raw = file_get_contents($file);
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    http_response_code(500);
    echo json_encode(['error' => 'storage.json valid JSON na']);
    exit;
}
echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
