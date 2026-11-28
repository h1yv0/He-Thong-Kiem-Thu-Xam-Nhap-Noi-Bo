<?php

class ScannerController
{
    public function runScan()
    {
        $engagementId = $_POST['engagement_id'] ?? 0;
        $targetUrl = $_POST['target_url'] ?? '';

        if (!$engagementId || !$targetUrl) {
            echo json_encode(['status' => 'error', 'message' => 'Thiếu dữ liệu đầu vào']);
            return;
        }

        $outputDir = __DIR__ . '/../../storage/scans';
        if (!is_dir($outputDir)) mkdir($outputDir, 0777, true);

        $outputFileName = "scan_{$engagementId}.json";
        $safeTarget = escapeshellarg($targetUrl);
        
        $cmd = "docker run --rm -v {$outputDir}:/output projectdiscovery/nuclei:latest -u {$safeTarget} -json -o /output/{$outputFileName} > /dev/null 2>&1 &";
        shell_exec($cmd);

        echo json_encode(['status' => 'success', 'message' => 'Đã bắt đầu quét ngầm!']);
    }

    public function checkResult($engagementId = null)
    {
        $outputFile = __DIR__ . '/../../storage/scans/scan_' . $engagementId . '.json';

        if (file_exists($outputFile)) {
            $jsonLines = file($outputFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $findings = [];

            // Lấy ID người dùng đang đăng nhập từ Session
            $userId = $_SESSION['user']['user_id'] ?? 1; 

            foreach ($jsonLines as $line) {
                $data = json_decode($line, true);
                if ($data && isset($data['info'])) {
                    
                    $sev = strtoupper($data['info']['severity']);
                    if (!in_array($sev, ['CRITICAL','HIGH','MEDIUM','LOW','INFO'])) {
                        $sev = 'INFO';
                    }

                    $desc = "Mục tiêu bị ảnh hưởng: " . $data['host'] . "\n\n" . ($data['info']['description'] ?? 'Không có mô tả chi tiết.');

                    $findings[] = [
                        'engagement_id' => $engagementId,
                        'reported_by'   => $userId, 
                        'title'         => $data['info']['name'],
                        'severity'      => $sev,
                        'description'   => $desc,
                        'status'        => 'SUBMITTED'
                    ];
                }
            }

            if (!empty($findings)) {
                $model = new FindingModel();
                foreach ($findings as $finding) {
                    // Gọi hàm insertFinding vừa tạo ở Bước 1
                    $model->insertFinding($finding); 
                }
            }

            unlink($outputFile);
            echo json_encode(['status' => 'completed', 'count' => count($findings)]);
            return;
        }

        echo json_encode(['status' => 'running']);
    }
}