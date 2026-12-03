<?php

class ScopeAdditionController extends Controller
{
    private ?string $savedEvidencePath = null;

    public function store($engagementId): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER', 'PENTESTER']);
        $engagementId = (int) $engagementId;
        $user = $this->currentUser();
        $this->saveChange('engagement/show/' . $engagementId . '&tab=scope', function () use ($engagementId, $user) {
            $engagement = $this->activeEngagement($engagementId);
            $userId = (int) $user['user_id'];
            $byManager = $user['role_code'] === 'PROJECT_MANAGER';
            if ($byManager) {
                $this->requireManager($engagement, $userId);
            } elseif (!(new AssignmentModel())->isAlreadyAssigned($engagementId, $userId)) {
                throw new DomainException('Chỉ Pentester được phân công mới có thể ghi nhận target.');
            }

            $target = $this->requiredText('target', 200, 'Target');
            if (preg_match('/[\p{Cc}\p{Cf}]/u', $target)) {
                throw new DomainException('Target chứa ký tự không hợp lệ.');
            }
            $targetType = $_POST['target_type'] ?? null;
            if (!in_array($targetType, ScopeModel::TARGET_TYPES, true)) {
                throw new DomainException('Chọn loại target hợp lệ.');
            }
            $reason = $this->requiredText('reason', 500, 'Lý do');
            $model = new ScopeAdditionModel();
            $this->requireNewTarget($engagementId, $target);
            if ($model->openTargetExists($engagementId, $target)) {
                throw new DomainException('Target này đã có ghi nhận hoặc đề xuất đang mở.');
            }
            $submission = $byManager ? $this->submission($engagementId, $userId) : ['status' => 'REPORTED'];
            $id = $model->insert($submission + [
                'engagement_id' => $engagementId, 'target' => $target, 'target_type' => $targetType,
                'reason' => $reason, 'created_by' => $userId,
                'evidence_basis' => $this->requiredText('evidence_basis', 1000, 'Căn cứ đề xuất'),
            ]);
            $this->attachZip($id, $byManager ? 'SUBMISSION' : 'REPORT', $userId);
            AuditHelper::log($userId, $byManager ? 'SUBMIT_SCOPE_ADDITION' : 'REPORT_SCOPE_TARGET', 'ENGAGEMENT',
                $engagementId, 'Target: ' . $target);
            return $byManager ? 'Đã gửi duyệt bổ sung Scope.' : 'Đã ghi nhận target để PM xem xét.';
        });
    }

    public function updateScopeEvidence($id): void
    {
        RoleMiddleware::require(['PENTESTER']);
        $id = (int) $id;
        $model = new ScopeAdditionModel();
        $request = $model->find($id);
        $userId = (int) $this->currentUser()['user_id'];
        if (!$request || (int) $request['created_by'] !== $userId) {
            http_response_code(404);
            return;
        }
        $engagementId = (int) $request['engagement_id'];
        $this->saveChange('engagement/show/' . $engagementId . '&tab=scope', function () use ($model, $id, $engagementId, $userId) {
            $this->activeEngagement($engagementId);
            $request = $model->find($id);
            if (!$request || (int) $request['created_by'] !== $userId || $request['status'] !== 'REPORTED'
                || !(new AssignmentModel())->isAlreadyAssigned($engagementId, $userId)) {
                throw new DomainException('Chỉ người ghi nhận đang được phân công mới được cập nhật căn cứ khi PM chưa gửi duyệt.');
            }
            $model->update($id, ['evidence_basis' => $this->requiredText('evidence_basis', 1000, 'Căn cứ đề xuất')]);
            $this->attachZip($id, 'REPORT', $userId);
            AuditHelper::log($userId, 'UPDATE_SCOPE_EVIDENCE', 'ENGAGEMENT', $engagementId, 'Bổ sung căn cứ cho ghi nhận #' . $id . '.');
            return 'Đã cập nhật căn cứ đề xuất.';
        });
    }

    public function submitScopeAddition($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER']);
        $model = new ScopeAdditionModel();
        $request = $model->find((int) $id);
        if (!$request) {
            http_response_code(404);
            return;
        }
        $engagementId = (int) $request['engagement_id'];
        $this->saveChange('engagement/show/' . $engagementId . '&tab=scope', function () use ($model, $id, $engagementId) {
            $engagement = $this->activeEngagement($engagementId);
            $manager = (int) $this->currentUser()['user_id'];
            $this->requireManager($engagement, $manager);
            $request = $model->find((int) $id);
            if (!$request || $request['status'] !== 'REPORTED') {
                throw new DomainException('Ghi nhận này đã được xử lý.');
            }
            $this->requireNewTarget($engagementId, $request['target']);
            $basis = $request['evidence_basis'] ?? $this->requiredText('evidence_basis', 1000, 'Căn cứ đề xuất');
            $model->update((int) $id, $this->submission($engagementId, $manager) + [
                'reason' => $this->requiredText('reason', 500, 'Lý do'),
                'evidence_basis' => $basis,
            ]);
            $this->attachZip((int) $id, 'SUBMISSION', $manager);
            AuditHelper::log($manager, 'SUBMIT_SCOPE_ADDITION', 'ENGAGEMENT', $engagementId, 'Đề xuất bổ sung #' . (int) $id . '.');
            return 'Đã gửi duyệt bổ sung Scope.';
        });
    }

    public function review($id): void
    {
        RoleMiddleware::require(['APPROVER']);
        $request = (new ScopeAdditionModel())->reviewForApprover((int) $id, (int) $this->currentUser()['user_id']);
        if (!$request) {
            http_response_code(404);
            echo 'Không tìm thấy đề xuất bổ sung Scope.';
            return;
        }
        $this->render('approval/scope_addition', [
            'pageTitle' => 'Duyệt bổ sung Scope',
            'request' => $request,
            'scopeItems' => (new ScopeModel())->findByEngagement((int) $request['engagement_id']),
            'evidenceFiles' => (new ScopeAdditionEvidenceModel())->listFiles((int) $request['addition_id']),
        ]);
    }

    public function downloadEvidence($id): void
    {
        RoleMiddleware::require(['PENTESTER', 'PROJECT_MANAGER', 'APPROVER']);
        $file = (new ScopeAdditionEvidenceModel())->find((int) $id);
        $addition = $file ? (new ScopeAdditionModel())->find((int) $file['addition_id']) : null;
        $user = $this->currentUser();
        $engagement = $addition ? (new EngagementModel())->findDetailed((int) $addition['engagement_id'], $user) : null;
        if (!$engagement || !ScopeAdditionEvidenceModel::canRead($addition, $engagement, $user)) {
            http_response_code(404);
            echo 'Không tìm thấy tệp bằng chứng.';
            return;
        }
        try {
            $contents = UploadHelper::readEvidence($file['file_path'], $file['sha256_hash']);
        } catch (RuntimeException $error) {
            error_log($error->getMessage());
            http_response_code(500);
            echo 'Không thể mở tệp bằng chứng.';
            return;
        }
        if ($contents === null) {
            http_response_code(404);
            echo 'Không tìm thấy tệp bằng chứng.';
            return;
        }

        header('Content-Type: application/zip');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['file_name']));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $contents;
    }

    public function decideScopeAddition($id): void
    {
        RoleMiddleware::require(['APPROVER']);
        $id = (int) $id;
        $model = new ScopeAdditionModel();
        $approver = (int) $this->currentUser()['user_id'];
        $request = $model->reviewForApprover($id, $approver);
        if (!$request) {
            http_response_code(404);
            return;
        }
        $engagementId = (int) $request['engagement_id'];
        $this->saveChange('scopeAddition/review/' . $id, function () use ($model, $id, $engagementId, $approver) {
            $engagement = $this->activeEngagement($engagementId);
            $request = $model->find($id);
            if (!$request || $request['status'] !== 'PENDING' || (int) $request['approver_id'] !== $approver) {
                throw new DomainException('Đề xuất đã được xử lý hoặc không thuộc quyền duyệt của bạn.');
            }
            $decision = $_POST['decision'] ?? null;
            if (!in_array($decision, ['APPROVED', 'REJECTED'], true)) {
                throw new DomainException('Quyết định không hợp lệ.');
            }
            $reason = $this->requiredText('decision_reason', 500, 'Lý do quyết định');
            $version = null;
            if ($decision === 'APPROVED') {
                $this->requireNewTarget($engagementId, $request['target']);
                (new ScopeModel())->insert([
                    'engagement_id' => $engagementId, 'target' => $request['target'],
                    'target_type' => $request['target_type'], 'description' => $request['reason'],
                    'is_excluded' => 0, 'is_locked' => 1,
                ]);
                $version = (int) $engagement['scope_version'] + 1;
                (new EngagementModel())->update($engagementId, ['scope_version' => $version]);
            }
            $model->update($id, [
                'status' => $decision, 'decision_reason' => $reason,
                'decided_at' => $model->timestamp(), 'applied_version' => $version,
            ]);
            AuditHelper::log($approver, $decision === 'APPROVED' ? 'APPROVE_SCOPE_ADDITION' : 'REJECT_SCOPE_ADDITION',
                'ENGAGEMENT', $engagementId, 'Đề xuất #' . $id . ($version === null ? ' bị từ chối.' : ' có hiệu lực từ Scope v' . $version . '.'));
            return $version === null ? 'Đã từ chối đề xuất. Scope hiện hành được giữ nguyên.' : 'Đã duyệt bổ sung Scope v' . $version . '.';
        });
    }

    public function withdrawScopeAddition($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER']);
        $model = new ScopeAdditionModel();
        $request = $model->find((int) $id);
        if (!$request) {
            http_response_code(404);
            return;
        }
        $engagementId = (int) $request['engagement_id'];
        $this->saveChange('engagement/show/' . $engagementId . '&tab=scope', function () use ($model, $id, $engagementId) {
            $engagement = $this->activeEngagement($engagementId);
            $manager = (int) $this->currentUser()['user_id'];
            $this->requireManager($engagement, $manager);
            $request = $model->find((int) $id);
            if (!$request || !in_array($request['status'], ['REPORTED', 'PENDING'], true)) {
                throw new DomainException('Đề xuất này đã được xử lý và không thể rút.');
            }
            $model->update((int) $id, [
                'status' => 'WITHDRAWN', 'withdrawn_by' => $manager, 'decided_at' => $model->timestamp(),
                'decision_reason' => $this->requiredText('decision_reason', 500, 'Lý do rút'),
            ]);
            AuditHelper::log($manager, 'WITHDRAW_SCOPE_ADDITION', 'ENGAGEMENT', $engagementId, 'Rút đề xuất #' . (int) $id . '.');
            return 'Đã rút đề xuất bổ sung.';
        });
    }

    private function submission(int $engagementId, int $manager): array
    {
        $approverId = (new ApprovalModel())->originalApproverId($engagementId);
        $approver = $approverId === null ? null : (new UserModel())->findWithRole($approverId);
        if (!$approver || $approver['status'] !== 'ACTIVE' || $approver['role_code'] !== 'APPROVER') {
            throw new DomainException('Approver của lần duyệt ban đầu hiện không khả dụng.');
        }
        return [
            'status' => 'PENDING', 'submitted_by' => $manager, 'submitted_at' => (new ScopeAdditionModel())->timestamp(),
            'approver_id' => $approverId,
            'system_owner' => $this->requiredText('system_owner', 150, 'Chủ hệ thống'),
            'expected_impact' => $this->requiredText('expected_impact', 500, 'Ảnh hưởng dự kiến'),
        ];
    }

    private function activeEngagement(int $id): array
    {
        $engagement = (new EngagementModel())->lockForUpdate($id);
        if (!$engagement || !in_array($engagement['status'], ScopeAdditionModel::ACTIVE_ENGAGEMENTS, true)
            || (int) $engagement['scope_version'] < 1) {
            throw new DomainException('Chỉ bổ sung Scope cho Engagement đang hoạt động và đã được duyệt.');
        }
        return $engagement;
    }

    private function requireManager(array $engagement, int $manager): void
    {
        if (EngagementModel::managerId($engagement) !== $manager) {
            throw new DomainException('Chỉ PM đang phụ trách được xử lý đề xuất bổ sung.');
        }
    }

    private function requireNewTarget(int $engagementId, string $target): void
    {
        if ((new ScopeModel())->containsTarget($engagementId, $target)) {
            throw new DomainException('Target đã có trong danh sách Scope. Luồng này dành cho target mới.');
        }
    }

    private function requiredText(string $field, int $max, string $label): string
    {
        $raw = $_POST[$field] ?? null;
        $value = is_string($raw) ? trim($raw) : '';
        if (!mb_check_encoding($value, 'UTF-8') || $value === ''
            || strlen(mb_convert_encoding($value, 'UTF-16LE', 'UTF-8')) > 2 * $max || str_contains($value, "\0")) {
            throw new DomainException("{$label} là bắt buộc và tối đa {$max} ký tự.");
        }
        return $value;
    }

    private function attachZip(int $additionId, string $stage, int $userId): void
    {
        $file = $_FILES['evidence_zip'] ?? null;
        if ($file === null || (is_array($file) && ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE)) {
            return;
        }
        if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name']) || !is_string($file['name'] ?? null)) {
            throw new DomainException('Không thể tải tệp bằng chứng. Chọn một tệp ZIP tối đa 20 MB.');
        }

        $name = basename(str_replace('\\', '/', $file['name']));
        $signature = file_get_contents($file['tmp_name'], false, null, 0, 4);
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'zip' || !mb_check_encoding($name, 'UTF-8')
            || strlen(mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')) > 510 || preg_match('/\p{Cc}/u', $name)
            || $signature !== "PK\x03\x04" || mime_content_type($file['tmp_name']) !== 'application/zip') {
            throw new DomainException('Bằng chứng phải là tệp ZIP hợp lệ, có ít nhất một mục.');
        }

        $model = new ScopeAdditionEvidenceModel();
        if ($model->stageHasFile($additionId, $stage)) {
            throw new DomainException('Bước này đã có tệp ZIP đính kèm.');
        }
        $file['name'] = $name;
        $result = UploadHelper::handle($file, 'scope_addition', encrypt: true);
        if (!$result['success']) {
            throw new DomainException($result['error']);
        }
        $this->savedEvidencePath = UploadHelper::evidenceDirectory($result['file_path']) . basename($result['file_path']);
        $model->insert([
            'addition_id' => $additionId, 'stage' => $stage, 'file_name' => $result['file_name'],
            'file_path' => $result['file_path'], 'sha256_hash' => $result['sha256'], 'uploaded_by' => $userId,
        ]);
    }

    private function saveChange(string $returnUrl, callable $work): void
    {
        $db = Database::getConnection();
        try {
            $db->beginTransaction();
            $success = $work();
            $db->commit();
            $this->savedEvidencePath = null;
            $this->flash('success', $success);
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            if ($this->savedEvidencePath !== null && is_file($this->savedEvidencePath) && !unlink($this->savedEvidencePath)) {
                error_log('Could not remove scope addition evidence after a failed save.');
            }
            if (!$error instanceof DomainException) error_log('Scope addition failed: ' . $error->getMessage());
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể lưu thay đổi Scope.');
        }
        $this->redirect($returnUrl);
    }
}
