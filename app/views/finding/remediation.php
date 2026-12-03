<?php
$findingId = (int) $finding['finding_id'];
$formUrl = BASE_URL . '/index.php?url=remediation/store/' . $findingId;
$detailUrl = BASE_URL . '/index.php?url=finding/show/' . $findingId;
$labels = [
    'assign' => 'Giao khắc phục',
    'fixed' => 'Gửi kiểm tra lại',
    'pass' => 'Retest đạt',
    'fail' => 'Retest chưa đạt',
    'close' => 'Duyệt đóng Finding',
    'return' => 'Trả về khắc phục',
];
?>

<div class="card-panel">
    <h4><?= $isAssetOwner ? 'Chi tiết việc khắc phục' : 'Khắc phục và Retest' ?></h4>
    <p><?= e($finding['title']) ?> · <strong><?= e($finding['status']) ?></strong></p>
    <dl class="row mb-3">
        <dt class="col-sm-4">Engagement</dt><dd class="col-sm-8"><?= e($finding['engagement_name']) ?></dd>
        <dt class="col-sm-4">Tài sản bị ảnh hưởng</dt><dd class="col-sm-8"><?= e($finding['affected_target'] ?? 'Chưa ghi nhận') ?></dd>
        <dt class="col-sm-4">Mức độ</dt><dd class="col-sm-8"><?= e($finding['severity']) ?></dd>
        <?php if ($finding['remediation_id'] !== null): ?>
            <dt class="col-sm-4">Phòng ban khắc phục</dt><dd class="col-sm-8"><?= e($finding['responsible_department'] ?? 'Chưa ghi nhận') ?></dd>
            <dt class="col-sm-4">Asset Owner</dt><dd class="col-sm-8"><?= e($finding['owner_name'] ?? 'Chưa ghi nhận') ?></dd>
            <dt class="col-sm-4">Người giao</dt><dd class="col-sm-8"><?= e($finding['assigner_name'] ?? 'Chưa ghi nhận') ?></dd>
            <dt class="col-sm-4">Hạn xử lý</dt><dd class="col-sm-8"><?= $finding['due_date'] ? formatDate($finding['due_date']) : 'Chưa đặt hạn' ?></dd>
        <?php endif; ?>
        <dt class="col-sm-4">Mô tả lỗi</dt><dd class="col-sm-8"><?= nl2br(e($finding['finding_description'])) ?></dd>
        <dt class="col-sm-4">Khuyến nghị khắc phục</dt><dd class="col-sm-8"><?= nl2br(e($finding['recommendation'] ?: 'Chưa ghi nhận')) ?></dd>
    </dl>

    <?php if (!in_array('assign', $actions, true) && $evidenceFiles !== []): ?>
        <h6><?= $isAssetOwner ? 'Bằng chứng được chia sẻ' : 'Bằng chứng phát hiện' ?></h6>
        <ul>
            <?php foreach ($evidenceFiles as $evidence): ?>
                <li class="text-break"><a href="<?= e(BASE_URL . '/index.php?url=evidence/download/' . (int) $evidence['evidence_id']) ?>"><?= e($evidence['file_name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($submission !== null): ?>
        <h6>Lần gửi kiểm tra lại gần nhất</h6>
        <p><?= e($submission['submitter_name']) ?> · <?= formatDateTime($submission['submitted_at']) ?></p>
        <p><strong>Thay đổi đã thực hiện</strong><br><?= nl2br(e($submission['description'])) ?></p>
        <p><strong>Môi trường / phiên bản</strong><br><?= e($submission['test_environment']) ?></p>
        <?php if ($submission['file_name'] !== null): ?>
            <p><a href="<?= e(BASE_URL . '/index.php?url=remediation/downloadProof/' . (int) $submission['submission_id']) ?>"><?= e($submission['file_name']) ?></a></p>
        <?php endif; ?>
    <?php elseif (!empty($finding['description'])): ?>
        <p><strong>Ghi chú khắc phục đã lưu</strong><br><?= nl2br(e($finding['description'])) ?></p>
    <?php endif; ?>

    <?php if (!empty($finding['retest_comment'])): ?>
        <p><strong><?= $finding['status'] === 'REOPENED' ? 'Lý do cần khắc phục lại' : 'Ghi chú retest' ?></strong><br><?= nl2br(e($finding['retest_comment'])) ?></p>
    <?php endif; ?>

    <?php if (!empty($finding['retest_result'])): ?>
        <p><strong>Kết quả retest</strong><br><?= e($finding['retest_result']) ?></p>
    <?php endif; ?>

    <?php if (in_array('assign_retest', $actions, true)): ?>
        <form method="post" action="<?= e(BASE_URL . '/index.php?url=remediation/assignRetest/' . $findingId) ?>">
            <?= Csrf::field() ?>
            <label class="form-label" for="retest-pentester">Pentester thực hiện retest</label>
            <select class="form-select mb-2" id="retest-pentester" name="pentester_id" required>
                <option value="">Chọn người thực hiện</option>
                <?php foreach ($retestCandidates as $candidate): ?>
                    <?php $candidateId = (int) $candidate['pentester_id']; ?>
                    <option value="<?= $candidateId ?>" <?= $candidateId === (int) ($finding['retest_assigned_to'] ?? $finding['reported_by']) ? 'selected' : '' ?>><?= e($candidate['pentester_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" <?= $retestCandidates === [] ? 'disabled' : '' ?>>Giao retest</button>
        </form>
    <?php elseif ($actions === []): ?>
        <?php if ($isAssetOwner): ?>
            <p class="alert alert-secondary mb-2"><?= $finding['engagement_status'] === 'CLOSED'
                ? 'Engagement đã đóng. Bạn đang xem lịch sử khắc phục.' : e(RemediationModel::ownerNextStep($finding)) . '.' ?></p>
        <?php else: ?>
            <p class="text-muted">Chưa có thao tác dành cho bạn ở trạng thái này.</p>
        <?php endif; ?>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data" action="<?= e($formUrl) ?>">
            <?= Csrf::field() ?>

            <?php if (in_array('assign', $actions, true)): ?>
                <?php if ($owners === []): ?>
                    <p class="text-muted">Chưa có Asset Owner đang hoạt động và có phòng ban.</p>
                <?php else: ?>
                    <?php $departments = array_unique(array_column($owners, 'department')); ?>
                    <div class="mb-3">
                        <label for="responsible_department" class="form-label">Phòng ban chịu trách nhiệm khắc phục</label>
                        <select id="responsible_department" name="responsible_department" class="form-select" required>
                            <option value="">Chọn phòng ban theo tài sản</option>
                            <?php foreach ($departments as $department): ?>
                                <option value="<?= e($department) ?>" <?= $department === $finding['department'] ? 'selected' : '' ?>><?= e($department) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="owner_id" class="form-label">Asset Owner</label>
                        <select id="owner_id" name="owner_id" class="form-select" required>
                            <option value="">Chọn người phụ trách</option>
                            <?php foreach ($owners as $owner): ?>
                                <option value="<?= (int) $owner['user_id'] ?>" data-department="<?= e($owner['department']) ?>"><?= e($owner['full_name']) ?> · <?= e($owner['department']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="due_date" class="form-label">Hạn xử lý</label>
                        <input type="date" id="due_date" name="due_date" class="form-control" required>
                    </div>
                    <?php if ($evidenceFiles !== []): ?>
                        <fieldset class="mb-3">
                            <legend class="form-label">Bằng chứng chia sẻ cho Asset Owner</legend>
                            <?php foreach ($evidenceFiles as $evidence): ?>
                                <?php $evidenceId = (int) $evidence['evidence_id']; ?>
                                <div class="form-check">
                                    <input id="share-evidence-<?= $evidenceId ?>" type="checkbox" class="form-check-input" name="shared_evidence_ids[]" value="<?= $evidenceId ?>">
                                    <label for="share-evidence-<?= $evidenceId ?>" class="form-check-label">Chia sẻ <?= e($evidence['file_name']) ?></label>
                                    <a href="<?= e(BASE_URL . '/index.php?url=evidence/download/' . $evidenceId) ?>">Xem tệp</a>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endif; ?>
                    <button class="btn btn-primary" name="action" value="assign">Giao khắc phục</button>
                <?php endif; ?>
            <?php else: ?>
                <div class="mb-3">
                    <label for="note" class="form-label"><?= in_array('fixed', $actions, true) ? 'Thay đổi đã thực hiện' : 'Ghi chú' ?></label>
                    <textarea id="note" name="note" class="form-control" maxlength="200" rows="3"></textarea>
                    <?php if (in_array('close', $actions, true)): ?>
                        <div class="form-text">Nhập lý do nếu trả Finding về khắc phục.</div>
                    <?php endif; ?>
                </div>
                <?php if (in_array('fixed', $actions, true)): ?>
                    <div class="mb-3">
                        <label for="test_environment" class="form-label">Môi trường hoặc phiên bản cần kiểm tra lại</label>
                        <input id="test_environment" name="test_environment" class="form-control" maxlength="200" required>
                    </div>
                    <div class="mb-3">
                        <label for="remediation_proof" class="form-label">Minh chứng bản sửa (tùy chọn)</label>
                        <input type="file" id="remediation_proof" name="remediation_proof" class="form-control">
                    </div>
                <?php endif; ?>

                <?php foreach ($actions as $action): ?>
                    <button
                        class="btn btn-primary"
                        name="action"
                        value="<?= e($action) ?>"
                        <?= $action === 'close' ? 'formnovalidate' : '' ?>
                    ><?= e($labels[$action]) ?></button>
                <?php endforeach; ?>
            <?php endif; ?>
        </form>
    <?php endif; ?>

    <a class="btn btn-link px-0 mt-2" href="<?= e($isAssetOwner ? BASE_URL . '/index.php?url=dashboard' : $detailUrl) ?>"><?= $isAssetOwner ? 'Về Việc khắc phục của tôi' : 'Về chi tiết Finding' ?></a>
</div>

<?php if (in_array('assign', $actions, true) && $owners !== []): ?>
<script>
    const remediationDepartment = document.getElementById('responsible_department');
    const remediationOwner = document.getElementById('owner_id');
    function filterRemediationOwners() {
        for (const option of remediationOwner.options) {
            if (!option.value) continue;
            const matches = option.dataset.department === remediationDepartment.value;
            option.disabled = option.hidden = !matches;
            if (!matches && option.selected) remediationOwner.value = '';
        }
    }
    remediationDepartment.addEventListener('change', filterRemediationOwners);
    filterRemediationOwners();
</script>
<?php endif; ?>
