<?php
require __DIR__ . '/../sdk/HioClient.php';

function check(bool $value): void
{
    if (!$value) throw new RuntimeException('Test failed: ' . debug_backtrace()[0]['line']);
}

$client = new HioClient(['app_key' => 'test', 'app_secret' => 'test-secret']);
$req = $client->prepare('detail', ['order_id' => '测试/123']);
$result = HioSignature::sign('POST', '/api/open/v1/orders/detail', $req['raw'], 'test-secret', '1700000000', 'abc');
check($result['signature'] === '7a1f32daa777076f4ffbf64b30b7539fd46b5bedcf4dcf5a580d7f74c1ab1a15');
$list = $client->prepare('list', ['pageSize' => 2]);
check($list['raw'] === '' && !str_contains($list['debug']['canonical'], '?'));
check($client->prepare('get', ['orderRef'=>'A B'])['url'] === 'https://hub.hiobuy.com/api/open/v1/orders/A%20B');
$bearer = new HioClient(['app_key'=>'test','app_secret'=>'secret','auth_type'=>'bearer']);
check($bearer->prepare('list', [])['headers']['Authorization'] === 'Bearer test:secret');
$a = $client->prepare('create', ['channel'=>'manual'], 'test');
$b = $client->prepare('create', ['channel'=>'manual'], 'test');
check($a['headers']['Idempotency-Key'] === $b['headers']['Idempotency-Key']);
check($a['headers']['X-Hio-Nonce'] !== $b['headers']['X-Hio-Nonce']);
$raw = '{"id":"WHK-1"}';
$sig = hash_hmac('sha256', $raw, 'test');
check(!HioWebhook::verify($raw . ' ', $sig, 'test'));
$dir = sys_get_temp_dir() . '/hio-test-' . bin2hex(random_bytes(8));
check(HioWebhook::receive($raw, $sig, 'test', $dir));
check(!HioWebhook::receive($raw, $sig, 'test', $dir));
unlink($dir . '/' . hash('sha256', 'WHK-1') . '.json');
rmdir($dir);
echo "SDK tests passed\n";
