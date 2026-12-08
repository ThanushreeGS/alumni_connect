<?php
require_once __DIR__ . '/env.php';

/* College details */
define('COLLEGE_NAME', 'Maharaja Institute of Technology,Thandavapura');
define('COLLEGE_SHORT', 'MITT');
define('COLLEGE_TAGLINE', 'Alumni Association');
define('COLLEGE_PLACE', 'MYSuru, Karnataka');
define('COLLEGE_IMAGE', 'assets/college.jpg');
define('CONTACT_EMAIL', 'alumni@yourcollege.edu');

/* Gmail SMTP settings */
define('SMTP_HOST', env_value('MAIL_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int) env_value('MAIL_PORT', '587'));
define('SMTP_USER', env_value('MAIL_USERNAME'));
define('SMTP_PASS', env_value('MAIL_PASSWORD'));
define('SMTP_FROMNAME', env_value('MAIL_FROM_NAME', 'Alumni Connect'));

/* Database settings - retained for compatibility */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = env_value('DB_HOST');
$username = env_value('DB_USER');
$password = env_value('DB_PASS');
$database = env_value('DB_NAME');
?>
