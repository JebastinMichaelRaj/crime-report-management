<?php
require_once 'includes/bootstrap.php';
$u = require_login();
$id = (int)($_GET['id'] ?? 0);
[$w, $p] = scope();
$q = db()->prepare("SELECT c.*, ci.name citizen, ci.email citizen_email, ci.phone citizen_phone, o.name officer, st.name station
                    FROM complaints c JOIN users ci ON ci.id=c.citizen_id LEFT JOIN users o ON o.id=c.assigned_to LEFT JOIN stations st ON st.id=c.station_id WHERE c.id=? AND $w");
$q->execute(array_merge([$id], $p));
$c = $q->fetch();
if (!$c) { http_response_code(404); exit('Complaint not found, or you do not have access to it.'); }
$staff = $u['role'] !== 'citizen';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($staff && $act === 'update') {
        $new = $_POST['status'] ?? ''; $note = trim($_POST['note'] ?? ''); $int = isset($_POST['internal']) ? 1 : 0;
        if (!isset(STATUSES[$new]) || $note === '') { flash('Choose a status and write a note.', 'bad'); }
        elseif ($u['role'] === 'officer' && (int)$c['assigned_to'] !== $u['id']) { flash('Take this case before updating it.', 'bad'); }
        else {
            db()->prepare('UPDATE complaints SET status=? WHERE id=?')->execute([$new, $id]);
            db()->prepare('INSERT INTO case_updates(complaint_id,user_id,status_to,note,is_internal) VALUES(?,?,?,?,?)')->execute([$id, $u['id'], $new, $note, $int]);
            audit('status_change', "{$c['ref_no']}: {$c['status']} -> $new"); flash('Case updated.');
            if (!$int) notify((int)$c['citizen_id'], 'Update on ' . $c['ref_no'], 'Status is now ' . STATUSES[$new] . '.', "complaint_view.php?id=$id");
        }
    } elseif ($staff && $act === 'priority' && in_array($_POST['priority'] ?? '', PRIORITIES, true)) {
        db()->prepare('UPDATE complaints SET priority=? WHERE id=?')->execute([$_POST['priority'], $id]);
        audit('priority_change', "{$c['ref_no']} -> {$_POST['priority']}"); flash('Priority changed.');
    } elseif ($act === 'take' && $u['role'] === 'officer' && !$c['assigned_to']) {
        db()->prepare("UPDATE complaints SET assigned_to=?, status='under_review' WHERE id=? AND assigned_to IS NULL")->execute([$u['id'], $id]);
        db()->prepare('INSERT INTO case_updates(complaint_id,user_id,status_to,note) VALUES(?,?,?,?)')->execute([$id, $u['id'], 'under_review', 'Case taken by officer ' . $u['name'] . '.']);
        audit('case_taken', $c['ref_no']); flash('You now own this case.');
        notify((int)$c['citizen_id'], 'Officer assigned', $c['ref_no'] . ' is now under review by ' . $u['name'] . '.', "complaint_view.php?id=$id");
    } elseif ($act === 'assign' && $u['role'] === 'admin') {
        $o = db()->prepare("SELECT id,name FROM users WHERE id=? AND role='officer' AND active=1"); $o->execute([(int)$_POST['officer']]); $o = $o->fetch();
        if ($o) {
            db()->prepare("UPDATE complaints SET assigned_to=?, status=IF(status='submitted','under_review',status) WHERE id=?")->execute([$o['id'], $id]);
            db()->prepare('INSERT INTO case_updates(complaint_id,user_id,status_to,note) VALUES(?,?,?,?)')->execute([$id, $u['id'], $c['status'] === 'submitted' ? 'under_review' : $c['status'], 'Assigned to officer ' . $o['name'] . '.']);
            audit('case_assigned', "{$c['ref_no']} -> {$o['name']}"); flash('Case assigned.');
            notify((int)$o['id'], 'New case assigned', $c['ref_no'] . ' was assigned to you.', "complaint_view.php?id=$id");
            notify((int)$c['citizen_id'], 'Officer assigned', $c['ref_no'] . ' is now under review by ' . $o['name'] . '.', "complaint_view.php?id=$id");
        }
    } elseif ($act === 'autoassign' && $u['role'] === 'admin') {
        $n = auto_assign($id, $u['id']); audit('auto_assign', $c['ref_no']); flash($n ? "Assigned to $n, the officer with the lowest workload." : 'No active officer is available at this station.', $n ? 'ok' : 'bad');
    } elseif ($act === 'evidence' && ($staff || $u['id'] === (int)$c['citizen_id'])) {
        $n = save_evidence($id, $_FILES['evidence'] ?? [], $u['id']);
        audit('evidence_added', "{$c['ref_no']} ($n files)"); flash($n ? "$n file(s) uploaded." : 'No valid files were uploaded. Use JPG, PNG or PDF up to 5 MB.', $n ? 'ok' : 'bad');
    }
    redirect("complaint_view.php?id=$id");
}
$ev = db()->prepare('SELECT * FROM evidence WHERE complaint_id=? ORDER BY created_at'); $ev->execute([$id]); $ev = $ev->fetchAll();
$tl = db()->prepare('SELECT cu.*, us.name, us.role FROM case_updates cu JOIN users us ON us.id=cu.user_id WHERE cu.complaint_id=? ' . ($staff ? '' : 'AND cu.is_internal=0 ') . 'ORDER BY cu.created_at DESC, cu.id DESC');
$tl->execute([$id]); $tl = $tl->fetchAll();
$officers = $u['role'] === 'admin' ? db()->query("SELECT id,name,badge_no FROM users WHERE role='officer' AND active=1 AND station_id=" . (int)$c['station_id'] . " ORDER BY name")->fetchAll() : [];
$title = $c['ref_no']; include 'includes/header.php'; ?>
<p><a href="complaints.php">&larr; Back to list</a> &middot; <a href="report.php?id=<?= $c['id'] ?>">Download PDF report</a></p>
<div class="head"><div><h1><?= e($c['title']) ?></h1><p class="muted">Reference <b><?= e($c['ref_no']) ?></b> &middot; <?= e($c['category']) ?></p></div>
<div><?= badge($c['status']) ?> <?= prio($c['priority']) ?></div></div>
<div class="grid3">
<div>
 <section class="card"><h2>Complaint details</h2>
  <dl><dt>Incident date</dt><dd><?= e(date('d M Y', strtotime($c['incident_date']))) ?></dd>
  <dt>Location</dt><dd><?= e($c['location']) ?></dd>
  <dt>Filed on</dt><dd><?= e(date('d M Y, H:i', strtotime($c['created_at']))) ?></dd>
  <dt>Police station</dt><dd><?= e($c['station'] ?? 'Not set') ?></dd>
  <dt>Assigned officer</dt><dd><?= e($c['officer'] ?? 'Not assigned yet') ?></dd>
  <?php if ($staff): ?><dt>Complainant</dt><dd><?= e($c['citizen']) ?> &middot; <?= e($c['citizen_email']) ?> &middot; <?= e($c['citizen_phone']) ?></dd><?php endif; ?></dl>
  <h3>Description</h3><p class="prewrap"><?= e($c['description']) ?></p>
  <?php if ($c['latitude']): ?><h3>Incident location</h3>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
  <div id="map" style="height:240px;border:1px solid var(--line);border-radius:4px"></div>
  <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>const m=L.map('map').setView([<?= (float)$c['latitude'] ?>,<?= (float)$c['longitude'] ?>],16);L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(m);L.marker([<?= (float)$c['latitude'] ?>,<?= (float)$c['longitude'] ?>]).addTo(m);</script><?php endif; ?></section>
 <section class="card"><h2>Investigation timeline</h2><ol class="timeline">
 <?php foreach ($tl as $t): ?><li><div class="tl-h"><?= badge($t['status_to']) ?> <b><?= e($t['name']) ?></b> <span class="muted">(<?= e($t['role']) ?>) &middot; <?= e(date('d M Y, H:i', strtotime($t['created_at']))) ?></span><?php if ($t['is_internal']): ?> <span class="tag">Internal note</span><?php endif; ?></div>
 <p class="prewrap"><?= e($t['note']) ?></p></li><?php endforeach; ?></ol></section>
</div>
<aside>
 <section class="card"><h2>Evidence</h2>
 <?php if (!$ev): ?><p class="muted">No files attached.</p><?php endif; ?>
 <ul class="files"><?php foreach ($ev as $f): ?><li><a href="download.php?id=<?= $f['id'] ?>"><?= e($f['original_name']) ?></a></li><?php endforeach; ?></ul>
 <?php if (!in_array($c['status'], ['closed', 'rejected'], true)): ?>
 <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="evidence">
 <input type="file" name="evidence[]" multiple accept=".jpg,.jpeg,.png,.pdf" required><button class="btn sm">Upload</button></form><?php endif; ?></section>
 <?php if ($u['role'] === 'officer' && !$c['assigned_to']): ?>
 <section class="card"><h2>Unassigned case</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="take"><button class="btn">Take this case</button></form></section><?php endif; ?>
 <?php if ($u['role'] === 'admin'): ?>
 <section class="card"><h2>Assign officer</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="assign">
 <select name="officer"><?php foreach ($officers as $o): ?><option value="<?= $o['id'] ?>"><?= e($o['name']) ?> <?= $o['badge_no'] ? '(' . e($o['badge_no']) . ')' : '' ?></option><?php endforeach; ?></select>
 <button class="btn sm">Assign</button></form>
 <?php if (!$c['assigned_to']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="autoassign"><button class="btn ghost sm">Auto-assign by workload</button></form><?php endif; ?></section><?php endif; ?>
 <?php if ($staff): ?>
 <section class="card"><h2>Update case</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update">
 <label>Status<select name="status"><?php foreach (STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $c['status']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
 <label>Note<textarea name="note" rows="4" required></textarea></label>
 <label class="chk"><input type="checkbox" name="internal"> Internal note (hidden from the citizen)</label>
 <button class="btn">Save update</button></form>
 <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="priority">
 <label>Priority<select name="priority"><?php foreach (PRIORITIES as $x): ?><option value="<?= $x ?>" <?= $c['priority']===$x?'selected':'' ?>><?= ucfirst($x) ?></option><?php endforeach; ?></select></label>
 <button class="btn ghost sm">Change</button></form></section><?php endif; ?>
</aside></div>
<?php include 'includes/footer.php';
