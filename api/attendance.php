<?php
/**
 * AMAT - Attendance API
 * 
 * POST  /api/attendance.php                — Record attendance (by email)
 * GET   /api/attendance.php?meeting_id=X   — Get attendance list for a meeting
 * GET   /api/attendance.php?profile_id=X   — Get meetings attended by a profile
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
    // Get attendance for a specific meeting
    if (isset($_GET['meeting_id'])) {
        $meetingId = intval($_GET['meeting_id']);
        
        // Verify meeting exists
        $meetingCheck = $db->query("SELECT * FROM meetings WHERE id = $meetingId");
        if ($meetingCheck->num_rows === 0) {
            jsonResponse(['error' => 'Meeting not found'], 404);
        }
        $meeting = $meetingCheck->fetch_assoc();
        
        $result = $db->query(
            "SELECT p.*, a.checked_in_at 
             FROM attendance a 
             JOIN profiles p ON a.profile_id = p.id 
             WHERE a.meeting_id = $meetingId 
             ORDER BY a.checked_in_at ASC"
        );
        
        $attendees = [];
        while ($row = $result->fetch_assoc()) {
            $attendees[] = $row;
        }
        
        jsonResponse([
            'meeting' => $meeting,
            'attendees' => $attendees,
            'count' => count($attendees)
        ]);
    }
    
    // Get meetings attended by a profile
    if (isset($_GET['profile_id'])) {
        $profileId = intval($_GET['profile_id']);
        
        $result = $db->query(
            "SELECT m.*, a.checked_in_at 
             FROM attendance a 
             JOIN meetings m ON a.meeting_id = m.id 
             WHERE a.profile_id = $profileId 
             ORDER BY m.meeting_date DESC"
        );
        
        $meetings = [];
        while ($row = $result->fetch_assoc()) {
            $meetings[] = $row;
        }
        
        jsonResponse(['meetings' => $meetings, 'count' => count($meetings)]);
    }
    
    jsonResponse(['error' => 'Provide meeting_id or profile_id parameter'], 400);
}

function handlePost($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(['error' => 'Invalid JSON body'], 400);
    }
    
    // Require email and meeting_id
    if (empty($input['email']) || empty($input['meeting_id'])) {
        jsonResponse(['error' => 'email and meeting_id are required'], 400);
    }
    
    $email = $db->real_escape_string(trim($input['email']));
    $meetingId = intval($input['meeting_id']);
    
    // Verify meeting exists
    $meetingCheck = $db->query("SELECT id FROM meetings WHERE id = $meetingId");
    if ($meetingCheck->num_rows === 0) {
        jsonResponse(['error' => 'Meeting not found'], 404);
    }
    
    // Look up profile by email
    $profileResult = $db->query("SELECT id FROM profiles WHERE email = '$email'");
    
    if ($profileResult->num_rows === 0) {
        // Profile doesn't exist — tell client to create one first
        jsonResponse([
            'error' => 'Profile not found for this email. Please create a profile first.',
            'profile_required' => true
        ], 404);
    }
    
    $profileId = intval($profileResult->fetch_assoc()['id']);
    
    // Check if already recorded
    $check = $db->query(
        "SELECT id FROM attendance WHERE profile_id = $profileId AND meeting_id = $meetingId"
    );
    if ($check->num_rows > 0) {
        jsonResponse(['message' => 'Attendance already recorded', 'duplicate' => true]);
    }
    
    // Record attendance
    $stmt = $db->prepare("INSERT INTO attendance (profile_id, meeting_id) VALUES (?, ?)");
    $stmt->bind_param('ii', $profileId, $meetingId);
    
    if ($stmt->execute()) {
        jsonResponse(['message' => 'Attendance recorded', 'id' => $stmt->insert_id], 201);
    } else {
        jsonResponse(['error' => 'Failed to record attendance: ' . $stmt->error], 500);
    }
}
