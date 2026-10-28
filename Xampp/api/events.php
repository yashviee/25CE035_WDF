<?php
// Practical 13: JSON API for event CRUD. Uses the existing StudentHub database.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function apiResponse(int $status, bool $success, string $message, $data = null): void {
    http_response_code($status);
    $response = ['success' => $success, 'message' => $message];
    if ($data !== null) $response['data'] = $data;
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['user_id'])) apiResponse(401, false, 'Please log in to use the events API.');
if (($_SESSION['role'] ?? '') !== 'admin') apiResponse(403, false, 'Administrator access is required.');

require_once __DIR__ . '/../db_mysqli.php';

function cleanText($value): string {
    return is_string($value) ? trim($value) : '';
}
function validDate(string $date): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
function eventById(mysqli $conn, int $id): ?array {
    $stmt = $conn->prepare('SELECT event_id, event_name, event_date, venue, category, status FROM events WHERE event_id = ?');
    $stmt->bind_param('i', $id); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $search = trim((string)($_GET['search'] ?? ''));
        if (mb_strlen($search) > 100) apiResponse(400, false, 'Search must be 100 characters or fewer.');
        if ($search !== '') {
            $like = '%' . $search . '%';
            $stmt = $conn->prepare("SELECT event_id,event_name,event_date,venue,category,status FROM events WHERE event_name LIKE ? OR venue LIKE ? OR category LIKE ? ORDER BY event_date DESC,event_id DESC");
            $stmt->bind_param('sss', $like, $like, $like);
        } else {
            $stmt = $conn->prepare('SELECT event_id,event_name,event_date,venue,category,status FROM events ORDER BY event_date DESC,event_id DESC');
        }
        $stmt->execute(); $result = $stmt->get_result(); $events = [];
        while ($row = $result->fetch_assoc()) { $row['event_id'] = (int)$row['event_id']; $events[] = $row; }
        apiResponse(200, true, 'Events loaded.', $events);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        apiResponse(405, false, 'Method not allowed. Use GET or POST.');
    }
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) apiResponse(400, false, 'Request body must contain valid JSON.');
    $action = $input['action'] ?? '';
    if (!is_string($action) || !in_array($action, ['create','update','delete'], true)) apiResponse(400, false, 'Action must be create, update or delete.');

    if ($action === 'delete') {
        $id = filter_var($input['event_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) apiResponse(400, false, 'A valid event ID is required.');
        if (!eventById($conn, (int)$id)) apiResponse(404, false, 'Event not found.');
        $stmt = $conn->prepare('DELETE FROM events WHERE event_id = ?'); $stmt->bind_param('i', $id); $stmt->execute();
        apiResponse(200, true, 'Event deleted successfully.');
    }

    $name = cleanText($input['event_name'] ?? null);
    $date = cleanText($input['event_date'] ?? null);
    $venue = cleanText($input['venue'] ?? null);
    $category = cleanText($input['category'] ?? 'General');
    $status = $input['status'] ?? 'open';
    if ($name === '' || $date === '' || $venue === '') apiResponse(422, false, 'Event name, date and venue are required.');
    if (mb_strlen($name) > 120) apiResponse(422, false, 'Event name must be 120 characters or fewer.');
    if (mb_strlen($venue) > 120) apiResponse(422, false, 'Venue must be 120 characters or fewer.');
    if ($category === '') $category = 'General';
    if (mb_strlen($category) > 80) apiResponse(422, false, 'Category must be 80 characters or fewer.');
    if (!validDate($date)) apiResponse(422, false, 'Please provide a valid date in YYYY-MM-DD format.');
    if (!is_string($status) || !in_array($status, ['open','closed'], true)) apiResponse(422, false, 'Status must be open or closed.');

    if ($action === 'create') {
        $stmt = $conn->prepare('INSERT INTO events (event_name,event_date,venue,category,status) VALUES (?,?,?,?,?)');
        $stmt->bind_param('sssss', $name, $date, $venue, $category, $status); $stmt->execute();
        $newId = (int)$conn->insert_id;
        apiResponse(201, true, 'Event added successfully.', eventById($conn, $newId));
    }

    $id = filter_var($input['event_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) apiResponse(400, false, 'A valid event ID is required for update.');
    if (!eventById($conn, (int)$id)) apiResponse(404, false, 'Event not found.');
    $stmt = $conn->prepare('UPDATE events SET event_name=?,event_date=?,venue=?,category=?,status=? WHERE event_id=?');
    $stmt->bind_param('sssssi', $name, $date, $venue, $category, $status, $id); $stmt->execute();
    apiResponse(200, true, 'Event updated successfully.', eventById($conn, (int)$id));
} catch (Throwable $e) {
    error_log('Practical 13 events API error: ' . $e->getMessage());
    apiResponse(500, false, 'Server error while processing the event request. Check the PHP error log.');
}
