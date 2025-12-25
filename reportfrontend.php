<?php
require_once 'config.php';
require_once 'routeros_api.class.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    if ($_GET['ajax'] === 'router_data') {
        echo json_encode(getRouterData($_GET['router'] ?? ''));
        exit;
    } 
    elseif ($_GET['ajax'] === 'export_pdf') {
        echo json_encode(exportToPDF());
        exit;
    }
}

// Initialize variables
$start_date = $_POST['start_date'] ?? date('Y-m-01');
$end_date = $_POST['end_date'] ?? date('Y-m-d');
$selected_router = $_POST['router'] ?? array_key_first($mikrotik_routers);
$error = null;
$vouchers = [];
$summary = [
    'total' => 0,
    'active' => 0,
    'expired' => 0,
    'revenue' => 0,
    'router_name' => ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strtotime($start_date) > strtotime($end_date)) {
        $error = "End date cannot be before start date";
    }
}

// Main function to get router data
function getRouterData($router_id) {
    global $mikrotik_routers;
    
    $response = [
        'success' => false,
        'data' => [],
        'error' => '',
        'router_name' => '',
        'router_status' => false
    ];
    
    if (!isset($mikrotik_routers[$router_id])) {
        $response['error'] = "Invalid router selected";
        return $response;
    }
    
    $router = $mikrotik_routers[$router_id];
    $response['router_name'] = $router['name'];
    $response['router_status'] = checkRouterStatus($router['host'], $router['port']);
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if ($API->connect($router['host'], $router['user'], $router['pass'], $router['port'])) {
        try {
            $API->write('/system/script/print');
            $scripts = $API->read();
            $vouchers = [];
            
            foreach ($scripts as $script) {
                $entry = parseScriptEntry($script['name']);
                if ($entry) {
                    $status = getVoucherStatus($entry);
                    $vouchers[] = array_merge($entry, $status, [
                        'script_id' => $script['.id']
                    ]);
                }
            }
            
            $response['success'] = true;
            $response['data'] = $vouchers;
        } catch (Exception $e) {
            $response['error'] = "System Error: " . $e->getMessage();
        }
        $API->disconnect();
    } else {
        $response['error'] = "Unable to connect to router: " . $router['name'];
    }
    
    return $response;
}

// Function to export data for PDF generation
function exportToPDF() {
    global $mikrotik_routers;
    
    $response = [
        'status' => 'error',
        'message' => 'Invalid request',
        'pdf_data' => null,
        'filename' => ''
    ];
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $router = $data['router'] ?? '';
    $start_date = $data['start_date'] ?? '';
    $end_date = $data['end_date'] ?? '';
    
    if (empty($start_date) || empty($end_date) || !isset($mikrotik_routers[$router])) {
        $response['message'] = "Invalid parameters for PDF export";
        return $response;
    }
    
    $routerConfig = $mikrotik_routers[$router];
    $API = new RouterosAPI();
    $vouchers = [];
    $router_identity = $routerConfig['name'];
                
    if ($API->connect($routerConfig['host'], $routerConfig['user'], $routerConfig['pass'], $routerConfig['port'])) {
        try {
            // Get router identity
            $API->write('/system/identity/print');
            $identity = $API->read();
            if (!empty($identity[0]['name'])) {
                $router_identity = $identity[0]['name'];
            }
            
            $API->write('/system/script/print');
            $scripts = $API->read();
            
            // First collect all vouchers without serial numbers
            $tempVouchers = [];
            foreach ($scripts as $script) {
                $entry = parseScriptEntry($script['name']);
                if ($entry) {
                    $status = getVoucherStatus($entry);
                    $tempVouchers[] = array_merge($entry, $status);
                }
            }
            
            // Sort all vouchers by date
            usort($tempVouchers, function($a, $b) {
                return strtotime($b['date'] . ' ' . $b['time']) - strtotime($a['date'] . ' ' . $a['time']);
            });
            
            // Now add serial numbers starting from 1
            $serial = 1;
            foreach ($tempVouchers as $voucher) {
                $activationTimestamp = strtotime(str_replace('/', '-', $voucher['date']) . ' ' . $voucher['time']);
                $startTimestamp = strtotime($start_date);
                $endTimestamp = strtotime($end_date . ' 23:59:59');
                
                if ($activationTimestamp >= $startTimestamp && $activationTimestamp <= $endTimestamp) {
                    $vouchers[] = array_merge(['serial' => $serial++], $voucher);
                }
            }
            
            // Prepare data for client-side PDF generation
            $response = [
                'status' => 'success',
                'message' => 'PDF data prepared',
                'pdf_data' => [
                    'vouchers' => $vouchers,
                    'router_identity' => $router_identity,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'total' => count($vouchers),
                    'active' => count(array_filter($vouchers, fn($v) => $v['status'] === 'active')),
                    'expired' => count(array_filter($vouchers, fn($v) => $v['status'] === 'expired')),
                    'revenue' => array_sum(array_column($vouchers, 'price'))
                ],
                'filename' => 'voucher_report_' . $router_identity . '_' . date('Ymd_His') . '.pdf'
            ];
            
        } catch (Exception $e) {
            $response['message'] = "Error preparing PDF data: " . $e->getMessage();
        }
        $API->disconnect();
    } else {
        $response['message'] = "Unable to connect to router: " . $routerConfig['name'];
    }
    
    return $response;
}

// Helper functions
function checkRouterStatus($ip, $port = 8728) {
    $socket = @fsockopen($ip, $port, $errno, $errstr, 2);
    if ($socket) {
        fclose($socket);
        return true;
    }
    return false;
}

function parseScriptEntry($scriptName) {
    $parts = explode('-|-', $scriptName);
    if (count($parts) < 9) return null;
    
    $durationStr = trim($parts[6]);
    $duration = (int)preg_replace('/[^0-9]/', '', $durationStr);
    
    return [
        'date' => trim($parts[0]),
        'time' => trim($parts[1]),
        'voucher_no' => trim($parts[2]),
        'price' => (float)trim($parts[3]),
        'mac' => trim($parts[5]),
        'duration' => $duration,
        'profile' => trim($parts[7]),
        'comment' => trim($parts[8])
    ];
}

function getVoucherStatus($entry) {
    $activationDate = strtotime(str_replace('/', '-', $entry['date']) . ' ' . $entry['time']);
    $expiryDate = $activationDate + ($entry['duration'] * 86400);
    $currentTime = time();
    
    return [
        'activation' => date('Y-m-d', $activationDate),
        'expiry' => date('Y-m-d', $expiryDate),
        'status' => ($currentTime > $expiryDate) ? 'expired' : 'active',
        'days_remaining' => max(0, ceil(($expiryDate - $currentTime) / 86400)),
        'duration_days' => $entry['duration']
    ];
}

// Main data processing
if (!$error && isset($mikrotik_routers[$selected_router])) {
    $router = $mikrotik_routers[$selected_router];
    $summary['router_name'] = $router['name'];
    $API = new RouterosAPI();
    $API->debug = false;
    
    if ($API->connect($router['host'], $router['user'], $router['pass'], $router['port'])) {
        try {
            $API->write('/system/script/print');
            $scripts = $API->read();
            $serial = 1;            
            
            foreach ($scripts as $script) {
                $entry = parseScriptEntry($script['name']);
                if ($entry) {
                    $status = getVoucherStatus($entry);
                    $fullEntry = array_merge(['serial' => $serial++], $entry, $status, [
                        'script_id' => $script['.id'],
                        'router' => $router['name']
                    ]);
                    
                    // Filter by date range
                    $activationTimestamp = strtotime(str_replace('/', '-', $entry['date']) . ' ' . $entry['time']);
                    $startTimestamp = strtotime($start_date);
                    $endTimestamp = strtotime($end_date . ' 23:59:59');
                    
                    if ($activationTimestamp >= $startTimestamp && $activationTimestamp <= $endTimestamp) {
                        $vouchers[] = $fullEntry;
                        
                        // Update summary
                        $summary['total']++;
                        $summary['revenue'] += $entry['price'];
                        $status['status'] === 'active' ? $summary['active']++ : $summary['expired']++;
                    }
                }
            }
            
            // Sort by date (newest first)
            usort($vouchers, function($a, $b) {
                return strtotime($b['date'] . ' ' . $b['time']) - strtotime($a['date'] . ' ' . $a['time']);
            });
            
        } catch (Exception $e) {
            $error = "System Error: " . $e->getMessage();
        }
        $API->disconnect();
    } else {
        $error = "Unable to connect to router: " . $router['name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Voucher System Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700&family=Rajdhani:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <!-- Page-specific styles can go here -->
	<style>
        :root {
            --neon-blue: #0ff0fc;
            --neon-pink: #ff2a6d;
            --neon-purple: #d300c5;
            --neon-green: #00ff9d;
            --neon-yellow: #f9f002;
            --dark-bg: #0d0d1a;
            --darker-bg: #050510;
            --glass: rgba(15, 240, 252, 0.05);
            --glass-border: rgba(15, 240, 252, 0.2);
            --text-primary: #e0e0ff;
            --text-secondary: #a0a0c0;
            --success: var(--neon-green);
            --danger: var(--neon-pink);
            --warning: var(--neon-yellow);
            --info: var(--neon-blue);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Rajdhani', sans-serif;
            background: var(--dark-bg);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 2rem;
            line-height: 1.6;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(15, 240, 252, 0.03) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(255, 42, 109, 0.03) 0%, transparent 20%);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(13, 13, 26, 0.8);
            border-radius: 10px;
            border: 1px solid var(--glass-border);
            box-shadow: 0 0 20px rgba(15, 240, 252, 0.1),
                        0 0 40px rgba(211, 0, 197, 0.05);
            overflow: hidden;
            position: relative;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, 
                var(--neon-blue), 
                var(--neon-pink), 
                var(--neon-purple));
            box-shadow: 0 0 10px var(--neon-blue),
                        0 0 20px var(--neon-pink);
        }

        .header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(5, 5, 16, 0.5);
        }

        .title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .title h1 {
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            font-size: 1.8rem;
            background: linear-gradient(to right, var(--neon-blue), var(--neon-purple));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 0 10px rgba(15, 240, 252, 0.3);
            letter-spacing: 1px;
        }

        .router-info {
            background: rgba(0, 255, 157, 0.1);
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid var(--neon-green);
            box-shadow: 0 0 10px rgba(0, 255, 157, 0.1);
        }

        .router-status {
            margin-left: 8px;
            font-size: 0.7em;
        }

        .router-status i {
            margin-right: 3px;
            text-shadow: 0 0 5px currentColor;
        }

        .router-status.online {
            color: var(--neon-green);
        }

        .router-status.offline {
            color: var(--neon-pink);
        }

        .controls {
            padding: 1.5rem 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--glass-border);
            background: rgba(13, 13, 26, 0.7);
        }

        .date-presets {
            margin-bottom: 0.5rem;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .router-select, .date-input {
            padding: 0.8rem 1rem;
            border-radius: 5px;
            border: 1px solid var(--neon-blue);
            background: rgba(15, 240, 252, 0.05);
            color: var(--text-primary);
            font-family: 'Rajdhani', sans-serif;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .router-select {
            min-width: 250px;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%230ff0fc'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        .router-select:focus, .date-input:focus {
            outline: none;
            border-color: var(--neon-purple);
            box-shadow: 0 0 10px rgba(211, 0, 197, 0.3);
        }

        .router-select option {
            background: var(--darker-bg);
            color: var(--text-primary);
        }

        .date-range {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 5px;
            border: none;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--neon-blue);
            color: var(--darker-bg);
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 0 10px rgba(15, 240, 252, 0.3);
        }

        .btn:hover {
            background: var(--neon-purple);
            transform: translateY(-2px);
            box-shadow: 0 0 15px rgba(211, 0, 197, 0.5);
            color: white;
        }

        .btn-export {
            background: var(--neon-green);
            color: var(--darker-bg);
            box-shadow: 0 0 10px rgba(0, 255, 157, 0.3);
        }

        .btn-export:hover {
            background: #00e68a;
            box-shadow: 0 0 15px rgba(0, 255, 157, 0.5);
        }

        .btn-sm {
            padding: 0.3rem 0.8rem !important;
            font-size: 0.8rem !important;
            background: var(--neon-purple) !important;
            box-shadow: 0 0 8px rgba(211, 0, 197, 0.3) !important;
        }

        .btn-sm:hover {
            background: var(--neon-pink) !important;
            box-shadow: 0 0 12px rgba(255, 42, 109, 0.5) !important;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            padding: 1.5rem 2rem;
            background: rgba(5, 5, 16, 0.5);
        }

        .stat-card {
            background: rgba(15, 240, 252, 0.05);
            border-radius: 5px;
            padding: 1.5rem 1rem;
            text-align: center;
            border-top: 3px solid var(--neon-blue);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(15, 240, 252, 0.1);
            border-top-color: var(--neon-purple);
        }

        .stat-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--neon-blue), transparent);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 0.5rem 0;
            color: var(--neon-blue);
            text-shadow: 0 0 10px rgba(15, 240, 252, 0.3);
            font-family: 'Orbitron', sans-serif;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .report-container {
            padding: 0 2rem 2rem 2rem;
            background: rgba(13, 13, 26, 0.7);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(15, 240, 252, 0.03);
            border-radius: 5px;
            overflow: hidden;
            border: 1px solid var(--glass-border);
        }

        .data-table th {
            background: rgba(15, 240, 252, 0.1);
            color: var(--neon-blue);
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.8rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .data-table th.asc, .data-table th.desc {
            color: var(--neon-purple);
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(15, 240, 252, 0.05);
            font-weight: 500;
        }

        .data-table tr:hover td {
            background: rgba(15, 240, 252, 0.05);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .status-active {
            background: rgba(0, 255, 157, 0.1);
            color: var(--neon-green);
            border: 1px solid var(--neon-green);
        }

        .status-expired {
            background: rgba(255, 42, 109, 0.1);
            color: var(--neon-pink);
            border: 1px solid var(--neon-pink);
        }

        .price-cell {
            font-weight: 600;
            color: var(--neon-blue);
        }

        .days-cell {
            font-weight: 700;
            font-family: 'Orbitron', sans-serif;
        }

        .days-urgent {
            color: var(--neon-pink);
            text-shadow: 0 0 5px rgba(255, 42, 109, 0.3);
        }

        .days-warning {
            color: var(--neon-yellow);
            text-shadow: 0 0 5px rgba(249, 240, 2, 0.3);
        }

        .days-ok {
            color: var(--neon-green);
            text-shadow: 0 0 5px rgba(0, 255, 157, 0.3);
        }

        .empty-state {
            padding: 3rem;
            text-align: center;
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .error-state {
            padding: 1.5rem;
            text-align: center;
            color: var(--neon-pink);
            background: rgba(255, 42, 109, 0.1);
            border-radius: 5px;
            margin: 1.5rem;
            border: 1px solid var(--neon-pink);
            text-shadow: 0 0 5px rgba(255, 42, 109, 0.2);
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            padding: 0 2rem 1rem 2rem;
            background: rgba(13, 13, 26, 0.7);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(5, 5, 16, 0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            flex-direction: column;
        }

        .loading-content {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .loading-spinner {
            border: 3px solid rgba(15, 240, 252, 0.2);
            border-top: 3px solid var(--neon-blue);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            box-shadow: 0 0 10px var(--neon-blue);
        }

        .loading-text {
            color: var(--neon-blue);
            margin-top: 1rem;
            font-size: 1.2rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .container {
                border-radius: 8px;
            }
            
            .header, .controls, .stats, .report-container, .actions {
                padding: 1rem;
            }
            
            .controls {
                flex-direction: column;
            }
            
            .router-select, .date-input {
                width: 100%;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
            }

            .date-presets {
                flex-wrap: wrap;
            }
            
            .btn-sm {
                padding: 0.2rem 0.6rem !important;
                font-size: 0.7rem !important;
            }
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .container, .container * {
                visibility: visible;
            }
            .container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                background: white;
                color: black;
            }
            .btn, .controls {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    
     <div class="particles" id="particles"></div>

    <div class="container">
        <div class="container">
        <!-- Header with Navigation -->
        <header class="header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-redo logo-icon"></i>
                </div>
                <div class="site-title">
                <h1>MikroTik Manager</h1>
                <p class="subtitle">Sale Report</p>
            </div>
     
            <?php if (!empty($summary['router_name'])): ?>
                <div class="router-info" id="routerInfoContainer">
                    <i class="fas fa-router"></i>
                    <span id="routerNameDisplay"><?= htmlspecialchars($summary['router_name']) ?></span>
                    <span class="router-status <?= isset($error) && strpos($error, 'unreachable') !== false ? 'offline' : 'online' ?>" id="routerStatusDisplay">
                        <i class="fas fa-circle"></i>
                        <?= isset($error) && strpos($error, 'unreachable') !== false ? 'Offline' : 'Online' ?>
                    </span>
                </div>
            <?php endif; ?>
           
            
            <div class="status-badge">
                <i class="fas fa-circle" style="font-size: 0.3rem;"></i>
                <span>Connected</span>
            </div>
        </header>
        
        <form method="POST" class="controls" id="reportForm">
            <select name="router" class="router-select" id="routerSelect" required>
                <?php foreach ($mikrotik_routers as $id => $router): ?>
                    <option value="<?= htmlspecialchars($id) ?>" <?= $selected_router === $id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($router['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <div class="date-range">
                <div class="date-presets">
                    <button type="button" class="btn btn-sm date-preset" data-preset="today">Today</button>
                    <button type="button" class="btn btn-sm date-preset" data-preset="yesterday">Yesterday</button>
                    <button type="button" class="btn btn-sm date-preset" data-preset="last7">Last 7 Days</button>
                    <button type="button" class="btn btn-sm date-preset" data-preset="thisMonth">This Month</button>
                </div>
                <div class="date-range-group">
                    <input type="date" name="start_date" class="date-input" 
                           value="<?= htmlspecialchars($start_date) ?>" required id="startDate">
                    <span>to</span>
                    <input type="date" name="end_date" class="date-input" 
                           value="<?= htmlspecialchars($end_date) ?>" required id="endDate">
                </div>
            </div>
            
            <button type="submit" class="btn" id="generateBtn">
                <i class="fas fa-filter"></i> Generate Report
            </button>
            
            <?php if (!empty($vouchers)): ?>
                <button type="button" class="btn btn-export" id="exportBtn">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </button>
            <?php endif; ?>
        </form>
        
        <?php if (isset($error)): ?>
            <div class="error-state">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php elseif (!empty($vouchers)): ?>
            <div class="stats" id="statsContainer">
                <div class="stat-card">
                    <div class="stat-label">Total Vouchers</div>
                    <div class="stat-value"><?= $summary['total'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Active Vouchers</div>
                    <div class="stat-value"><?= $summary['active'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Expired Vouchers</div>
                    <div class="stat-value"><?= $summary['expired'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value"><?= number_format($summary['revenue'], 2) ?></div>
                </div>
            </div>
            
            <div class="report-container">
                <table class="data-table" id="vouchersTable">
                    <thead>
                        <tr>
                            <th>Voucher No.</th>
                            <th>Activation Date</th>
                            <th>Expiry Date</th>
                            <th>Price</th>
                            <th>Duration</th>
                            <th>Days Left</th>
                            <th>MAC Address</th>
                            <th>Profile</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vouchers as $voucher): ?>
                            <tr>
                                <td><?= htmlspecialchars($voucher['voucher_no']) ?></td>
                                <td><?= htmlspecialchars($voucher['activation']) ?></td>
                                <td><?= htmlspecialchars($voucher['expiry']) ?></td>
                                <td class="price-cell"><?= number_format($voucher['price'], 2) ?></td>
                                <td><?= $voucher['duration_days'] ?> days</td>
                                <td class="days-cell 
                                    <?= $voucher['status'] === 'expired' ? 'days-urgent' : 
                                       ($voucher['days_remaining'] <= 7 ? 'days-warning' : 'days-ok') ?>">
                                    <?= $voucher['status'] === 'expired' ? 'Expired' : $voucher['days_remaining'] ?>
                                </td>
                                <td><?= htmlspecialchars($voucher['mac']) ?></td>
                                <td><?= htmlspecialchars($voucher['profile']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $voucher['status'] ?>">
                                        <i class="fas fa-<?= $voucher['status'] === 'active' ? 'check-circle' : 'times-circle' ?>"></i>
                                        <?= ucfirst($voucher['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state" id="emptyState">
                <i class="fas fa-info-circle"></i> 
                <?= ($_SERVER['REQUEST_METHOD'] === 'POST') ? 
                   'No vouchers found for selected criteria' : 
                   'Select a router and date range to generate report' ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>
    <script src="https://unpkg.com/downloadjs@1.4.7"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        const loadingText = document.getElementById('loadingText');
        const reportForm = document.getElementById('reportForm');
        const generateBtn = document.getElementById('generateBtn');
        const exportBtn = document.getElementById('exportBtn');
        const routerSelect = document.getElementById('routerSelect');
        const routerInfoContainer = document.getElementById('routerInfoContainer');
        const routerNameDisplay = document.getElementById('routerNameDisplay');
        const routerStatusDisplay = document.getElementById('routerStatusDisplay');
        const statsContainer = document.getElementById('statsContainer');
        const vouchersTable = document.getElementById('vouchersTable');
        const emptyState = document.getElementById('emptyState');
        const startDate = document.getElementById('startDate');
        const endDate = document.getElementById('endDate');
        
        // Form submission with loading overlay
        if (reportForm) {
            reportForm.addEventListener('submit', function(e) {
                e.preventDefault();
                loadingText.textContent = 'Generating Report...';
                loadingOverlay.style.display = 'flex';
                
                setTimeout(() => {
                    this.submit();
                }, 2000);
            });
        }
        
        // PDF Export with pdf-lib
        if (exportBtn) {
            exportBtn.addEventListener('click', async function(e) {
                e.preventDefault();
                
                loadingText.textContent = 'Generating PDF...';
                loadingOverlay.style.display = 'flex';
                
                try {
                    const router = document.getElementById('routerSelect').value;
                    const start_date = document.getElementById('startDate').value;
                    const end_date = document.getElementById('endDate').value;
                    
                    const response = await fetch('?ajax=export_pdf', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            router,
                            start_date,
                            end_date
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        await generatePDF(result.pdf_data, result.filename);
                    } else {
                        alert('Error generating PDF: ' + result.message);
                    }
                } catch (error) {
                    console.error('PDF generation error:', error);
                    alert('Error generating PDF: ' + error.message);
                } finally {
                    loadingOverlay.style.display = 'none';
                }
            });
        }
       
        // Updated PDF generation function with serial numbers
        async function generatePDF(pdfData, filename) {
            const { PDFDocument, rgb, StandardFonts } = PDFLib;
            
            // Create a new PDF document
            const pdfDoc = await PDFDocument.create();
            
            // Embed fonts
            const font = await pdfDoc.embedFont(StandardFonts.Helvetica);
            const fontBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
            
            // Add initial page
            let page = pdfDoc.addPage([595.28, 841.89]);
            page.setSize(841.89, 595.28);
                       
            // Get page dimensions
            const { width, height } = page.getSize();
            const margin = 40;
            const centerX = width / 2;
            
            // Current y position tracking
            let currentY = height - margin;
            
            // Function to add new page
            const addNewPage = () => {
                const newPage = pdfDoc.addPage([595.28, 841.89]);
                newPage.setSize(841.89, 595.28);
                currentY = height - margin;
                return newPage;
            };
            
            // Draw title (Centered and Bold)					  
            const titleText = 'MikroTik Hotspot Voucher System Report';
            const titleWidth = fontBold.widthOfTextAtSize(titleText, 18);
            page.drawText(titleText, {
                x: centerX - (titleWidth / 2),
                y: currentY,
                size: 18,
                font: fontBold,
                color: rgb(0, 0, 0),
            });
            currentY -= 30;	   
            
            // Router Identity (Centered)
            const routerText = pdfData.router_identity;
            const routerWidth = fontBold.widthOfTextAtSize(routerText, 16);
            page.drawText(routerText, {
                x: centerX - (routerWidth / 2),
                y: currentY,
                size: 16,
                font: fontBold,
                color: rgb(0, 0, 0),
            });
            currentY -= 25;	   
            
            // Report details (Centered)
            const dateText = `Report Period: ${pdfData.start_date} to ${pdfData.end_date}`;
            const dateWidth = font.widthOfTextAtSize(dateText, 12);
            page.drawText(dateText, {
                x: centerX - (dateWidth / 2),
                y: currentY,
                size: 12,
                font,
                color: rgb(0, 0, 0),
            });
            currentY -= 20;	   
            
            // Generated date (Centered)
            const generatedText = `Generated: ${new Date().toLocaleDateString()}`;
            const generatedWidth = font.widthOfTextAtSize(generatedText, 10);
            page.drawText(generatedText, {
                x: centerX - (generatedWidth / 2),
                y: currentY,
                size: 10,
                font,
                color: rgb(0, 0, 0),
            });
            currentY -= 30;	   
            
            // Summary section
            page.drawText('Summary Statistics', {
                x: margin,
                y: currentY,
                size: 14,
                font: fontBold,
                color: rgb(0, 0, 0),
            });
            currentY -= 20;
            
            // Summary table
            const summaryData = [
                { label: 'Total Vouchers:', value: pdfData.total },
                { label: 'Active Vouchers:', value: pdfData.active },
                { label: 'Expired Vouchers:', value: pdfData.expired },
                { label: 'Total Revenue:', value: pdfData.revenue.toFixed(2) }
            ];
            
            summaryData.forEach((item) => {
                page.drawText(item.label, {
                    x: margin,
                    y: currentY,
                    size: 10,
                    font: fontBold,
                    color: rgb(0, 0, 0),
                });
                
                page.drawText(item.value.toString(), {
                    x: width - margin - 50,
                    y: currentY,
                    size: 10,
                    font,
                    color: rgb(0, 0, 0),
                });
                currentY -= 15;	   
            });
            
            currentY -= 20; // Extra space before table			   
            // Voucher details table with serial numbers
            const columnWidths = [30, 70, 80, 80, 60, 60, 60, 100, 80, 60];
            const headers = [
                'No.', 'Voucher No.', 'Activation', 'Expiry', 'Price', 
                'Duration', 'Days Left', 'MAC', 'Profile', 'Status'
            ];
            
            // Check if we have enough space for table headers
            if (currentY < margin + 50) {
                page = addNewPage();
            }
            
            // Draw table headers
            let currentX = margin;
            headers.forEach((header, i) => {
                const headerWidth = columnWidths[i];
                page.drawText(header, {
                    x: currentX + 2,
                    y: currentY,
                    size: 10,
                    font: fontBold,
                    color: rgb(0, 0, 0),
                    maxWidth: headerWidth - 4,
                });
                currentX += headerWidth;
            });
            currentY -= 20;
            
            // Draw table rows with serial numbers
            pdfData.vouchers.forEach((voucher) => {
                // Check if we need a new page (leave space for at least 3 rows)
                if (currentY < margin + 60) {
                    page = addNewPage();
                    
                    // Redraw headers on new page
                    currentX = margin;
                    headers.forEach((header, i) => {
                        const headerWidth = columnWidths[i];
                        page.drawText(header, {
                            x: currentX + 2,
                            y: currentY,
                            size: 10,
                            font: fontBold,
                            color: rgb(0, 0, 0),
                            maxWidth: headerWidth - 4,
                        });
                        currentX += headerWidth;
                    });
                    currentY -= 20;
                }
                
                currentX = margin;
                const values = [
                    voucher.serial.toString(),						  
                    voucher.voucher_no,
                    voucher.activation,
                    voucher.expiry,
                    voucher.price.toFixed(2),
                    `${voucher.duration_days}d`,
                    voucher.status === 'expired' ? 'Expired' : voucher.days_remaining.toString(),
                    voucher.mac,
                    voucher.profile,
                    voucher.status.charAt(0).toUpperCase() + voucher.status.slice(1)
                ];
                
                values.forEach((value, i) => {
                    page.drawText(value, {
                        x: currentX + 2,
                        y: currentY,
                        size: 9,
                        font,
                        color: rgb(0, 0, 0),
                        maxWidth: columnWidths[i] - 4,
                    });
                    currentX += columnWidths[i];
                });
                
                currentY -= 15;
            });
            
            // Serialize the PDF
            const pdfBytes = await pdfDoc.save();
            
            // Download the PDF
            download(new Blob([pdfBytes], { type: 'application/pdf' }), filename);
        }
        
        function drawTableHeader(page, x, y, headers, columnWidths, font) {
            headers.forEach((header, i) => {
                let currentX = x;
                for (let j = 0; j < i; j++) {
                    currentX += columnWidths[j];
                }
                
                page.drawText(header, {
                    x: currentX,
                    y,
                    size: 10,
                    font,
                    color: rgb(0, 0, 0),
                });
            });
        }
        
        // Date range presets
        const datePresets = {
            'today': () => {
                const today = new Date();
                return [today, today];
            },
            'yesterday': () => {
                const yesterday = new Date();
                yesterday.setDate(yesterday.getDate() - 1);
                return [yesterday, yesterday];
            },
            'last7': () => {
                const end = new Date();
                const start = new Date();
                start.setDate(end.getDate() - 6);
                return [start, end];
            },
            'thisMonth': () => {
                const now = new Date();
                const start = new Date(now.getFullYear(), now.getMonth(), 1);
                const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                return [start, end];
            }
        };
        
        // Date preset buttons
        document.querySelectorAll('.date-preset').forEach(btn => {
            btn.addEventListener('click', function() {
                const preset = this.dataset.preset;
                const [start, end] = datePresets[preset]();
                
                // Format dates as YYYY-MM-DD
                const formatDate = (date) => {
                    const year = date.getFullYear();
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const day = String(date.getDate()).padStart(2, '0');
                    return `${year}-${month}-${day}`;
                };
                
                startDate.value = formatDate(start);
                endDate.value = formatDate(end);
            });
        });
        
        // Automatic data fetch when router changes
        if (routerSelect) {
            routerSelect.addEventListener('change', function() {
                const routerId = this.value;
                loadingText.textContent = 'Fetching Router Data...';
                loadingOverlay.style.display = 'flex';
                
                fetch(`?ajax=router_data&router=${encodeURIComponent(routerId)}`)
                    .then(response => response.json())
                    .then(data => {
                        // Update router info display
                        if (routerInfoContainer && routerNameDisplay && routerStatusDisplay) {
                            routerNameDisplay.textContent = data.router_name;
                            routerStatusDisplay.className = `router-status ${data.router_status ? 'online' : 'offline'}`;
                            routerStatusDisplay.innerHTML = `<i class="fas fa-circle"></i> ${data.router_status ? 'Online' : 'Offline'}`;
                            
                            if (!routerInfoContainer.style.display || routerInfoContainer.style.display === 'none') {
                                routerInfoContainer.style.display = 'flex';
                            }
                        }
                        
                        // Show error if any
                        if (data.error) {
                            if (!emptyState) {
                                const errorDiv = document.createElement('div');
                                errorDiv.className = 'error-state';
                                errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${data.error}`;
                                reportForm.parentNode.insertBefore(errorDiv, reportForm.nextSibling);
                            } else {
                                emptyState.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${data.error}`;
                                emptyState.className = 'error-state';
                            }
                            
                            if (statsContainer) statsContainer.style.display = 'none';
                            if (vouchersTable) vouchersTable.style.display = 'none';
                        } else if (data.data.length > 0) {
                            // Process and display the data
                            updateUIWithVoucherData(data.data);
                        } else {
                            if (emptyState) {
                                emptyState.innerHTML = '<i class="fas fa-info-circle"></i> No vouchers found on this router';
                                emptyState.className = 'empty-state';
                            }
                            
                            if (statsContainer) statsContainer.style.display = 'none';
                            if (vouchersTable) vouchersTable.style.display = 'none';
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching router data:', error);
                        if (emptyState) {
                            emptyState.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error fetching router data';
                            emptyState.className = 'error-state';
                        }
                    })
                    .finally(() => {
                        loadingOverlay.style.display = 'none';
                    });
            });
        }
        
        function updateUIWithVoucherData(vouchers) {
            // Calculate summary statistics
            const total = vouchers.length;
            const active = vouchers.filter(v => v.status === 'active').length;
            const expired = vouchers.filter(v => v.status === 'expired').length;
            const revenue = vouchers.reduce((sum, v) => sum + v.price, 0);
            
            // Update stats cards
            if (statsContainer) {
                statsContainer.innerHTML = `
                    <div class="stat-card">
                        <div class="stat-label">Total Vouchers</div>
                        <div class="stat-value">${total}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Active Vouchers</div>
                        <div class="stat-value">${active}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Expired Vouchers</div>
                        <div class="stat-value">${expired}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-value">${revenue.toFixed(2)}</div>
                    </div>
                `;
                statsContainer.style.display = 'grid';
            }
            
            // Update vouchers table
            if (vouchersTable) {
                const tbody = vouchersTable.querySelector('tbody') || document.createElement('tbody');
                tbody.innerHTML = '';
                
                vouchers.forEach(voucher => {
                    const daysRemainingClass = voucher.status === 'expired' ? 'days-urgent' : 
                                            (voucher.days_remaining <= 7 ? 'days-warning' : 'days-ok');
                    
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${voucher.voucher_no}</td>
                        <td>${voucher.activation}</td>
                        <td>${voucher.expiry}</td>
                        <td class="price-cell">${voucher.price.toFixed(2)}</td>
                        <td>${voucher.duration_days} days</td>
                        <td class="days-cell ${daysRemainingClass}">
                            ${voucher.status === 'expired' ? 'Expired' : voucher.days_remaining}
                        </td>
                        <td>${voucher.mac}</td>
                        <td>${voucher.profile}</td>
                        <td>
                            <span class="status-badge status-${voucher.status}">
                                <i class="fas fa-${voucher.status === 'active' ? 'check-circle' : 'times-circle'}"></i>
                                ${voucher.status.charAt(0).toUpperCase() + voucher.status.slice(1)}
                            </span>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
                
                if (!vouchersTable.querySelector('tbody')) {
                    vouchersTable.appendChild(tbody);
                }
                vouchersTable.style.display = 'table';
            }
            
            // Hide empty state if shown
            if (emptyState) {
                emptyState.style.display = 'none';
            }
        }
        
        // Add table sorting
        if (vouchersTable) {
            const headers = vouchersTable.querySelectorAll('th');
            headers.forEach((header, index) => {
                if (!header.querySelector('i') && header.textContent.trim() !== 'Status') {
                    header.style.cursor = 'pointer';
                    header.addEventListener('click', () => {
                        sortTable(index, header);
                    });
                }
            });
            
            function sortTable(column, header) {
                const tbody = vouchersTable.querySelector('tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));
                const isAsc = header.classList.contains('asc');
                
                // Clear all sort classes
                headers.forEach(h => {
                    h.classList.remove('asc', 'desc');
                    const icon = h.querySelector('i');
                    if (icon) icon.remove();
                });
                
                rows.sort((a, b) => {
                    const aText = a.cells[column].textContent.trim();
                    const bText = b.cells[column].textContent.trim();
                    
                    // Numeric columns
                    if (column === 3 || column === 4 || column === 5) {
                        const aNum = parseFloat(aText.replace(/[^0-9.-]/g, ''));
                        const bNum = parseFloat(bText.replace(/[^0-9.-]/g, ''));
                        return isAsc ? bNum - aNum : aNum - bNum;
                    }
                    
                    // Date columns
                    if (column === 1 || column === 2) {
                        return isAsc ? 
                            new Date(bText) - new Date(aText) : 
                            new Date(aText) - new Date(bText);
                    }
                    
                    // Text columns
                    return isAsc ? 
                        bText.localeCompare(aText) : 
                        aText.localeCompare(bText);
                });
                
                // Add sort indicator
                header.classList.add(isAsc ? 'desc' : 'asc');
                const icon = document.createElement('i');
                icon.className = 'fas fa-sort-' + (isAsc ? 'down' : 'up');
                icon.style.marginLeft = '5px';
                header.appendChild(icon);
                
                // Rebuild table
                tbody.innerHTML = '';
                rows.forEach(row => tbody.appendChild(row));
            }
        }
    });
    </script>
</body>
</html>
