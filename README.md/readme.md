# AMAT - Automated Meeting Attendance Tracker

PHP/MySQL backend for tracking meeting attendance and exporting to Google Sheets.

## Setup (XAMPP)

### 1. Install XAMPP
Download from [https://www.apachefriends.org/](https://www.apachefriends.org/)

### 2. Place Project Files
Copy this entire `amat-backend` folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\amat-backend\
```

### 3. Create the Database
1. Start Apache and MySQL from the XAMPP Control Panel
2. Open phpMyAdmin: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
3. Click "Import" tab → choose `database.sql` → click "Go"

### 4. Test the API
Base URL: `http://localhost/amat-backend/api/`

## API Endpoints

### Profiles
| Method | URL | Description |
|--------|-----|-------------|
| `POST` | `/api/profile.php` | Create profile |
| `GET` | `/api/profile.php` | List all profiles |
| `GET` | `/api/profile.php?email=X` | Get profile by email |
| `GET` | `/api/profile.php?id=X` | Get profile by ID |
| `PUT` | `/api/profile.php` | Update profile |

**Create Profile Example:**
```json
POST /api/profile.php
{
    "name": "John Doe",
    "email": "john@example.com",
    "age_group": "under_35",
    "disability": "no",
    "media_consent": "yes",
    "department": "marine_fisheries",
    "sign": "JD"
}
```

### Meetings
| Method | URL | Description |
|--------|-----|-------------|
| `POST` | `/api/meeting.php` | Create meeting |
| `GET` | `/api/meeting.php` | List all meetings |
| `GET` | `/api/meeting.php?id=X` | Get meeting by ID |

**Create Meeting Example:**
```json
POST /api/meeting.php
{
    "title": "Monthly Review Q1",
    "platform": "Zoom",
    "meeting_link": "https://zoom.us/j/123456",
    "meeting_date": "2026-04-20 10:00:00"
}
```

### Attendance
| Method | URL | Description |
|--------|-----|-------------|
| `POST` | `/api/attendance.php` | Record attendance |
| `GET` | `/api/attendance.php?meeting_id=X` | List attendees |
| `GET` | `/api/attendance.php?profile_id=X` | List meetings attended |

**Record Attendance Example:**
```json
POST /api/attendance.php
{
    "email": "john@example.com",
    "meeting_id": 1
}
```

### Export to Google Sheets
```json
POST /api/export.php
{
    "meeting_id": 1,
    "sheet_id": "your-google-sheet-id"
}
```

## Google Sheets Setup

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a project → Enable **Google Sheets API**
3. Go to **Credentials** → **Create Credentials** → **Service Account**
4. Create a JSON key → download and save as `google-credentials.json` in this folder
5. Copy the `client_email` from the JSON file
6. Open your Google Sheet → click **Share** → paste the service account email → give **Editor** access
7. Copy the Sheet ID from the URL: `https://docs.google.com/spreadsheets/d/SHEET_ID_HERE/edit`
8. Set `GOOGLE_SHEET_ID` in `config.php`

## Department Values
Use these exact values in the `department` field:
- `legal_services`
- `marine_fisheries`
- `oceanography_and_hydrography`
- `laboratory`
- `maritime`
- `freshwater_fisheries`
- `limnology`
- `freshwater_aquaculture`
- `mariculture`
- `economic_valuation_and_marketing`
- `finance_and_accounting`
- `human_resource_management`
- `administration`
- `information_science`

## File Structure
```
amat-backend/
├── config.php                    # DB config & helpers
├── database.sql                  # MySQL schema
├── google-credentials.json       # (you create this)
├── README.md
└── api/
    ├── profile.php               # Profile CRUD
    ├── meeting.php               # Meeting CRUD
    ├── attendance.php            # Attendance recording
    ├── export.php                # Google Sheets export
    └── google_sheets_helper.php  # Sheets API helper
```
