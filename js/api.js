const USE_DUMMY = true;

// REGISTER USER
async function registerUser(data) {
  if (USE_DUMMY) {
    return { success: true, user_id: Date.now() };
  }

  const res = await fetch("/api/profile.php", {
    method: "POST",
    body: JSON.stringify(data)
  });
  return res.json();
}

// JOIN MEETING
async function joinMeeting(user_id, meeting_id) {
  if (USE_DUMMY) {
    return { success: true };
  }

  const res = await fetch("/api/attendance.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json"
    },
    body: JSON.stringify({ user_id, meeting_id })
  });
  return res.json();
}

// GET ATTENDANCE
async function getMeetingData(meeting_id) {
  if (USE_DUMMY) {
    return dummyMeeting;
  }

  const res = await fetch(`/api/meeting.php?id=${meeting_id}`);
  return res.json();
}