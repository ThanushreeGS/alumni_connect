<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_once 'php/mailer.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $user = db_row($conn, 'SELECT user_id FROM users WHERE email = ?', 's', [$email]);
        $last = db_row($conn, 'SELECT created_at FROM password_reset_otps WHERE email = ? ORDER BY id DESC LIMIT 1', 's', [$email]);

        if ($last && time() - strtotime($last['created_at']) < 60) {
            $error = 'A code was sent a moment ago. Please wait a minute before requesting another.';
        } else {
            $ok = true;
            // Only send a code when the account exists, but always show the same next step
            // so the page cannot be used to discover which emails are registered.
            if ($user) {
                $otp = (string)random_int(100000, 999999);
                $hash = password_hash($otp, PASSWORD_DEFAULT);
                $expires = date('Y-m-d H:i:s', time() + 600);
                $conn->begin_transaction();
                try {
                    $d = $conn->prepare('DELETE FROM password_reset_otps WHERE email = ?');
                    $d->bind_param('s', $email); $d->execute();
                    $i = $conn->prepare('INSERT INTO password_reset_otps (email, otp_hash, expires_at, attempts, is_used) VALUES (?, ?, ?, 0, 0)');
                    $i->bind_param('sss', $email, $hash, $expires); $i->execute();
                    if (!sendOtpEmail($email, $otp)) throw new Exception('mail failed');
                    $conn->commit();
                } catch (Throwable $e) {
                    $conn->rollback();
                    error_log('Password reset: ' . $e->getMessage());
                    $ok = false;
                }
            }
            if ($ok) {
                $_SESSION['reset_email'] = $email;
                unset($_SESSION['reset_verified_email'], $_SESSION['reset_verified_at']);
                header('Location: verify_reset_otp.php');
                exit;
            }
            $error = 'We could not send the email right now. Please try again in a few minutes.';
        }
    }
}

auth_open('Forgot password', 'Locked out?<br>It happens to everyone.', 'We will email a verification code so you can choose a new password.');
?>
<a class="back" href="login.php">&larr; Back to login</a>
<div class="steps-dots"><i class="on"></i><i></i><i></i></div>
<h1>Forgot your password?</h1>
<p class="lead">Enter the email you registered with. We will send you a 6-digit verification code.</p>

<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form method="post">
  <label for="email">Email address</label>
  <input id="email" type="email" name="email" required autofocus placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>">
  <button class="btn gold">Send verification code</button>
</form>
<p class="alt">Remembered it? <a href="login.php">Log in</a></p>
<?php auth_close();
