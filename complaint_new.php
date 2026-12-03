<?php
require_once 'includes/bootstrap.php';
$u = require_login(['citizen']);
$err = [];
$stations = db()->query('SELECT id,name,city FROM stations WHERE active=1 ORDER BY city,name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = ['category' => $_POST['category'] ?? '', 'title' => trim($_POST['title'] ?? ''), 'description' => trim($_POST['description'] ?? ''),
          'location' => trim($_POST['location'] ?? ''), 'date' => $_POST['incident_date'] ?? '', 'station' => (int)($_POST['station'] ?? 0)];
    $lat = is_numeric($_POST['lat'] ?? '') ? round((float)$_POST['lat'], 6) : null;
    $lng = is_numeric($_POST['lng'] ?? '') ? round((float)$_POST['lng'], 6) : null;
    if ($lat !== null && ($lat < -90 || $lat > 90 || $lng === null || $lng < -180 || $lng > 180)) { $lat = $lng = null; }
    if (!in_array($d['station'], array_column($stations, 'id'), true)) $err[] = 'Choose the police station for your area.';
    if (!in_array($d['category'], CATEGORIES, true)) $err[] = 'Choose a category.';
    if (mb_strlen($d['title']) < 5) $err[] = 'Give the complaint a title of at least 5 characters.';
    if (mb_strlen($d['description']) < 30) $err[] = 'Describe what happened in at least 30 characters.';
    if ($d['location'] === '') $err[] = 'Enter where the incident happened.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date']) || $d['date'] > date('Y-m-d')) $err[] = 'Enter a valid incident date that is not in the future.';
    if (!$err) {
        $pdo = db(); $pdo->beginTransaction();
        $ref = make_ref();
        $pdo->prepare('INSERT INTO complaints(ref_no,citizen_id,category,title,description,location,incident_date,station_id,latitude,longitude) VALUES(?,?,?,?,?,?,?,?,?,?)')
            ->execute([$ref, $u['id'], $d['category'], $d['title'], $d['description'], $d['location'], $d['date'], $d['station'], $lat, $lng]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO case_updates(complaint_id,user_id,status_to,note) VALUES(?,?,?,?)')
            ->execute([$id, $u['id'], 'submitted', 'Complaint submitted by citizen.']);
        $n = save_evidence($id, $_FILES['evidence'] ?? [], $u['id']);
        $pdo->commit();
        notify($u['id'], 'Complaint received', "Your complaint $ref was registered.", "complaint_view.php?id=$id");
        $assigned = AUTO_ASSIGN ? auto_assign($id, $u['id']) : null;
        if (!$assigned) {
            $off = db()->prepare("SELECT id FROM users WHERE role='officer' AND active=1 AND station_id=?"); $off->execute([$d['station']]);
            foreach ($off->fetchAll() as $o) notify((int)$o['id'], 'New complaint', "$ref is waiting for an officer.", "complaint_view.php?id=$id");
        }
        audit('complaint_filed', "$ref ($n evidence files)");
        flash("Complaint filed. Your reference number is $ref. Keep it to track progress.");
        redirect("complaint_view.php?id=$id");
    }
}
$title = 'File a complaint'; include 'includes/header.php'; ?>
<section class="card"><h1>File a complaint</h1>
<?php foreach ($err as $x): ?><div class="alert bad"><?= e($x) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid2">
<label>Category<select name="category"><?php foreach (CATEGORIES as $c): ?><option <?= ($_POST['category'] ?? '')===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
<label>Date of incident<input type="date" name="incident_date" max="<?= date('Y-m-d') ?>" required value="<?= e($_POST['incident_date'] ?? '') ?>"></label></div>
<label>Title<input name="title" required value="<?= e($_POST['title'] ?? '') ?>"></label>
<label>Location<input name="location" placeholder="Street, area, city" required value="<?= e($_POST['location'] ?? '') ?>"></label>
<label>Police station<select name="station"><?php foreach ($stations as $s): ?><option value="<?= $s['id'] ?>" <?= (int)($_POST['station'] ?? 0)===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?>, <?= e($s['city']) ?></option><?php endforeach; ?></select></label>
<label>Mark the place on the map (optional)</label>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<div id="map" style="height:280px;border:1px solid var(--line);border-radius:4px;margin-bottom:8px"></div>
<input type="hidden" name="lat" id="lat" value="<?= e($_POST['lat'] ?? '') ?>"><input type="hidden" name="lng" id="lng" value="<?= e($_POST['lng'] ?? '') ?>">
<p><button type="button" class="btn ghost sm" id="locate">Use my current location</button> <span class="muted" id="coords">Click the map to drop a pin.</span></p>
<label>What happened<textarea name="description" rows="6" required><?= e($_POST['description'] ?? '') ?></textarea></label>
<label>Evidence (JPG, PNG or PDF, up to 5 MB each)<input type="file" name="evidence[]" multiple accept=".jpg,.jpeg,.png,.pdf"></label>
<button class="btn">Submit complaint</button></form></section>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([20.5937, 78.9629], 5); let pin = null;
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'}).addTo(map);
function setPin(lat, lng, zoom) {
  if (pin) pin.setLatLng([lat, lng]); else pin = L.marker([lat, lng]).addTo(map);
  document.getElementById('lat').value = lat.toFixed(6); document.getElementById('lng').value = lng.toFixed(6);
  document.getElementById('coords').textContent = 'Pin at ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
  if (zoom) map.setView([lat, lng], zoom);
}
map.on('click', e => setPin(e.latlng.lat, e.latlng.lng));
document.getElementById('locate').onclick = () => navigator.geolocation
  ? navigator.geolocation.getCurrentPosition(p => setPin(p.coords.latitude, p.coords.longitude, 16), () => alert('Location access was blocked. Click the map instead.'))
  : alert('Your browser does not support location. Click the map instead.');
const la = parseFloat(document.getElementById('lat').value), ln = parseFloat(document.getElementById('lng').value);
if (!isNaN(la) && !isNaN(ln)) setPin(la, ln, 15);
</script>
<?php include 'includes/footer.php';
