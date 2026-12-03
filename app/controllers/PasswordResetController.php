<?php

class PasswordResetController extends Controller
{
    public function index(): void
    {
        $this->showPage(notice: $_SESSION['password_reset_notice'] ?? null);
        unset($_SESSION['password_reset_notice']);
    }

    public function store(): void
    {
        $_SESSION['password_reset_notice'] =
            'Nếu email này có trong hệ thống và tài khoản đang hoạt động, bạn sẽ nhận được hướng dẫn đặt lại mật khẩu.';

        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $now = time();
        if (strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL)
            && $now >= ($_SESSION['next_password_reset_request'] ?? 0)
        ) {
            $_SESSION['next_password_reset_request'] = $now + 15;
            try {
                $token = bin2hex(random_bytes(32));
                $recipient = (new UserModel())->issuePasswordReset($email, hash('sha256', $token));
                if ($recipient !== null) {
                    PasswordResetMail::send($recipient, BASE_URL . '/index.php?url=passwordReset/form#' . $token);
                }
            } catch (Throwable $exception) {
                error_log('Password reset email could not be sent.');
            }
        }

        $this->redirect('passwordReset/index');
    }

    public function form(): void
    {
        $this->showPage(reset: true);
    }

    public function update(): void
    {
        $token = $_POST['token'] ?? '';
        if (!is_string($token) || preg_match('/\A[0-9a-f]{64}\z/', $token) !== 1) {
            $this->showPage(error: 'Liên kết đặt lại mật khẩu không hợp lệ. Vui lòng yêu cầu liên kết mới.');
            return;
        }

        $password = $_POST['password'] ?? null;
        $confirm = $_POST['confirm_password'] ?? null;
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72
            || $password !== trim($password) || str_contains($password, "\0") || $password !== $confirm
        ) {
            $this->showPage(reset: true, token: $token,
                error: 'Hai mật khẩu phải trùng nhau, dài 12–72 byte và không có khoảng trắng ở đầu hoặc cuối.');
            return;
        }

        try {
            $userId = (new UserModel())->consumePasswordReset(
                hash('sha256', $token),
                password_hash($password, PASSWORD_BCRYPT)
            );
        } catch (Throwable $exception) {
            error_log('Password reset could not be completed.');
            $this->showPage(reset: true, token: $token, error: 'Chưa thể đổi mật khẩu. Vui lòng thử lại.');
            return;
        }

        if ($userId === null) {
            $this->showPage(error: 'Liên kết đã hết hạn hoặc đã được sử dụng. Vui lòng yêu cầu liên kết mới.');
            return;
        }

        try {
            AuditHelper::log(null, 'RESET_PASSWORD', 'USER', $userId, 'Đặt lại mật khẩu qua email.');
        } catch (Throwable $exception) {
            error_log('Password reset completed but could not be recorded in the audit log.');
        }

        if ((int) ($_SESSION['user']['user_id'] ?? 0) === $userId) {
            unset($_SESSION['user'], $_SESSION['password_fingerprint'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
        }
        $_SESSION['login_notice'] = 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.';
        $this->redirect('auth/login');
    }

    private function showPage(bool $reset = false, string $token = '', ?string $notice = null, ?string $error = null): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $this->render('auth/password_reset', compact('reset', 'token', 'notice', 'error'), layout: null);
    }
}
