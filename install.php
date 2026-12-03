<?php
// One-time setup: creates the first administrator. DELETE THIS FILE after running it.
require_once 'includes/bootstrap.php';
$exists = db()->query("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch()['c'] > 0;
$msg = '';
if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    db()->prepare("INSERT INTO users(name,email,phone,password_hash,role) VALUES(?,?,?,?, 'admin')")
        ->execute([trim($_POST['name']), strtolower(trim($_POST['email'])), '0000000000', password_hash($_POST['password'], PASSWORD_DEFAULT)]);
    $msg = 'Administrator created. Delete install.php now, then sign in.'; $exists = true;
}
$title = 'Install'; include 'includes/header.php'; ?>
<section class="card narrow"><h1>First-time setup</h1>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($exists): ?><p>An administrator already exists. Delete this file.</p><?php else: ?>
<form method="post"><?= csrf_field() ?>
<label>Admin name<input name="name" required></label>
<label>Admin email<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" minlength="8" required></label>
<button class="btn">Create administrator</button></form><?php endif; ?></section>
<?php include 'includes/footer.php';
