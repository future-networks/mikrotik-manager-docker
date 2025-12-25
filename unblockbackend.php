<?php
require_once 'config.php';
require_once 'routeros_api.class.php';
header('Content-Type: application/json');

$routerId = $_POST['router'] ?? '';
$id = $_POST['id'] ?? '';
$response = ['success' => false, 'message' => ''];

if (empty($routerId)) {
    $response['message'] = 'No router selected';
    echo json_encode($response);
    exit;
}

if (!isset($mikrotik_routers[$routerId])) {
    $response['message'] = 'Invalid router selection';
    echo json_encode($response);
    exit;
}

if (empty($id)) {
    $response['message'] = 'No binding ID provided';
    echo json_encode($response);
    exit;
}

$router = $mikrotik_routers[$routerId];
$api = new RouterosAPI();

if ($api->connect($router['host'], $router['user'], $router['pass'], $router['port'] ?? 8728)) {
    $api->comm('/ip/hotspot/ip-binding/remove', ['.id' => $id]);
    $response['success'] = true;
    $response['message'] = 'IP unblocked successfully';
    $api->disconnect();
} else {
    $response['message'] = 'Failed to connect to router';
}

echo json_encode($response);
?>
