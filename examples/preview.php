<?php
require __DIR__ . '/bootstrap.php';

[$orders, $data, $key] = example('preview');
$result = $orders->preview($data);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
