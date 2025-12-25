<?php
header('Content-Type: application/json');
require 'routeros_api.class.php';
$config = require 'config.php';
$mikrotik_routers = $config['routers'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['action'])) {
        echo json_encode(['status' => 'error', 'message' => 'Action not specified']);
        exit;
    }

    try {
        switch ($data['action']) {
            case 'get_routers':
                $routerList = array_map(function($key, $router) {
                    return [
                        'id' => $key,
                        'name' => $router['name'],
                        'host' => $router['host'],
                        'port' => $router['port']
                    ];
                }, array_keys($mikrotik_routers), $mikrotik_routers);
                
                echo json_encode([
                    'status' => 'success',
                    'routers' => $routerList,
                    'default_date_range' => $config['date_range']
                ]);
                break;

            case 'fetch_profiles_and_servers':
                if (!isset($data['router']) || !isset($mikrotik_routers[$data['router']])) {
                    throw new Exception("Invalid router selection");
                }

                $routerConfig = $mikrotik_routers[$data['router']];
                $api = new RouterosAPI();
                
                if (!$api->connect($routerConfig['host'], $routerConfig['user'], $routerConfig['pass'])) {
                    throw new Exception("Router connection failed");
                }

                $profiles = $api->comm('/ip/hotspot/user/profile/print');
                $hotspotServers = $api->comm('/ip/hotspot/print');
                $api->disconnect();

                echo json_encode([
                    'status' => 'success',
                    'profiles' => array_column($profiles, 'name'),
                    'hotspotServers' => array_column($hotspotServers, 'name'),
                    'routerName' => $routerConfig['name'],
                    'routerHost' => $routerConfig['host']
                ]);
                break;

            case 'generate_vouchers':
                if (!isset($data['router']) || !isset($mikrotik_routers[$data['router']])) {
                    throw new Exception("Invalid router selection");
                }

                $routerConfig = $mikrotik_routers[$data['router']];
                $api = new RouterosAPI();
                
                if (!$api->connect($routerConfig['host'], $routerConfig['user'], $routerConfig['pass'])) {
                    throw new Exception("Router connection failed");
                }

                // Get existing users to check for duplicates
                $existingUsers = $api->comm('/ip/hotspot/user/print');
                $existingUsernames = array_column($existingUsers, 'name');

                $identity = $api->comm('/system/identity/print');
                $systemIdentity = $identity[0]['name'] ?? $routerConfig['name'];

                // Get current date components
                $currentMonth = date('m');
                $currentDay = date('d');
                $currentYearShort = date('y');

                $vouchers = [];
                $attempts = 0;
                $maxAttempts = $data['voucherCount'] * 3; // Prevent infinite loops
                $duplicatesFound = 0;
                
                while (count($vouchers) < $data['voucherCount'] && $attempts < $maxAttempts) {
                    $attempts++;
                    // In your generate_vouchers case:
                    $voucherNo = $data['voucherPrefix'] . str_pad(random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
                    
                    // Skip if voucher already exists
                    if (in_array($voucherNo, $existingUsernames)) {
                        $duplicatesFound++;
                        continue;
                    }

                    // Format comment
                    $comment = sprintf('vc-%d-%s.%s.%s-', 
                        $data['voucherCount'],
                        $currentMonth,
                        $currentDay,
                        $currentYearShort
                    );

                    try {
                        $api->comm('/ip/hotspot/user/add', [
                            'name' => $voucherNo,
                            'password' => $voucherNo,
                            'profile' => $data['profile'],
                            'server' => $data['hotspotServer'],
                            'comment' => $comment,
                            'limit-uptime' => $data['uptime'] * 86400
                        ]);

                        $vouchers[] = [
                            'voucherNo' => $voucherNo,
                            'profile' => $data['profile'],
                            'server' => $data['hotspotServer'],
                            'router' => $routerConfig['name'],
                            'host' => $routerConfig['host']
                        ];
                        
                        // Add to existing usernames to prevent duplicates in this batch
                        $existingUsernames[] = $voucherNo;
                    } catch (Exception $e) {
                        error_log("Voucher creation error: " . $e->getMessage());
                        continue;
                    }
                }

                $api->disconnect();
                
                if (count($vouchers) < $data['voucherCount']) {
                    $shortage = $data['voucherCount'] - count($vouchers);
                    echo json_encode([
                        'status' => 'partial',
                        'message' => "Generated " . count($vouchers) . " vouchers ($shortage duplicates skipped)",
                        'vouchers' => $vouchers,
                        'identity' => $systemIdentity,
                        'routerName' => $routerConfig['name'],
                        'routerHost' => $routerConfig['host'],
                        'duplicatesFound' => $duplicatesFound
                    ]);
                } else {
                    echo json_encode([
                        'status' => 'success',
                        'vouchers' => $vouchers,
                        'identity' => $systemIdentity,
                        'routerName' => $routerConfig['name'],
                        'routerHost' => $routerConfig['host']
                    ]);
                }
                break;

            default:
                throw new Exception("Invalid action");
        }
    } catch (Exception $e) {
        error_log("Voucher Generator Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>