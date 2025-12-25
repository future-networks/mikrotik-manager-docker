<?php
// config.php - Store all credentials and settings here

// Define your MikroTik routers
$mikrotik_routers = [
];

// Default date range settings
$default_date_range = [
    'start' => date('Y-m-01'), // First day of current month
    'end' => date('Y-m-d')     // Today
];

// Security settings
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 1 for debugging, 0 for production

// Return configuration as array
return [
    'routers' => $mikrotik_routers,
    'date_range' => $default_date_range
];
?>