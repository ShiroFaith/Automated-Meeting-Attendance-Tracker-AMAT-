<?php
/**
 * AMAT - Database Configuration
 * For XAMPP localhost setup
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // Default XAMPP has no password
define('DB_NAME', 'amat_db');

// Google Sheets API Configuration
define('GOOGLE_CREDENTIALS_PATH', __DIR__ . '/google-credentials.json');
define('GOOGLE_SHEET_ID', '');   // Your Google Sheet ID from the URL

/**
 * Get database connection
 */
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

/**
 * Send JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode($data);
    exit;
}

/**
 * Handle OPTIONS preflight
 */
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

// Valid department values
define('VALID_DEPARTMENTS', [
    'legal_services',
    'marine_fisheries',
    'oceanography_and_hydrography',
    'laboratory',
    'maritime',
    'freshwater_fisheries',
    'limnology',
    'freshwater_aquaculture',
    'mariculture',
    'economic_valuation_and_marketing',
    'finance_and_accounting',
    'human_resource_management',
    'administration',
    'information_science'
]);
