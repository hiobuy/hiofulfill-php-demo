<?php
// 复制为 config.php，真实密钥只在本机设置。
return [
    'live' => false,
    'auth_type' => 'hmac', // hmac 或 bearer
    'app_key' => getenv('APP_KEY') ?: '',
    'app_secret' => getenv('APP_SECRET') ?: '',
    'webhook_secret' => getenv('WEBHOOK_SECRET') ?: '',
];
