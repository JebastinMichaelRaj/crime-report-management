<?php
require_once 'includes/bootstrap.php';
require_login(['admin']);
$rows = db()->query('SELECT a.*, u.name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 200')->fetchAll();
$title = 'Audit log'; include 'includes/header.php'; ?>
<h1>Audit log</h1><p class="muted">The 200 most recent actions across the system.</p>
<section class="card"><div class="scroll"><table><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['name'] ?? 'Guest') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['details']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?></table></div></section>
<?php include 'includes/footer.php';
