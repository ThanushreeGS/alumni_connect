ALUMNI CONNECT - LOCAL XAMPP SETUP
=================================

STACK
- PHP 8+ (mysqli)
- MySQL / MariaDB through XAMPP
- HTML, CSS, JavaScript
- WebRTC for peer-to-peer audio/video; MySQL polling is used for signaling

INSTALL
1. Stop Apache/MySQL if they are running.
2. Extract this folder into C:\xampp\htdocs\ so the path is:
   C:\xampp\htdocs\alumni_connect\index.php
3. Start Apache and MySQL from XAMPP Control Panel.
4. Open http://localhost/phpmyadmin/
5. Choose Import and import database/alumni_connect.sql.
   The SQL uses CREATE TABLE IF NOT EXISTS and does not drop tables or records.
6. Open http://localhost/alumni_connect/ .

IMPORTANT DATABASE NOTE
This package expects the table/column definitions in database/alumni_connect.sql.
If you already have tables with different columns, back up your database first and compare
Structure in phpMyAdmin before running any ALTER statements. In particular, alumni_records
must contain full_name, department, is_registered, and either graduation_year or graduated_year.
This package's verification and registration code supports either year column name.
The package expects skills.skill_name, alumni_skills(alumni_id, skill_id), and
student_skills(student_id, skill_id).

ALUMNI REGISTRATION FLOW
1. The college/admin inserts alumni into alumni_records before registration.
2. Alumni choose Register as Alumni and verify name, department, graduation year and optional USN.
3. A unique match sets a session verification record and opens alumni_register.php.
4. Registration creates users + alumni_profile and sets alumni_records.is_registered = 1
   in one transaction. Passwords are stored with password_hash().

TEST ACCOUNTS
- Create a student account from the website.
- To test alumni registration, first add a test alumni record using phpMyAdmin:
  INSERT INTO alumni_records(full_name,usn,department,graduation_year,is_registered)
  VALUES('Demo Alumni','DEMO123','CSE',2022,0);
  Then verify using those exact values (USN can be left blank if it is not ambiguous).
- Do not use real personal data for demo accounts.

FEATURES
- Student and alumni registration/login with password hashing and sessions
- Alumni verification against alumni_records
- Dynamic student and alumni dashboards
- Explore alumni with name, department, year and skill filters
- Connection request, accept/reject and accepted connections
- One-to-one messages for accepted connections (AJAX polling)
- Audio/video calls for accepted connections using WebRTC and DB signaling
- Alumni job/internship posts
- Events listing; admin event publishing

ADMIN
Create an admin user manually after registering a normal user, then change its role:
UPDATE users SET role='admin' WHERE email='your-admin-email@example.com';
Admin events page: http://localhost/alumni_connect/admin_events.php

CALLING NOTES
- Browser microphone/camera permissions require localhost or HTTPS.
- The included STUN server helps discover peer addresses. Some NAT/firewall/network
  combinations require a TURN server; no TURN credentials are included.
- Calls use polling for signaling, not a dedicated WebSocket server. For a production
  deployment, use authenticated HTTPS, a TURN service, rate limiting and stronger signaling.
- For a two-person demo, open two separate browser profiles/devices and log in as the
  two users who have an accepted connection. One starts the call; the other answers from
  Messages & Calls.

KNOWN SCOPE
- This is a local academic-project starter package, not a production-hosted service.
- Admin alumni-record management UI is not included; the initial alumni list is loaded
  into alumni_records by the college/admin through phpMyAdmin or a future admin panel.
- Profile photo upload and alumni skill editing are not implemented in this package yet.


=== UPDATE: NEW DESIGN, 3 DASHBOARDS, PASSWORD RESET ===
1. EDIT php/config.php -> set COLLEGE_NAME, COLLEGE_SHORT, COLLEGE_PLACE, CONTACT_EMAIL.
   The campus photo is assets/college.jpg (replace the file to change it).
2. RE-IMPORT database/alumni_connect.sql in phpMyAdmin (safe: adds the new
   password_reset_otps table without touching your data).
3. Dashboards (login redirects by role):
   student_dashboard.php | alumni_dashboard.php | admin_dashboard.php
4. Forgot password: Login -> "Forgot password?" -> email -> 6-digit code -> new password.
   Email settings are in php/config.php (use a Gmail App Password).
5. New page view_alumni.php: students open an alumnus profile and send a connection request.
