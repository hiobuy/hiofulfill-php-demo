<?php
declare(strict_types=1);

require_once __DIR__ . '/HioSignature.php';
require_once __DIR__ . '/HioException.php';
require_once __DIR__ . '/HioOrder.php';
require_once __DIR__ . '/HioWebhook.php';

final class HioClient
{
    private const ORIGIN = 'https://hub.hiobuy.com';
    private const ROUTES = [
        'preview' => '/preview', 'create' => '', 'list' => '', 'get' => '',
        'pay' => '/pay', 'detail' => '/detail', 'cancel' => '/cancel',
        'logistics' => '/logistics/trace',
    ];
    public int $status = 0;

    public function __construct(private array $config) {}

    public function order(): HioOrder
    {
        return new HioOrder($this);
    }

    /** 返回的 headers 包含凭证，请勿直接输出。 */
    public function prepare(string $action, array $data, ?string $key = null): array
    {
        if (!isset(self::ROUTES[$action])) {
            throw new InvalidArgumentException('未知接口');
        }
        $path = '/api/open/v1/orders' . self::ROUTES[$action];
        $method = in_array($action, ['get', 'list'], true) ? 'GET' : 'POST';
        if ($action === 'get') {
            $ref = $data['orderRef'] ?? null;
            if (!is_string($ref) || in_array($ref, ['', '.', '..'], true)) {
                throw new InvalidArgumentException('请填写 orderRef');
            }
            $path .= '/' . rawurlencode($ref);
        }
        $url = self::ORIGIN . $path;
        if ($action === 'list' && $data) {
            $url .= '?' . http_build_query($data, '', '&', PHP_QUERY_RFC3986);
        }
        $raw = $method === 'GET' ? '' : json_encode((object)$data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $headers = ['Content-Type' => 'application/json', 'X-Request-Id' => bin2hex(random_bytes(16))];
        if ($action === 'create') {
            if (!$key || !preg_match('/^[!-~]{1,200}$/D', $key)) {
                throw new InvalidArgumentException('请提供稳定的 ASCII Idempotency-Key');
            }
            $headers['Idempotency-Key'] = $key;
        }
        $app = $this->config['app_key'] ?? '';
        $secret = $this->config['app_secret'] ?? '';
        if (!$app || !$secret || preg_match('/[\r\n]/', $app . $secret)) {
            throw new InvalidArgumentException('请检查 APP_KEY 和 APP_SECRET');
        }
        $auth = $this->config['auth_type'] ?? 'hmac';
        $debug = null;
        if ($auth === 'bearer') {
            $headers['Authorization'] = "Bearer $app:$secret";
        } elseif ($auth === 'hmac') {
            $time = (string)time();
            $nonce = bin2hex(random_bytes(16));
            $debug = HioSignature::sign($method, $path, $raw, $secret, $time, $nonce);
            $headers += ['X-Hio-AppKey' => $app, 'X-Hio-Timestamp' => $time,
                         'X-Hio-Nonce' => $nonce, 'X-Hio-Signature' => $debug['signature']];
        } else {
            throw new InvalidArgumentException('未知鉴权类型');
        }
        return compact('method', 'url', 'raw', 'headers', 'debug');
    }

    public function send(string $action, array $data, ?string $key = null): array
    {
        $req = $this->prepare($action, $data, $key);
        $this->status = 0;
        $ch = curl_init($req['url']);
        $headers = [];
        foreach ($req['headers'] as $name => $value) {
            $headers[] = "$name: $value";
        }
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($req['method'] === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $req['raw']);
        }
        $body = curl_exec($ch);
        $this->status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false) {
            throw new RuntimeException('连接失败，请先查单再重试。cURL ' . curl_errno($ch));
        }
        $result = json_decode($body, true, 128, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($result)) {
            throw new RuntimeException('接口未返回 JSON 对象');
        }
        if ($this->status < 200 || $this->status >= 300) {
            throw new HioException($this->status, $result);
        }
        return $result;
    }
}
