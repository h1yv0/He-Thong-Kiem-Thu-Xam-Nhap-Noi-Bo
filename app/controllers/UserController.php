<?php
/**
 * app/controllers/UserController.php
 * -----------------------------------------------------------------------
 * Module "User Management" - CHỈ ADMIN được truy cập (RoleMiddleware::require).
 * Route:
 *   GET  /index.php?url=user/index                 -> danh sách (search/filter/phân trang)
 *   POST /index.php?url=user/store                  -> tạo user mới
 *   POST /index.php?url=user/update/{id}             -> cập nhật user
 *   POST /index.php?url=user/toggleStatus/{id}       -> khóa/mở khóa tài khoản
 *   POST /index.php?url=user/destroy/{id}            -> xóa user
 * -----------------------------------------------------------------------
 */

class UserController extends Controller
{
    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index(): void
    {
        RoleMiddleware::require(['ADMIN']);

        [$search, $role, $status] = $this->accountFilters();
        $page   = max((int)($_GET['page'] ?? 1), 1);
        $perPage = 10;

        $result = $this->userModel->paginate($search, $role, $status, $page, $perPage);

        $this->render('users/index', [
            'pageTitle'  => 'Quản lý người dùng',
            'breadcrumbs'=> ['Người dùng' => null],
            'users'      => $result['data'],
            'total'      => $result['total'],
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => (int) ceil($result['total'] / $perPage),
            'roles'      => $this->userModel->allRoles(),
            'search'     => $search,
            'roleFilter' => $role,
            'statusFilter' => $status,
        ]);
    }

    public function exportExcel(): void
    {
        RoleMiddleware::require(['ADMIN']);
        $rows = $this->userModel->excelRows(...$this->accountFilters());
        AuditHelper::log($this->currentUser()['user_id'], 'EXPORT_USERS', 'USER', null, 'Xuất ' . count($rows) . ' tài khoản.');
        AccountWorkbook::download('tai-khoan.xlsx', [...AccountWorkbook::HEADERS, 'status', 'last_login_at'], $rows);
    }

    public function importTemplate(): void
    {
        RoleMiddleware::require(['ADMIN']);
        AccountWorkbook::download('mau-nhap-tai-khoan.xlsx', AccountWorkbook::HEADERS, []);
    }

    public function importExcel(): void
    {
        RoleMiddleware::require(['ADMIN']);
        $preview = $_SESSION['account_import'] ?? null;
        if ($preview !== null && $preview['expires_at'] < time()) {
            unset($_SESSION['account_import']);
            $preview = null;
        }
        $roles = array_filter($this->userModel->allRoles(), static fn(array $role) => $role['role_code'] !== 'ADMIN');
        $this->render('users/import', ['pageTitle' => 'Nhập tài khoản Excel', 'preview' => $preview, 'roles' => $roles]);
    }

    public function previewImport(): void
    {
        RoleMiddleware::require(['ADMIN']);
        unset($_SESSION['account_import']);
        try {
            $rows = AccountWorkbook::readUpload($_FILES['accounts'] ?? []);
            $roleIds = array_column($this->userModel->allRoles(), 'role_id', 'role_code');
            $accounts = $errors = $usernames = $emails = [];
            foreach ($rows as $line => [$username, $fullName, $email, $role, $department]) {
                $usernameKey = strtolower($username);
                $emailKey = strtolower($email);
                $role = strtoupper($role);
                $error = match (true) {
                    preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,49}$/D', $username) !== 1 => 'Username không hợp lệ.',
                    $fullName === '' || mb_strlen($fullName, 'UTF-8') > 150 => 'Họ tên phải có từ 1 đến 150 ký tự.',
                    strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Email không hợp lệ.',
                    $role === 'ADMIN' || !isset($roleIds[$role]) => 'Vai trò không hợp lệ hoặc không được cấp qua Excel.',
                    mb_strlen($department, 'UTF-8') > 100 => 'Phòng ban vượt 100 ký tự.',
                    isset($usernames[$usernameKey]) || isset($emails[$emailKey]) => 'Trùng username hoặc email trong tệp.',
                    $this->userModel->usernameOrEmailExists($username, $email) => 'Username hoặc email đã có trong hệ thống.',
                    default => null,
                };
                $usernames[$usernameKey] = true;
                $emails[$emailKey] = true;
                if ($error !== null) {
                    $errors[$line] = $error;
                    continue;
                }
                $accounts[$line] = [
                    'username' => $username, 'full_name' => $fullName, 'email' => $email,
                    'role_code' => $role, 'department' => $department,
                ];
            }
            $_SESSION['account_import'] = [
                'accounts' => $accounts, 'errors' => $errors,
                'token' => bin2hex(random_bytes(24)), 'expires_at' => time() + 900,
            ];
        } catch (Throwable $error) {
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể đọc tệp Excel đã chọn.');
        }
        $this->redirect('user/importExcel');
    }

    public function confirmImport(): void
    {
        RoleMiddleware::require(['ADMIN']);
        $preview = $_SESSION['account_import'] ?? null;
        $token = $_POST['preview_token'] ?? null;
        if ($preview === null || $preview['expires_at'] < time() || $preview['errors'] !== []
            || $preview['accounts'] === [] || !is_string($token) || !hash_equals($preview['token'], $token)) {
            $this->flash('danger', 'Phiên xem trước không hợp lệ. Vui lòng tải lại tệp.');
            $this->redirect('user/importExcel');
        }
        $passwords = is_array($_POST['initial_passwords'] ?? null) ? $_POST['initial_passwords'] : [];
        $passwordErrors = [];
        foreach (array_keys($preview['accounts']) as $line) {
            $password = $passwords[$line] ?? null;
            if (!is_string($password) || $password === '') {
                $passwordErrors[$line] = 'Nhập mật khẩu cho tài khoản này.';
            } elseif (strlen($password) < 12 || strlen($password) > 72
                || $password !== trim($password) || str_contains($password, "\0")) {
                $passwordErrors[$line] = 'Dùng mật khẩu 12–72 byte, không có khoảng trắng ở đầu hoặc cuối.';
            }
        }
        if ($passwordErrors !== []) {
            $_SESSION['account_import']['password_errors'] = $passwordErrors;
            $this->flash('danger', 'Kiểm tra các dòng được đánh dấu và nhập lại mật khẩu trước khi xác nhận.');
            $this->redirect('user/importExcel');
        }

        unset($_SESSION['account_import']);
        $db = Database::getConnection();
        $adminId = (int) $this->currentUser()['user_id'];
        $line = 0;
        try {
            $hashes = [];
            foreach (array_keys($preview['accounts']) as $line) {
                $hashes[$line] = password_hash($passwords[$line], PASSWORD_BCRYPT);
            }
            $db->beginTransaction();
            $roleIds = array_column($this->userModel->allRoles(), 'role_id', 'role_code');
            foreach ($preview['accounts'] as $line => $account) {
                $role = $account['role_code'];
                if ($role === 'ADMIN' || !isset($roleIds[$role])
                    || $this->userModel->usernameOrEmailExists($account['username'], $account['email'])) {
                    throw new DomainException("Dòng {$line} đã trùng hoặc vai trò đã thay đổi. Vui lòng kiểm tra lại.");
                }
                unset($account['role_code']);
                $id = $this->userModel->insert($account + [
                    'role_id' => $roleIds[$role], 'status' => 'DISABLED',
                    'password_hash' => $hashes[$line],
                ]);
                AuditHelper::log($adminId, 'IMPORT_USER', 'USER', $id, 'Tạo tài khoản từ Excel ở trạng thái DISABLED.');
            }
            AuditHelper::log($adminId, 'IMPORT_USERS', 'USER', null, 'Nhập ' . count($preview['accounts']) . ' tài khoản.');
            $db->commit();
            $this->flash('success', 'Đã tạo ' . count($preview['accounts']) . ' tài khoản đang vô hiệu hóa.');
            $this->redirect('user/index');
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage()
                : "Không thể nhập dòng {$line}. Chưa có tài khoản nào được tạo.");
            $this->redirect('user/importExcel');
        }
    }

    private function accountFilters(): array
    {
        return array_map(static fn(string $key) => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '', ['search', 'role', 'status']);
    }

    public function store(): void
    {
        RoleMiddleware::require(['ADMIN']);
        Csrf::verify($this->input('csrf_token', ''));

        $fullName = $this->input('full_name');
        $username = $this->input('username');
        $email    = $this->input('email');
        $password = $this->input('password');
        $roleId   = (int) $this->input('role_id');
        $department = $this->input('department');

        if (!$fullName || !$username || !$email || !$password || !$roleId) {
            $this->flash('danger', 'Vui lòng nhập đầy đủ thông tin bắt buộc.');
            $this->redirect('user/index');
        }

        if ($this->userModel->usernameOrEmailExists($username, $email)) {
            $this->flash('danger', 'Username hoặc Email đã tồn tại.');
            $this->redirect('user/index');
        }

        $userId = $this->userModel->insert([
            'full_name'     => $fullName,
            'username'      => $username,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT), // KHÔNG BAO GIỜ lưu plaintext
            'role_id'       => $roleId,
            'department'    => $department,
            'status'        => 'ACTIVE',
        ]);

        AuditHelper::log($this->currentUser()['user_id'], 'CREATE_USER', 'USER', $userId, "Tạo user mới: {$username}");
        $this->flash('success', 'Tạo người dùng thành công.');
        $this->redirect('user/index');
    }

    public function update($id): void
    {
        RoleMiddleware::require(['ADMIN']);
        Csrf::verify($this->input('csrf_token', ''));
        $id = (int) $id;

        $data = [
            'full_name'  => $this->input('full_name'),
            'email'      => $this->input('email'),
            'password_reset_digest' => null,
            'password_reset_expires_at' => null,
            'role_id'    => (int) $this->input('role_id'),
            'department' => $this->input('department'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $password = $this->input('password');
        if (!empty($password)) {
            $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        }

        $this->userModel->update($id, $data);
        AuditHelper::log($this->currentUser()['user_id'], 'UPDATE_USER', 'USER', $id, "Cập nhật user #{$id}");
        $this->flash('success', 'Cập nhật người dùng thành công.');
        $this->redirect('user/index');
    }

    public function toggleStatus($id): void
    {
        RoleMiddleware::require(['ADMIN']);
        $id = (int) $id;
        $user = $this->userModel->find($id);

        if (!$user) {
            $this->flash('danger', 'Không tìm thấy người dùng.');
            $this->redirect('user/index');
        }

        // Không cho Admin tự khóa chính mình (tránh tự khóa mất quyền truy cập)
        if ($id === $this->currentUser()['user_id']) {
            $this->flash('warning', 'Bạn không thể tự khóa tài khoản của chính mình.');
            $this->redirect('user/index');
        }

        $newStatus = $user['status'] === 'ACTIVE' ? 'LOCKED' : 'ACTIVE';
        $this->userModel->update($id, [
            'status' => $newStatus,
            'password_reset_digest' => null,
            'password_reset_expires_at' => null,
        ]);

        AuditHelper::log($this->currentUser()['user_id'], 'TOGGLE_USER_STATUS', 'USER', $id, "Đổi trạng thái user #{$id} -> {$newStatus}");
        $this->flash('success', "Đã đổi trạng thái tài khoản sang {$newStatus}.");
        $this->redirect('user/index');
    }

    public function destroy($id): void
    {
        RoleMiddleware::require(['ADMIN']);
        $id = (int) $id;

        if ($id === $this->currentUser()['user_id']) {
            $this->flash('warning', 'Bạn không thể xóa chính mình.');
            $this->redirect('user/index');
        }

        $this->userModel->delete($id);
        AuditHelper::log($this->currentUser()['user_id'], 'DELETE_USER', 'USER', $id, "Xóa user #{$id}");
        $this->flash('success', 'Đã xóa người dùng.');
        $this->redirect('user/index');
    }
}
