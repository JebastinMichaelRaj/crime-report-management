<?php
require_once 'includes/bootstrap.php';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? ''); $pw = $_POST['password'] ?? '';
    if (mb_strlen($name) < 2) $err[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $err[] = 'Enter a valid phone number.';
    if (strlen($pw) < 8 || !preg_match('/\d/', $pw) || !preg_match('/[A-Za-z]/', $pw)) $err[] = 'Password needs 8+ characters with letters and numbers.';
    if ($pw !== ($_POST['confirm'] ?? '')) $err[] = 'Passwords do not match.';
    if (!$err) {
        $q = db()->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]);
        if ($q->fetch()) $err[] = 'An account with this email already exists.';
        else {
            db()->prepare('INSERT INTO users(name,email,phone,password_hash,role) VALUES(?,?,?,?,?)')
                ->execute([$name, $email, $phone, password_hash($pw, PASSWORD_DEFAULT), 'citizen']);
            flash('Account created. You can sign in now.'); redirect('login.php');
        }
    }
}
$title = 'Create account'; include 'includes/header.php'; ?>
<section class="card narrow"><h1>Create your account</h1>
<?php foreach ($err as $x): ?><div class="alert bad"><?= e($x) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
<label>Full name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
<label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
<label>Phone<input name="phone" required value="<?= e($_POST['phone'] ?? '') ?>"></label>
<label>Password<input type="password" name="password" required></label>
<label>Confirm password<input type="password" name="confirm" required></label>
<button class="btn">Create account</button></form>
<p class="muted">Already registered? <a href="login.php">Sign in</a></p></section>
<?php include 'includes/footer.php';
