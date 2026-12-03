<?php
require_once 'includes/bootstrap.php';
if (user()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $q = db()->prepare('SELECT * FROM users WHERE email=?'); $q->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $row = $q->fetch();
    if ($row && $row['locked_until'] && strtotime($row['locked_until']) > time()) {
        $err = 'Too many failed attempts. Try again in 15 minutes.';
    } elseif ($row && $row['active'] && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        db()->prepare('UPDATE users SET failed_attempts=0, locked_until=NULL WHERE id=?')->execute([$row['id']]);
        $sess = ['id' => (int)$row['id'], 'name' => $row['name'], 'role' => $row['role'], 'station_id' => $row['station_id'] ? (int)$row['station_id'] : null];
        if ($row['totp_enabled']) {
            $_SESSION['pending2fa'] = ['user' => $sess, 'secret' => $row['totp_secret'], 'email' => $row['email'], 'time' => time(), 'tries' => 0];
            redirect('verify_2fa.php');
        }
        session_regenerate_id(true);
        $_SESSION['user'] = $sess;
        audit('login', $row['email']);
        redirect('dashboard.php');
    } else {
        if ($row) {
            $n = $row['failed_attempts'] + 1;
            db()->prepare('UPDATE users SET failed_attempts=?, locked_until=? WHERE id=?')
                ->execute([$n, $n >= 5 ? date('Y-m-d H:i:s', time() + 900) : null, $row['id']]);
        }
        $err = 'Email or password is incorrect, or the account is disabled.';
    }
}
$title = 'Sign in'; include 'includes/header.php'; ?>
<section class="card narrow"><h1>Sign in</h1>
<?php if ($err): ?><div class="alert bad"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<label>Email<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required></label>
<button class="btn">Sign in</button></form>
<p class="muted">New here? <a href="register.php">Create a citizen account</a></p></section>
<?php include 'includes/footer.php';
