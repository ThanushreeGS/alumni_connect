
<?php
session_start();
require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/helpers.php';
require_login('student');

$user_id = (int)$_SESSION['user_id'];

/* ---------------- DATABASE HELPERS ---------------- */

function tableExists($conn, $table) {
    $table = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result && $result->num_rows > 0;
}

function columnExists($conn, $table, $column) {
    if (!tableExists($conn, $table)) return false;

    $table = str_replace('`', '', $table);
    $column = $conn->real_escape_string($column);

    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result && $result->num_rows > 0;
}

function firstColumn($conn, $table, $columns) {
    foreach ($columns as $column) {
        if (columnExists($conn, $table, $column)) {
            return $column;
        }
    }
    return null;
}

function h($value) { return e($value); }

/* ---------------- STUDENT DETAILS ---------------- */

$stmt = $conn->prepare("
    SELECT user_id, full_name, email
    FROM users
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$student = [
    'usn' => 'Not added',
    'department' => 'Not added',
    'graduation_year' => 'Not added',
    'semester' => 'Not added',
    'profile_photo' => ''
];

$studentTable = 'students_profile';

if (tableExists($conn, $studentTable)) {
    $profileStmt = $conn->prepare("
        SELECT *
        FROM students_profile
        WHERE user_id = ?
        LIMIT 1
    ");
    $profileStmt->bind_param("i", $user_id);
    $profileStmt->execute();
    $profile = $profileStmt->get_result()->fetch_assoc();
    $profileStmt->close();

    if ($profile) {
        foreach ($student as $key => $value) {
            if (isset($profile[$key]) && $profile[$key] !== '') {
                $student[$key] = $profile[$key];
            }
        }
    }
}

/* ---------------- UNIVERSAL ALUMNI SEARCH ---------------- */

if (isset($_GET['action']) && $_GET['action'] === 'search') {
    header('Content-Type: application/json; charset=utf-8');

    $search = trim($_GET['q'] ?? '');

    if ($search === '') {
        echo json_encode([]);
        exit;
    }

    // Detect the alumni profile table.
    $alumniTable = tableExists($conn, 'alumni_profile')
        ? 'alumni_profile'
        : (tableExists($conn, 'alumni_profiles') ? 'alumni_profiles' : '');

    if ($alumniTable === '') {
        echo json_encode([
            'error' => 'Alumni profile table was not found.'
        ]);
        exit;
    }

    $companyCol = firstColumn($conn, $alumniTable,
        ['current_company', 'company_name']);

    $designationCol = firstColumn($conn, $alumniTable,
        ['job_role', 'designation']);

    $experienceCol = firstColumn($conn, $alumniTable,
        ['experience_years', 'years_experience']);

    $graduationCol = firstColumn($conn, $alumniTable,
        ['graduation_year']);

    $departmentCol = firstColumn($conn, $alumniTable,
        ['department']);

    $departmentIdCol = firstColumn($conn, $alumniTable,
        ['department_id']);

    $conditions = [];
    $params = [];
    $types = '';

    $like = '%' . $search . '%';

    $conditions[] = "u.full_name LIKE ?";
    $params[] = $like;
    $types .= 's';

    if ($companyCol) {
        $conditions[] = "ap.`$companyCol` LIKE ?";
        $params[] = $like;
        $types .= 's';
    }

    if ($designationCol) {
        $conditions[] = "ap.`$designationCol` LIKE ?";
        $params[] = $like;
        $types .= 's';
    }

    if ($experienceCol) {
        $conditions[] = "CAST(ap.`$experienceCol` AS CHAR) LIKE ?";
        $params[] = $like;
        $types .= 's';
    }

    if ($graduationCol) {
        $conditions[] = "CAST(ap.`$graduationCol` AS CHAR) LIKE ?";
        $params[] = $like;
        $types .= 's';
    }

    $departmentJoin = '';
    $departmentSelect = "'' AS department_name";

    if ($departmentCol) {
        $conditions[] = "ap.`$departmentCol` LIKE ?";
        $params[] = $like;
        $types .= 's';
        $departmentSelect = "ap.`$departmentCol` AS department_name";
    } elseif (
        $departmentIdCol &&
        tableExists($conn, 'departments') &&
        columnExists($conn, 'departments', 'department_id') &&
        columnExists($conn, 'departments', 'department_name')
    ) {
        $departmentJoin = "
            LEFT JOIN departments d
            ON d.department_id = ap.`$departmentIdCol`
        ";
        $conditions[] = "d.department_name LIKE ?";
        $params[] = $like;
        $types .= 's';
        $departmentSelect = "d.department_name AS department_name";
    }

    $skillJoin = '';
    $skillSelect = "'' AS skills";

    if (
        tableExists($conn, 'alumni_skills') &&
        tableExists($conn, 'skills')
    ) {
        $skillJoin = "
            LEFT JOIN alumni_skills als
                ON als.alumni_id = ap.alumni_id
            LEFT JOIN skills s
                ON s.skill_id = als.skill_id
        ";

        $conditions[] = "s.skill_name LIKE ?";
        $params[] = $like;
        $types .= 's';

        $skillSelect = "
            GROUP_CONCAT(
                DISTINCT s.skill_name
                ORDER BY s.skill_name
                SEPARATOR ', '
            ) AS skills
        ";
    }

    $companySelect = $companyCol
        ? "ap.`$companyCol` AS company"
        : "'' AS company";

    $designationSelect = $designationCol
        ? "ap.`$designationCol` AS designation"
        : "'' AS designation";

    $experienceSelect = $experienceCol
        ? "ap.`$experienceCol` AS experience"
        : "'' AS experience";

    $graduationSelect = $graduationCol
        ? "ap.`$graduationCol` AS graduation_year"
        : "'' AS graduation_year";

    $photoCol = firstColumn($conn, $alumniTable, ['profile_photo']);

    $photoSelect = $photoCol
        ? "ap.`$photoCol` AS profile_photo"
        : "'' AS profile_photo";

    $sql = "
        SELECT
            u.user_id,
            u.full_name,
            ap.alumni_id,
            $companySelect,
            $designationSelect,
            $experienceSelect,
            $graduationSelect,
            $departmentSelect,
            $photoSelect,
            $skillSelect
        FROM users u
        INNER JOIN `$alumniTable` ap
            ON ap.user_id = u.user_id
        $departmentJoin
        $skillJoin
        WHERE u.role = 'alumni'
        AND (" . implode(' OR ', $conditions) . ")
        GROUP BY
            u.user_id,
            u.full_name,
            ap.alumni_id
        ORDER BY u.full_name
        LIMIT 50
    ";

    $searchStmt = $conn->prepare($sql);

    if (!$searchStmt) {
        echo json_encode([
            'error' => 'Search query could not be prepared.',
            'details' => $conn->error
        ]);
        exit;
    }

    $searchStmt->bind_param($types, ...$params);
    $searchStmt->execute();

    $result = $searchStmt->get_result();
    $alumni = [];

    while ($row = $result->fetch_assoc()) {
        $alumni[] = $row;
    }

    $searchStmt->close();

    echo json_encode($alumni);
    exit;
}

/* ---------------- DASHBOARD DATA ---------------- */

$sid = (int)(db_val($conn, 'SELECT student_id FROM students_profile WHERE user_id = ?', 'i', [$user_id]) ?: 0);

$stats = [
    'connections' => (int)db_val($conn, "SELECT COUNT(*) FROM connection_requests WHERE student_id=? AND status='accepted'", 'i', [$sid]),
    'pending'     => (int)db_val($conn, "SELECT COUNT(*) FROM connection_requests WHERE student_id=? AND status='pending'", 'i', [$sid]),
    'unread'      => (int)db_val($conn, "SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0", 'i', [$user_id]),
    'events'      => (int)db_val($conn, "SELECT COUNT(*) FROM events WHERE event_date >= NOW()"),
];
$events = db_all($conn, "SELECT title, event_date, location FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 4");
$jobs   = db_all($conn, "SELECT title, company, location, job_type FROM job_posts ORDER BY created_at DESC LIMIT 4");
$mine   = db_all($conn, "SELECT u.full_name, ap.job_role, ap.current_company FROM connection_requests cr
                         JOIN alumni_profile ap ON ap.alumni_id = cr.alumni_id JOIN users u ON u.user_id = ap.user_id
                         WHERE cr.student_id=? AND cr.status='accepted' ORDER BY cr.request_date DESC LIMIT 4", 'i', [$sid]);

$menu = [
    ['student_dashboard.php',     'Dashboard',           null,                 'home'],
    ['#explore',                  'Explore Alumni',      null,                 'explore'],
    ['my_connections.php',        'My Connections',      $stats['connections'],'conn'],
    ['connection_requests.php',   'Requests Sent',       $stats['pending'],    'req'],
    ['messages.php',              'Messages & Calls',    $stats['unread'],     'msg'],
    ['jobs.php',                  'Jobs & Internships',  null,                 'jobs'],
    ['events.php',                'College Events',      null,                 'events'],
    ['my_profile.php',            'My Profile',          null,                 'profile'],
];
$first = explode(' ', trim($user['full_name']))[0];

dash_open('student', 'Student Dashboard', '', $menu, 'home', $user['full_name']);
?>
<section class="welcome" style="--hero:url('<?= e(hero_url()) ?>')">
  <span class="tag">Student Portal</span>
  <h2>Welcome back, <?= h($first) ?></h2>
  <p>Find alumni from MITT, ask for guidance, and discover openings shared by graduates.</p>
  <div class="actions"><a class="btn gold" href="#explore">Explore alumni</a><a class="btn ghost" style="color:#fff!important;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.55)" href="jobs.php">Browse jobs</a></div>
</section>

<section class="stats">
  <div class="stat"><span>Connections</span><b><?= $stats['connections'] ?></b><small>Alumni who accepted you</small></div>
  <div class="stat"><span>Pending requests</span><b><?= $stats['pending'] ?></b><small>Waiting for a reply</small></div>
  <div class="stat"><span>Unread messages</span><b><?= $stats['unread'] ?></b><small>In Messages &amp; Calls</small></div>
  <div class="stat"><span>Upcoming events</span><b><?= $stats['events'] ?></b><small>Published by the college</small></div>
</section>

<section class="panel" id="explore" style="margin-bottom:24px">
  <h2>Explore alumni</h2>
  <p class="sub">Search by name, skill, company, department, graduation year or experience.</p>
  <div class="search"><?= icon('search') ?><input type="text" id="alumniSearch" placeholder="Try &ldquo;Java&rdquo;, &ldquo;Google&rdquo;, &ldquo;CSE&rdquo; or &ldquo;2022&rdquo;" autocomplete="off"></div>
  <div id="searchResults"></div>
</section>

<section class="grid2">
  <div class="panel">
    <div class="panel-head"><h2>Upcoming events</h2><a href="events.php">View all &rarr;</a></div>
    <?php if ($events): ?><ul class="list"><?php foreach ($events as $ev): ?>
      <li><div class="date-chip"><b><?= fmt_date($ev['event_date'], 'd') ?></b><small><?= fmt_date($ev['event_date'], 'M') ?></small></div>
      <div class="grow"><b><?= e($ev['title']) ?></b><small><?= e($ev['location']) ?> &middot; <?= fmt_date($ev['event_date'], 'h:i A') ?></small></div></li>
    <?php endforeach; ?></ul>
    <?php else: ?><div class="empty">No upcoming events right now.</div><?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-head"><h2>My connections</h2><a href="my_connections.php">View all &rarr;</a></div>
    <?php if ($mine): ?><ul class="list"><?php foreach ($mine as $m): ?>
      <li><span class="avatar"><?= e(strtoupper(mb_substr($m['full_name'], 0, 1))) ?></span>
      <div class="grow"><b><?= e($m['full_name']) ?></b><small><?= e(trim(($m['job_role'] ?: 'Alumnus') . ($m['current_company'] ? ' at ' . $m['current_company'] : ''))) ?></small></div></li>
    <?php endforeach; ?></ul>
    <?php else: ?><div class="empty">No connections yet. Search above and send your first request.</div><?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Latest jobs &amp; internships</h2><a href="jobs.php">View all &rarr;</a></div>
  <?php if ($jobs): ?><div class="scroll"><table class="tbl"><thead><tr><th>Role</th><th>Company</th><th>Location</th><th>Type</th></tr></thead><tbody>
    <?php foreach ($jobs as $j): ?><tr><td><b><?= e($j['title']) ?></b></td><td><?= e($j['company']) ?></td><td><?= e($j['location'] ?: '—') ?></td><td><span class="pill"><?= e($j['job_type'] ?: 'Open') ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php else: ?><div class="empty">Alumni have not posted any openings yet.</div><?php endif; ?>
</section>

<script>
const input = document.getElementById('alumniSearch'), out = document.getElementById('searchResults');
let timer;
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
function render(list){
  if (list.error){ out.innerHTML = '<div class="empty">'+esc(list.error)+'</div>'; return; }
  if (!list.length){ out.innerHTML = '<div class="empty" style="margin-top:16px">No matching alumni. Try another name, skill, company, year or department.</div>'; return; }
  out.innerHTML = '<div class="results">' + list.map(p => `
    <article class="rcard">
      <div class="rtop"><span class="avatar">${esc((p.full_name||'?').charAt(0).toUpperCase())}</span>
        <div><h3>${esc(p.full_name)}</h3><p>${esc(p.designation||'Alumnus')}${p.company?' &middot; '+esc(p.company):''}</p></div></div>
      <div class="tag-line"><span>${esc(p.department_name||'—')}</span><span>Batch ${esc(p.graduation_year||'—')}</span>${p.experience?`<span>${esc(p.experience)} yrs exp.</span>`:''}</div>
      ${p.skills?`<p style="font-size:13px"><b>Skills:</b> ${esc(p.skills)}</p>`:''}
      <a class="btn sm" href="view_alumni.php?id=${encodeURIComponent(p.user_id)}">View profile &rarr;</a>
    </article>`).join('') + '</div>';
}
input.addEventListener('input', function(){
  clearTimeout(timer);
  const q = this.value.trim();
  if (!q){ out.innerHTML = ''; return; }
  out.innerHTML = '<div class="empty" style="margin-top:16px">Searching&hellip;</div>';
  timer = setTimeout(async () => {
    try { const r = await fetch('student_dashboard.php?action=search&q=' + encodeURIComponent(q)); if(!r.ok) throw 0; render(await r.json()); }
    catch(e){ out.innerHTML = '<div class="empty" style="margin-top:16px">Search is unavailable right now. Please try again.</div>'; }
  }, 300);
});
</script>
<?php dash_close();
