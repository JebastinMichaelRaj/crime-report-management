<?php
require_once 'includes/bootstrap.php';
require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add' && trim($_POST['name']) !== '' && trim($_POST['city']) !== '') {
        db()->prepare('INSERT INTO stations(name,city,address) VALUES(?,?,?)')->execute([trim($_POST['name']), trim($_POST['city']), trim($_POST['address'])]);
        audit('station_added', trim($_POST['name'])); flash('Station added.');
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        db()->prepare('UPDATE stations SET active = 1 - active WHERE id=?')->execute([(int)$_POST['id']]); flash('Station status changed.');
    }
    redirect('stations.php');
}
$rows = db()->query("SELECT s.*, (SELECT COUNT(*) FROM users u WHERE u.station_id=s.id AND u.role='officer') officers,
  (SELECT COUNT(*) FROM complaints c WHERE c.station_id=s.id) complaints FROM stations s ORDER BY s.name")->fetchAll();
$title = 'Stations'; include 'includes/header.php'; ?>
<h1>Police stations</h1>
<section class="card"><h2>Add a station</h2><form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<input name="name" placeholder="Station name" required><input name="city" placeholder="City" required><input name="address" placeholder="Address"><button class="btn sm">Add station</button></form></section>
<section class="card"><div class="scroll"><table><tr><th>Station</th><th>City</th><th>Officers</th><th>Complaints</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['city']) ?></td><td><?= $r['officers'] ?></td><td><?= $r['complaints'] ?></td><td><?= $r['active'] ? 'Active' : 'Closed' ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn ghost sm"><?= $r['active'] ? 'Close' : 'Reopen' ?></button></form></td></tr><?php endforeach; ?></table></div></section>
<?php include 'includes/footer.php';
