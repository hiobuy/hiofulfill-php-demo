<?php
declare(strict_types=1);

final class HioWebhook
{
    public static function verify(string $raw, string $signature, string $secret): bool
    {
        return $secret !== '' && hash_equals(hash_hmac('sha256', $raw, $secret), strtolower($signature));
    }

    // 示例收件箱用事件 ID 去重。业务消费和去重记录应在同一事务里提交。
    public static function receive(string $raw, string $signature, string $secret, string $dir): bool
    {
        if (!self::verify($raw, $signature, $secret)) {
            throw new InvalidArgumentException('Webhook 验签失败');
        }
        $event = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        $id = $event['id'] ?? null;
        if (!is_string($id) || $id === '') {
            throw new InvalidArgumentException('缺少事件 ID');
        }
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('无法创建收件箱');
        }
        $file = $dir . '/' . hash('sha256', $id) . '.json';
        $fp = fopen($file, 'c+');
        if (!$fp || !flock($fp, LOCK_EX)) {
            throw new RuntimeException('收件箱不可用');
        }
        try {
            if (stream_get_contents($fp) !== '') {
                return false;
            }
            if (fwrite($fp, $raw) !== strlen($raw) || !fflush($fp)) {
                ftruncate($fp, 0);
                throw new RuntimeException('写入失败');
            }
            return true;
        } finally {
            fclose($fp);
        }
    }
}
