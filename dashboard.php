<?php
require_once 'includes/bootstrap.php';
$u = require_login();
[$w, $p] = scope();
$st = db()->prepare("SELECT status, COUNT(*) n FROM complaints c WHERE $w GROUP BY status"); $st->execute($p);
$byStatus = array_fill_keys(array_keys(STATUSES), 0);
foreach ($st->fetchAll() as $r) $byStatus[$r['status']] = (int)$r['n'];
$ct = db()->prepare("SELECT category, COUNT(*) n FROM complaints c WHERE $w GROUP BY category ORDER BY n DESC"); $ct->execute($p);
$cats = $ct->fetchAll();
$mt = db()->prepare("SELECT DATE_FORMAT(created_at,'%b %Y') m, COUNT(*) n FROM complaints c WHERE $w AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY YEAR(created_at), MONTH(created_at), m ORDER BY YEAR(created_at), MONTH(created_at)"); $mt->execute($p);
$months = $mt->fetchAll();
$rc = db()->prepare("SELECT c.*, o.name officer FROM complaints c LEFT JOIN users o ON o.id=c.assigned_to WHERE $w ORDER BY c.created_at DESC LIMIT 6"); $rc->execute($p);
$recent = $rc->fetchAll();
$total = array_sum($byStatus); $open = $byStatus['submitted'] + $byStatus['under_review'] + $byStatus['investigating'];
$rate = $total ? round(100 * ($byStatus['resolved'] + $byStatus['closed']) / $total) : 0;
$title = 'Dashboard'; include 'includes/header.php'; ?>
<h1>Dashboard</h1>
<div class="stats">
  <div class="stat"><b><?= $total ?></b>Total complaints</div>
  <div class="stat"><b><?= $open ?></b>Open cases</div>
  <div class="stat"><b><?= $byStatus['investigating'] ?></b>Under investigation</div>
  <div class="stat"><b><?= $rate ?>%</b>Resolution rate</div>
</div>
<div class="grid2">
  <section class="card"><h2>Complaints by category</h2><canvas id="cat" height="170"></canvas></section>
  <section class="card"><h2>Complaints per month</h2><canvas id="mon" height="170"></canvas></section>
</div>
<section class="card"><h2>Recent complaints</h2>
<?php if (!$recent): ?><p class="muted">No complaints yet.<?= $u['role']==='citizen' ? ' <a href="complaint_new.php">File your first complaint</a>.' : '' ?></p><?php else: ?>
<div class="scroll"><table><tr><th>Reference</th><th>Title</th><th>Priority</th><th>Status</th><th>Officer</th><th>Filed</th></tr>
<?php foreach ($recent as $r): ?><tr>
<td><a href="complaint_view.php?id=<?= $r['id'] ?>"><?= e($r['ref_no']) ?></a></td><td><?= e($r['title']) ?></td>
<td><?= prio($r['priority']) ?></td><td><?= badge($r['status']) ?></td><td><?= e($r['officer'] ?? 'Unassigned') ?></td>
<td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?></section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const ink = '#1F4E79';
new Chart(document.getElementById('cat'), {type:'bar', data:{labels:<?= json_encode(array_column($cats,'category')) ?>, datasets:[{data:<?= json_encode(array_map('intval', array_column($cats,'n'))) ?>, backgroundColor:ink}]}, options:{indexAxis:'y', plugins:{legend:{display:false}}, scales:{x:{ticks:{precision:0}}}}});
new Chart(document.getElementById('mon'), {type:'line', data:{labels:<?= json_encode(array_column($months,'m')) ?>, datasets:[{data:<?= json_encode(array_map('intval', array_column($months,'n'))) ?>, borderColor:'#B3561E', backgroundColor:'#B3561E22', fill:true, tension:.3}]}, options:{plugins:{legend:{display:false}}, scales:{y:{ticks:{precision:0}, beginAtZero:true}}}});
</script>
<?php include 'includes/footer.php';
