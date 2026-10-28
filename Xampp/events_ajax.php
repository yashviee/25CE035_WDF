<?php
require_once __DIR__ . '/auth.php';
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Admin access required.');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>StudentHub AJAX Events</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f3f6fb}.wrap{max-width:1100px;margin:32px auto}.panel{background:#fff;border-radius:14px;padding:24px;box-shadow:0 4px 18px #0f172a12}.table td,.table th{vertical-align:middle}.muted{color:#64748b}.status-line{min-height:24px}.btn-space{margin-right:4px}
</style>
</head>
<body>
<main class="container wrap">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h2 mb-1">AJAX Event CRUD</h1><p class="muted mb-0">Create, view, edit and delete events without a full page reload.</p></div>
  <a class="btn btn-outline-secondary" href="admin_dashboard.php">Back to Dashboard</a>
 </div>
 <div class="panel mb-4">
  <h2 class="h5" id="formHeading">Add Event</h2>
  <div id="message" class="status-line" role="status" aria-live="polite"></div>
  <form id="eventForm" novalidate>
   <input type="hidden" id="event_id" name="event_id">
   <div class="row g-3">
    <div class="col-md-6"><label for="event_name" class="form-label">Event name *</label><input class="form-control" id="event_name" maxlength="120" required></div>
    <div class="col-md-6"><label for="event_date" class="form-label">Event date *</label><input type="date" class="form-control" id="event_date" required></div>
    <div class="col-md-6"><label for="venue" class="form-label">Venue *</label><input class="form-control" id="venue" maxlength="120" required></div>
    <div class="col-md-3"><label for="category" class="form-label">Category</label><input class="form-control" id="category" maxlength="80" value="General"></div>
    <div class="col-md-3"><label for="status" class="form-label">Status</label><select class="form-select" id="status"><option value="open">Open</option><option value="closed">Closed</option></select></div>
   </div>
   <div class="mt-3 d-flex gap-2"><button class="btn btn-primary" id="saveBtn" type="submit">Save Event</button><button class="btn btn-outline-secondary d-none" id="cancelBtn" type="button">Cancel Edit</button></div>
  </form>
 </div>
 <div class="panel">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 mb-0">Events</h2><div style="max-width:360px;width:100%"><label for="search" class="visually-hidden">Search events</label><input id="search" class="form-control" placeholder="Search name, venue or category…"></div></div>
  <div id="loading" class="text-secondary mb-2" hidden>Loading events…</div>
  <div class="table-responsive"><table class="table table-striped table-hover"><thead class="table-dark"><tr><th>ID</th><th>Event</th><th>Date</th><th>Venue</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead><tbody id="eventRows"><tr><td colspan="7" class="text-center text-secondary">Events will load here.</td></tr></tbody></table></div>
  <p class="small muted mb-0">This page uses Fetch API and a PHP JSON endpoint. Use the browser Developer Tools → Network tab to view requests and JSON responses.</p>
 </div>
</main>
<script>
const API_URL = 'api/events.php';
const form = document.getElementById('eventForm');
const rows = document.getElementById('eventRows');
const messageBox = document.getElementById('message');
const loading = document.getElementById('loading');
const saveBtn = document.getElementById('saveBtn');
const cancelBtn = document.getElementById('cancelBtn');
const searchInput = document.getElementById('search');
let searchTimer;
let requestInProgress = false;

function showMessage(text, type='info') {
  messageBox.replaceChildren();
  if (!text) return;
  const div = document.createElement('div');
  div.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} py-2 mb-2`;
  div.textContent = text;
  messageBox.appendChild(div);
}
async function requestJSON(url, options={}) {
  const response = await fetch(url, options);
  let payload;
  try { payload = await response.json(); }
  catch { throw new Error(`Server returned invalid JSON (HTTP ${response.status}). Check PHP errors.`); }
  if (!response.ok || payload.success !== true) {
    throw new Error(payload.message || `Request failed (HTTP ${response.status}).`);
  }
  return payload;
}
function cell(text) {
  const td = document.createElement('td');
  td.textContent = text ?? '';
  return td;
}
function renderEvents(events) {
  rows.replaceChildren();
  if (!events.length) {
    const tr = document.createElement('tr'); const td = cell('No events found.'); td.colSpan = 7; td.className='text-center text-secondary p-4'; tr.appendChild(td); rows.appendChild(tr); return;
  }
  for (const event of events) {
    const tr = document.createElement('tr');
    tr.append(cell(String(event.event_id)), cell(event.event_name), cell(event.event_date), cell(event.venue), cell(event.category || 'General'));
    const statusTd = document.createElement('td'); const badge = document.createElement('span');
    badge.className = `badge ${event.status === 'open' ? 'text-bg-success' : 'text-bg-secondary'}`;
    badge.textContent = event.status === 'open' ? 'Open' : 'Closed'; statusTd.appendChild(badge); tr.appendChild(statusTd);
    const actions = document.createElement('td'); actions.className = 'text-nowrap';
    const edit = document.createElement('button'); edit.type='button'; edit.className='btn btn-sm btn-outline-primary btn-space'; edit.textContent='Edit'; edit.addEventListener('click', () => startEdit(event));
    const del = document.createElement('button'); del.type='button'; del.className='btn btn-sm btn-outline-danger'; del.textContent='Delete'; del.addEventListener('click', () => deleteEvent(event.event_id, event.event_name));
    actions.append(edit, del); tr.appendChild(actions); rows.appendChild(tr);
  }
}
async function loadEvents() {
  loading.hidden = false;
  try {
    const query = new URLSearchParams();
    if (searchInput.value.trim()) query.set('search', searchInput.value.trim());
    const payload = await requestJSON(`${API_URL}${query.size ? '?' + query.toString() : ''}`);
    renderEvents(payload.data);
  } catch (error) { showMessage(error.message, 'error'); }
  finally { loading.hidden = true; }
}
function startEdit(event) {
  document.getElementById('event_id').value = event.event_id;
  document.getElementById('event_name').value = event.event_name;
  document.getElementById('event_date').value = event.event_date;
  document.getElementById('venue').value = event.venue;
  document.getElementById('category').value = event.category || 'General';
  document.getElementById('status').value = event.status || 'open';
  document.getElementById('formHeading').textContent = `Edit Event #${event.event_id}`;
  saveBtn.textContent = 'Update Event'; cancelBtn.classList.remove('d-none');
  form.scrollIntoView({behavior:'smooth', block:'start'});
}
function resetForm() {
  form.reset(); document.getElementById('event_id').value = '';
  document.getElementById('category').value = 'General';
  document.getElementById('status').value = 'open';
  document.getElementById('formHeading').textContent = 'Add Event';
  saveBtn.textContent = 'Save Event'; cancelBtn.classList.add('d-none');
}
cancelBtn.addEventListener('click', () => { resetForm(); showMessage('Edit cancelled.'); });
form.addEventListener('submit', async (event) => {
  event.preventDefault(); if (requestInProgress) return;
  const eventName = document.getElementById('event_name').value.trim();
  const eventDate = document.getElementById('event_date').value;
  const venue = document.getElementById('venue').value.trim();
  const category = document.getElementById('category').value.trim() || 'General';
  const status = document.getElementById('status').value;
  if (!eventName || !eventDate || !venue) { showMessage('Please fill in event name, date and venue.', 'error'); return; }
  if (eventName.length > 120 || venue.length > 120 || category.length > 80) { showMessage('Please check field lengths: name/venue up to 120 characters, category up to 80.', 'error'); return; }
  const id = document.getElementById('event_id').value;
  const data = { action: id ? 'update' : 'create', event_name:eventName, event_date:eventDate, venue, category, status };
  if (id) data.event_id = Number(id);
  requestInProgress = true; saveBtn.disabled = true; saveBtn.textContent = id ? 'Updating…' : 'Saving…'; showMessage('Saving event…');
  try { const result = await requestJSON(API_URL, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(data)}); showMessage(result.message, 'success'); resetForm(); await loadEvents(); }
  catch (error) { showMessage(error.message, 'error'); }
  finally { requestInProgress = false; saveBtn.disabled = false; saveBtn.textContent = document.getElementById('event_id').value ? 'Update Event' : 'Save Event'; }
});
async function deleteEvent(id, name) {
  if (!confirm(`Delete “${name}” (ID ${id})?`)) return;
  showMessage('Deleting event…');
  try { const result = await requestJSON(API_URL, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({action:'delete', event_id:Number(id)})}); showMessage(result.message, 'success'); await loadEvents(); }
  catch (error) { showMessage(error.message, 'error'); }
}
searchInput.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(loadEvents, 300); });
loadEvents();
</script>
</body>
</html>
