<?php require_once __DIR__ . '/bootstrap.php'; $u = user(); $page = basename($_SERVER['PHP_SELF']); ?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'Crime Report Management') ?> | Crime Report Management</title>
<link rel="stylesheet" href="assets/style.css">
</head><body>
<header class="top"><div class="wrap bar">
  <a class="brand" href="<?= $u ? 'dashboard.php' : 'index.php' ?>"><span class="mark"></span>Crime Report Desk</a>
  <nav>
  <?php if ($u): ?>
    <a href="dashboard.php" class="<?= $page==='dashboard.php'?'on':'' ?>">Dashboard</a>
    <a href="complaints.php" class="<?= $page==='complaints.php'?'on':'' ?>"><?= $u['role']==='citizen' ? 'My complaints' : 'Case files' ?></a>
    <?php if ($u['role']==='citizen'): ?><a href="complaint_new.php" class="<?= $page==='complaint_new.php'?'on':'' ?>">File a complaint</a><?php endif; ?>
    <?php if ($u['role']==='admin'): ?><a href="users.php">Users</a><a href="stations.php">Stations</a><a href="workload.php">Workload</a><a href="audit.php">Audit log</a><?php endif; ?>
    <?php if ($u['role']!=='citizen'): ?><a href="export.php">Export CSV</a><?php endif; ?>
    <a href="notifications.php">Notifications<?php if ($n = unread_count()): ?> <span class="tag"><?= $n ?></span><?php endif; ?></a>
    <a href="security.php">Security</a>
    <span class="who"><?= e($u['name']) ?> (<?= e($u['role']) ?>)</span>
    <a href="logout.php">Sign out</a>
  <?php else: ?>
    <a href="track.php">Track a complaint</a><a href="login.php">Sign in</a><a class="btn sm" href="register.php">Create account</a>
  <?php endif; ?>
  </nav></div></header>
<main class="wrap">
<?php if ($f = flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
