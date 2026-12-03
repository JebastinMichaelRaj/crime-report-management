<?php
require_once 'includes/bootstrap.php';
$u = require_login();
$q = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50'); $q->execute([$u['id']]); $rows = $q->fetchAll();
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$u['id']]);
$title = 'Notifications'; include 'includes/header.php'; ?>
<h1>Notifications</h1>
<section class="card"><?php if (!$rows): ?><p class="muted">You have no notifications yet.</p><?php endif; ?>
<?php foreach ($rows as $n): ?><div style="padding:10px 0;border-bottom:1px solid var(--line)">
<b><?= e($n['subject']) ?></b><?= $n['is_read'] ? '' : ' <span class="tag">New</span>' ?>
<div><?= e($n['body']) ?> <?php if ($n['link']): ?><a href="<?= e($n['link']) ?>">Open</a><?php endif; ?></div>
<div class="muted" style="font-size:13px"><?= e($n['created_at']) ?></div></div><?php endforeach; ?></section>
<?php include 'includes/footer.php';
