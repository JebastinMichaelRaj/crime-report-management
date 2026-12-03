<?php
require_once 'includes/bootstrap.php';
$u = require_login();
$me = db()->prepare('SELECT * FROM users WHERE id=?'); $me->execute([$u['id']]); $me = $me->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'begin' && !$me['totp_enabled']) { $_SESSION['totp_pending'] = b32enc(random_bytes(10)); }
    elseif ($act === 'enable' && isset($_SESSION['totp_pending'])) {
        if (totp_verify($_SESSION['totp_pending'], $_POST['code'] ?? '')) {
            db()->prepare('UPDATE users SET totp_secret=?, totp_enabled=1 WHERE id=?')->execute([$_SESSION['totp_pending'], $u['id']]);
            unset($_SESSION['totp_pending']); audit('2fa_enabled'); flash('Two-factor login is on.');
        } else flash('That code is not correct. Check your phone clock and try again.', 'bad');
    } elseif ($act === 'disable' && $me['totp_enabled']) {
        if (password_verify($_POST['password'] ?? '', $me['password_hash']) && totp_verify($me['totp_secret'], $_POST['code'] ?? '')) {
            db()->prepare('UPDATE users SET totp_secret=NULL, totp_enabled=0 WHERE id=?')->execute([$u['id']]); audit('2fa_disabled'); flash('Two-factor login is off.');
        } else flash('Password or code is incorrect.', 'bad');
    }
    redirect('security.php');
}
$pending = $_SESSION['totp_pending'] ?? null;
$title = 'Security'; include 'includes/header.php'; ?>
<section class="card narrow"><h1>Two-factor login</h1>
<?php if ($me['totp_enabled']): ?>
<div class="alert ok">Two-factor login is on for your account.</div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="disable">
<label>Password<input type="password" name="password" required></label>
<label>Current 6-digit code<input name="code" inputmode="numeric" maxlength="6" required></label>
<button class="btn ghost">Turn off two-factor login</button></form>
<?php elseif ($pending): ?>
<p>In an authenticator app (Google Authenticator, Authy, Microsoft Authenticator), add a time-based account and enter this key:</p>
<p style="font:600 20px monospace;letter-spacing:2px"><?= e(implode(' ', str_split($pending, 4))) ?></p>
<p class="muted">Account: <?= e($me['email']) ?></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="enable">
<label>Enter the 6-digit code shown in the app<input name="code" inputmode="numeric" maxlength="6" required></label>
<button class="btn">Confirm and turn on</button></form>
<?php else: ?>
<p>Add a second step at sign-in using a code from your phone. Recommended for officers and admins.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="begin"><button class="btn">Set up two-factor login</button></form>
<?php endif; ?></section>
<?php include 'includes/footer.php';
