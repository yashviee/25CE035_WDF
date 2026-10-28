<?php
require_once __DIR__ . '/event_helpers.php';
$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, ['all', 'open', 'closed'], true)) $filter = 'all';
if ($filter === 'all') {
    $stmt = $conn->prepare('SELECT event_id,event_name,event_date,venue,category,status,poster_path FROM events ORDER BY event_date DESC,event_id DESC');
} else {
    $stmt = $conn->prepare('SELECT event_id,event_name,event_date,venue,category,status,poster_path FROM events WHERE status=? ORDER BY event_date DESC,event_id DESC');
    $stmt->bind_param('s', $filter);
}
$stmt->execute(); $events = $stmt->get_result();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Event Management - StudentHub</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:#f3f6fb}.wrap{max-width:1150px;margin:35px auto}.poster{width:80px;height:58px;object-fit:cover;border-radius:6px}.alert{padding:10px 14px;border-radius:6px}.success{background:#d8f5df;color:#14532d}.error{background:#ffe0e0;color:#991b1b}</style></head><body><main class="container wrap"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h1>Event Management</h1><p class="text-secondary mb-0">Manage StudentHub events and posters.</p></div><div><a class="btn btn-primary" href="event_form.php">+ Add Event</a> <a class="btn btn-outline-secondary" href="admin_dashboard.php">Dashboard</a></div></div>
<?php showEventFlash(); ?>
<form class="row g-2 mb-3" method="get"><div class="col-auto"><label class="form-label" for="status">Filter by status</label><select class="form-select" name="status" id="status"><option value="all" <?= $filter==='all'?'selected':'' ?>>All events</option><option value="open" <?= $filter==='open'?'selected':'' ?>>Open</option><option value="closed" <?= $filter==='closed'?'selected':'' ?>>Closed</option></select></div><div class="col-auto align-self-end"><button class="btn btn-outline-primary">Apply filter</button></div></form>
<div class="table-responsive bg-white rounded shadow-sm"><table class="table table-striped table-hover align-middle mb-0"><thead class="table-dark"><tr><th>ID</th><th>Poster</th><th>Event</th><th>Date</th><th>Venue</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if ($events->num_rows === 0): ?><tr><td colspan="8" class="text-center p-4">No events found.</td></tr><?php else: while($e=$events->fetch_assoc()): ?><tr><td><?= (int)$e['event_id'] ?></td><td><?php if($e['poster_path'] && is_file(__DIR__.'/'.$e['poster_path'])): ?><img class="poster" src="<?= h($e['poster_path']) ?>" alt="Event poster"><?php else: ?><span class="text-secondary">No poster</span><?php endif; ?></td><td><?= h($e['event_name']) ?></td><td><?= h($e['event_date']) ?></td><td><?= h($e['venue']) ?></td><td><?= h($e['category']) ?></td><td><span class="badge <?= $e['status']==='open'?'text-bg-success':'text-bg-secondary' ?>"><?= h(ucfirst($e['status'])) ?></span></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="event_form.php?id=<?= (int)$e['event_id'] ?>">Edit</a> <form method="post" action="event_delete.php" class="d-inline" onsubmit="return confirm('Delete this event? This may also remove its registrations.');"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_events']) ?>"><input type="hidden" name="event_id" value="<?= (int)$e['event_id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endwhile; endif; ?>
</tbody></table></div><p class="small text-secondary mt-3">Poster types: JPG, PNG, WebP. Maximum size: 2 MB.</p></main></body></html>
