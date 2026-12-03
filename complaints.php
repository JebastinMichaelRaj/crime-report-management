<?php
require_once 'includes/bootstrap.php';
$u = require_login();
[$w, $p] = scope();
$q = trim($_GET['q'] ?? ''); $s = $_GET['status'] ?? ''; $cat = $_GET['category'] ?? ''; $pr = $_GET['priority'] ?? '';
if ($q !== '') { $w .= ' AND (c.ref_no LIKE ? OR c.title LIKE ? OR c.location LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
if (isset(STATUSES[$s])) { $w .= ' AND c.status=?'; $p[] = $s; }
if (in_array($cat, CATEGORIES, true)) { $w .= ' AND c.category=?'; $p[] = $cat; }
if (in_array($pr, PRIORITIES, true)) { $w .= ' AND c.priority=?'; $p[] = $pr; }
$per = 10; $page = max(1, (int)($_GET['page'] ?? 1));
$cnt = db()->prepare("SELECT COUNT(*) n FROM complaints c WHERE $w"); $cnt->execute($p);
$total = (int)$cnt->fetch()['n']; $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$off = ($page - 1) * $per;
$sql = "SELECT c.*, o.name officer, ci.name citizen FROM complaints c LEFT JOIN users o ON o.id=c.assigned_to JOIN users ci ON ci.id=c.citizen_id
        WHERE $w ORDER BY FIELD(c.priority,'critical','high','medium','low'), c.created_at DESC LIMIT $per OFFSET $off";
$rows = db()->prepare($sql); $rows->execute($p); $rows = $rows->fetchAll();
$qs = fn($pg) => http_build_query(array_merge($_GET, ['page' => $pg]));
$title = $u['role']==='citizen' ? 'My complaints' : 'Case files'; include 'includes/header.php'; ?>
<h1><?= e($title) ?></h1>
<form class="filters card" method="get">
  <input name="q" placeholder="Search reference, title or location" value="<?= e($q) ?>">
  <select name="status"><option value="">All statuses</option><?php foreach (STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $s===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <select name="category"><option value="">All categories</option><?php foreach (CATEGORIES as $c): ?><option <?= $cat===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select>
  <select name="priority"><option value="">All priorities</option><?php foreach (PRIORITIES as $x): ?><option value="<?= $x ?>" <?= $pr===$x?'selected':'' ?>><?= ucfirst($x) ?></option><?php endforeach; ?></select>
  <button class="btn sm">Filter</button><a class="btn ghost sm" href="complaints.php">Clear</a>
</form>
<section class="card"><?php if (!$rows): ?><p class="muted">No complaints match these filters.</p><?php else: ?>
<div class="scroll"><table><tr><th>Reference</th><th>Title</th><th>Category</th><?php if ($u['role']!=='citizen'): ?><th>Citizen</th><?php endif; ?><th>Priority</th><th>Status</th><th>Officer</th><th>Filed</th></tr>
<?php foreach ($rows as $r): ?><tr>
<td><a href="complaint_view.php?id=<?= $r['id'] ?>"><?= e($r['ref_no']) ?></a></td><td><?= e($r['title']) ?></td><td><?= e($r['category']) ?></td>
<?php if ($u['role']!=='citizen'): ?><td><?= e($r['citizen']) ?></td><?php endif; ?>
<td><?= prio($r['priority']) ?></td><td><?= badge($r['status']) ?></td><td><?= e($r['officer'] ?? 'Unassigned') ?></td><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td></tr>
<?php endforeach; ?></table></div>
<div class="pager"><?php if ($page > 1): ?><a href="?<?= e($qs($page-1)) ?>">Previous</a><?php endif; ?>
<span>Page <?= $page ?> of <?= $pages ?> (<?= $total ?> results)</span>
<?php if ($page < $pages): ?><a href="?<?= e($qs($page+1)) ?>">Next</a><?php endif; ?></div><?php endif; ?></section>
<?php include 'includes/footer.php';
