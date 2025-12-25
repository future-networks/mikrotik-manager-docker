<?php
session_start();
require 'routeros_api.class.php';
require 'config.php'; // Include your router configuration

header('Content-Type: application/json');

// CSRF Token Generation
if (isset($_GET['action']) && $_GET['action'] === 'csrf_token') {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    die(json_encode(['token' => $_SESSION['csrf_token']]));
}

// Fetch MikroTik system identity
if (isset($_GET['action']) && $_GET['action'] === 'get_identity') {
    $routerKey = $_GET['router'];

    if (!isset($mikrotik_routers[$routerKey])) {
        die(json_encode(['error' => 'Invalid router selection']));
    }

    try {
        $router = $mikrotik_routers[$routerKey];
        $api = new RouterosAPI();
        if (!$api->connect($router['host'], $router['user'], $router['pass'])) {
            throw new Exception("Router connection failed");
        }

        $api->write('/system/identity/print', true);
        $identity = $api->read();
        $api->disconnect();

        if (isset($identity[0]['name'])) {
            die(json_encode([
                'identity' => $identity[0]['name'],
                'display_name' => $router['name'] // Send the display name from config
            ]));
        } else {
            throw new Exception("Failed to fetch system identity");
        }
    } catch (Exception $e) {
        die(json_encode(['error' => $e->getMessage()]));
    }
}

try {
    // Validate CSRF token
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $data['csrf_token'])) {
        throw new Exception("CSRF token validation failed", 403);
    }

    // Input validation
    $required = ['router', 'remove_cookies'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            throw new Exception("Missing required field: $field", 400);
        }
    }

    $routerKey = filter_var($data['router'], FILTER_SANITIZE_STRING);
    $voucherId = trim($data['voucher_id'] ?? '');
    $macAddress = trim($data['mac_address'] ?? '');
    $removeCookies = filter_var($data['remove_cookies'], FILTER_VALIDATE_BOOLEAN);
    $disableVoucher = filter_var($data['disable_voucher'] ?? false, FILTER_VALIDATE_BOOLEAN);

    // Validate router selection
    if (!isset($mikrotik_routers[$routerKey])) {
        throw new Exception("Invalid router selection", 400);
    }

    $router = $mikrotik_routers[$routerKey];

    // RouterOS API Connection
    $api = new RouterosAPI();
    if (!$api->connect($router['host'], $router['user'], $router['pass'])) {
        throw new Exception("Router connection failed", 500);
    }

    // Fetch MikroTik system identity
    $api->write('/system/identity/print', true);
    $identity = $api->read();
    $systemIdentity = $identity[0]['name'] ?? $router['name']; // Fallback to config name

    // Process voucher
    $response = processVoucher($api, $voucherId, $macAddress, $removeCookies, $disableVoucher);
    $api->disconnect();

    // Add system identity to the response
    $response['identity'] = $systemIdentity;
    $response['display_name'] = $router['name']; // Include the display name from config
    echo json_encode($response);

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $routerName = isset($routerKey) ? $mikrotik_routers[$routerKey]['name'] : 'Unknown';
    echo json_encode([
        'status' => 'error',
        'identity' => $systemIdentity ?? $routerName,
        'display_name' => $routerName,
        'lines' => [
            ['type' => 'error', 'content' => $e->getMessage()]
        ]
    ]);
    error_log("Voucher Error: " . $e->getMessage());
}

/**
 * Process voucher reset operations
 */
function processVoucher($api, $voucherId, $macAddress, $removeCookies, $disableVoucher) {
    $report = [];
    $users = [];

    // Search by Voucher ID if provided
    if (!empty($voucherId)) {
        $users = getHotspotUsers($api, 'name', $voucherId);
    }

    // If no users found by Voucher ID, search by MAC Address
    if (empty($users) && !empty($macAddress)) {
        $users = getHotspotUsers($api, 'mac-address', $macAddress);
    }

    // Check if this is a new voucher (no date/time patterns in comment)
    $isNewVoucher = false;
    if (!empty($users)) {
        $comment = $users[0]['comment'] ?? '';
        $isNewVoucher = !preg_match('/(\d{4}|Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec|AM|PM)/i', $comment);
    }

    // If no users found at all, check system records
    if (empty($users)) {
        $scriptDetails = getScriptDetails($api, $voucherId, $macAddress);
        if (!$scriptDetails) {
            throw new Exception("Voucher not found in active users or system records");
        }

        // Extract Voucher ID from archived records
        $voucherId = $scriptDetails['voucher_id'];

        // Search for the voucher in active users using the Voucher ID from archived records
        $users = getHotspotUsers($api, 'name', $voucherId);

        if (empty($users)) {
            // Archived voucher
            $report[] = ['type' => 'info', 'content' => "Voucher Status: Archived in system records"];
            $report[] = ['type' => 'info', 'content' => "Voucher ID: ".$scriptDetails['voucher_id']];
            $report[] = ['type' => 'info', 'content' => "Activation: ".$scriptDetails['activation']];
            $report[] = ['type' => 'info', 'content' => "Duration: ".$scriptDetails['duration']." Days"];
            $report[] = ['type' => 'info', 'content' => "Plan: ".$scriptDetails['plan']];
            $report[] = ['type' => 'info', 'content' => "MAC Address: ".$scriptDetails['mac']];
            $report[] = ['type' => 'warning', 'content' => "Status: Expired"];
            $report[] = ['type' => 'error', 'content' => "Note: No active user found - cannot perform reset"];

            return [
                'status' => 'archived',
                'lines' => $report
            ];
        }
    }

    $userId = $users[0]['.id'];
    $voucherId = $users[0]['name'] ?? 'Unknown';

    // For new vouchers (never used)
    if ($isNewVoucher) {
        $report[] = ['type' => 'info', 'content' => "Voucher Status: New (never used)"];
        $report[] = ['type' => 'info', 'content' => "Voucher ID: $voucherId"];
        $report[] = ['type' => 'info', 'content' => "MAC Address: " . ($users[0]['mac-address'] ?? 'Not recorded')];
        
        // Handle enable/disable for new vouchers
        if ($disableVoucher) {
            disableUser($api, $userId);
            $report[] = ['type' => 'success', 'content' => "New voucher disabled"];
        } else {
            enableUser($api, $userId);
            $report[] = ['type' => 'success', 'content' => "New voucher enabled"];
        }
        
        // Perform reset operations
        resetUser($api, $userId);
        $cookieCount = removeCookies($api, $voucherId, $removeCookies);
        [$sessionCount, $activeMacs] = removeActiveSessions($api, $voucherId);

        $report[] = ['type' => 'info', 'content' => "Voucher reset completed"];
        $report[] = ['type' => 'info', 'content' => "Sessions terminated: $sessionCount"];
        $report[] = ['type' => 'info', 'content' => "Cookies removed: $cookieCount"];

        return [
            'status' => 'success',
            'lines' => $report
        ];
    }

    // For existing vouchers
    if ($disableVoucher) {
        disableUser($api, $userId);
        $report[] = ['type' => 'success', 'content' => "Voucher $voucherId disabled"];
    } else {
        enableUser($api, $userId);
        $report[] = ['type' => 'success', 'content' => "Voucher $voucherId enabled"];
    }

    resetUser($api, $userId);
    $cookieCount = removeCookies($api, $voucherId, $removeCookies);
    [$sessionCount, $activeMacs] = removeActiveSessions($api, $voucherId);

    $report[] = ['type' => 'success', 'content' => "Voucher $voucherId reset completed"];
    $report[] = ['type' => 'info', 'content' => "Original MAC: " . ($users[0]['mac-address'] ?? 'Not recorded')];
    
    $scriptDetails = getScriptDetails($api, $voucherId, $macAddress);
    if ($scriptDetails) {
        $report[] = ['type' => 'info', 'content' => "Activation Date: ".$scriptDetails['activation']];
        $report[] = ['type' => 'info', 'content' => "Expiry: " . ($users[0]['comment'] ?? 'Unknown')];
        $report[] = ['type' => 'info', 'content' => "Duration: ".$scriptDetails['duration']." Days"];
        $report[] = ['type' => 'info', 'content' => "Plan: ".$scriptDetails['plan']];
    }

    if (!empty($activeMacs)) {
        $report[] = ['type' => 'info', 'content' => "Active MAC Addresses: " . implode(', ', $activeMacs)];
    } else {
        $report[] = ['type' => 'info', 'content' => "No active MAC addresses found"];
    }

    $report[] = ['type' => 'info', 'content' => "Sessions terminated: $sessionCount"];
    $report[] = ['type' => 'info', 'content' => "Cookies removed: $cookieCount"];
    $report[] = ['type' => 'info', 'content' => "System Note: Reset performed at ".date('Y-m-d H:i:s')];

    return [
        'status' => 'success',
        'lines' => $report
    ];
}

/**
 * Enable hotspot user
 */
function enableUser($api, $userId) {
    $api->write('/ip/hotspot/user/enable', false);
    $api->write('=.id='.$userId, true);
    $api->read();
}

/**
 * Disable hotspot user
 */
function disableUser($api, $userId) {
    $api->write('/ip/hotspot/user/disable', false);
    $api->write('=.id='.$userId, true);
    $api->read();
}

/**
 * Get hotspot users by field
 */
function getHotspotUsers($api, $field, $value) {
    $api->write('/ip/hotspot/user/print', false);
    $api->write("?$field=$value", true);
    return $api->read();
}

/**
 * Get script details from archived records
 */
function getScriptDetails($api, $voucherId, $macAddress) {
    $api->write('/system/script/print', true);
    $scripts = $api->read();

    foreach ($scripts as $script) {
        $parts = explode('-|-', $script['name']);
        if (count($parts) >= 9) {
            if ((!empty($voucherId) && strcasecmp(trim($parts[2]), $voucherId) === 0) ||
                (!empty($macAddress) && strcasecmp(trim($parts[5]), $macAddress) === 0)) {
                return [
                    'voucher_id' => trim($parts[2]),
                    'activation' => trim($parts[0]).' '.trim($parts[1]),
                    'duration' => trim($parts[3]),
                    'mac' => trim($parts[5]),
                    'plan' => trim($parts[7])
                ];
            }
        }
    }
    return null;
}

/**
 * Reset user attributes
 */
function resetUser($api, $userId) {
    $api->write('/ip/hotspot/user/set', false);
    $api->write('=.id='.$userId, false);
    $api->write('=mac-address=00:00:00:00:00:00', false);
    $api->write('=email=', true);
    $api->read();
}

/**
 * Remove hotspot cookies
 */
function removeCookies($api, $voucherId, $removeCookies) {
    if (!$removeCookies) return 0;

    $api->write('/ip/hotspot/cookie/print', false);
    $api->write('?user='.$voucherId, true);
    $cookies = $api->read();

    foreach ($cookies as $cookie) {
        $api->write('/ip/hotspot/cookie/remove', false);
        $api->write('=.id='.$cookie['.id'], true);
        $api->read();
    }
    return count($cookies);
}

/**
 * Remove active sessions
 */
function removeActiveSessions($api, $voucherId) {
    $api->write('/ip/hotspot/active/print', false);
    $api->write('?user='.$voucherId, true);
    $sessions = $api->read();
    $sessionCount = count($sessions);
    $activeMacs = [];

    foreach ($sessions as $session) {
        if (!empty($session['mac-address'])) {
            $activeMacs[] = $session['mac-address'];
        }
        $api->write('/ip/hotspot/active/remove', false);
        $api->write('=.id='.$session['.id'], true);
        $api->read();
    }

    return [$sessionCount, $activeMacs];
}
