<?php
require_once __DIR__ . '/event_helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: events.php'); exit; }
requireEventCsrf();
$id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
if (!$id) { eventFlash('error','Invalid event ID.'); header('Location: events.php'); exit; }
$stmt=$conn->prepare('SELECT poster_path FROM events WHERE event_id=?'); $stmt->bind_param('i',$id); $stmt->execute(); $event=$stmt->get_result()->fetch_assoc();
if (!$event) { eventFlash('error','Event not found.'); header('Location: events.php'); exit; }
try {
    $stmt=$conn->prepare('DELETE FROM events WHERE event_id=?'); $stmt->bind_param('i',$id); $stmt->execute();
    removeEventPoster($event['poster_path'] ?? null);
    eventFlash('success','Event deleted successfully.');
} catch (Throwable $ex) { error_log($ex->getMessage()); eventFlash('error','Could not delete the event. Check related registration constraints.'); }
header('Location: events.php'); exit;
?>
