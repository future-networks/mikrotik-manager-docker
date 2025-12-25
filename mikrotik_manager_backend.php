<?php
// Backend for managing MikroTik routers configuration
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 1 for debugging, 0 for production

// Security check - Add your authentication here
$authorized = true; // Replace with actual authentication

if (!$authorized) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input']);
    exit;
}

// Validate action
$action = $input['action'] ?? '';
if (empty($action)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No action specified']);
    exit;
}

// Configuration file path
$config_file = __DIR__ . '/config.php';

// Handle different actions
switch ($action) {
    case 'add_router':
    case 'update_router':
        handleSaveRouter($config_file, $input, $action);
        break;
        
    case 'delete_router':
        handleDeleteRouter($config_file, $input);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        exit;
}

function handleSaveRouter($config_file, $input, $action) {
    // Validate required fields
    $required_fields = ['router_key', 'router_name', 'router_host', 'router_port', 'router_user', 'router_pass'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => "Missing required field: $field"]);
            exit;
        }
    }
    
    // Sanitize inputs
    $router_key = preg_replace('/[^a-z0-9_]/', '', strtolower($input['router_key']));
    $router_name = htmlspecialchars($input['router_name'], ENT_QUOTES, 'UTF-8');
    $router_host = filter_var($input['router_host'], FILTER_SANITIZE_URL);
    $router_port = intval($input['router_port']);
    $router_user = htmlspecialchars($input['router_user'], ENT_QUOTES, 'UTF-8');
    $router_pass = htmlspecialchars($input['router_pass'], ENT_QUOTES, 'UTF-8');
    
    // Validate inputs
    if (!preg_match('/^[a-z0-9_]+$/', $router_key)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid router key. Use only lowercase letters, numbers, and underscores.']);
        exit;
    }
    
    if ($router_port < 1 || $router_port > 65535) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid port number']);
        exit;
    }
    
    // Read and parse existing config
    $routers = [];
    if (file_exists($config_file)) {
        $config_content = file_get_contents($config_file);
        // Parse the routers array from the config file
        $routers = parseRoutersFromConfig($config_content);
    }
    
    // Check if key exists for update
    if ($action === 'update_router') {
        if (!isset($routers[$router_key])) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Router not found']);
            exit;
        }
    } else {
        // Check if key already exists for add
        if (isset($routers[$router_key])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Router key already exists']);
            exit;
        }
    }
    
    // Add/update router
    $routers[$router_key] = [
        'name' => $router_name,
        'host' => $router_host,
        'user' => $router_user,
        'pass' => $router_pass,
        'port' => $router_port
    ];
    
    // Generate new config content
    $new_config = generateConfigFile($routers);
    
    // Backup old config
    if (file_exists($config_file)) {
        $backup_file = $config_file . '.backup_' . date('Ymd_His');
        copy($config_file, $backup_file);
    }
    
    // Write new config
    if (file_put_contents($config_file, $new_config) === false) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to write configuration file']);
        exit;
    }
    
    // Return success
    echo json_encode([
        'status' => 'success',
        'message' => $action === 'update_router' ? 'Router updated successfully' : 'Router added successfully',
        'router' => [
            'key' => $router_key,
            'name' => $router_name,
            'host' => $router_host,
            'port' => $router_port,
            'user' => $router_user
        ]
    ]);
}

function handleDeleteRouter($config_file, $input) {
    if (empty($input['router_key'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing router key']);
        exit;
    }
    
    $router_key = $input['router_key'];
    
    // Read and parse existing config
    if (!file_exists($config_file)) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Configuration file not found']);
        exit;
    }
    
    $config_content = file_get_contents($config_file);
    $routers = parseRoutersFromConfig($config_content);
    
    // Check if router exists
    if (!isset($routers[$router_key])) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Router not found']);
        exit;
    }
    
    // Remove router
    unset($routers[$router_key]);
    
    // Generate new config content
    $new_config = generateConfigFile($routers);
    
    // Backup old config
    $backup_file = $config_file . '.backup_' . date('Ymd_His');
    copy($config_file, $backup_file);
    
    // Write new config
    if (file_put_contents($config_file, $new_config) === false) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to write configuration file']);
        exit;
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Router deleted successfully'
    ]);
}

function parseRoutersFromConfig($config_content) {
    $routers = [];
    
    // Extract the routers array from the config file
    if (preg_match('/\$mikrotik_routers\s*=\s*\[(.*?)\];/s', $config_content, $matches)) {
        $router_array_content = $matches[1];
        
        // Parse each router entry
        $pattern = "/'([^']+)'\s*=>\s*\[(.*?)\]/s";
        if (preg_match_all($pattern, $router_array_content, $router_matches, PREG_SET_ORDER)) {
            foreach ($router_matches as $router_match) {
                $router_key = $router_match[1];
                $router_data = $router_match[2];
                
                // Parse router properties
                $name = extractValue($router_data, 'name');
                $host = extractValue($router_data, 'host');
                $user = extractValue($router_data, 'user');
                $pass = extractValue($router_data, 'pass');
                $port = extractValue($router_data, 'port', true);
                
                $routers[$router_key] = [
                    'name' => $name,
                    'host' => $host,
                    'user' => $user,
                    'pass' => $pass,
                    'port' => intval($port)
                ];
            }
        }
    }
    
    return $routers;
}

function extractValue($data, $key, $is_numeric = false) {
    $pattern = "/'$key'\s*=>\s*'([^']+)'/";
    if ($is_numeric) {
        $pattern = "/'$key'\s*=>\s*(\d+)/";
    }
    
    if (preg_match($pattern, $data, $matches)) {
        return $matches[1];
    }
    
    return $is_numeric ? '8728' : '';
}

function generateConfigFile($routers) {
    $config = '<?php
// config.php - Store all credentials and settings here

// Define your MikroTik routers
$mikrotik_routers = [' . PHP_EOL;
    
    foreach ($routers as $key => $router) {
        $config .= "    '$key' => [" . PHP_EOL;
        $config .= "        'name' => '" . addslashes($router['name']) . "'," . PHP_EOL;
        $config .= "        'host' => '" . addslashes($router['host']) . "'," . PHP_EOL;
        $config .= "        'user' => '" . addslashes($router['user']) . "'," . PHP_EOL;
        $config .= "        'pass' => '" . addslashes($router['pass']) . "'," . PHP_EOL;
        $config .= "        'port' => " . intval($router['port']) . PHP_EOL;
        $config .= "    ]," . PHP_EOL;
    }
    
    $config .= '];

// Default date range settings
$default_date_range = [
    \'start\' => date(\'Y-m-01\'), // First day of current month
    \'end\' => date(\'Y-m-d\')     // Today
];

// Security settings
error_reporting(E_ALL);
ini_set(\'display_errors\', 0); // Set to 1 for debugging, 0 for production

// Return configuration as array
return [
    \'routers\' => $mikrotik_routers,
    \'date_range\' => $default_date_range
];
?>';

    return $config;
}
?>

