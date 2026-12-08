<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';

$homes = ['student' => 'student_dashboard.php', 'alumni' => 'alumni_dashboard.php', 'admin' => 'admin_dashboard.php'];

/* Already logged in? Go straight to the right dashboard. */
if (!empty($_SESSION['user_id']) && isset($homes[$_SESSION['role'] ?? ''])) {
    header('Location: ' . $homes[$_SESSION['role']]);
    exit;
}

$error = '';
$notice = isset($_GET['reset']) ? 'Password updated. Please log in with your new password.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $user = db_row($conn, 'SELECT user_id,full_name,email,password,role FROM users WHERE email=? LIMIT 1', 's', [$email]);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        header('Location: ' . ($homes[$user['role']] ?? 'index.php'));
        exit;
    }
    $error = 'Incorrect email or password.';
}

auth_open('Login', 'Welcome back to the<br>alumni family.', 'Log in to reach your dashboard, connections and messages.');
?>
<a class="back" href="index.php">&larr; Back to home</a>
<h1>Welcome back</h1>
<p class="lead">Log in to your Alumni Connect account.</p>

<?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form method="post" autocomplete="on">
  <label for="email">Email address</label>
  <input id="email" type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">

  <label for="password">Password</label>
  <div class="pw">
    <input id="password" type="password" name="password" required autocomplete="current-password">
    <button type="button" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Show':'Hide'">Show</button>
  </div>

  <div class="row"><span></span><a href="forgot_password.php">Forgot password?</a></div>
  <button class="btn gold">Log in</button>
</form>
<p class="alt">New here? <a href="register.php">Create an account</a></p>
<?php auth_close();
