<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_login('admin');

$notice = '';
$error = '';
$editing = null;

if (empty($_SESSION['csrf_token'])) csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $recordId = (int)($_POST['record_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $usn = trim($_POST['usn'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $year = (int)($_POST['graduation_year'] ?? 0);
        $email = trim($_POST['email'] ?? '');

        if ($fullName === '' || $department === '' || $year < 1950 || $year > ((int)date('Y') + 10)) {
            $error = 'Enter a name, department, and a valid graduation year.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address or leave it blank.';
        } else {
            if ($recordId > 0) {
                $stmt = $conn->prepare('UPDATE alumni_records SET full_name=?, usn=NULLIF(?,\'\'), department=?, 
                graduation_year=?, 
                email=NULLIF(?,\'\') WHERE record_id=?');
                $stmt->bind_param('sssisi', $fullName, $usn, $department, $year, $email, $recordId);
                $stmt->execute();
                $notice = 'Alumni record updated.';
            } else {
                $stmt = $conn->prepare('INSERT INTO alumni_records (full_name, usn, department, graduation_year, email, is_registered) VALUES (?, NULLIF(?,\'\'), ?, ?, NULLIF(?,\'\'), 0)');
                $stmt->bind_param('sssis', $fullName, $usn, $department, $year, $email);
                $stmt->execute();
                $notice = 'Alumni verification record added successfully.';
            }
        }
    } elseif ($action === 'delete') {
        $recordId = (int)($_POST['record_id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM alumni_records WHERE record_id=? AND is_registered=0');
        $stmt->bind_param('i', $recordId);
        $stmt->execute();
        if ($stmt->affected_rows > 0) $notice = 'Unregistered alumni record deleted.';
        else $error = 'This record could not be deleted. Registered records are protected.';
    }
}

if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM alumni_records WHERE record_id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc();
}

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $conn->prepare('SELECT * FROM alumni_records WHERE full_name LIKE ? OR usn LIKE ? OR department LIKE ? OR email LIKE ? ORDER BY record_id DESC');
    $stmt->bind_param('ssss', $like, $like, $like, $like);
    $stmt->execute();
    $records = $stmt->get_result();
} else {
    $records = $conn->query('SELECT * FROM alumni_records ORDER BY record_id DESC');
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Alumni Records | Admin</title>
        <link rel="stylesheet" href="css/app.css"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="css/theme.css"></head>
<body>
    <main class="directory-wrap">
<header class="app-top"><div>
    <h1>Alumni Verification Records</h1>
    <p>Add and maintain the college alumni list used during alumni verification.</p></div>
    <a href="admin_dashboard.php">Back to Dashboard</a></header>
<?php if($notice): ?>
    <div class="notice success"><?=e($notice)?></div><?php endif; ?>
<?php if($error): ?>
    <div class="notice error"><?=e($error)?></div><?php endif; ?>
<section class="auth-card wide inline-form">
<h2><?=$editing ? 'Edit Alumni Record' : 'Add Alumni Record'?></h2>
<p class="muted">These details are matched when an alumnus verifies before registering. USN and email are optional.</p>
<form method="post">
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="record_id" value="<?=e($editing['record_id'] ?? 0)?>">
<div class="two-col">
<div><label>Full name</label>
<input name="full_name" required maxlength="120" value="<?=e($editing['full_name'] ?? '')?>">
</div>
<div><label>USN (optional)</label>
<input name="usn" maxlength="30" value="<?=e($editing['usn'] ?? '')?>"></div>
<div><label>Department</label>
<input name="department" required maxlength="100" placeholder="e.g. Computer Science" value="<?=e($editing['department'] ?? '')?>"></div>
<div><label>Graduation year</label>
<input type="number" name="graduation_year" required min="1950" max="<?=((int)date('Y')+10)?>" value="<?=e($editing['graduation_year'] ?? '')?>"></div>
<div><label>Email (optional)</label>
<input type="email" name="email" maxlength="150" value="<?=e($editing['email'] ?? '')?>"></div>
</div>
<button class="app-btn" type="submit"><?=$editing ? 'Save Changes' : 'Add Alumni Record'?></button>
<?php if($editing): ?><a class="clear-link" href="admin_alumni_records.php">Cancel edit</a><?php endif; ?>
</form></section>
<form class="filter-bar" method="get">
    <input name="search" placeholder="Search name, USN, department or email" value="<?=e($search)?>">
    <button class="app-btn" type="submit">Search</button>
    <a class="clear-link" href="admin_alumni_records.php">Clear</a></form>
<h2 class="section-title">Alumni Records (<?=$records->num_rows?>)</h2>
<div style="overflow-x:auto;background:white;border-radius:14px;padding:8px">
    <table style="width:100%;border-collapse:collapse;min-width:850px">
<thead><tr><?php foreach(['Name','USN','Department','Graduation Year','Email','Status','Actions'] as $heading): ?>
    <th style="text-align:left;padding:13px"><?=e($heading)?></th><?php endforeach; ?></tr></thead>
<tbody>
<?php if($records->num_rows): while($r=$records->fetch_assoc()): ?>
<tr style="border-top:1px solid #edf0f5">
<td style="padding:13px"><?=e($r['full_name'])?></td>
<td style="padding:13px"><?=e($r['usn'] ?: '—')?></td>
<td style="padding:13px"><?=e($r['department'])?></td>
<td style="padding:13px"><?=e($r['graduation_year'])?></td>
<td style="padding:13px"><?=e($r['email'] ?: '—')?></td>
<td style="padding:13px"><span class="status <?=$r['is_registered'] ? 'accepted' : 'pending'?>"><?=$r['is_registered'] ? 'Registered' : 'Not registered'?></span></td>
<td style="padding:13px;white-space:nowrap"><a href="?edit=<?=(int)$r['record_id']?>">Edit</a>
<?php if(!(int)$r['is_registered']): ?>
    <form method="post" style="display:inline" onsubmit="return confirm('Delete this alumni verification record?')">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="record_id" value="<?=(int)$r['record_id']?>">
        <button type="submit" style="border:0;background:none;color:#b42332;cursor:pointer;margin-left:10px">Delete</button>
    </form>
<?php endif; ?></td>
</tr>
<?php endwhile; else: ?>
    <tr>
    <td colspan="7" style="padding:18px;color:#758096">No matching alumni records found.</td></tr><?php endif; ?>
</tbody></table>
</div>
<p class="muted" style="margin-top:14px">Registered records are protected from deletion so the admin cannot accidentally remove a record already used for alumni registration.</p>
</main>
</body>
</html>
