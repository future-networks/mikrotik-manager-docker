<?php
require_once 'config.php';
require_once 'routeros_api.class.php';
header('Content-Type: application/json');

$routerId = $_GET['router'] ?? '';
$response = [];

if (empty($routerId)) {
    echo json_encode(['error' => 'No router selected']);
    exit;
}

if (!isset($mikrotik_routers[$routerId])) {
    echo json_encode(['error' => 'Invalid router selection']);
    exit;
}

$router = $mikrotik_routers[$routerId];
$api = new RouterosAPI();

if ($api->connect($router['host'], $router['user'], $router['pass'], $router['port'] ?? 8728)) {
    $bindings = $api->comm('/ip/hotspot/ip-binding/print', [
        '?type' => 'blocked'
    ]);
    
    foreach ($bindings as $binding) {
        $response[] = [
            'id' => $binding['.id'],
            'address' => $binding['address'] ?? '',
            'mac' => $binding['mac-address'] ?? null,
            'comment' => $binding['comment'] ?? null
        ];
    }
    
    $api->disconnect();
} else {
    $response = ['error' => 'Failed to connect to router'];
}

echo json_encode($response);
?>
