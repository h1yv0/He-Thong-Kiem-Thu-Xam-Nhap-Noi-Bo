<?php
class EvidenceController extends Controller
{
    public function upload()
    {
        RoleMiddleware::require(['PENTESTER', 'PROJECT_MANAGER', 'ASSET_OWNER']);
        
        $findingId = $_POST['finding_id'] ?? 0;
        $file = $_FILES['evidence_file'] ?? null;

        if ($findingId && $file && $file['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../public/uploads/evidence/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            // Tạo tên file ngẫu nhiên để tránh trùng
            $fileName = time() . '_' . basename($file['name']);
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                $model = new EvidenceModel();
                $model->insert([
                    'finding_id' => $findingId,
                    'file_name'  => $file['name'],
                    'file_path'  => 'uploads/evidence/' . $fileName,
                    'file_type'  => strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION)),
                    'file_size'  => $file['size'],
                    'sha256_hash'=> hash_file('sha256', $filePath),
                    'uploaded_by'=> $_SESSION['user']['user_id']
                ]);
                
                $this->flash('success', 'Upload bằng chứng thành công!');
            }
        }
        $this->redirect('finding/show/' . $findingId);
    }
}