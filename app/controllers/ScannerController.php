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
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        $outputFileName = "scan_{$engagementId}.json";
        $safeTarget = escapeshellarg($targetUrl);
        
        // Chạy ngầm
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

            foreach ($jsonLines as $line) {
                $data = json_decode($line, true);
                if ($data && isset($data['info'])) {
                    $findings[] = [
                        'engagement_id' => $engagementId,
                        'title'         => $data['info']['name'],
                        'severity'      => strtoupper($data['info']['severity']),
                        'description'   => $data['info']['description'] ?? 'Không có mô tả',
                        'affected_asset'=> $data['host'],
                        'status'        => 'OPEN',
                        'created_at'    => date('Y-m-d H:i:s')
                    ];
                }
            }

            if (!empty($findings)) {
                // Gọi Model để lưu vào SQL Server (Đảm bảo bạn đã include hoặc autoload Model)
                require_once __DIR__ . '/../models/FindingModel.php';
                $model = new FindingModel();
                
                // Lưu từng cái một
                foreach ($findings as $finding) {
                    $model->insert($finding); 
                }
            }

            // Xóa file sau khi xử lý
            unlink($outputFile);

            echo json_encode(['status' => 'completed', 'count' => count($findings)]);
            return;
        }

        echo json_encode(['status' => 'running']);
    }
}