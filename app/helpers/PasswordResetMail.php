<?php

class PasswordResetMail
{
    public static function send(string $recipient, string $link): void
    {
        $sender = getenv('RESET_MAIL_FROM') ?: 'no-reply@company.local';
        $smtp = getenv('RESET_SMTP_URL');
        if (!$smtp || !filter_var($sender, FILTER_VALIDATE_EMAIL)
            || !filter_var($recipient, FILTER_VALIDATE_EMAIL) || strpbrk($link, "\r\n") !== false
        ) {
            throw new RuntimeException('Invalid password reset mail configuration.');
        }

        $subject = '=?UTF-8?B?' . base64_encode('Đặt lại mật khẩu') . '?=';
        $body = "Mở liên kết sau để tự đặt mật khẩu mới. Liên kết có hiệu lực trong 15 phút.\n\n"
            . $link . "\n\nNếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này.\n";
        $payload = "From: <{$sender}>\r\nTo: <{$recipient}>\r\nSubject: {$subject}\r\n"
            . 'Date: ' . gmdate(DATE_RFC2822) . "\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($body));

        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $process = proc_open(
            ['curl', '--disable', '--silent', '--connect-timeout', '3', '--max-time', '5',
                '--proto', '=smtp,smtps', '--url', $smtp, '--mail-from', $sender,
                '--mail-rcpt', $recipient, '--upload-file', '-'],
            [0 => ['pipe', 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start mail delivery.');
        }

        $written = fwrite($pipes[0], $payload);
        fclose($pipes[0]);
        $exitCode = proc_close($process);
        if ($written !== strlen($payload) || $exitCode !== 0) {
            throw new RuntimeException('SMTP delivery failed.');
        }
    }
}
