<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_once 'php/mailer.php';

// Must pass verification.php first
if (empty($_SESSION['verified_alumni_record_id'])) {
    header('Location: verification.php');
    exit;
}

$rid = (int)$_SESSION['verified_alumni_record_id'];
$error = '';

$record = db_row($conn,
    'SELECT record_id, full_name, department, graduation_year, email FROM alumni_records WHERE record_id = ? AND is_registered = 0',
    'i', [$rid]);

if (!$record) {
    unset($_SESSION['verified_alumni_record_id']);
    header('Location: verification.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    // Profile details (company, role, experience, bio) are added later from My Profile
    $company = ''; $role = ''; $exp = 0; $bio = '';

    try {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Enter a valid email address.');
        if (strlen($password) < 8) throw new Exception('Password must be at least 8 characters.');
        if ($password !== $confirm) throw new Exception('Passwords do not match.');
        if (db_val($conn, 'SELECT user_id FROM users WHERE email = ?', 's', [$email])) {
            throw new Exception('This email is already registered.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Replace any earlier unfinished attempt for this record
        $del = $conn->prepare('DELETE FROM pending_alumni_registrations WHERE record_id = ?');
        $del->bind_param('i', $rid);
        $del->execute();

        $ins = $conn->prepare(
            'INSERT INTO pending_alumni_registrations
             (record_id, full_name, email, password_hash, department, graduation_year,
              current_company, job_role, experience_years, bio)
             VALUES (?,?,?,?,?,?,?,?,?,?)');
        $ins->bind_param('issssissis',
            $rid, $record['full_name'], $email, $hash, $record['department'],
            $record['graduation_year'], $company, $role, $exp, $bio);
        $ins->execute();
        $pendingId = (int)$conn->insert_id;

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);
        $expires = date('Y-m-d H:i:s', time() + 300);

        $o = $conn->prepare('INSERT INTO registration_otps (pending_id, otp_hash, expires_at) VALUES (?,?,?)');
        $o->bind_param('iss', $pendingId, $otpHash, $expires);
        $o->execute();

        if (!sendRegistrationOtpEmail($email, $otp)) {
            throw new Exception('Could not send the verification email. Check the SMTP settings in php/config.php (Gmail app password) and your internet connection.');
        }

        $_SESSION['pending_alumni_id'] = $pendingId;
        unset($_SESSION['verified_alumni_record_id']);
        header('Location: alumni_register.php');
        exit;

    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alumni Registration</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="css/app.css"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="css/theme.css">
</head>
<body>
<main class="auth-wrap">
<section class="auth-card wide">
<h1>Create Your Account</h1>
<p>Verified as <b><?= e($record['full_name']) ?></b> &middot; <?= e($record['department']) ?> &middot; <?= e($record['graduation_year']) ?></p>

<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form method="post">
  <div class="two-col">
    <div><label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? ($record['email'] ?? '')) ?>"></div>
    <div></div>
    <div><label>Password</label><input type="password" name="password" minlength="8" required></div>
    <div><label>Confirm password</label><input type="password" name="confirm_password" minlength="8" required></div>
  </div>
  <p style="color:#64748b;font-size:14px">You can add your company, job role and bio later from <b>My Profile</b>.</p>
  <button class="app-btn" type="submit">Send verification code</button>
</form>
</section>
</main>
</body>
</html>
