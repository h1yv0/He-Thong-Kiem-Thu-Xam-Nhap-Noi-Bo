<?php
/**
 * app/models/UserModel.php
 * -----------------------------------------------------------------------
 * Model cho bảng `users`. Chịu trách nhiệm mọi câu SQL liên quan đến User:
 * đăng nhập, CRUD, tìm kiếm/lọc/phân trang cho trang User Management.
 * -----------------------------------------------------------------------
 */

class UserModel extends Model
{
    protected string $table = 'users';
    protected string $primaryKey = 'user_id';

    /** Dùng cho đăng nhập: lấy user theo username kèm tên role (role_code) */
    public function findByUsername(string $username): ?array
    {
        return $this->queryOne(
            'SELECT u.*, r.role_code, r.role_name
             FROM users u JOIN roles r ON r.role_id = u.role_id
             WHERE u.username = :username',
            ['username' => $username]
        );
    }

    public function findWithRole(int $id): ?array
    {
        return $this->queryOne(
            'SELECT u.*, r.role_code, r.role_name
             FROM users u JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = :id',
            ['id' => $id]
        );
    }

    public function issuePasswordReset(string $email, string $digest): ?string
    {
        $row = $this->queryOne(
            "UPDATE dbo.users
             SET password_reset_digest = :digest,
                 password_reset_expires_at = DATEADD(minute, 15, SYSUTCDATETIME())
             OUTPUT inserted.email
             WHERE email = :email AND status = 'ACTIVE'
               AND (password_reset_expires_at IS NULL
                    OR password_reset_expires_at <= DATEADD(minute, 14, SYSUTCDATETIME()))",
            ['digest' => $digest, 'email' => $email]
        );
        return $row['email'] ?? null;
    }

    public function consumePasswordReset(string $digest, string $passwordHash): ?int
    {
        $row = $this->queryOne(
            "UPDATE dbo.users
             SET password_hash = :password_hash, updated_at = SYSDATETIME(),
                 password_reset_digest = NULL, password_reset_expires_at = NULL
             OUTPUT inserted.user_id
             WHERE password_reset_digest = :digest AND status = 'ACTIVE'
               AND password_reset_expires_at > SYSUTCDATETIME()",
            ['digest' => $digest, 'password_hash' => $passwordHash]
        );
        return $row === null ? null : (int) $row['user_id'];
    }

    /**
     * Danh sách user có search + filter + phân trang (dùng cho trang User Management).
     *
     * @return array{data: array, total: int}
     */
    public function paginate(string $search, string $roleFilter, string $statusFilter, int $page, int $perPage): array
    {
        [$whereSql, $params] = $this->filters($search, $roleFilter, $statusFilter);
        $total = (int) $this->queryOne(
            "SELECT COUNT(*) AS cnt FROM users u JOIN roles r ON r.role_id = u.role_id WHERE {$whereSql}", $params
        )['cnt'];
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT u.user_id, u.full_name, u.username, u.email, u.department, u.role_id, u.status, r.role_code
                FROM users u JOIN roles r ON r.role_id = u.role_id
                WHERE {$whereSql} ORDER BY u.created_at DESC, u.user_id DESC
                OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY";
        return ['data' => $this->query($sql, $params), 'total' => $total];
    }

    public function excelRows(string $search, string $roleFilter, string $statusFilter): array
    {
        [$whereSql, $params] = $this->filters($search, $roleFilter, $statusFilter);
        return $this->query("SELECT u.username, u.full_name, u.email, r.role_code, u.department,
            u.status, CONVERT(varchar(19), u.last_login_at, 120) AS last_login_at
            FROM dbo.users u JOIN dbo.roles r ON r.role_id = u.role_id
            WHERE {$whereSql} ORDER BY u.username", $params);
    }

    private function filters(string $search, string $roleFilter, string $statusFilter): array
    {
        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.full_name LIKE :search1 OR u.username LIKE :search2 OR u.email LIKE :search3)';
            foreach (['search1', 'search2', 'search3'] as $key) {
                $params[$key] = '%' . $search . '%';
            }
        }
        if ($roleFilter !== '') {
            $where[] = 'r.role_code = :role';
            $params['role'] = $roleFilter;
        }
        if ($statusFilter !== '') {
            $where[] = 'u.status = :status';
            $params['status'] = $statusFilter;
        }

        return [implode(' AND ', $where), $params];
    }

    public function usernameOrEmailExists(string $username, string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS cnt FROM users WHERE (username = :username OR email = :email)';
        $params = ['username' => $username, 'email' => $email];
        if ($excludeId !== null) {
            $sql .= ' AND user_id != :id';
            $params['id'] = $excludeId;
        }
        return (int) $this->queryOne($sql, $params)['cnt'] > 0;
    }

    public function updateLastLogin(int $id): void
    {
        $this->update($id, ['last_login_at' => date('Y-m-d H:i:s')]);
    }

    public function allRoles(): array
    {
        return $this->query('SELECT * FROM roles ORDER BY role_id');
    }

    public function activeProjectManagers(): array
    {
        return $this->query("SELECT u.user_id, u.full_name FROM dbo.users u
            JOIN dbo.roles r ON r.role_id = u.role_id
            WHERE r.role_code = 'PROJECT_MANAGER' AND u.status = 'ACTIVE' ORDER BY u.full_name");
    }

    public function countAll(): int
    {
        return (int) $this->queryOne('SELECT COUNT(*) AS cnt FROM users')['cnt'];
    }
}
