<div class="card-panel mb-3">
    <h5>Nhập tài khoản Excel</h5>
    <p>Tạo mới tối đa 200 tài khoản mỗi lần. Tài khoản nhập được vô hiệu hóa cho đến khi Admin kích hoạt.</p>
    <p>Vai trò hợp lệ: <?= e(implode(', ', array_column($roles, 'role_code'))) ?>.</p>
    <a class="btn btn-outline-secondary mb-3" href="<?= e(BASE_URL . '/index.php?url=user/importTemplate') ?>">Tải tệp mẫu</a>
    <form action="<?= e(BASE_URL . '/index.php?url=user/previewImport') ?>" method="post" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <label class="form-label" for="accounts-file">Tệp Excel .xlsx, tối đa 2 MB</label>
        <input class="form-control mb-3" id="accounts-file" type="file" name="accounts" accept=".xlsx" required>
        <button class="btn btn-primary">Xem trước</button>
        <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . '/index.php?url=user/index') ?>">Về danh sách</a>
    </form>
</div>

<?php if ($preview !== null): ?>
    <div class="card-panel">
        <h5>Kết quả xem trước</h5>
        <p><?= count($preview['accounts']) ?> dòng hợp lệ, <?= count($preview['errors']) ?> dòng lỗi.</p>
        <?php if ($preview['errors'] !== []): ?>
            <p>Sửa các dòng sau và tải lại tệp để xác nhận cả lô.</p>
            <ul>
                <?php foreach ($preview['errors'] as $line => $error): ?>
                    <li>Dòng <?= (int) $line ?>: <?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($preview['accounts'] !== []): ?>
            <?php $canConfirm = $preview['errors'] === []; ?>
            <?php if ($canConfirm): ?>
                <p>Đặt mật khẩu ban đầu cho từng tài khoản ở cột cuối. Mật khẩu dài 12–72 byte.</p>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Dòng</th><th>Username</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Phòng ban</th>
                        <?php if ($canConfirm): ?><th>Mật khẩu ban đầu</th><?php endif; ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($preview['accounts'] as $line => $account): ?>
                            <tr><td><?= (int) $line ?></td>
                                <?php foreach (AccountWorkbook::HEADERS as $key): ?>
                                    <td><?= e($account[$key]) ?></td>
                                <?php endforeach; ?>
                                <?php if ($canConfirm): ?>
                                    <?php $passwordError = $preview['password_errors'][$line] ?? null; ?>
                                    <td>
                                        <input type="password" name="initial_passwords[<?= (int) $line ?>]"
                                               form="confirm-account-import" autocomplete="new-password" required maxlength="72"
                                               class="form-control<?= $passwordError !== null ? ' is-invalid' : '' ?>"
                                               aria-label="Mật khẩu của <?= e($account['username']) ?>"
                                               <?= $passwordError !== null ? 'aria-invalid="true" aria-describedby="password-error-' . (int) $line . '"' : '' ?>>
                                        <?php if ($passwordError !== null): ?>
                                            <div class="invalid-feedback" id="password-error-<?= (int) $line ?>"><?= e($passwordError) ?></div>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($canConfirm): ?>
                <form id="confirm-account-import" action="<?= e(BASE_URL . '/index.php?url=user/confirmImport') ?>" method="post">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="preview_token" value="<?= e($preview['token']) ?>">
                    <button class="btn btn-primary">Xác nhận tạo tài khoản</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
