<?php require_once 'includes/bootstrap.php'; $title = 'Home'; include 'includes/header.php'; ?>
<section class="hero">
  <div><h1>Report a crime online. Follow every step of the investigation.</h1>
  <p>Citizens file complaints with evidence from any device. Police officers review, investigate and record progress. Everyone sees the same case status in real time.</p>
  <p><a class="btn" href="register.php">Create an account</a> <a class="btn ghost" href="login.php">Sign in</a></p></div>
  <form class="card" action="track.php" method="get"><h2>Track a complaint</h2>
    <label>Reference number<input name="ref" placeholder="CRM-2026-A1B2C3" required></label>
    <label>Email used when filing<input type="email" name="email" required></label>
    <button class="btn">Check status</button></form>
</section>
<?php include 'includes/footer.php';
