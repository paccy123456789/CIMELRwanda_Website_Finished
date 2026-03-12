<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok'=>false]);
    exit;
}
$expected = getenv('IOT_TOKEN') ?: '';
$token = isset($_GET['token']) ? (string)$_GET['token'] : '';
if ($expected === '' || !hash_equals($expected, $token)) {
    http_response_code(403);
    echo json_encode(['ok'=>false]);
    exit;
}
$t = isset($_GET['t']) ? (float)$_GET['t'] : NAN;
$h = isset($_GET['h']) ? (float)$_GET['h'] : NAN;
$al = isset($_GET['al']) ? (int)$_GET['al'] : -1;
$source = isset($_GET['source']) ? substr((string)$_GET['source'], 0, 50) : null;
if (is_nan($t) || is_nan($h) || ($al !== 0 && $al !== 1)) {
    http_response_code(400);
    echo json_encode(['ok'=>false]);
    exit;
}
try {
    $stmt = $pdo->prepare("INSERT INTO telemetry (t, h, al, source) VALUES (?, ?, ?, ?)");
    $stmt->execute([$t, $h, $al, $source]);
    echo json_encode(['ok'=>true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false]);
}
