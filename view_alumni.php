<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_login('student');

$uid = (int)$_SESSION['user_id'];
$sid = get_profile_id($conn, $uid, 'student');
$id  = (int)($_GET['id'] ?? 0);   // users.user_id of the alumnus

$a = db_row($conn, "SELECT u.user_id, u.full_name, ap.* FROM users u JOIN alumni_profile ap ON ap.user_id = u.user_id WHERE u.user_id = ? AND u.role = 'alumni'", 'i', [$id]);
if (!$a) { http_response_code(404); exit('Alumni profile not found.'); }
$aid = (int)$a['alumni_id'];

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $exists = db_row($conn, 'SELECT request_id FROM connection_requests WHERE student_id=? AND alumni_id=?', 'ii', [$sid, $aid]);
    if ($exists) {
        $notice = 'You have already sent a request to this alumnus.';
    } else {
        $st = $conn->prepare("INSERT INTO connection_requests (student_id, alumni_id, status) VALUES (?, ?, 'pending')");
        $st->bind_param('ii', $sid, $aid); $st->execute();
        $notice = 'Connection request sent. You will be notified once it is accepted.';
    }
}
$req = db_row($conn, 'SELECT status FROM connection_requests WHERE student_id=? AND alumni_id=?', 'ii', [$sid, $aid]);
$skills = db_all($conn, 'SELECT s.skill_name FROM alumni_skills x JOIN skills s ON s.skill_id = x.skill_id WHERE x.alumni_id = ? ORDER BY s.skill_name', 'i', [$aid]);

page_head($a['full_name']);
?>
<body style="--hero:url('<?= e(hero_url()) ?>')">
<div style="max-width:860px;margin:0 auto;padding:28px 20px">
  <a class="back" href="student_dashboard.php#explore" style="display:inline-block;margin-bottom:16px;color:var(--muted);text-decoration:none">&larr; Back to dashboard</a>
  <?php if ($notice): ?><div class="notice info"><?= e($notice) ?></div><?php endif; ?>
  <section class="panel">
    <div class="profile-hero">
      <span class="avatar"><?= e(strtoupper(mb_substr($a['full_name'], 0, 1))) ?></span>
      <div style="flex:1;min-width:220px">
        <h1 style="margin:0;font-size:28px"><?= e($a['full_name']) ?></h1>
        <p style="margin:4px 0 0;color:var(--muted)"><?= e(trim(($a['job_role'] ?: 'Alumnus') . ($a['current_company'] ? ' at ' . $a['current_company'] : ''))) ?></p>
      </div>
      <div>
        <?php if (!$req): ?>
          <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="btn gold">Send connection request</button></form>
        <?php elseif ($req['status'] === 'accepted'): ?>
          <a class="btn" href="messages.php">Message / call</a>
        <?php else: ?>
          <span class="pill <?= $req['status'] === 'pending' ? 'warn' : 'bad' ?>">Request <?= e($req['status']) ?></span>
        <?php endif; ?>
      </div>
    </div>
    <div class="kv">
      <div><span>Department</span><b><?= e($a['department']) ?></b></div>
      <div><span>Batch</span><b><?= e($a['graduation_year']) ?></b></div>
      <div><span>Experience</span><b><?= e(($a['experience_years'] ?? '') !== '' && $a['experience_years'] !== null ? $a['experience_years'] . ' years' : '—') ?></b></div>
    </div>
    <h2 style="font-size:19px;margin:6px 0">About</h2>
    <p style="color:#4a5468"><?= $a['bio'] ? nl2br(e($a['bio'])) : 'This alumnus has not added a bio yet.' ?></p>
    <?php if ($skills): ?><h2 style="font-size:19px;margin:18px 0 6px">Skills</h2><div class="tag-line"><?php foreach ($skills as $s): ?><span><?= e($s['skill_name']) ?></span><?php endforeach; ?></div><?php endif; ?>
  </section>
</div>
</body></html>
