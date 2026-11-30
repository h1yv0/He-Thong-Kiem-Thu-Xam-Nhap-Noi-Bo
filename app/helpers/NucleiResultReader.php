<?php

final class NucleiResultReader
{
    private const MAX_FILE_BYTES = 2 * 1024 * 1024;
    private const MAX_RESULTS = 500;
    private const MAX_TARGET_CHARS = 2048;

    /** Điểm vào cho tệp tải lên qua HTTP. */
    public static function readUpload(array $file): array
    {
        $error = $file['error'] ?? null;
        $path = $file['tmp_name'] ?? null;

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('Tệp kết quả phải có dung lượng từ 1 byte đến 2 MB.');
        }

        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Vui lòng chọn tệp Nuclei JSONL.');
        }

        if ($error !== UPLOAD_ERR_OK
            || !is_string($path)
            || !is_uploaded_file($path)
        ) {
            throw new InvalidArgumentException('Vui lòng chọn tệp kết quả hợp lệ.');
        }

        return self::readFile($path);
    }

    /**
     * Đọc tệp JSONL đã nằm trên đĩa. Tách khỏi readUpload() để kiểm thử được
     * mà không phải giả lập is_uploaded_file(); controller chỉ gọi readUpload().
     */
    public static function readFile(string $path): array
    {
        $size = filesize($path);

        if ($size === false || $size === 0 || $size > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Tệp kết quả phải có dung lượng từ 1 byte đến 2 MB.');
        }

        $stream = fopen($path, 'rb');

        if ($stream === false) {
            throw new RuntimeException('Không thể đọc tệp kết quả.');
        }

        $results = [];
        $lineNumber = 0;

        try {
            while (($line = fgets($stream)) !== false) {
                $lineNumber++;

                if ($lineNumber === 1) {
                    $line = self::prepareFirstLine($line);
                }

                if (trim($line) === '') {
                    continue;
                }

                if (count($results) >= self::MAX_RESULTS) {
                    throw new InvalidArgumentException('Mỗi tệp được nhập tối đa 500 kết quả.');
                }

                $results[] = self::readLine($line, $lineNumber);
            }

            if (!feof($stream)) {
                throw new RuntimeException('Có lỗi khi đọc tệp kết quả.');
            }
        } finally {
            fclose($stream);
        }

        if ($results === []) {
            throw new InvalidArgumentException('Tệp không có kết quả nào.');
        }

        return $results;
    }

    /** Bỏ BOM UTF-8; báo lỗi rõ cho UTF-16 và cho mảng JSON thay vì JSONL. */
    private static function prepareFirstLine(string $line): string
    {
        if (str_starts_with($line, "\xFF\xFE") || str_starts_with($line, "\xFE\xFF")) {
            throw new InvalidArgumentException(
                'Tệp dùng mã hóa UTF-16. Hãy lưu lại bằng UTF-8 (ví dụ: dùng -o thay vì chuyển hướng bằng PowerShell).'
            );
        }

        if (str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }

        if (str_starts_with(ltrim($line), '[')) {
            throw new InvalidArgumentException(
                'Tệp là một mảng JSON. Hãy xuất Nuclei dạng JSONL (-jsonl), mỗi dòng một kết quả.'
            );
        }

        return $line;
    }

    private static function readLine(string $line, int $lineNumber): array
    {
        try {
            $record = json_decode($line, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Dòng {$lineNumber} không phải JSON hợp lệ.");
        }

        $info = is_array($record) ? ($record['info'] ?? null) : null;

        if (!is_array($info)) {
            throw new InvalidArgumentException("Dòng {$lineNumber} thiếu thông tin kết quả.");
        }

        $name = $info['name'] ?? null;
        $severity = $info['severity'] ?? null;
        $target = null;

        // matched-at rỗng thì rơi về host, thay vì từ chối cả dòng.
        foreach ([$record['matched-at'] ?? null, $record['host'] ?? null] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                $target = trim($candidate);
                break;
            }
        }

        if (!is_string($name) || trim($name) === ''
            || !is_string($severity)
            || $target === null
        ) {
            throw new InvalidArgumentException(
                "Dòng {$lineNumber} thiếu tên, mức độ hoặc tài sản."
            );
        }

        $name = trim($name);

        if (preg_match('/[\p{C}]/u', $name) === 1 || preg_match('/[\p{C}]/u', $target) === 1) {
            throw new InvalidArgumentException(
                "Dòng {$lineNumber} chứa ký tự điều khiển hoặc không hợp lệ."
            );
        }

        // Không dùng mb_*: container có thể chưa bật extension mbstring.
        if (preg_match('/^.{' . (self::MAX_TARGET_CHARS + 1) . ',}/su', $target) === 1) {
            throw new InvalidArgumentException(
                "Dòng {$lineNumber} có tài sản dài quá " . self::MAX_TARGET_CHARS . ' ký tự.'
            );
        }

        $severity = strtoupper(trim($severity));

        // Nuclei có mức "unknown"; bảng queue không có mức này nên quy về INFO.
        // Pentester vẫn đổi lại khi duyệt Finding nháp.
        if ($severity === 'UNKNOWN') {
            $severity = 'INFO';
        }

        if (!in_array($severity, ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO'], true)) {
            throw new InvalidArgumentException("Dòng {$lineNumber} có mức độ không được hỗ trợ.");
        }

        return [
            'title' => $name,
            'severity' => $severity,
            'target' => $target,
        ];
    }
}
