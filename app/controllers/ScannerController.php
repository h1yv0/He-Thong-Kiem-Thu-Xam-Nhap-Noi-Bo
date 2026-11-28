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

        $outputFile = $outputDir . "/scan_{$engagementId}.json";
        $errorFile  = $outputDir . "/scan_{$engagementId}_error.log";
        $doneFile   = $outputFile . ".done"; // File đánh dấu hoàn thành

        // Dọn dẹp các file cũ nếu có để tránh xung đột
        @unlink($outputFile);
        @unlink($errorFile);
        @unlink($doneFile);

        $safeTarget = escapeshellarg($targetUrl);
        
        // CHẠY NGẦM VÀ TẠO FILE .DONE KHI XONG
        $cmd = "docker run --rm projectdiscovery/nuclei:latest -u {$safeTarget} -json -silent > {$outputFile} 2> {$errorFile}; touch {$doneFile} &";
        
        shell_exec($cmd);

        echo json_encode(['status' => 'success', 'message' => 'Đã bắt đầu quét ngầm!']);
    }

    public function checkResult($engagementId = null)
    {
        $outputDir = __DIR__ . '/../../storage/scans';
        $outputFile = $outputDir . "/scan_{$engagementId}.json";
        $doneFile   = $outputFile . ".done";

        // CHỈ XỬ LÝ KHI FILE .DONE XUẤT HIỆN (Tức là Nuclei đã quét xong)
        if (file_exists($doneFile)) {
            $jsonLines = file_exists($outputFile) ? file($outputFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
            $findings = [];

            $userId = $_SESSION['user']['user_id'] ?? 1; 

            foreach ($jsonLines as $line) {
                $data = json_decode($line, true);
                if (!$data || !isset($data['info'])) continue;

                $sev = strtoupper($data['info']['severity'] ?? 'INFO');
                if (!in_array($sev, ['CRITICAL','HIGH','MEDIUM','LOW','INFO'])) {
                    $sev = 'INFO';
                }

                $desc = "Mục tiêu: " . ($data['host'] ?? $data['matched-at'] ?? 'Unknown') . "\n\n" . ($data['info']['description'] ?? 'Không có mô tả.');

                $findings[] = [
                    'engagement_id' => $engagementId,
                    'reported_by'   => $userId, 
                    'title'         => $data['info']['name'],
                    'severity'      => $sev,
                    'description'   => $desc,
                    'status'        => 'SUBMITTED'
                ];
            }

            // Lưu vào DB
            if (!empty($findings)) {
                $model = new FindingModel();
                foreach ($findings as $finding) {
                    $model->insertFinding($finding); 
                }
            }

            // Xóa file để dọn dẹp
            @unlink($outputFile);
            @unlink($doneFile);

            echo json_encode(['status' => 'completed', 'count' => count($findings)]);
            return;
        }

        // Nếu chưa có file .done thì vẫn đang quét
        echo json_encode(['status' => 'running']);
    }
}