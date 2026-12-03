<?php
require_once 'includes/bootstrap.php';
$me = require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $n = 0;
    foreach (db()->query('SELECT id FROM complaints WHERE assigned_to IS NULL AND status IN (' . OPEN_STATUSES . ') ORDER BY FIELD(priority,"critical","high","medium","low"), created_at')->fetchAll() as $r)
        if (auto_assign((int)$r['id'], $me['id'])) $n++;
    audit('balance_all', "$n cases assigned"); flash("$n unassigned case(s) were assigned by workload."); redirect('workload.php');
}
$rows = db()->query("SELECT u.name, u.badge_no, s.name station,
  SUM(k.id IS NOT NULL AND k.status IN (" . OPEN_STATUSES . ")) open_cases,
  COALESCE(SUM(CASE WHEN k.status IN (" . OPEN_STATUSES . ") THEN CASE k.priority WHEN 'critical' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END END),0) score,
  SUM(k.status IN ('resolved','closed')) done
  FROM users u LEFT JOIN stations s ON s.id=u.station_id LEFT JOIN complaints k ON k.assigned_to=u.id
  WHERE u.role='officer' AND u.active=1 GROUP BY u.id,u.name,u.badge_no,s.name ORDER BY s.name, score")->fetchAll();
$pool = (int)db()->query('SELECT COUNT(*) n FROM complaints WHERE assigned_to IS NULL AND status IN (' . OPEN_STATUSES . ')')->fetch()['n'];
$max = max(1, ...array_map(fn($r) => (int)$r['score'], $rows ?: [['score' => 1]]));
$title = 'Officer workload'; include 'includes/header.php'; ?>
<h1>Officer workload</h1>
<p class="muted">Load score counts open cases by priority: critical 4, high 3, medium 2, low 1. New cases go to the officer with the lowest score at that station.</p>
<section class="card"><form method="post" class="inline"><?= csrf_field() ?><span><b><?= $pool ?></b> unassigned open case(s)</span><button class="btn sm" <?= $pool ? '' : 'disabled' ?>>Assign all by workload</button></form></section>
<section class="card"><div class="scroll"><table><tr><th>Officer</th><th>Station</th><th>Open cases</th><th>Load</th><th>Closed or resolved</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?> <?= $r['badge_no'] ? '<span class="muted">(' . e($r['badge_no']) . ')</span>' : '' ?></td><td><?= e($r['station'] ?? '-') ?></td><td><?= (int)$r['open_cases'] ?></td>
<td style="min-width:160px"><div style="display:flex;gap:8px;align-items:center"><i style="display:block;height:12px;width:<?= (int)(100 * $r['score'] / $max) ?>px;background:var(--blue)"></i><?= (int)$r['score'] ?></div></td><td><?= (int)$r['done'] ?></td></tr><?php endforeach; ?></table></div></section>
<?php include 'includes/footer.php';
