<?php
require_once __DIR__ . '/event_helpers.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$event = ['event_name'=>'','event_date'=>'','venue'=>'','category'=>'General','status'=>'open','poster_path'=>null];
if ($id) {
    $stmt=$conn->prepare('SELECT event_id,event_name,event_date,venue,category,status,poster_path FROM events WHERE event_id=?');
    $stmt->bind_param('i',$id); $stmt->execute(); $found=$stmt->get_result()->fetch_assoc();
    if (!$found) { eventFlash('error','Event not found.'); header('Location: events.php'); exit; }
    $event=$found;
}
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    requireEventCsrf();
    $name=trim($_POST['event_name']??''); $date=trim($_POST['event_date']??''); $venue=trim($_POST['venue']??'');
    $category=trim($_POST['category']??'General'); $status=$_POST['status']??'open';
    if ($name==='' || mb_strlen($name)>120) $errors[]='Event name is required and must be at most 120 characters.';
    $d=DateTime::createFromFormat('!Y-m-d',$date);
    if (!$d || $d->format('Y-m-d')!==$date) $errors[]='Enter a valid event date.';
    if ($venue==='' || mb_strlen($venue)>120) $errors[]='Venue is required and must be at most 120 characters.';
    if ($category==='' || mb_strlen($category)>80) $errors[]='Category is required and must be at most 80 characters.';
    if (!in_array($status,['open','closed'],true)) $errors[]='Select a valid event status.';
    $newPoster=null;
    if (!$errors) {
        try { $newPoster=saveEventPoster($_FILES['poster']??['error'=>UPLOAD_ERR_NO_FILE]); }
        catch (RuntimeException $ex) { $errors[]=$ex->getMessage(); }
    }
    if (!$errors) {
        $oldPoster=$event['poster_path'];
        try {
            if ($id) {
                if ($newPoster) $poster=$newPoster; else $poster=$oldPoster;
                $stmt=$conn->prepare('UPDATE events SET event_name=?,event_date=?,venue=?,category=?,status=?,poster_path=? WHERE event_id=?');
                $stmt->bind_param('ssssssi',$name,$date,$venue,$category,$status,$poster,$id); $stmt->execute();
                if ($newPoster) removeEventPoster($oldPoster);
                eventFlash('success','Event updated successfully.');
            } else {
                $stmt=$conn->prepare('INSERT INTO events (event_name,event_date,venue,category,status,poster_path) VALUES (?,?,?,?,?,?)');
                $stmt->bind_param('ssssss',$name,$date,$venue,$category,$status,$newPoster); $stmt->execute();
                eventFlash('success','Event added successfully.');
            }
            header('Location: events.php'); exit;
        } catch (Throwable $ex) {
            if ($newPoster) removeEventPoster($newPoster);
            error_log($ex->getMessage()); $errors[]='Could not save the event. Check that the Practical 12 database migration has been applied.';
        }
    }
    $event=array_merge($event,['event_name'=>$name,'event_date'=>$date,'venue'=>$venue,'category'=>$category,'status'=>$status]);
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $id?'Edit':'Add' ?> Event - StudentHub</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{background:#f3f6fb}.card{max-width:760px;margin:35px auto}.alert-error{background:#ffe0e0;color:#991b1b;padding:12px;border-radius:6px}</style></head><body><main class="container"><div class="card shadow-sm"><div class="card-body p-4"><h1><?= $id?'Edit Event':'Add Event' ?></h1><p class="text-secondary">Fields marked required must be completed.</p>
<?php if($errors): ?><div class="alert-error"><ul class="mb-0"><?php foreach($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_events']) ?>"><div class="mb-3"><label class="form-label" for="event_name">Event name</label><input class="form-control" id="event_name" name="event_name" maxlength="120" required value="<?= h($event['event_name']) ?>"></div><div class="mb-3"><label class="form-label" for="event_date">Event date</label><input class="form-control" type="date" id="event_date" name="event_date" required value="<?= h($event['event_date']) ?>"></div><div class="mb-3"><label class="form-label" for="venue">Venue</label><input class="form-control" id="venue" name="venue" maxlength="120" required value="<?= h($event['venue']) ?>"></div><div class="mb-3"><label class="form-label" for="category">Category</label><input class="form-control" id="category" name="category" maxlength="80" required value="<?= h($event['category']) ?>"></div><div class="mb-3"><label class="form-label" for="status">Event status</label><select class="form-select" id="status" name="status"><option value="open" <?= $event['status']==='open'?'selected':'' ?>>Open</option><option value="closed" <?= $event['status']==='closed'?'selected':'' ?>>Closed</option></select></div><div class="mb-3"><label class="form-label" for="poster">Poster (JPG, PNG, WebP; max 2 MB)</label><input class="form-control" type="file" id="poster" name="poster" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">Leave blank to keep the current poster when editing.</div><?php if($event['poster_path'] && is_file(__DIR__.'/'.$event['poster_path'])): ?><p class="mt-2">Current poster:</p><img src="<?= h($event['poster_path']) ?>" alt="Current poster" style="max-width:180px;max-height:180px;object-fit:contain"><?php endif; ?></div><button class="btn btn-primary" type="submit"><?= $id?'Save Changes':'Add Event' ?></button> <a class="btn btn-outline-secondary" href="events.php">Cancel</a></form></div></div></main></body></html>
