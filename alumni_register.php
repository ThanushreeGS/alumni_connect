
<?php
session_start();

require_once 'php/db.php';
require_once 'php/helpers.php';

if (empty($_SESSION['pending_alumni_id'])) {
    header('Location: verification.php');
    exit;
}

$pendingId = (int)$_SESSION['pending_alumni_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $enteredOtp = trim($_POST['otp'] ?? '');

    try {

        if (!preg_match('/^\d{6}$/', $enteredOtp)) {
            throw new Exception('Enter a valid 6-digit OTP.');
        }

        $stmt = $conn->prepare(
            'SELECT p.*, o.otp_hash, o.expires_at, o.attempts
             FROM pending_alumni_registrations p
             JOIN registration_otps o ON p.pending_id = o.pending_id
             WHERE p.pending_id = ?
             ORDER BY o.otp_id DESC LIMIT 1'
        );

        $stmt->bind_param('i', $pendingId);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();

        if (!$data) {
            throw new Exception('Registration session expired. Please register again.');
        }

        if ((int)$data['attempts'] >= 5) {
            throw new Exception('Maximum OTP attempts reached. Please register again.');
        }

        if (strtotime($data['expires_at']) < time()) {
            throw new Exception('OTP expired. Please register again.');
        }

        if (!password_verify($enteredOtp, $data['otp_hash'])) {

            $update = $conn->prepare(
                'UPDATE registration_otps
                 SET attempts = attempts + 1
                 WHERE pending_id = ?'
            );

            $update->bind_param('i', $pendingId);
            $update->execute();

            throw new Exception('Incorrect OTP. Please try again.');
        }

        // Activate the account only after successful verification
        $conn->begin_transaction();

        $rid = (int)$data['record_id'];

        $recordCheck = $conn->prepare(
            'SELECT record_id FROM alumni_records
             WHERE record_id = ? AND is_registered = 0
             FOR UPDATE'
        );

        $recordCheck->bind_param('i', $rid);
        $recordCheck->execute();

        if (!$recordCheck->get_result()->fetch_assoc()) {
            throw new Exception('This alumni record has already been registered.');
        }

        // Check email again
        $emailCheck = $conn->prepare(
            'SELECT user_id FROM users WHERE email = ?'
        );

        $emailCheck->bind_param('s', $data['email']);
        $emailCheck->execute();

        if ($emailCheck->get_result()->num_rows > 0) {
            throw new Exception('This email is already registered.');
        }

        // Create actual user
        $userInsert = $conn->prepare(
            "INSERT INTO users(full_name, email, password, role)
             VALUES (?, ?, ?, 'alumni')"
        );

        $userInsert->bind_param(
            'sss',
            $data['full_name'],
            $data['email'],
            $data['password_hash']
        );

        $userInsert->execute();

        $uid = $conn->insert_id;

        // Create alumni profile
        $profileInsert = $conn->prepare(
            "INSERT INTO alumni_profile
            (user_id, department, graduation_year, current_company,
             job_role, experience_years, bio, verification_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'verified')"
        );

        $profileInsert->bind_param(
            'isissis',
            $uid,
            $data['department'],
            $data['graduation_year'],
            $data['current_company'],
            $data['job_role'],
            $data['experience_years'],
            $data['bio']
        );

        $profileInsert->execute();

        // Mark college record as registered
        $recordUpdate = $conn->prepare(
            'UPDATE alumni_records
             SET is_registered = 1
             WHERE record_id = ?'
        );

        $recordUpdate->bind_param('i', $rid);
        $recordUpdate->execute();

        // Delete pending registration and OTP
        $delete = $conn->prepare(
            'DELETE FROM pending_alumni_registrations
             WHERE pending_id = ?'
        );

        $delete->bind_param('i', $pendingId);
        $delete->execute();

        $conn->commit();

        unset($_SESSION['pending_alumni_id']);

        $success = 'Your email has been verified and your alumni account is now active.';

        header('Location: login.php?registered=success');
        exit;

    } catch (Throwable $e) {

        if ($conn->errno === 0) {
            // No action needed here; transaction state is checked below.
        }

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }

        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Email | Alumni Connect</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="css/app.css"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="css/theme.css">

<style>
.otp-card {
    max-width: 460px;
    margin: 60px auto;
    padding: 38px 30px;
    text-align: center;
}

.otp-icon {
    width: 65px;
    height: 65px;
    margin: 0 auto 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 18px;
    background: #ede9fe;
    color: #6d28d9;
    font-size: 30px;
}

.otp-input {
    width: 100%;
    padding: 15px;
    margin: 22px 0;
    border: 1px solid #d8d4e8;
    border-radius: 10px;
    text-align: center;
    font-size: 25px;
    font-weight: 700;
    letter-spacing: 12px;
    box-sizing: border-box;
}

.otp-input:focus {
    outline: none;
    border-color: #8b5cf6;
    box-shadow: 0 0 0 3px rgba(139,92,246,.12);
}

.otp-card .app-btn {
    width: 100%;
}

.otp-subtitle {
    color: #64748b;
    line-height: 1.7;
}

</style>
</head>

<body>

<main class="auth-wrap">

<section class="auth-card otp-card">

<div class="otp-icon">✉</div>

<h1>Verify Your Email</h1>

<p class="otp-subtitle">
We've sent a 6-digit verification code to your email address.
Enter the code below to activate your Alumni Connect account.
</p>

<?php if ($error): ?>
<div class="notice error"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST">

<label for="otp">Verification Code</label>

<input
    class="otp-input"
    type="text"
    id="otp"
    name="otp"
    inputmode="numeric"
    pattern="[0-9]{6}"
    maxlength="6"
    placeholder="000000"
    autocomplete="one-time-code"
    required
>

<button class="app-btn" type="submit">
Verify & Activate Account
</button>

</form>

<p class="otp-subtitle" style="margin-top:22px;">
Your verification code expires in 5 minutes.
</p>

</section>
</main>

</body>
</html>
