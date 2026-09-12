<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';
require_once '../includes/db_connect.php';

$venue = trim($_GET['venue'] ?? '');

if ($venue === '') {
    echo json_encode(['success' => true, 'data' => []]);
    exit;
}

$stmt = $conn->prepare("SELECT id, title, event_date, event_time, status FROM events WHERE venue=? ORDER BY event_date ASC, event_time ASC, title ASC");
$stmt->bind_param('s', $venue);
$stmt->execute();
$result = $stmt->get_result();
$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = [
        'id' => (int)$row['id'],
        'title' => $row['title'],
        'event_date' => $row['event_date'],
        'event_time' => $row['event_time'],
        'status' => $row['status']
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'data' => $events], JSON_UNESCAPED_UNICODE);
