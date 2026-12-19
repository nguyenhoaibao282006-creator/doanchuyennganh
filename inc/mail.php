<?php
/**
 * inc/mail.php — Gửi email xác thực OTP qua Gmail SMTP (PHPMailer)
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function guiEmailOtp(string $emailNhan, string $tenNhan, string $otp): array
{
    $layEnv = static fn(string $k, string $macDinh = ''): string =>
        (string) ($_ENV[$k] ?? $_SERVER[$k] ?? (getenv($k) !== false ? getenv($k) : $macDinh));

    $host = $layEnv('MAIL_HOST', 'smtp.gmail.com');
    $port = (int) ($layEnv('MAIL_PORT', '587') ?: 587);
    $user = $layEnv('MAIL_USERNAME');
    $pass = $layEnv('MAIL_PASSWORD');
    $fromName = $layEnv('MAIL_FROM_NAME', 'Trọ Sinh Viên Đà Nẵng');

    if ($user === '' || $pass === '') {
        return [false, 'Hệ thống chưa cấu hình tài khoản Gmail gửi mã (MAIL_USERNAME / MAIL_PASSWORD).'];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $user;
        $mail->Password   = $pass;
        $mail->SMTPSecure = $port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $port;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        $mail->setFrom($user, $fromName);
        $mail->addAddress($emailNhan, $tenNhan);

        $tenAnToan = e($tenNhan);
        $otpAnToan = e($otp);

        $mail->isHTML(true);
        $mail->Subject = "[$otpAnToan] Mã xác thực đặt lại mật khẩu – Trọ Sinh Viên Đà Nẵng";
        $mail->Body    = "
            <div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px'>
              <h2 style='color:#059669;margin-top:0'>Trọ Sinh Viên Đà Nẵng</h2>
              <p>Xin chào <strong>{$tenAnToan}</strong>,</p>
              <p>Bạn vừa yêu cầu đặt lại mật khẩu cho tài khoản của mình. Vui lòng nhập mã xác thực 6 số dưới đây trên website:</p>
              <div style='text-align:center;margin:20px 0'>
                <span style='display:inline-block;font-size:32px;font-weight:bold;letter-spacing:8px;color:#047857;background:#ecfdf5;padding:12px 24px;border-radius:10px;border:1px solid #a7f3d0'>{$otpAnToan}</span>
              </div>
              <p style='color:#475569;font-size:13px'>Mã có hiệu lực trong <strong>10 phút</strong> và chỉ sử dụng được một lần. Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này.</p>
            </div>
        ";
        $mail->AltBody = "Xin chào $tenNhan,\n\nMã xác thực đặt lại mật khẩu của bạn là: $otp\nMã có hiệu lực trong 10 phút.";

        $mail->send();
        return [true, null];
    } catch (MailException $e) {
        error_log('[MAIL_ERROR] ' . $mail->ErrorInfo);
        if (PHP_OS_FAMILY !== 'Windows') {
            @file_put_contents('php://stderr', "[MAIL_ERROR] " . $mail->ErrorInfo . "\n");
        }
        return [false, 'Không thể gửi email xác thực lúc này. Vui lòng kiểm tra cấu hình Gmail SMTP hoặc thử lại sau.'];
    }
}
