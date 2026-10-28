<?php
// Shared helpers for the Practical 12 event CRUD pages.
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/db_mysqli.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_events'])) {
    $_SESSION['csrf_events'] = bin2hex(random_bytes(32));
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function requireEventCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_events'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request token. Go back and try again.');
    }
}

function saveEventPoster(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Poster upload failed. Please select the image again.');
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Poster must be smaller than or equal to 2 MB.');
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Invalid uploaded file.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Invalid poster type. Use JPG, PNG, or WebP only.');
    }
    $uploadDir = __DIR__ . '/uploads/events';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Could not create the poster upload directory.');
    }
    // Store random names, not the user-supplied filename.
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
        throw new RuntimeException('Could not save the poster. Check folder permissions.');
    }
    return 'uploads/events/' . $filename;
}

function removeEventPoster(?string $relativePath): void {
    if (!$relativePath || !preg_match('~^uploads/events/[a-f0-9]{32}\.(jpg|png|webp)$~', $relativePath)) return;
    $fullPath = __DIR__ . '/' . $relativePath;
    if (is_file($fullPath)) @unlink($fullPath);
}

function eventFlash(string $type, string $message): void {
    $_SESSION['event_flash'] = ['type' => $type, 'message' => $message];
}
function showEventFlash(): void {
    if (!empty($_SESSION['event_flash'])) {
        $f = $_SESSION['event_flash'];
        $class = ($f['type'] === 'success') ? 'success' : 'error';
        echo '<p class="alert ' . $class . '">' . h($f['message']) . '</p>';
        unset($_SESSION['event_flash']);
    }
}
?>
