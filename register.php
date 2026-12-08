<?php
session_start();
require_once 'php/helpers.php';
auth_open('Register', 'Join the<br>' . e(COLLEGE_SHORT) . ' network.', 'Students register with their USN. Alumni are verified against college records.');
?>
<a class="back" href="index.php">&larr; Back to home</a>
<h1>Create your account</h1>
<p class="lead">Choose the account type that describes you.</p>

<a class="btn gold" href="student_register.php">student</a>
<a class="btn ghost" href="verification.php">alumni</a>

<p class="alt">Already have an account? <a href="login.php">Log in</a></p>
<?php auth_close();
