<?php

class EvidenceController extends Controller
{
    public function upload(): void
    {
        RoleMiddleware::require(['PENTESTER']);

        $findingId = filter_var($_POST['finding_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($findingId === false) {
            http_response_code(400);
            echo 'Finding không hợp lệ.';
            return;
        }

        $finding = (new FindingModel())->find($findingId);

        if ($finding === null) {
            http_response_code(404);
            echo 'Không tìm thấy Finding.';
            return;
        }

        $userId = (int) $this->currentUser()['user_id'];
        $engagementId = (int) $finding['engagement_id'];

        $engagement = (new EngagementModel())->find($engagementId);
        if ($finding['status'] !== 'DRAFT'
            || (int) $finding['reported_by'] !== $userId
            || !in_array($engagement['status'] ?? null, ['APPROVED', 'IN_PROGRESS'], true)
            || !(new AssignmentModel())->isAlreadyAssigned($engagementId, $userId)
        ) {
            AuditHelper::log(
                $userId,
                'ACCESS_DENIED',
                'FINDING',
                $findingId,
                'Upload bằng chứng bị từ chối do quyền hoặc trạng thái của Finding.'
            );

            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            return;
        }

        $file = $_FILES['evidence_file'] ?? null;

        if (!is_array($file) || !is_string($file['name'] ?? null)) {
            $this->flash('danger', 'Bạn chưa chọn tệp bằng chứng hợp lệ.');
            $this->redirect('finding/show/' . $findingId);
            return;
        }

        $result = UploadHelper::handle($file, encrypt: true);

        if (!$result['success']) {
            $this->flash('danger', $result['error']);
            $this->redirect('finding/show/' . $findingId);
            return;
        }

        $config = require __DIR__ . '/../../config/database.php';
        $storedFile = rtrim($config['upload_path'], '/\\')
            . DIRECTORY_SEPARATOR . basename($result['file_path']);
        $fileType = $result['file_type'] === 'JPEG' ? 'JPG' : $result['file_type'];
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            (new EvidenceModel())->insert([
                'finding_id'  => $findingId,
                'file_name'   => $result['file_name'],
                'file_path'   => $result['file_path'],
                'file_type'   => $fileType,
                'file_size'   => $result['file_size'],
                'sha256_hash' => $result['sha256'],
                'uploaded_by' => $userId,
            ]);

            AuditHelper::log(
                $userId,
                'UPLOAD_EVIDENCE',
                'FINDING',
                $findingId,
                'Đã tải lên bằng chứng cho Finding.'
            );

            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (is_file($storedFile) && !unlink($storedFile)) {
                error_log('Không thể dọn tệp Evidence sau khi lưu thất bại.');
            }

            error_log('Không thể lưu Evidence: ' . $exception->getMessage());
            $this->flash('danger', 'Không thể lưu bằng chứng. Vui lòng thử lại.');
            $this->redirect('finding/show/' . $findingId);
            return;
        }

        $this->flash('success', 'Upload bằng chứng thành công!');
        $this->redirect('finding/show/' . $findingId);
    }

    public function download($id): void
    {
        RoleMiddleware::require(['PENTESTER', 'PROJECT_MANAGER', 'ASSET_OWNER']);

        $evidenceId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($evidenceId === false) {
            http_response_code(404);
            return;
        }

        $evidence = (new EvidenceModel())->find($evidenceId);
        $finding = $evidence === null
            ? null
            : (new FindingModel())->find((int) $evidence['finding_id']);

        if ($finding === null) {
            http_response_code(404);
            return;
        }

        $user = $this->currentUser();
        if (($user['role_code'] === 'ASSET_OWNER' && !(bool) $evidence['asset_owner_shared'])
            || (new FindingModel())->visibleFindings($user, findingId: (int) $finding['finding_id']) === []) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            return;
        }

        try {
            $contents = UploadHelper::readEvidence($evidence['file_path'], $evidence['sha256_hash']);
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            http_response_code(500);
            echo 'Không thể mở tệp bằng chứng.';
            return;
        }

        if ($contents === null) {
            http_response_code(404);
            echo 'Không tìm thấy tệp bằng chứng.';
            return;
        }

        $encodedName = rawurlencode($evidence['file_name']);

        $contentType = 'application/octet-stream';
        $disposition = 'attachment';

        if (($_GET['preview'] ?? '') === '1') {
            $image = @getimagesizefromstring($contents);
            $imageType = $image['mime'] ?? '';

            if (in_array($imageType, ['image/png', 'image/jpeg'], true)) {
                $contentType = $imageType;
                $disposition = 'inline';
            }
        }

        header('Content-Type: ' . $contentType);
        header("Content-Disposition: {$disposition}; filename*=UTF-8''{$encodedName}");
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');

        echo $contents;
    }
}
