<?php
require_once 'includes/bootstrap.php';
$me = require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'create_officer') {
        $email = strtolower(trim($_POST['email'])); $pw = $_POST['password'] ?? '';
        $dup = db()->prepare('SELECT id FROM users WHERE email=?'); $dup->execute([$email]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8 || trim($_POST['name']) === '') flash('Enter a name, a valid email and a password of 8+ characters.', 'bad');
        elseif ($dup->fetch()) flash('That email is already registered.', 'bad');
        else {
            db()->prepare("INSERT INTO users(name,email,phone,password_hash,role,badge_no,station_id) VALUES(?,?,?,?, 'officer', ?, ?)")
                ->execute([trim($_POST['name']), $email, trim($_POST['phone']), password_hash($pw, PASSWORD_DEFAULT), trim($_POST['badge']), (int)$_POST['station']]);
            audit('officer_created', $email); flash('Officer account created.');
        }
    } elseif ($act === 'toggle' && (int)$_POST['id'] !== $me['id']) {
        db()->prepare('UPDATE users SET active = 1 - active WHERE id=?')->execute([(int)$_POST['id']]);
        audit('user_toggled', 'user #' . (int)$_POST['id']); flash('Account status changed.');
    } elseif ($act === 'role' && (int)$_POST['id'] !== $me['id'] && in_array($_POST['role'], ['citizen', 'officer', 'admin'], true)) {
        db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$_POST['role'], (int)$_POST['id']]);
        audit('role_changed', 'user #' . (int)$_POST['id'] . ' -> ' . $_POST['role']); flash('Role changed.');
    }
    redirect('users.php');
}
$users = db()->query('SELECT * FROM users ORDER BY FIELD(role,"admin","officer","citizen"), name')->fetchAll();
$stations = db()->query('SELECT id,name FROM stations WHERE active=1 ORDER BY name')->fetchAll();
$title = 'Users'; include 'includes/header.php'; ?>
<h1>Users</h1>
<section class="card"><h2>Add a police officer</h2><form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="create_officer">
<input name="name" placeholder="Full name" required><input name="email" type="email" placeholder="Email" required><input name="phone" placeholder="Phone">
<input name="badge" placeholder="Badge number"><select name="station"><?php foreach ($stations as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select><input name="password" type="password" placeholder="Temporary password" required><button class="btn sm">Add officer</button></form></section>
<section class="card"><div class="scroll"><table><tr><th>Name</th><th>Email</th><th>Role</th><th>Badge</th><th>Status</th><th></th></tr>
<?php foreach ($users as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td>
<td><?php if ($r['id'] == $me['id']): ?><?= e($r['role']) ?><?php else: ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= $r['id'] ?>">
<select name="role" onchange="this.form.submit()"><?php foreach (['citizen', 'officer', 'admin'] as $ro): ?><option <?= $r['role']===$ro?'selected':'' ?>><?= $ro ?></option><?php endforeach; ?></select></form><?php endif; ?></td>
<td><?= e($r['badge_no'] ?? '') ?></td><td><?= $r['active'] ? 'Active' : 'Disabled' ?></td>
<td><?php if ($r['id'] != $me['id']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn ghost sm"><?= $r['active'] ? 'Disable' : 'Enable' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></table></div></section>
<?php include 'includes/footer.php';
