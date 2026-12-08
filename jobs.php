
<?php
session_start();

require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/helpers.php';

require_login();

$role = $_SESSION['role'] ?? '';
$uid = (int)($_SESSION['user_id'] ?? 0);

if (!in_array($role, ['student', 'alumni', 'admin'], true)) {
    http_response_code(403);
    exit('You are not allowed to access this page.');
}

$alumniId = null;

if ($role === 'alumni') {
    $alumniId = get_profile_id($conn, $uid, 'alumni');

    if (!$alumniId) {
        exit('Alumni profile not found.');
    }
}

$notice = '';
$error = '';

function canManageJob($job, $role, $uid, $alumniId) {

    if ($role === 'admin') {
        return true;
    }

    if ($role === 'alumni') {
        return (
            (int)($job['created_by'] ?? 0) === $uid ||
            (
                !empty($job['alumni_id']) &&
                (int)$job['alumni_id'] === (int)$alumniId
            )
        );
    }

    return false;
}

// Handle posting, editing and deleting
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // DELETE OPPORTUNITY
    if ($action === 'delete') {

        $postId = (int)($_POST['post_id'] ?? 0);

        $stmt = $conn->prepare(
            "SELECT * FROM job_posts WHERE post_id = ?"
        );
        $stmt->bind_param('i', $postId);
        $stmt->execute();

        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            $error = 'Opportunity not found.';
        } elseif (!canManageJob($job, $role, $uid, $alumniId)) {
            $error = 'You cannot delete this opportunity.';
        } else {

            $stmt = $conn->prepare(
                "DELETE FROM job_posts WHERE post_id = ?"
            );
            $stmt->bind_param('i', $postId);

            if ($stmt->execute()) {
                $notice = 'Opportunity deleted successfully.';
            } else {
                $error = 'Unable to delete the opportunity.';
            }
        }
    }

    // ADD OR UPDATE OPPORTUNITY
    elseif ($action === 'save' && in_array($role, ['admin', 'alumni'], true)) {

        $postId = (int)($_POST['post_id'] ?? 0);

        $title = trim($_POST['title'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $type = trim($_POST['job_type'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $applyUrl = trim($_POST['apply_url'] ?? '');

        $allowedTypes = [
            'Full-time',
            'Internship',
            'Part-time',
            'Contract',
            'Remote'
        ];

        if (!$title || !$company || !$description) {
            $error = 'Please fill in all required fields.';
        } elseif (!in_array($type, $allowedTypes, true)) {
            $error = 'Please select a valid opportunity type.';
        } elseif ($applyUrl !== '' && !filter_var($applyUrl, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid application URL.';
        } else {

            if ($postId > 0) {

                $stmt = $conn->prepare(
                    "SELECT * FROM job_posts WHERE post_id = ?"
                );
                $stmt->bind_param('i', $postId);
                $stmt->execute();

                $existingJob = $stmt->get_result()->fetch_assoc();

                if (!$existingJob) {
                    $error = 'Opportunity not found.';
                } elseif (!canManageJob($existingJob, $role, $uid, $alumniId)) {
                    $error = 'You cannot edit this opportunity.';
                } else {

                    $stmt = $conn->prepare(
                        "UPDATE job_posts
                         SET title = ?, company = ?, location = ?,
                             job_type = ?, description = ?, apply_url = ?
                         WHERE post_id = ?"
                    );

                    $stmt->bind_param(
                        'ssssssi',
                        $title,
                        $company,
                        $location,
                        $type,
                        $description,
                        $applyUrl,
                        $postId
                    );

                    if ($stmt->execute()) {
                        $notice = 'Opportunity updated successfully.';
                    } else {
                        $error = 'Unable to update the opportunity.';
                    }
                }

            } else {

                $newAlumniId = $role === 'alumni' ? $alumniId : null;

                $stmt = $conn->prepare(
                    "INSERT INTO job_posts
                     (alumni_id, created_by, title, company, location,
                      job_type, description, apply_url)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    'iissssss',
                    $newAlumniId,
                    $uid,
                    $title,
                    $company,
                    $location,
                    $type,
                    $description,
                    $applyUrl
                );

                if ($stmt->execute()) {
                    $notice = 'Opportunity published successfully.';
                } else {
                    $error = 'Unable to publish the opportunity.';
                }
            }
        }
    }
}

// Load opportunity selected for editing
$editJob = null;

if (isset($_GET['edit']) && in_array($role, ['admin', 'alumni'], true)) {

    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM job_posts WHERE post_id = ?"
    );
    $stmt->bind_param('i', $editId);
    $stmt->execute();

    $editJob = $stmt->get_result()->fetch_assoc();

    if (!$editJob || !canManageJob($editJob, $role, $uid, $alumniId)) {
        $editJob = null;
        $error = 'You cannot edit this opportunity.';
    }
}

// Fetch all opportunities
$rows = $conn->query(
    "SELECT j.*,
            COALESCE(poster.full_name, alumni_user.full_name, 'Alumni') AS poster_name
     FROM job_posts j
     LEFT JOIN users poster ON poster.user_id = j.created_by
     LEFT JOIN alumni_profile ap ON ap.alumni_id = j.alumni_id
     LEFT JOIN users alumni_user ON alumni_user.user_id = ap.user_id
     ORDER BY j.created_at DESC"
);

if (!$rows) {
    exit('Unable to load opportunities.');
}

$dashboard = [
    'student' => 'student_dashboard.php',
    'alumni' => 'alumni_dashboard.php',
    'admin' => 'admin_events.php'
][$role];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Job & Internship Opportunities | MITT Alumni Connect</title>

<link rel="stylesheet" href="css/app.css">
<link rel="stylesheet" href="css/theme.css">
<link rel="stylesheet" href="style.css">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
rel="stylesheet">

<style>

.jobs-container {
    max-width: 1050px;
    margin: 35px auto;
    padding: 0 18px;
}

.jobs-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.jobs-header h1 {
    margin: 0 0 7px;
}

.jobs-header p {
    margin: 0;
    opacity: .7;
}

.jobs-header a {
    text-decoration: none;
}

.job-form {
    max-width: 760px;
    margin: 0 auto 35px;
    padding: 25px;
}

.job-form h2 {
    margin-top: 0;
}

.job-form label {
    display: block;
    margin: 14px 0 7px;
    font-weight: 600;
}

.job-form input,
.job-form select,
.job-form textarea {
    width: 100%;
    box-sizing: border-box;
}

.job-form textarea {
    min-height: 120px;
    resize: vertical;
}

.job-form .two-col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.job-form button {
    margin-top: 20px;
}

.jobs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 22px;
}

.job-card {
    padding: 22px;
    border-radius: 15px;
    border: 1px solid rgba(120,120,150,.18);
    background: var(--card, #fff);
    box-shadow: 0 7px 24px rgba(0,0,0,.05);
}

.job-card h3 {
    margin: 15px 0 8px;
}

.job-card p {
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.job-type {
    display: inline-block;
    background: #eee9ff;
    color: #6246ad;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.job-company {
    font-weight: 600;
}

.job-poster {
    font-size: 12px;
    opacity: .7;
    margin-top: 16px;
}

.job-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 16px;
}

.job-actions a,
.job-actions button,
.apply-link {
    display: inline-block;
    padding: 9px 13px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.edit-link {
    background: #eee9ff;
    color: #6246ad;
}

.delete-button {
    border: none;
    background: #ffe8e8;
    color: #b42318;
}

.apply-link {
    background: #6246ad;
    color: white;
    margin-top: 12px;
}

.notice-success {
    background: #e5f7eb;
    color: #167348;
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.notice-error {
    background: #ffe8e8;
    color: #b42318;
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.jobs-heading {
    margin: 25px 0 18px;
}

@media(max-width:600px) {
    .job-form .two-col {
        grid-template-columns: 1fr;
    }

    .job-form {
        padding: 17px;
    }
}

</style>

</head>

<body>

<main class="jobs-container">

    <header class="jobs-header">

        <div>
            <p class="events-eyebrow">MITT ALUMNI CONNECT</p>
            <h1>Job & Internship Opportunities</h1>
            <p>Discover and share career opportunities with our community.</p>
        </div>

        <a href="<?= e($dashboard) ?>">← Dashboard</a>

    </header>

    <?php if ($notice): ?>
        <div class="notice-success"><?= e($notice) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice-error"><?= e($error) ?></div>
    <?php endif; ?>


    <!-- ADMIN AND ALUMNI POSTING FORM -->

    <?php if (in_array($role, ['admin', 'alumni'], true)): ?>

        <form class="auth-card job-form" method="post">

            <h2><?= $editJob ? 'Edit Opportunity' : 'Post a New Opportunity' ?></h2>

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="post_id"
                   value="<?= $editJob ? (int)$editJob['post_id'] : 0 ?>">

            <div class="two-col">

                <div>
                    <label>Job / Internship Title *</label>
                    <input name="title" required maxlength="160"
                           value="<?= e($editJob['title'] ?? '') ?>"
                           placeholder="e.g. Software Developer Intern">
                </div>

                <div>
                    <label>Company *</label>
                    <input name="company" required maxlength="150"
                           value="<?= e($editJob['company'] ?? '') ?>"
                           placeholder="Company name">
                </div>

                <div>
                    <label>Location</label>
                    <input name="location" maxlength="150"
                           value="<?= e($editJob['location'] ?? '') ?>"
                           placeholder="e.g. Bengaluru / Remote">
                </div>

                <div>
                    <label>Opportunity Type *</label>

                    <select name="job_type" required>
                        <?php
                        $types = [
                            'Full-time',
                            'Internship',
                            'Part-time',
                            'Contract',
                            'Remote'
                        ];

                        $selectedType = $editJob['job_type'] ?? 'Full-time';

                        foreach ($types as $type):
                        ?>
                            <option value="<?= e($type) ?>"
                                <?= $selectedType === $type ? 'selected' : '' ?>>
                                <?= e($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Application URL</label>
                    <input type="url" name="apply_url" maxlength="500"
                           value="<?= e($editJob['apply_url'] ?? '') ?>"
                           placeholder="https://example.com/apply">
                </div>

            </div>

            <label>Description *</label>

            <textarea name="description" required
                      placeholder="Describe the role, requirements and responsibilities..."><?= e($editJob['description'] ?? '') ?></textarea>

            <button type="submit" class="app-btn">
                <?= $editJob ? 'Update Opportunity' : 'Publish Opportunity' ?>
            </button>

            <?php if ($editJob): ?>
                <a href="jobs.php">Cancel Editing</a>
            <?php endif; ?>

        </form>

    <?php endif; ?>


    <!-- ALL OPPORTUNITIES -->

    <section>

        <div class="jobs-heading">
            <h2>Available Opportunities</h2>
            <p>Explore opportunities shared by our alumni and institution.</p>
        </div>

        <div class="jobs-grid">

            <?php if ($rows->num_rows === 0): ?>

                <p class="empty-state">No opportunities posted yet.</p>

            <?php else: ?>

                <?php while ($job = $rows->fetch_assoc()): ?>

                    <article class="job-card">

                        <span class="job-type">
                            <?= e($job['job_type']) ?>
                        </span>

                        <h3><?= e($job['title']) ?></h3>

                        <p class="job-company">
                            <?= e($job['company']) ?>
                        </p>

                        <p>📍 <?= e($job['location'] ?: 'Location not specified') ?></p>

                        <p>
                            <?= nl2br(e($job['description'])) ?>
                        </p>

                        <div class="job-poster">
                            Posted by <?= e($job['poster_name']) ?>
                            <br>
                            <?= e($job['created_at']) ?>
                        </div>

                        <?php if (!empty($job['apply_url'])): ?>
                            <a class="apply-link"
                               href="<?= e($job['apply_url']) ?>"
                               target="_blank"
                               rel="noopener noreferrer">
                                Apply / Learn More →
                            </a>
                        <?php endif; ?>

                        <?php if (canManageJob($job, $role, $uid, $alumniId)): ?>

                            <div class="job-actions">

                                <a class="edit-link"
                                   href="jobs.php?edit=<?= (int)$job['post_id'] ?>">
                                    Edit
                                </a>

                                <form method="post"
                                      onsubmit="return confirm('Are you sure you want to delete this opportunity?');">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden" name="post_id"
                                           value="<?= (int)$job['post_id'] ?>">

                                    <button type="submit" class="delete-button">
                                        Delete
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endwhile; ?>

            <?php endif; ?>

        </div>

    </section>

</main>

</body>
</html>
