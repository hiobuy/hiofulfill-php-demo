<?php
declare(strict_types=1);

require_once __DIR__ . '/../sdk/HioClient.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function reply(array $value, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

$host = $_SERVER['HTTP_HOST'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true) ||
    !preg_match('/^(127\.0\.0\.1|localhost)(:\d+)?$/D', $host) ||
    ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'http://' . $host ||
    ($_SERVER['HTTP_X_DEMO'] ?? '') !== '1') {
    reply(['error' => '仅限在本机演示页面操作'], 403);
}

try {
    $config = require is_file(__DIR__ . '/../config.php') ? __DIR__ . '/../config.php' : __DIR__ . '/../config.example.php';
    $live = $config['live'] === true;
    $input = json_decode(file_get_contents('php://input', false, null, 0, 131073), true, 64, JSON_THROW_ON_ERROR);
    $op = $input['op'] ?? '';
    $data = $input['data'] ?? [];
    $key = $input['key'] ?? null;
    if ($op === 'info') {
        reply(['language' => 'PHP', 'live' => $live, 'auth' => $live ? $config['auth_type'] : 'hmac']);
    }
    if ($op === 'inbox') {
        $files = glob(__DIR__ . '/../var/*.json') ?: [];
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
        reply(['events' => array_map(fn($path) => file_get_contents($path),
            array_slice($files, 0, 10))]);
    }
    if ($op === 'webhook') {
        $raw = $input['raw'];
        $signature = $input['signature'] ?? '';
        $secret = $live ? $config['webhook_secret'] : 'demo-webhook';
        if (!$live && $signature === '') {
            $signature = hash_hmac('sha256', $raw, $secret);
        }
        $valid = HioWebhook::verify($raw, $signature, $secret);
        reply(['status' => $valid ? 200 : 401, 'body' => ['valid' => $valid, 'signature' => $signature]]);
    }
    if (!is_array($data) || !is_string($op) || ($key !== null && !is_string($key))) {
        throw new InvalidArgumentException('请求参数格式有误');
    }
    if (!$live) {
        $client = new HioClient(['app_key' => 'demo', 'app_secret' => 'demo-secret']);
        $req = $client->prepare($op, $data, $key);
        reply(['debug' => $req['debug'], 'headers' => $req['headers'], 'raw' => $req['raw']]);
    }
    if (($input['live'] ?? false) !== true ||
        (in_array($op, ['create', 'pay', 'cancel'], true) && ($input['confirm'] ?? '') !== $op)) {
        reply(['error' => '请重新确认真实操作'], 403);
    }
    $client = new HioClient($config);
    $body = $client->send($op, $data, $key);
    reply(['status' => $client->status, 'body' => $body]);
} catch (HioException $e) {
    reply(['status' => $e->status, 'body' => $e->response]);
} catch (InvalidArgumentException $e) {
    reply(['error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    reply(['error' => '配置、网络或响应异常。请检查配置，写操作请先查单再重试。'], 502);
}
