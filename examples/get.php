<?php
require __DIR__ . '/bootstrap.php';

[$orders, $data, $key] = example('get');
$result = $orders->get($data['orderRef']);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
