<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_login('alumni');

$uid = (int)$_SESSION['user_id'];
$alumni = db_row($conn, 'SELECT u.full_name, u.email, p.* FROM users u JOIN alumni_profile p ON p.user_id = u.user_id WHERE u.user_id = ?', 'i', [$uid]);
if (!$alumni) exit('Alumni profile missing. Please contact the administrator.');
$aid = (int)$alumni['alumni_id'];

$stats = [
    'pending'     => (int)db_val($conn, "SELECT COUNT(*) FROM connection_requests WHERE alumni_id=? AND status='pending'", 'i', [$aid]),
    'connections' => (int)db_val($conn, "SELECT COUNT(*) FROM connection_requests WHERE alumni_id=? AND status='accepted'", 'i', [$aid]),
    'jobs'        => (int)db_val($conn, "SELECT COUNT(*) FROM job_posts WHERE alumni_id=?", 'i', [$aid]),
    'unread'      => (int)db_val($conn, "SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0", 'i', [$uid]),
];
$requests = db_all($conn, "SELECT cr.request_id, cr.request_date, u.full_name, sp.department, sp.graduation_year, sp.semester
                           FROM connection_requests cr JOIN students_profile sp ON sp.student_id = cr.student_id JOIN users u ON u.user_id = sp.user_id
                           WHERE cr.alumni_id=? AND cr.status='pending' ORDER BY cr.request_date DESC LIMIT 5", 'i', [$aid]);
$myJobs = db_all($conn, "SELECT title, company, created_at FROM job_posts WHERE alumni_id=? ORDER BY created_at DESC LIMIT 4", 'i', [$aid]);
$events = db_all($conn, "SELECT title, event_date, location FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 4");

/* Profile completeness */
$fields = ['current_company' => 'Company', 'job_role' => 'Job role', 'experience_years' => 'Experience', 'bio' => 'About you'];
$missing = [];
foreach ($fields as $k => $label) if (!isset($alumni[$k]) || $alumni[$k] === '' || $alumni[$k] === null) $missing[] = $label;
$pct = (int)round((count($fields) - count($missing)) / count($fields) * 100);

$menu = [
    ['alumni_dashboard.php',    'Dashboard',          null,                 'home'],
    ['connection_requests.php', 'Connection Requests', $stats['pending'],   'req'],
    ['my_connections.php',      'My Connections',     $stats['connections'],'conn'],
    ['messages.php',            'Messages & Calls',   $stats['unread'],     'msg'],
    ['jobs.php',                'Post & View Jobs',   null,                 'jobs'],
    ['events.php',              'College Events',     null,                 'events'],
    ['my_profile.php',          'My Profile',         null,                 'profile'],
];
$first = explode(' ', trim($alumni['full_name']))[0];
$sub = trim(($alumni['job_role'] ?: 'Alumnus') . ($alumni['current_company'] ? ' at ' . $alumni['current_company'] : ''));

dash_open('alumni', 'Alumni Dashboard', '', $menu, 'home', $alumni['full_name']);
?>
<section class="welcome" style="--hero:url('<?= e(hero_url()) ?>')">
  <span class="tag">Alumni Portal &middot; Batch <?= e($alumni['graduation_year']) ?></span>
  <h2>Welcome back, <?= e($first) ?></h2>
  <p><?= e($sub) ?> &middot; <?= e($alumni['department']) ?>. Thank you for guiding the students of <?= e(COLLEGE_SHORT) ?>.</p>
  <div class="actions">
    <a class="btn gold" href="connection_requests.php">Review requests<?= $stats['pending'] ? ' (' . $stats['pending'] . ')' : '' ?></a>
    <a class="btn ghost" style="color:#fff!important;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.55)" href="jobs.php">Post an opportunity</a>
  </div>
</section>

<section class="stats">
  <div class="stat"><span>Pending requests</span><b><?= $stats['pending'] ?></b><small>Students waiting for you</small></div>
  <div class="stat"><span>Students connected</span><b><?= $stats['connections'] ?></b><small>Accepted connections</small></div>
  <div class="stat"><span>Jobs posted</span><b><?= $stats['jobs'] ?></b><small>Openings you shared</small></div>
  <div class="stat"><span>Unread messages</span><b><?= $stats['unread'] ?></b><small>In Messages &amp; Calls</small></div>
</section>

<section class="grid2">
  <div class="panel">
    <div class="panel-head"><h2>Student requests</h2><a href="connection_requests.php">View all &rarr;</a></div>
    <p class="sub">Accept the students you would like to mentor.</p>
    <?php if ($requests): ?><ul class="list"><?php foreach ($requests as $r): ?>
      <li><span class="avatar"><?= e(strtoupper(mb_substr($r['full_name'], 0, 1))) ?></span>
        <div class="grow"><b><?= e($r['full_name']) ?></b><small><?= e($r['department']) ?> &middot; Batch <?= e($r['graduation_year']) ?> &middot; Sem <?= e($r['semester']) ?></small></div>
        <form method="post" action="connection_requests.php" class="inline">
          <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
          <button class="btn sm ok" name="decision" value="accept">Accept</button>
          <button class="btn sm ghost" name="decision" value="reject">Decline</button>
        </form></li>
    <?php endforeach; ?></ul>
    <?php else: ?><div class="empty">No pending requests. You are all caught up.</div><?php endif; ?>
  </div>

  <div class="panel">
    <h2>Your profile</h2>
    <p class="sub"><?= $pct ?>% complete</p>
    <div class="bars"><div class="track" style="height:10px;background:var(--bg);border-radius:10px;overflow:hidden"><span class="fill" style="width:<?= $pct ?>%"></span></div></div>
    <?php if ($missing): ?>
      <p style="font-size:14px;margin:14px 0 4px">Add these so students can find you:</p>
      <div class="tag-line"><?php foreach ($missing as $m): ?><span><?= e($m) ?></span><?php endforeach; ?></div>
      <a class="btn sm" href="my_profile.php" style="margin-top:8px">Complete profile</a>
    <?php else: ?>
      <p style="font-size:14px;margin:14px 0 0;color:var(--ok)">Your profile is complete. Thank you!</p>
      <a class="btn sm ghost" href="my_profile.php" style="margin-top:12px">Edit profile</a>
    <?php endif; ?>
  </div>
</section>

<section class="grid2" style="grid-template-columns:1fr 1fr">
  <div class="panel">
    <div class="panel-head"><h2>My job posts</h2><a href="jobs.php">Manage &rarr;</a></div>
    <?php if ($myJobs): ?><ul class="list"><?php foreach ($myJobs as $j): ?>
      <li><span class="avatar">&#9638;</span><div class="grow"><b><?= e($j['title']) ?></b><small><?= e($j['company']) ?> &middot; <?= fmt_date($j['created_at']) ?></small></div></li>
    <?php endforeach; ?></ul>
    <?php else: ?><div class="empty">You have not posted an opportunity yet.</div><a class="btn sm" href="jobs.php" style="margin-top:12px">Post one</a><?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-head"><h2>Upcoming events</h2><a href="events.php">View all &rarr;</a></div>
    <?php if ($events): ?><ul class="list"><?php foreach ($events as $ev): ?>
      <li><div class="date-chip"><b><?= fmt_date($ev['event_date'], 'd') ?></b><small><?= fmt_date($ev['event_date'], 'M') ?></small></div>
      <div class="grow"><b><?= e($ev['title']) ?></b><small><?= e($ev['location']) ?></small></div></li>
    <?php endforeach; ?></ul>
    <?php else: ?><div class="empty">No upcoming events.</div><?php endif; ?>
  </div>
</section>
<?php dash_close();
