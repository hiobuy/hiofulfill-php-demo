<?php
declare(strict_types=1);

final class HioSignature
{
    public static function sign(string $method, string $path, string $raw, string $secret,
                                string $timestamp, string $nonce): array
    {
        $hash = hash('sha256', $raw);
        $canonical = implode("\n", [strtoupper($method), $path, $timestamp, $nonce, $hash]);
        return ['bodyHash' => $hash, 'canonical' => $canonical,
                'signature' => hash_hmac('sha256', $canonical, $secret)];
    }
}
