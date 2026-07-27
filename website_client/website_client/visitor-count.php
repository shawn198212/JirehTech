<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$dataDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'private-data';
$counterFile = $dataDirectory . DIRECTORY_SEPARATOR . 'visitor-count.txt';

if (!is_dir($dataDirectory) && !mkdir($dataDirectory, 0755, true) && !is_dir($dataDirectory)) {
    http_response_code(500);
    echo json_encode(['error' => 'Counter storage is unavailable.']);
    exit;
}

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isBot = (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp/i', $userAgent);
$alreadyCounted = isset($_COOKIE['jireh_visitor_counted']);

$handle = fopen($counterFile, 'c+');
if ($handle === false || !flock($handle, LOCK_EX)) {
    http_response_code(500);
    echo json_encode(['error' => 'Counter is temporarily unavailable.']);
    exit;
}

rewind($handle);
$currentValue = trim((string) stream_get_contents($handle));
$count = ctype_digit($currentValue) ? (int) $currentValue : 0;

if (!$isBot && !$alreadyCounted) {
    $count++;
    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, (string) $count);
    fflush($handle);

    setcookie('jireh_visitor_counted', '1', [
        'expires' => time() + 86400,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

flock($handle, LOCK_UN);
fclose($handle);

echo json_encode(['count' => $count], JSON_UNESCAPED_SLASHES);