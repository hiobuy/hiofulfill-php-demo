<?php
declare(strict_types=1);

require_once __DIR__ . '/../sdk/HioClient.php';
ini_set('display_errors', '0');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_file(__DIR__ . '/../config.php')) {
    http_response_code(404);
    exit;
}
$config = require __DIR__ . '/../config.php';
try {
    $raw = file_get_contents('php://input', false, null, 0, 262145);
    if (strlen($raw) > 262144) {
        http_response_code(413);
        exit;
    }
    $fresh = HioWebhook::receive($raw, $_SERVER['HTTP_X_HIO_SIGNATURE'] ?? '',
        $config['webhook_secret'], __DIR__ . '/../var');
    echo json_encode(['received' => true, 'duplicate' => !$fresh]);
} catch (InvalidArgumentException | JsonException $e) {
    http_response_code(400);
    echo '{"received":false}';
} catch (Throwable $e) {
    http_response_code(500);
    echo '{"received":false}';
}
