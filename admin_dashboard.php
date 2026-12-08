<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_login('admin');

$n = fn(string $sql) => (int)db_val($conn, $sql);
$stats = [
    'students'    => $n("SELECT COUNT(*) FROM users WHERE role='student'"),
    'alumni'      => $n("SELECT COUNT(*) FROM users WHERE role='alumni'"),
    'records'     => $n("SELECT COUNT(*) FROM alumni_records"),
    'registered'  => $n("SELECT COUNT(*) FROM alumni_records WHERE is_registered=1"),
    'connections' => $n("SELECT COUNT(*) FROM connection_requests WHERE status='accepted'"),
    'jobs'        => $n("SELECT COUNT(*) FROM job_posts"),
    'events'      => $n("SELECT COUNT(*) FROM events"),
    'pending_req' => $n("SELECT COUNT(*) FROM connection_requests WHERE status='pending'"),
];
$notReg = max(0, $stats['records'] - $stats['registered']);
$regPct = $stats['records'] ? (int)round($stats['registered'] / $stats['records'] * 100) : 0;

$byDept   = db_all($conn, "SELECT department, COUNT(*) c FROM alumni_records GROUP BY department ORDER BY c DESC LIMIT 6");
$maxDept  = max(1, ...array_map(fn($r) => (int)$r['c'], $byDept ?: [['c' => 1]]));
$recent   = db_all($conn, "SELECT full_name, department, graduation_year, is_registered FROM alumni_records ORDER BY record_id DESC LIMIT 6");
$newUsers = db_all($conn, "SELECT full_name, email, role, created_at FROM users WHERE role <> 'admin' ORDER BY user_id DESC LIMIT 5");
$events   = db_all($conn, "SELECT title, event_date, location FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 4");

$menu = [
    ['admin_dashboard.php',       'Dashboard',       null, 'home'],
    ['admin_alumni_records.php',  'Alumni Records',  null, 'records'],
    ['admin_events.php',          'Manage Events',   null, 'events'],
    ['jobs.php',                  'Job Opportunities', null, 'jobs'],
    ['check_database.php',        'Database Check',  null, 'db'],
];

dash_open('admin', 'Admin Dashboard', '', $menu, 'home', $_SESSION['full_name'] ?? 'Admin');
?>
<section class="welcome" style="--hero:url('<?= e(hero_url()) ?>')">
  <span class="tag">Administration</span>
  <h2>Alumni network overview</h2>
  <p>Maintain the alumni records used for verification, watch registrations grow, and publish events for <?= e(COLLEGE_SHORT) ?>.</p>
  <div class="actions">
    <a class="btn gold" href="admin_alumni_records.php">Add alumni record</a>
    <a class="btn ghost" style="color:#fff!important;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.55)" href="admin_events.php">Publish an event</a>
  </div>
</section>

<section class="stats">
  <div class="stat"><span>Students</span><b><?= number_format($stats['students']) ?></b><small>Registered accounts</small></div>
  <div class="stat"><span>Alumni</span><b><?= number_format($stats['alumni']) ?></b><small>Registered accounts</small></div>
  <div class="stat"><span>Alumni records</span><b><?= number_format($stats['records']) ?></b><small><?= number_format($notReg) ?> not yet registered</small></div>
  <div class="stat"><span>Connections</span><b><?= number_format($stats['connections']) ?></b><small><?= number_format($stats['pending_req']) ?> requests pending</small></div>
  <div class="stat"><span>Job posts</span><b><?= number_format($stats['jobs']) ?></b><small>Shared by alumni</small></div>
  <div class="stat"><span>Events</span><b><?= number_format($stats['events']) ?></b><small>Published so far</small></div>
</section>

<section class="grid2">
  <div class="panel">
    <h2>Alumni records by department</h2>
    <p class="sub">From the college verification list.</p>
    <?php if ($byDept): ?><div class="bars"><?php foreach ($byDept as $d): ?>
      <div class="bar"><span><?= e($d['department']) ?></span><span class="track"><span class="fill" style="width:<?= round($d['c'] / $maxDept * 100) ?>%"></span></span><b><?= (int)$d['c'] ?></b></div>
    <?php endforeach; ?></div>
    <?php else: ?><div class="empty">No alumni records yet. Add records so alumni can register.</div><?php endif; ?>
  </div>
  <div class="panel">
    <h2>Alumni registration</h2>
    <p class="sub"><?= $stats['registered'] ?> of <?= $stats['records'] ?> records have registered</p>
    <div style="display:grid;place-items:center;margin:8px 0 6px">
      <div style="width:140px;height:140px;border-radius:50%;background:conic-gradient(var(--gold) <?= $regPct ?>%,var(--bg) 0);display:grid;place-items:center">
        <div style="width:104px;height:104px;border-radius:50%;background:#fff;display:grid;place-items:center;font:700 30px var(--serif);color:var(--navy)"><?= $regPct ?>%</div>
      </div>
    </div>
    <a class="btn sm ghost" href="admin_alumni_records.php" style="width:100%">Manage records</a>
  </div>
</section>

<h2 class="sec-t" style="margin-top:6px">Quick actions</h2>
<section class="quick">
  <a href="admin_alumni_records.php"><div class="ic"><?= icon('grad') ?></div><b>Alumni records</b><span>Add, edit, search or remove verification records.</span></a>
  <a href="admin_events.php"><div class="ic"><?= icon('calendar') ?></div><b>Manage events</b><span>Publish reunions, talks and meet-ups.</span></a>
  <a href="jobs.php"><div class="ic"><?= icon('briefcase') ?></div><b>Job opportunities</b><span>Review openings posted by alumni.</span></a>
</section>

<section class="grid2" style="grid-template-columns:1.4fr 1fr">
  <div class="panel">
    <div class="panel-head"><h2>Recently added records</h2><a href="admin_alumni_records.php">View all &rarr;</a></div>
    <?php if ($recent): ?><div class="scroll"><table class="tbl"><thead><tr><th>Name</th><th>Dept.</th><th>Batch</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($recent as $r): ?><tr><td><b><?= e($r['full_name']) ?></b></td><td><?= e($r['department']) ?></td><td><?= e($r['graduation_year']) ?></td>
        <td><span class="status <?= $r['is_registered'] ? 'accepted' : 'pending' ?>"><?= $r['is_registered'] ? 'Registered' : 'Not registered' ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><div class="empty">No alumni records have been added yet.</div><?php endif; ?>
  </div>
  <div class="panel">
    <h2>Newest members</h2>
    <p class="sub">Latest sign-ups.</p>
    <?php if ($newUsers): ?><ul class="list"><?php foreach ($newUsers as $u): ?>
      <li><span class="avatar"><?= e(strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span><div class="grow"><b><?= e($u['full_name']) ?></b><small><?= e(ucfirst($u['role'])) ?> &middot; <?= fmt_date($u['created_at']) ?></small></div></li>
    <?php endforeach; ?></ul>
    <?php else: ?><div class="empty">No members yet.</div><?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Upcoming events</h2><a href="admin_events.php">Manage &rarr;</a></div>
  <?php if ($events): ?><ul class="list"><?php foreach ($events as $ev): ?>
    <li><div class="date-chip"><b><?= fmt_date($ev['event_date'], 'd') ?></b><small><?= fmt_date($ev['event_date'], 'M') ?></small></div>
    <div class="grow"><b><?= e($ev['title']) ?></b><small><?= e($ev['location']) ?> &middot; <?= fmt_date($ev['event_date'], 'h:i A') ?></small></div></li>
  <?php endforeach; ?></ul>
  <?php else: ?><div class="empty">No upcoming events. <a href="admin_events.php">Publish one</a>.</div><?php endif; ?>
</section>
<?php dash_close();
