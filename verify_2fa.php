<?php
require_once 'includes/bootstrap.php';
$p = $_SESSION['pending2fa'] ?? null;
if (!$p || time() - $p['time'] > 300) { unset($_SESSION['pending2fa']); flash('Sign in again.', 'bad'); redirect('login.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (totp_verify($p['secret'], $_POST['code'] ?? '')) {
        session_regenerate_id(true); $_SESSION['user'] = $p['user']; unset($_SESSION['pending2fa']);
        audit('login', $p['email'] . ' (2FA)'); redirect('dashboard.php');
    }
    $_SESSION['pending2fa']['tries']++;
    if ($_SESSION['pending2fa']['tries'] >= 5) { unset($_SESSION['pending2fa']); flash('Too many wrong codes. Sign in again.', 'bad'); redirect('login.php'); }
    $err = 'That code is not correct. Try the newest code in your app.';
}
$title = 'Verify sign-in'; include 'includes/header.php'; ?>
<section class="card narrow"><h1>Enter your code</h1>
<?php if ($err): ?><div class="alert bad"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><label>6-digit code from your authenticator app<input name="code" inputmode="numeric" maxlength="6" autofocus required></label>
<button class="btn">Verify and sign in</button></form></section>
<?php include 'includes/footer.php';
