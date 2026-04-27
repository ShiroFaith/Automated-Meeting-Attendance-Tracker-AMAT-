<?php
/**
 * AMAT - Meeting API
 * 
 * POST  /api/meeting.php         — Create a new meeting
 * GET   /api/meeting.php?id=X    — Get meeting by ID
 * GET   /api/meeting.php         — List all meetings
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
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

function handleGet($db) {
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $result = $db->query("SELECT * FROM meetings WHERE id = $id");
        
        if ($result->num_rows === 0) {
            jsonResponse(['error' => 'Meeting not found'], 404);
        }
        
        $meeting = $result->fetch_assoc();
        
        // Also get attendance count
        $countResult = $db->query("SELECT COUNT(*) as count FROM attendance WHERE meeting_id = $id");
        $meeting['attendance_count'] = intval($countResult->fetch_assoc()['count']);
        
        jsonResponse(['meeting' => $meeting]);
    }
    
    // List all meetings
    $result = $db->query(
        "SELECT m.*, COUNT(a.id) as attendance_count 
         FROM meetings m 
         LEFT JOIN attendance a ON m.id = a.meeting_id 
         GROUP BY m.id 
         ORDER BY m.meeting_date DESC"
    );
    
    $meetings = [];
    while ($row = $result->fetch_assoc()) {
        $meetings[] = $row;
    }
    jsonResponse(['meetings' => $meetings, 'count' => count($meetings)]);
}

function handlePost($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(['error' => 'Invalid JSON body'], 400);
    }
    
    $required = ['title', 'platform', 'meeting_date'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['error' => "Missing required field: $field"], 400);
        }
    }
    
    // Validate title length
    if (strlen($input['title']) > 255) {
        jsonResponse(['error' => 'Title must be less than 255 characters'], 400);
    }
    
    // Validate date format
    $date = date_create($input['meeting_date']);
    if (!$date) {
        jsonResponse(['error' => 'Invalid date format. Use YYYY-MM-DD HH:MM:SS'], 400);
    }
    
    $stmt = $db->prepare(
        "INSERT INTO meetings (title, platform, meeting_link, meeting_date) VALUES (?, ?, ?, ?)"
    );
    $link = $input['meeting_link'] ?? null;
    $stmt->bind_param('ssss', $input['title'], $input['platform'], $link, $input['meeting_date']);
    
    if ($stmt->execute()) {
        jsonResponse(['message' => 'Meeting created', 'id' => $stmt->insert_id], 201);
    } else {
        jsonResponse(['error' => 'Failed to create meeting: ' . $stmt->error], 500);
    }
}
