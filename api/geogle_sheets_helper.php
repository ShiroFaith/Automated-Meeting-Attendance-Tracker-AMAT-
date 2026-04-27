<?php
/**
 * AMAT - Google Sheets API Helper
 * Uses Google Sheets API v4 with Service Account authentication
 * 
 * SETUP:
 * 1. Go to https://console.cloud.google.com/
 * 2. Create a project (or select existing)
 * 3. Enable "Google Sheets API"
 * 4. Create a Service Account (APIs & Services > Credentials > Create Credentials > Service Account)
 * 5. Create a JSON key for the service account and save as google-credentials.json in project root
 * 6. Share your Google Sheet with the service account email (found in the JSON file)
 */

/**
 * Get Google API access token using service account credentials
 */
function getGoogleAccessToken() {
    $credPath = GOOGLE_CREDENTIALS_PATH;
    
    if (!file_exists($credPath)) {
        throw new Exception(
            'Google credentials file not found. ' .
            'Download your service account JSON key and save it as google-credentials.json in the project root. ' .
            'See README.md for setup instructions.'
        );
    }
    
    $creds = json_decode(file_get_contents($credPath), true);
    
    if (!$creds || empty($creds['client_email']) || empty($creds['private_key'])) {
        throw new Exception('Invalid Google credentials file format.');
    }
    
    // Create JWT
    $header = base64url_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    
    $now = time();
    $claimSet = base64url_encode(json_encode([
        'iss' => $creds['client_email'],
        'scope' => 'https://www.googleapis.com/auth/spreadsheets',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now
    ]));
    
    $signatureInput = "$header.$claimSet";
    
    openssl_sign($signatureInput, $signature, $creds['private_key'], 'SHA256');
    $jwt = "$signatureInput." . base64url_encode($signature);
    
    // Exchange JWT for access token
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        ])
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception("Failed to get Google access token. HTTP $httpCode: $response");
    }
    
    $tokenData = json_decode($response, true);
    
    if (empty($tokenData['access_token'])) {
        throw new Exception('No access token in Google response.');
    }
    
    return $tokenData['access_token'];
}

/**
 * Export data to a Google Sheet
 * Creates a new sheet tab within the spreadsheet
 * 
 * @param string $spreadsheetId The Google Sheet ID
 * @param string $sheetTitle    Title for the new sheet tab
 * @param array  $rows          Array of rows, each row is an array of cell values
 */
function exportToGoogleSheets($spreadsheetId, $sheetTitle, $rows) {
    $accessToken = getGoogleAccessToken();
    $baseUrl = "https://sheets.googleapis.com/v4/spreadsheets/$spreadsheetId";
    
    // Step 1: Add a new sheet tab
    $addSheetRequest = [
        'requests' => [
            [
                'addSheet' => [
                    'properties' => [
                        'title' => $sheetTitle
                    ]
                ]
            ]
        ]
    ];
    
    $ch = curl_init("$baseUrl:batchUpdate");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $accessToken",
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($addSheetRequest)
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // If sheet name already exists, append timestamp
    if ($httpCode !== 200) {
        $sheetTitle .= ' (' . date('H-i-s') . ')';
        $addSheetRequest['requests'][0]['addSheet']['properties']['title'] = $sheetTitle;
        
        $ch = curl_init("$baseUrl:batchUpdate");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $accessToken",
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($addSheetRequest)
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to create sheet tab. HTTP $httpCode: $response");
        }
    }
    
    // Step 2: Write data to the new sheet
    $range = urlencode("$sheetTitle!A1");
    $writeUrl = "$baseUrl/values/$range?valueInputOption=USER_ENTERED";
    
    $ch = curl_init($writeUrl);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $accessToken",
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'values' => $rows
        ])
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception("Failed to write data to sheet. HTTP $httpCode: $response");
    }
    
    return json_decode($response, true);
}

/**
 * Base64 URL-safe encoding
 */
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
