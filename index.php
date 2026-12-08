<?php
session_start();
require_once 'php/config.php';
require_once 'php/helpers.php';

/* Logged-in visitors get a "Dashboard" button instead of Login/Register. */
$dash = null;
if (!empty($_SESSION['user_id'])) {
    $dash = ['student' => 'student_dashboard.php', 'alumni' => 'alumni_dashboard.php', 'admin' => 'admin_dashboard.php'][$_SESSION['role'] ?? ''] ?? null;
}

/* Live numbers (fail quietly so the home page never breaks). */
$counts = ['alumni' => 0, 'students' => 0, 'events' => 0];
try {
    require_once 'php/db.php';
    $counts['alumni']   = (int)db_val($conn, "SELECT COUNT(*) FROM users WHERE role='alumni'");
    $counts['students'] = (int)db_val($conn, "SELECT COUNT(*) FROM users WHERE role='student'");
    $counts['events']   = (int)db_val($conn, "SELECT COUNT(*) FROM events");
} catch (Throwable $e) { /* ignore */ }

page_head('Home');
?>
<body style="--hero:url('<?= e(hero_url()) ?>')">

<header class="site-nav"><div class="in">
  <a class="brand" href="index.php">
    <img src="alumnilogo.png" alt="logo">
    <span><b>Alumni Connect</b><small>Connecting Generations, Inspiring Futures</small></span>
  </a>
  <ul>
    <li><a href="#about">About</a></li>
    <li><a href="#features">Features</a></li>
    <li><a href="#how">Explore</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
  <div class="nav-cta">
    <?php if ($dash): ?>
      <a class="btn gold" href="<?= e($dash) ?>">Go to Dashboard</a>
    <?php else: ?>
      <a class="btn ghost" href="login.php">Login</a>
      <a class="btn gold" href="register.php">Register</a>
    <?php endif; ?>
  </div>
</div></header>

<section class="hero"><div class="in">
  <span class="eyebrow">MAHARAJA INSTITUTE OF TECHNOLOGY,THANDAVAPURA</span>
  <h1>Where our graduates<br>guide the <em>next generation.</em></h1>
  <p>Connect with alumni, find mentors, discover jobs and internships, and stay close to the campus that shaped you &mdash; all in one place.</p>
  <div class="actions">
    <?php if ($dash): ?>
      <a class="btn gold" href="<?= e($dash) ?>">Open my dashboard</a>
    <?php else: ?>
      <a class="btn gold" href="register.php">Join the network</a>
      <a class="btn ghost" href="login.php">Login</a>
    <?php endif; ?>
  </div>
</div></section>

<section class="strip"><div class="in">
  <div class="cell"><b><?= number_format($counts['alumni']) ?>+</b><span>Registered alumni</span></div>
  <div class="cell"><b><?= number_format($counts['students']) ?>+</b><span>Students on the platform</span></div>
  <div class="cell"><b><?= number_format($counts['events']) ?></b><span>College events published</span></div>
  <div class="cell"><b>1&nbsp;:&nbsp;1</b><span>Chat, audio &amp; video mentoring</span></div>
</div></section>

<section class="section" id="about">
  <div class="about">
    <img src="alumnilogo.png" alt="alumni connect" style="max-width:400px">
    <div>
      <span class="eyebrow">About us</span>
      <h2>A lifelong bond with MITT</h2>
      <p>Alumni Connect is the official networking platform of MITT. It brings current students and verified alumni together so knowledge, referrals and mentorship flow naturally from one batch to the next.</p>
      <ul class="ticks">
        <li>Alumni are verified against official college records</li>
        <li>Students connect directly with graduates from their department</li>
        <li>Opportunities and events are published by alumni and the college</li>
      </ul>
    </div>
  </div>
</section>

<section class="section alt" id="features"><div class="wrap" style="padding:84px 24px">
  <div class="sec-head">
    <span class="eyebrow">What we offer</span>
    <h2>Everything the alumni community needs</h2>
    <p>Built for students, alumni and the college administration.</p>
  </div>
  <div class="cards">
    <div class="fcard"><div class="ic"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.8c2 .6 3.3 2.3 3.6 5.2"/></svg></div>
      <h3>Alumni Networking</h3><p>Search by name, skill, company, department or batch and send a connection request.</p></div>
    <div class="fcard"><div class="ic"><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 20.5l1.5-5.3A8 8 0 1 1 21 12z"/></svg></div>
      <h3>Mentorship &amp; Calls</h3><p>Chat, audio call and video call with the alumni who accept your request.</p></div>
    <div class="fcard"><div class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/></svg></div>
      <h3>Jobs &amp; Internships</h3><p>Alumni post openings and referrals meant for students of our college.</p></div>
    <div class="fcard"><div class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></div>
      <h3>College Events</h3><p>Reunions, guest lectures and meet-ups published by the administration.</p></div>
  </div>
</div></section>

<section class="section" id="how">
  <div class="sec-head">
    <span class="eyebrow">🔍 Explore</span>
    <h2>Up and running in three steps</h2>
  </div>
  <div class="steps">
    <div class="step"><h3>Register</h3><p>Students sign up with their USN. Alumni are verified against the college alumni records.</p></div>
    <div class="step"><h3>Connect</h3><p>Explore alumni profiles and send a request. Alumni accept the ones they can help with.</p></div>
    <div class="step"><h3>Grow</h3><p>Message, call, and apply to opportunities shared by the community.</p></div>
  </div>
</section>

<section class="cta">
  <h2>Be part of the MITT family</h2>
  <p>Whether you are about to graduate or graduated years ago, there is a place for you here.</p>
  <?php if ($dash): ?>
    <a class="btn gold" href="<?= e($dash) ?>">Go to Dashboard</a>
  <?php else: ?>
    <a class="btn gold" href="register.php">Create an account</a>
    <a class="btn ghost" href="login.php" style="color:#fff!important;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.6)">Login</a>
  <?php endif; ?>
</section>

<footer class="foot" id="contact">
  <div class="in">
    <div>
      <a class="brand" href="index.php" style="margin-bottom:12px"><img src="images.jpg" alt=""><span><b>MITT</b><small><?= e(COLLEGE_TAGLINE) ?></small></span></a>
      <p style="max-width:320px">Connecting graduates and students of MITT.</p>
    </div>
    <div><h4>Quick links</h4><a href="login.php">Login</a><a href="register.php">Register</a><a href="forgot_password.php">Forgot password</a></div>
    <div><h4>Contact</h4><a href="mailto:info@mitt.edu">info@mitt.edu</a><span>Thandavapura</span></div>
  </div>
  <div class="copy">&copy; <?= date('Y') ?> MITT. All rights reserved.</div>
</footer>
</body></html>
