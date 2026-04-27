<?php
/**
 * AMAT - Export to Google Sheets API
 * 
 * POST /api/export.php  — Export meeting attendance to Google Sheets
 *   Body: { "meeting_id": 1 }
 *   Optional: { "meeting_id": 1, "sheet_id": "your-google-sheet-id" }
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/google_sheets_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['meeting_id'])) {
    jsonResponse(['error' => 'meeting_id is required'], 400);
}

$db = getDB();
$meetingId = intval($input['meeting_id']);

// Get meeting info
$meetingResult = $db->query("SELECT * FROM meetings WHERE id = $meetingId");
if ($meetingResult->num_rows === 0) {
    jsonResponse(['error' => 'Meeting not found'], 404);
}
$meeting = $meetingResult->fetch_assoc();

// Get attendance with profile data
$result = $db->query(
    "SELECT p.name, p.email, p.age_group, p.disability, p.media_consent, 
            p.department, p.sign, a.checked_in_at
     FROM attendance a 
     JOIN profiles p ON a.profile_id = p.id 
     WHERE a.meeting_id = $meetingId 
     ORDER BY a.checked_in_at ASC"
);

$rows = [];
// Header row
$rows[] = [
    'No.',
    'Name',
    'Email',
    'Age Group',
    'Disability',
    'Media Consent',
    'Department',
    'Sign',
    'Checked In At'
];

$counter = 1;
while ($row = $result->fetch_assoc()) {
    $rows[] = [
        $counter++,
        $row['name'],
        $row['email'],
        $row['age_group'] === 'under_35' ? 'Under 35' : 'Over 35',
        ucfirst($row['disability']),
        ucfirst($row['media_consent']),
        str_replace('_', ' ', ucwords($row['department'], '_')),
        $row['sign'],
        $row['checked_in_at']
    ];
}

// Export to Google Sheets
$sheetId = $input['sheet_id'] ?? GOOGLE_SHEET_ID;

if (empty($sheetId)) {
    // If no sheet ID, return CSV-formatted data instead
    jsonResponse([
        'message' => 'No Google Sheet ID configured. Returning data as JSON.',
        'meeting' => $meeting,
        'data' => $rows,
        'count' => count($rows) - 1,
        'hint' => 'Set GOOGLE_SHEET_ID in config.php or pass sheet_id in request body'
    ]);
}

try {
    $sheetTitle = $meeting['title'] . ' - ' . date('Y-m-d', strtotime($meeting['meeting_date']));
    $result = exportToGoogleSheets($sheetId, $sheetTitle, $rows);
    
    jsonResponse([
        'message' => 'Exported to Google Sheets successfully',
        'meeting' => $meeting,
        'rows_exported' => count($rows) - 1,
        'sheet_url' => "https://docs.google.com/spreadsheets/d/$sheetId"
    ]);
} catch (Exception $e) {
    jsonResponse(['error' => 'Google Sheets export failed: ' . $e->getMessage()], 500);
}
