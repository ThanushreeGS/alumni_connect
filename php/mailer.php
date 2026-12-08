
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';

function sendOtpEmail($recipientEmail, $otp) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->setFrom(SMTP_USER, SMTP_FROMNAME);
        $mail->addAddress($recipientEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Alumni Connect - Password Reset OTP';

        $mail->Body = '
        <div style="background:#f4f4f8;padding:30px;font-family:Arial,sans-serif;">
          <div style="max-width:500px;margin:auto;background:#ffffff;
                      padding:35px;border-radius:12px;text-align:center;">
            <h2 style="color:#0f2342;font-family:Georgia,serif;">' . htmlspecialchars(COLLEGE_NAME) . '</h2>
            <h3>Password Reset Verification</h3>
            <p>Your password reset verification code is:</p>
            <div style="font-size:32px;font-weight:bold;letter-spacing:12px;
                        color:#c8963e;padding:20px;">' . htmlspecialchars($otp) . '</div>
            <p>This code expires in 10 minutes.</p>
            <p style="color:#777;font-size:12px;">
              If you did not request a password reset, please ignore this email.
            </p>
          </div>
        </div>';

        $mail->AltBody = "Your Alumni Connect password reset OTP is $otp. It expires in 10 minutes.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        return false;
    }
}

function sendRegistrationOtpEmail($recipientEmail, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->setFrom(SMTP_USER, SMTP_FROMNAME);
        $mail->addAddress($recipientEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Alumni Connect - Registration Verification Code';
        $mail->Body = '<div style="font-family:Arial,sans-serif;text-align:center;padding:30px">'
            . '<h2>MITT</h2><h3>Verify your email</h3>'
            . '<p>Your registration verification code is:</p>'
            . '<div style="font-size:32px;font-weight:bold;letter-spacing:12px;color:#c8963e;padding:20px">' . htmlspecialchars($otp) . '</div>'
            . '<p>This code expires in 5 minutes.</p></div>';
        $mail->AltBody = "Your Alumni Connect registration code is $otp. It expires in 5 minutes.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        return false;
    }
}
