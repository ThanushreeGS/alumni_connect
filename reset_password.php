<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';

/* Must have passed the OTP step in the last 15 minutes. */
if (empty($_SESSION['reset_verified_email']) || time() - ($_SESSION['reset_verified_at'] ?? 0) > 900) {
    unset($_SESSION['reset_verified_email'], $_SESSION['reset_verified_at']);
    header('Location: forgot_password.php');
    exit;
}

$email = $_SESSION['reset_verified_email'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    $cf = $_POST['confirm_password'] ?? '';

    if (strlen($pw) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($pw !== $cf) {
        $error = 'Passwords do not match.';
    } else {
        $conn->begin_transaction();
        try {
            if (!db_row($conn, 'SELECT id FROM password_reset_otps WHERE email = ? AND is_used = 1 ORDER BY id DESC LIMIT 1', 's', [$email])) {
                throw new Exception('Please verify your code again.');
            }
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $u = $conn->prepare('UPDATE users SET password = ? WHERE email = ?');
            $u->bind_param('ss', $hash, $email); $u->execute();
            $d = $conn->prepare('DELETE FROM password_reset_otps WHERE email = ?');
            $d->bind_param('s', $email); $d->execute();
            $conn->commit();
            unset($_SESSION['reset_email'], $_SESSION['reset_verified_email'], $_SESSION['reset_verified_at']);
            header('Location: login.php?reset=1');
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

auth_open('Reset password', 'Almost there.', 'Choose a strong new password you have not used before.');
?>
<div class="steps-dots"><i class="on"></i><i class="on"></i><i class="on"></i></div>
<h1>Set a new password</h1>
<p class="lead">Create a new password for <b><?= e($email) ?></b>.</p>

<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form method="post">
  <label for="p1">New password</label>
  <div class="pw"><input id="p1" type="password" name="password" minlength="8" required autocomplete="new-password" autofocus>
    <button type="button" onclick="var i=document.getElementById('p1');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Show':'Hide'">Show</button></div>
  <label for="p2">Confirm new password</label>
  <input id="p2" type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
  <p class="muted" style="font-size:13px;margin:8px 0 0">Minimum 8 characters.</p>
  <button class="btn gold">Update password</button>
</form>
<?php auth_close();
