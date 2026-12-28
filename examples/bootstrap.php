<?php
declare(strict_types=1);

require_once __DIR__ . '/../sdk/HioClient.php';

function example(string $name): array
{
    global $argv;
    $requests = json_decode(file_get_contents(__DIR__ . '/../public/requests.json'), true, 32, JSON_THROW_ON_ERROR);
    $data = $requests[$name];
    $op = in_array($name, ['standard', 'manual', 'erp'], true) ? 'create' : $name;
    $write = in_array($op, ['create', 'pay', 'cancel'], true);
    $live = in_array('--live', $argv, true);
    if ($live && $write && (!in_array('--confirm-write', $argv, true) ||
        !isset($argv[1]) || !is_file($argv[1]))) {
        fwrite(STDERR, "真实写操作需要自备 JSON 文件及 --live --confirm-write\n");
        exit(2);
    }
    if (isset($argv[1]) && !str_starts_with($argv[1], '--')) {
        $data = json_decode(file_get_contents($argv[1]), true, 64, JSON_THROW_ON_ERROR);
    }
    $key = null;
    if ($op === 'create') {
        if (($data['payment_mode'] ?? '') !== 'manual') {
            throw new InvalidArgumentException('本示例要求 payment_mode=manual');
        }
        $key = $data['external_order_id'] ?? $data['externalOrderNo'] ?? '';
    }
    if (!$live) {
        $mock = new HioClient(['app_key' => 'demo', 'app_secret' => 'demo-secret']);
        echo json_encode($mock->prepare($op, $data, $key), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
        exit;
    }
    if (!is_file(__DIR__ . '/../config.php')) {
        throw new RuntimeException('请先创建 config.php');
    }
    $config = require __DIR__ . '/../config.php';
    if ($config['live'] !== true) {
        throw new RuntimeException('请在 config.php 中明确启用 live');
    }
    return [(new HioClient($config))->order(), $data, $key];
}
