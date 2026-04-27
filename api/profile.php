<?php
/**
 * AMAT - Profile API
 * 
 * POST   /api/profile.php         — Create a new profile
 * GET    /api/profile.php?email=X  — Get profile by email
 * GET    /api/profile.php?id=X     — Get profile by ID
 * GET    /api/profile.php          — List all profiles
 * PUT    /api/profile.php          — Update profile (requires id in body)
 */

require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

switch ($method) {
    case 'GET':
        handleGet($db);
        break;
    case 'POST':
        handlePost($db);
        break;
    case 'PUT':
        handlePut($db);
        break;
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

function handleGet($db) {
    // Get by email
    if (isset($_GET['email'])) {
        $email = $db->real_escape_string(trim($_GET['email']));
        $result = $db->query("SELECT * FROM profiles WHERE email = '$email'");
        
        if ($result->num_rows === 0) {
            jsonResponse(['error' => 'Profile not found', 'exists' => false], 404);
        }
        jsonResponse(['profile' => $result->fetch_assoc(), 'exists' => true]);
    }
    
    // Get by ID
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $result = $db->query("SELECT * FROM profiles WHERE id = $id");
        
        if ($result->num_rows === 0) {
            jsonResponse(['error' => 'Profile not found'], 404);
        }
        jsonResponse(['profile' => $result->fetch_assoc()]);
    }
    
    // List all
    $result = $db->query("SELECT * FROM profiles ORDER BY name ASC");
    $profiles = [];
    while ($row = $result->fetch_assoc()) {
        $profiles[] = $row;
    }
    jsonResponse(['profiles' => $profiles, 'count' => count($profiles)]);
}

function handlePost($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(['error' => 'Invalid JSON body'], 400);
    }
    
    // Validate required fields
    $required = ['name', 'email', 'age_group', 'disability', 'media_consent', 'department', 'sign'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['error' => "Missing required field: $field"], 400);
        }
    }
    
    // Validate email
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Invalid email address'], 400);
    }
    
    // Validate age_group
    if (!in_array($input['age_group'], ['under_35', 'over_35'])) {
        jsonResponse(['error' => 'age_group must be "under_35" or "over_35"'], 400);
    }
    
    // Validate yes/no fields
    foreach (['disability', 'media_consent'] as $field) {
        if (!in_array($input[$field], ['yes', 'no'])) {
            jsonResponse(['error' => "$field must be 'yes' or 'no'"], 400);
        }
    }
    
    // Validate department
    if (!in_array($input['department'], VALID_DEPARTMENTS)) {
        jsonResponse(['error' => 'Invalid department. Valid: ' . implode(', ', VALID_DEPARTMENTS)], 400);
    }
    
    // Validate sign (initials)
    $sign = trim($input['sign']);
    if (strlen($sign) < 2 || strlen($sign) > 10) {
        jsonResponse(['error' => 'Sign must be 2-10 characters (first and last initials)'], 400);
    }
    
    // Check duplicate email
    $email = $db->real_escape_string(trim($input['email']));
    $check = $db->query("SELECT id FROM profiles WHERE email = '$email'");
    if ($check->num_rows > 0) {
        jsonResponse(['error' => 'A profile with this email already exists'], 409);
    }
    
    // Insert
    $stmt = $db->prepare(
        "INSERT INTO profiles (name, email, age_group, disability, media_consent, department, sign) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sssssss',
        $input['name'],
        $input['email'],
        $input['age_group'],
        $input['disability'],
        $input['media_consent'],
        $input['department'],
        $sign
    );
    
    if ($stmt->execute()) {
        $id = $stmt->insert_id;
        jsonResponse(['message' => 'Profile created', 'id' => $id], 201);
    } else {
        jsonResponse(['error' => 'Failed to create profile: ' . $stmt->error], 500);
    }
}

function handlePut($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['id'])) {
        jsonResponse(['error' => 'ID is required for update'], 400);
    }
    
    $id = intval($input['id']);
    $fields = [];
    $types = '';
    $values = [];
    
    $allowedFields = ['name', 'email', 'age_group', 'disability', 'media_consent', 'department', 'sign'];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $fields[] = "$field = ?";
            $types .= 's';
            $values[] = $input[$field];
        }
    }
    
    if (empty($fields)) {
        jsonResponse(['error' => 'No fields to update'], 400);
    }
    
    $types .= 'i';
    $values[] = $id;
    
    $sql = "UPDATE profiles SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$values);
    
    if ($stmt->execute()) {
        jsonResponse(['message' => 'Profile updated', 'affected_rows' => $stmt->affected_rows]);
    } else {
        jsonResponse(['error' => 'Update failed: ' . $stmt->error], 500);
    }
}
