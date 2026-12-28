<?php
require __DIR__ . '/../sdk/HioClient.php';

$event = json_decode(file_get_contents(__DIR__ . '/../public/requests.json'), true)['webhook'];
$raw = json_encode($event, JSON_UNESCAPED_SLASHES);
$signature = hash_hmac('sha256', $raw, 'demo-webhook');
var_dump(HioWebhook::verify($raw, $signature, 'demo-webhook'));
