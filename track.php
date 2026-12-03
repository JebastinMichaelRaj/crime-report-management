<?php
require_once 'includes/bootstrap.php';
$c = null; $tl = []; $tried = isset($_GET['ref']);
if ($tried) {
    $q = db()->prepare('SELECT c.* FROM complaints c JOIN users u ON u.id=c.citizen_id WHERE c.ref_no=? AND u.email=?');
    $q->execute([strtoupper(trim($_GET['ref'])), strtolower(trim($_GET['email'] ?? ''))]);
    $c = $q->fetch();
    if ($c) { $t = db()->prepare('SELECT * FROM case_updates WHERE complaint_id=? AND is_internal=0 ORDER BY created_at DESC, id DESC'); $t->execute([$c['id']]); $tl = $t->fetchAll(); }
}
$title = 'Track a complaint'; include 'includes/header.php'; ?>
<section class="card narrow"><h1>Track a complaint</h1>
<form method="get"><label>Reference number<input name="ref" required value="<?= e($_GET['ref'] ?? '') ?>"></label>
<label>Email used when filing<input type="email" name="email" required value="<?= e($_GET['email'] ?? '') ?>"></label><button class="btn">Check status</button></form></section>
<?php if ($tried && !$c): ?><div class="alert bad">No complaint matches that reference and email.</div><?php endif; ?>
<?php if ($c): ?><section class="card"><h2><?= e($c['title']) ?></h2><p><?= badge($c['status']) ?> <span class="muted">Last updated <?= e(date('d M Y, H:i', strtotime($c['updated_at']))) ?></span></p>
<ol class="timeline"><?php foreach ($tl as $t): ?><li><div class="tl-h"><?= badge($t['status_to']) ?> <span class="muted"><?= e(date('d M Y, H:i', strtotime($t['created_at']))) ?></span></div><p class="prewrap"><?= e($t['note']) ?></p></li><?php endforeach; ?></ol></section><?php endif; ?>
<?php include 'includes/footer.php';
