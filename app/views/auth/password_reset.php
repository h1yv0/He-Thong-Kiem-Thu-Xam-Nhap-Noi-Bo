<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $reset ? 'Đặt lại mật khẩu' : 'Quên mật khẩu' ?> | PENTEST MGMT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-wrapper">
        <div class="login-card">
            <h1 class="h4 mb-3"><?= $reset ? 'Đặt lại mật khẩu' : 'Quên mật khẩu' ?></h1>
            <?php if ($notice !== null): ?>
                <p class="alert alert-info" role="status"><?= e($notice) ?></p>
            <?php endif; ?>
            <?php if ($error !== null): ?>
                <p class="alert alert-danger" role="alert"><?= e($error) ?></p>
            <?php endif; ?>
            <?php if ($reset): ?>
                <p id="link-error" class="alert alert-warning" hidden>
                    Thiếu mã đặt lại. Hãy mở liên kết trong email hoặc
                    <a href="<?= e(BASE_URL) ?>/index.php?url=passwordReset/index">yêu cầu liên kết mới</a>.
                </p>
                <form id="reset-form" method="post" action="<?= e(BASE_URL) ?>/index.php?url=passwordReset/update" <?= $token === '' ? 'hidden' : '' ?>>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="token" id="reset-token" value="<?= e($token) ?>">
                    <div class="mb-3">
                        <label for="password" class="form-label">Mật khẩu mới</label>
                        <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" required>
                        <p class="small text-light-muted mt-1 mb-0">Dùng 12–72 byte, tránh khoảng trắng ở đầu hoặc cuối.</p>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Nhập lại mật khẩu</label>
                        <input id="confirm_password" name="confirm_password" type="password" class="form-control" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-danger w-100" type="submit">Lưu mật khẩu mới</button>
                </form>
                <noscript><p class="alert alert-warning">Bật JavaScript để mở liên kết đặt lại mật khẩu.</p></noscript>
                <script>
                    const tokenField = document.getElementById('reset-token');
                    const fragment = window.location.hash.slice(1);
                    if (/^[0-9a-f]{64}$/.test(fragment)) {
                        tokenField.value = fragment;
                        window.history.replaceState(null, '', window.location.pathname + window.location.search);
                    }
                    document.getElementById('reset-form').hidden = !tokenField.value;
                    document.getElementById('link-error').hidden = Boolean(tokenField.value);
                </script>
            <?php else: ?>
                <form method="post" action="<?= e(BASE_URL) ?>/index.php?url=passwordReset/store">
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email đã đăng ký</label>
                        <input id="email" name="email" type="email" class="form-control" autocomplete="email" maxlength="150" required>
                    </div>
                    <button class="btn btn-danger w-100" type="submit">Gửi liên kết đặt lại</button>
                </form>
            <?php endif; ?>
            <a href="<?= e(BASE_URL) ?>/index.php?url=auth/login" class="d-inline-block mt-3 text-info">Quay lại đăng nhập</a>
        </div>
    </main>
</body>
</html>
