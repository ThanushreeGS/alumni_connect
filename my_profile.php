
<?php
session_start();

require_once 'php/db.php';
require_once 'php/helpers.php';

require_login();

$uid = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bio = trim($_POST['bio'] ?? '');

    if ($role === 'alumni') {

        $company = trim($_POST['current_company'] ?? '');
        $job = trim($_POST['job_role'] ?? '');
        $skillsInput = trim($_POST['skills'] ?? '');

        $aid = get_profile_id($conn, $uid, 'alumni');

        try {
            $conn->begin_transaction();

            // Update alumni profile
            $s = $conn->prepare(
                "UPDATE alumni_profile
                 SET bio=?, current_company=?, job_role=?
                 WHERE alumni_id=?"
            );

            $s->bind_param('sssi', $bio, $company, $job, $aid);
            $s->execute();

            // Remove previous skill mappings
            $s = $conn->prepare(
                "DELETE FROM alumni_skills WHERE alumni_id=?"
            );

            $s->bind_param('i', $aid);
            $s->execute();

            // Split skills by comma or newline
            $skillNames = preg_split('/[,;\r\n]+/', $skillsInput);

            $seen = [];

            foreach ($skillNames as $skillName) {

                $skillName = trim($skillName);

                if ($skillName === '') {
                    continue;
                }

                $key = strtolower($skillName);

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                // Add skill if it does not already exist
                $s = $conn->prepare(
                    "INSERT IGNORE INTO skills (skill_name)
                     VALUES (?)"
                );

                $s->bind_param('s', $skillName);
                $s->execute();

                // Get skill ID
                $s = $conn->prepare(
                    "SELECT skill_id FROM skills
                     WHERE skill_name=?"
                );

                $s->bind_param('s', $skillName);
                $s->execute();

                $result = $s->get_result();
                $skill = $result->fetch_assoc();

                if ($skill) {

                    $skillId = (int)$skill['skill_id'];

                    // Link skill to alumni
                    $s = $conn->prepare(
                        "INSERT IGNORE INTO alumni_skills
                         (alumni_id, skill_id)
                         VALUES (?, ?)"
                    );

                    $s->bind_param('ii', $aid, $skillId);
                    $s->execute();
                }
            }

            $conn->commit();

            $notice = 'Profile and skills updated successfully!';

        } catch (Throwable $e) {

            $conn->rollback();

            $notice = 'Unable to update profile. Please try again.';
        }

    } else {

        $sid = get_profile_id($conn, $uid, 'student');

        $s = $conn->prepare(
            "UPDATE students_profile SET bio=? WHERE student_id=?"
        );

        $s->bind_param('si', $bio, $sid);
        $s->execute();

        $notice = 'Profile updated successfully.';
    }
}

// Fetch profile information
if ($role === 'alumni') {

    $s = $conn->prepare(
        "SELECT u.full_name, u.email, p.*
         FROM users u
         JOIN alumni_profile p ON p.user_id=u.user_id
         WHERE u.user_id=?"
    );

} else {

    $s = $conn->prepare(
        "SELECT u.full_name, u.email, p.*
         FROM users u
         JOIN students_profile p ON p.user_id=u.user_id
         WHERE u.user_id=?"
    );
}

$s->bind_param('i', $uid);
$s->execute();

$p = $s->get_result()->fetch_assoc();

if (!$p) {
    exit('Profile not found.');
}

// Fetch saved alumni skills
$skillsText = '';

if ($role === 'alumni') {

    $aid = (int)$p['alumni_id'];

    $s = $conn->prepare(
        "SELECT s.skill_name
         FROM alumni_skills als
         JOIN skills s ON s.skill_id=als.skill_id
         WHERE als.alumni_id=?
         ORDER BY s.skill_name"
    );

    $s->bind_param('i', $aid);
    $s->execute();

    $result = $s->get_result();

    $savedSkills = [];

    while ($row = $result->fetch_assoc()) {
        $savedSkills[] = $row['skill_name'];
    }

    $skillsText = implode(', ', $savedSkills);
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>My Profile</title>

<link rel="stylesheet" href="css/app.css">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="css/theme.css">

</head>

<body>

<main class="auth-wrap">

<section class="auth-card wide">

<h1>My Profile</h1>

<?php if ($notice): ?>
<div class="notice success">
<?= e($notice) ?>
</div>
<?php endif; ?>

<p>
<b><?= e($p['full_name']) ?></b>
· <?= e($p['email']) ?>
</p>

<form method="post">

<?php if ($role === 'alumni'): ?>

<label>Current company</label>

<input
type="text"
name="current_company"
value="<?= e($p['current_company'] ?? '') ?>"
>

<label>Job role</label>

<input
type="text"
name="job_role"
value="<?= e($p['job_role'] ?? '') ?>"
>

<label>My Skills</label>

<textarea
name="skills"
rows="3"
placeholder="Java, Python, PHP, MySQL, HTML, CSS"
><?= e($skillsText) ?></textarea>

<small>
Enter skills separated by commas.
Example: Java, Python, PHP, MySQL
</small>

<?php endif; ?>

<label>About you</label>

<textarea
name="bio"
rows="5"
><?= e($p['bio'] ?? '') ?></textarea>

<button class="app-btn" type="submit">
Save Profile
</button>

</form>

<p>
<a href="<?= ($role === 'student'
    ? 'student_dashboard.php'
    : 'alumni_dashboard.php') ?>">
Back to dashboard
</a>
</p>

</section>
</main>

</body>
</html>
