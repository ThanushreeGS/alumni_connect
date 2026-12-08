<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';

if (empty($_SESSION['reset_email'])) { header('Location: forgot_password.php'); exit; }

$email = $_SESSION['reset_email'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if (!preg_match('/^\d{6}$/', $otp)) {
        $error = 'Enter all six digits of the code.';
    } else {
        $rec = db_row($conn, 'SELECT id, otp_hash, expires_at, attempts FROM password_reset_otps WHERE email = ? AND is_used = 0 ORDER BY id DESC LIMIT 1', 's', [$email]);

        if (!$rec) {
            $error = 'That code is not valid. Please request a new one.';
        } elseif ((int)$rec['attempts'] >= 5) {
            $error = 'Too many wrong attempts. Please request a new code.';
        } elseif (strtotime($rec['expires_at']) < time()) {
            $error = 'This code has expired. Please request a new one.';
        } elseif (password_verify($otp, $rec['otp_hash'])) {
            $u = $conn->prepare('UPDATE password_reset_otps SET is_used = 1 WHERE id = ?');
            $u->bind_param('i', $rec['id']); $u->execute();
            $_SESSION['reset_verified_email'] = $email;
            $_SESSION['reset_verified_at'] = time();
            header('Location: reset_password.php');
            exit;
        } else {
            $u = $conn->prepare('UPDATE password_reset_otps SET attempts = attempts + 1 WHERE id = ?');
            $u->bind_param('i', $rec['id']); $u->execute();
            $left = 4 - (int)$rec['attempts'];
            $error = 'Incorrect code.' . ($left > 0 ? " $left attempt" . ($left > 1 ? 's' : '') . ' left.' : ' Please request a new code.');
        }
    }
}

$masked = preg_replace('/(?<=.).(?=[^@]*@)/', '*', $email);
auth_open('Verify code', 'Check your inbox.', 'The code is valid for 10 minutes.');
?>
<a class="back" href="forgot_password.php">&larr; Use a different email</a>
<div class="steps-dots"><i class="on"></i><i class="on"></i><i></i></div>
<h1>Enter verification code</h1>
<p class="lead">We sent a 6-digit code to <b><?= e($masked) ?></b>.</p>

<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form method="post" id="otpForm">
  <div class="otp">
    <?php for ($i = 0; $i < 6; $i++): ?><input type="text" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit <?= $i + 1 ?>" <?= $i === 0 ? 'autofocus' : '' ?>><?php endfor; ?>
  </div>
  <input type="hidden" name="otp" id="fullOtp">
  <button class="btn gold">Verify code</button>
</form>
<p class="alt">Did not get it? <a href="forgot_password.php">Send a new code</a></p>

<script>
const boxes=[...document.querySelectorAll('.otp input')];
boxes.forEach((b,i)=>{
  b.addEventListener('input',()=>{b.value=b.value.replace(/\D/g,'').slice(-1);if(b.value&&i<5)boxes[i+1].focus();});
  b.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!b.value&&i>0)boxes[i-1].focus();});
  b.addEventListener('paste',e=>{e.preventDefault();const d=(e.clipboardData.getData('text')||'').replace(/\D/g,'').slice(0,6);
    d.split('').forEach((c,k)=>boxes[k].value=c);boxes[Math.min(d.length,5)].focus();});
});
document.getElementById('otpForm').addEventListener('submit',e=>{
  const v=boxes.map(b=>b.value).join('');
  if(v.length!==6){e.preventDefault();alert('Please enter all six digits.');return;}
  document.getElementById('fullOtp').value=v;
});
</script>
<?php auth_close();
