<?php
// voucherlistbackend.php
header('Content-Type: application/json');
require 'routeros_api.class.php';
include 'config.php';
if (!isset($mikrotik_routers) || !is_array($mikrotik_routers)) {
    error_log("Error: \$mikrotik_routers not defined or invalid after including config.php");
    echo json_encode(['status' => 'error', 'message' => 'Configuration file error: Router list not found. Ensure config.php defines $mikrotik_routers.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['action'])) {
        echo json_encode(['status' => 'error', 'message' => 'Action not specified']);
        exit;
    }
    try {
        $get_router_api = function($routerId) use ($mikrotik_routers) {
            if (!isset($mikrotik_routers[$routerId])) {
                throw new Exception("Invalid router selection.");
            }
            $routerConfig = $mikrotik_routers[$routerId];
            $api = new RouterosAPI();
            $api->debug = false;
            if (!$api->connect($routerConfig['host'], $routerConfig['user'], $routerConfig['pass'], $routerConfig['port'])) {
                throw new Exception("Could not connect to RouterOS API: Check credentials/connection for router '{$routerConfig['name']}'.");
            }
            return [$api, $routerConfig];
        };
        $sanitize_comment = function($comment) {
            if (!is_string($comment)) return '';
            $comment = trim($comment);
            $comment = preg_replace('/[[:^print:]]/', '', $comment);
            return $comment;
        };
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
                echo json_encode(['status' => 'success', 'routers' => $routerList]);
                break;
            case 'fetch_comments':
                if (!isset($data['router'])) {
                    throw new Exception("Router not specified for fetching comments.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $response = $api->comm("/ip/hotspot/user/print");
                $api->disconnect();
                $commentProfileMap = [];
                foreach ($response as $user) {
                    if (isset($user['comment']) && is_string($user['comment']) && strpos($user['comment'], 'vc') === 0) {
                        $comment = $user['comment'];
                        $profile = $user['profile'] ?? 'N/A';
                        if (!isset($commentProfileMap[$comment])) {
                            $commentProfileMap[$comment] = $profile;
                        }
                    }
                }
                $uniqueCommentsWithProfiles = [];
                foreach ($commentProfileMap as $comment => $profile) {
                    $uniqueCommentsWithProfiles[] = [
                        'comment' => $comment,
                        'display' => $comment . ' (' . $profile . ')'
                    ];
                }
                usort($uniqueCommentsWithProfiles, function($a, $b) {
                    return strcmp($a['comment'], $b['comment']);
                });
                if (empty($uniqueCommentsWithProfiles)) {
                    throw new Exception("No voucher groups found (no users with comment starting with 'vc').");
                }
                echo json_encode(['status' => 'success', 'comments' => $uniqueCommentsWithProfiles]);
                break;
            case 'fetch_vouchers':
                if (!isset($data['comment'])) {
                    throw new Exception("Voucher Group (Comment) not specified.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $targetComment = $sanitize_comment($data['comment']);
                $response = $api->comm("/ip/hotspot/user/print", [
                    "?comment" => $targetComment
                ]);
                $api->disconnect();
                $vouchers = [];
                foreach ($response as $user) {
                    $vouchers[] = [
                        'id' => $user['.id'] ?? 'N/A',
                        'name' => $user['name'] ?? 'N/A',
                        'server' => $user['server'] ?? 'all',
                        'profile' => $user['profile'] ?? 'N/A',
                        'uptime' => $user['uptime'] ?? '0s',
                        'comment' => $user['comment'] ?? 'N/A',
                        'disabled' => $user['disabled'] ?? 'false',
                    ];
                }
                echo json_encode(['status' => 'success', 'vouchers' => $vouchers]);
                break;
            case 'print_individual_voucher':
                if (!isset($data['router']) || !isset($data['id'])) {
                    throw new Exception("Missing router or voucher ID for printing.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $systemInfo = $api->comm("/system/identity/print");
                $systemIdentity = $systemInfo[0]['name'] ?? 'MikroTik Hotspot';
                $voucherDetails = $api->comm("/ip/hotspot/user/print", [
                    "?.id" => $data['id'],
                    "?.proplist" => "name,password,profile,comment,limit-uptime"
                ]);
                if (empty($voucherDetails) && isset($data['name']) && $data['name'] !== 'N/A') {
                    $voucherDetails = $api->comm("/ip/hotspot/user/print", [
                        "?name" => $data['name'],
                        "?.proplist" => "name,password,profile,comment,limit-uptime"
                    ]);
                }
                $api->disconnect();
                if (empty($voucherDetails)) {
                    $error_message = "Voucher with ID '{$data['id']}'";
                    if (isset($data['name'])) {
                        $error_message .= " or name '{$data['name']}'";
                    }
                    throw new Exception("Voucher with {$error_message} not found.");
                }
                $voucher = $voucherDetails[0];
                echo json_encode([
                    'status' => 'success',
                    'voucher' => $voucher,
                    'routerInfo' => [
                        'identity' => $systemIdentity,
                        'routerName' => $routerConfig['name']
                    ]
                ]);
                break;
            case 'fetch_vouchers_by_ids':
                if (!isset($data['router'])) {
                    throw new Exception("Missing router for printing.");
                }
                $ids = isset($data['ids']) ? (is_array($data['ids']) ? $data['ids'] : explode(',', $data['ids'])) : [];
                $names = isset($data['names']) ? (is_array($data['names']) ? $data['names'] : explode(',', $data['names'])) : [];
                $ids = array_map('trim', array_filter($ids));
                $names = array_map('trim', array_filter($names));
                if (empty($ids) && empty($names)) {
                    throw new Exception("No valid voucher IDs or names provided for printing.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $systemInfo = $api->comm("/system/identity/print");
                $systemIdentity = $systemInfo[0]['name'] ?? 'MikroTik Hotspot';
                $vouchers = [];
                $missing = [];
                // Try fetching by names first
                foreach ($names as $index => $name) {
                    if (!$name) continue;
                    error_log("Fetching voucher by name: '$name'");
                    $voucherDetails = $api->comm("/ip/hotspot/user/print", [
                        "?name" => $name,
                        "?.proplist" => "name,password,profile,comment,limit-uptime,.id"
                    ]);
                    if (!empty($voucherDetails)) {
                        $vouchers[] = $voucherDetails[0];
                    } else {
                        error_log("Voucher not found for name: '$name'");
                        $missing[] = $name;
                    }
                }
                // Fallback to IDs if names didn't return all vouchers
                if (!empty($ids) && count($vouchers) < count($names)) {
                    foreach ($ids as $index => $id) {
                        if (!$id || in_array($names[$index] ?? '', $missing)) {
                            $voucherDetails = $api->comm("/ip/hotspot/user/print", [
                                "?.id" => $id,
                                "?.proplist" => "name,password,profile,comment,limit-uptime,.id"
                            ]);
                            if (!empty($voucherDetails)) {
                                $vouchers[] = $voucherDetails[0];
                            } else {
                                error_log("Voucher not found for ID: '$id'");
                                $missing[] = $id;
                            }
                        }
                    }
                }
                $api->disconnect();
                if (empty($vouchers)) {
                    error_log("No vouchers found for provided IDs: " . implode(', ', $ids) . " or Names: " . implode(', ', $names));
                    throw new Exception("No vouchers found for the selected IDs or Names.");
                }
                if (!empty($missing)) {
                    error_log("Some vouchers were not found: " . implode(', ', $missing));
                }
                echo json_encode([
                    'status' => 'success',
                    'vouchers' => $vouchers,
                    'routerInfo' => [
                        'identity' => $systemIdentity,
                        'routerName' => $routerConfig['name']
                    ]
                ]);
                break;
            case 'disable_voucher':
            case 'enable_voucher':
                if (!isset($data['router']) || !isset($data['id'])) {
                    throw new Exception("Missing router or voucher ID.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $command = ($data['action'] === 'enable_voucher') ? '/ip/hotspot/user/enable' : '/ip/hotspot/user/disable';
                $api->comm($command, [
                    ".id" => $data['id']
                ]);
                $api->disconnect();
                $action_name = ($data['action'] === 'enable_voucher') ? 'Enabled' : 'Disabled';
                echo json_encode(['status' => 'success', 'message' => "Voucher with ID '{$data['id']}' {$action_name} successfully."]);
                break;
            case 'remove_voucher':
                if (!isset($data['router']) || !isset($data['id'])) {
                    throw new Exception("Missing router or voucher ID.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $api->comm("/ip/hotspot/user/remove", [
                    ".id" => $data['id']
                ]);
                $api->disconnect();
                echo json_encode(['status' => 'success', 'message' => "Voucher with ID '{$data['id']}' removed successfully."]);
                break;
            case 'disable_group':
            case 'enable_group':
                if (!isset($data['router']) || !isset($data['ids'])) {
                    throw new Exception("Missing router or voucher IDs.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $command = ($data['action'] === 'enable_group') ? '/ip/hotspot/user/enable' : '/ip/hotspot/user/disable';
                $action_name = ($data['action'] === 'enable_group') ? 'Enabled' : 'Disabled';
                $ids = is_array($data['ids']) ? $data['ids'] : explode(',', $data['ids']);
                $ids = array_filter(array_map('trim', $ids));
                $count = count($ids);
                if ($count > 0) {
                    $api->comm($command, [
                        ".id" => implode(',', $ids),
                    ]);
                }
                $api->disconnect();
                echo json_encode(['status' => 'success', 'message' => "Successfully **{$action_name}** all {$count} users from selected IDs."]);
                break;
            case 'remove_group':
                if (!isset($data['router']) || !isset($data['ids'])) {
                    throw new Exception("Missing router or voucher IDs.");
                }
                list($api, $routerConfig) = $get_router_api($data['router']);
                $ids = is_array($data['ids']) ? $data['ids'] : explode(',', $data['ids']);
                $ids = array_filter(array_map('trim', $ids));
                $count = count($ids);
                if ($count > 0) {
                    $api->comm("/ip/hotspot/user/remove", [
                        ".id" => implode(',', $ids)
                    ]);
                }
                $api->disconnect();
                echo json_encode(['status' => 'success', 'message' => "Successfully **REMOVED** all {$count} users from selected IDs."]);
                break;
            default:
                throw new Exception("Invalid action specified.");
        }
    } catch (Exception $e) {
        error_log("Voucher List Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>