<?php
/**
 * app/helpers/UploadHelper.php
 * -----------------------------------------------------------------------
 * Xử lý upload file (dùng cho module Evidence và Remediation).
 * Kiểm tra: đuôi file hợp lệ, kích thước tối đa, đổi tên file tránh trùng/
 * tránh path traversal, tính hash SHA-256 để kiểm tra toàn vẹn dữ liệu.
 *
 * LƯU Ý: đây là bước "mô phỏng" kiểm tra an toàn upload ở mức đồ án học
 * thuật (không thực hiện malware scan thật như yêu cầu XIV. MODULE EVIDENCE).
 * -----------------------------------------------------------------------
 */

class UploadHelper
{
    public static function evidenceDirectory(string $storedPath): string
    {
        if (str_starts_with($storedPath, 'uploads/evidence/')) {
            return __DIR__ . '/../../public/uploads/evidence/';
        }

        $config = require __DIR__ . '/../../config/database.php';
        return rtrim($config['upload_path'], '/\\') . DIRECTORY_SEPARATOR;
    }

    public static function readEvidence(string $storedPath, string $expectedHash): ?string
    {
        $root = realpath(self::evidenceDirectory($storedPath));
        if ($root === false) return null;
        $path = realpath($root . DIRECTORY_SEPARATOR . basename($storedPath));
        if ($path === false || dirname($path) !== $root || !is_file($path) || !is_readable($path)) return null;

        $contents = file_get_contents($path);
        if ($contents === false) throw new RuntimeException('Không thể đọc tệp bằng chứng.');
        if (str_ends_with($storedPath, '.enc')) {
            $contents = EvidenceCrypto::decrypt($contents);
        }
        if (!hash_equals($expectedHash, hash('sha256', $contents))) {
            throw new RuntimeException('Tệp bằng chứng không còn khớp với SHA-256 đã lưu.');
        }
        return $contents;
    }

    /**
     * @return array{success:bool, file_name?:string, file_path?:string, file_type?:string,
     *               file_size?:int, sha256?:string, error?:string}
     */
    public static function handle(array $file, string $prefix = 'evidence', bool $encrypt = false): array
    {
        $config = require __DIR__ . '/../../config/database.php';

        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Upload thất bại (mã lỗi: ' . ($file['error'] ?? 'unknown') . ')'];
        }

        if ($file['size'] > $config['upload_max_size']) {
            return ['success' => false, 'error' => 'File vượt quá dung lượng cho phép (' . ($config['upload_max_size'] / 1024 / 1024) . 'MB).'];
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $config['upload_allowed_ext'], true)) {
            return ['success' => false, 'error' => 'Định dạng file không được phép: .' . $ext];
        }

        // Tên file mới: tránh path traversal / trùng tên, KHÔNG dùng tên gốc do người dùng đặt
        $newName = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destination = rtrim($config['upload_path'], '/') . '/' . $newName;

        if ($encrypt) {
            if (!is_uploaded_file($file['tmp_name'])) {
                return ['success' => false, 'error' => 'Tệp tải lên không hợp lệ.'];
            }

            $plaintext = file_get_contents($file['tmp_name']);

            if ($plaintext === false) {
                return ['success' => false, 'error' => 'Không thể đọc tệp tải lên.'];
            }

            $sha256 = hash('sha256', $plaintext);

            try {
                $payload = EvidenceCrypto::encrypt($plaintext);
            } catch (UnexpectedValueException $exception) {
                error_log($exception->getMessage());
                return ['success' => false, 'error' => 'Máy chủ chưa có khóa mã hóa bằng chứng hợp lệ. Vui lòng liên hệ quản trị viên.'];
            } catch (RuntimeException $exception) {
                error_log($exception->getMessage());
                return ['success' => false, 'error' => 'Không thể mã hóa bằng chứng.'];
            }

            $newName .= '.enc';
            $destination .= '.enc';
            $written = file_put_contents($destination, $payload, LOCK_EX);

            if ($written !== strlen($payload)) {
                if (is_file($destination)) {
                    unlink($destination);
                }
                return ['success' => false, 'error' => 'Không thể lưu bằng chứng đã mã hóa.'];
            }
        } else {
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                return ['success' => false, 'error' => 'Không thể lưu file vào thư mục uploads.'];
            }

            $sha256 = hash_file('sha256', $destination);

            if ($sha256 === false) {
                unlink($destination);
                return ['success' => false, 'error' => 'Không thể tính SHA-256 của tệp.'];
            }
        }

        return [
            'success'   => true,
            'file_name' => $file['name'],       // tên gốc, chỉ để hiển thị
            'file_path' => 'evidence/' . $newName,
            'file_type' => strtoupper($ext),
            'file_size' => $file['size'],
            'sha256'    => $sha256,
        ];
    }
}
