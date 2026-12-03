<?php if ($canRequestScopeAddition || $scopeAdditions !== []): ?>
    <section class="card-panel mt-3">
        <h6>Đề xuất bổ sung Scope</h6>
        <?php if ($canRequestScopeAddition): ?>
            <p class="text-muted">Target mới có hiệu lực sau khi Approver duyệt bổ sung.</p>
            <form method="post" enctype="multipart/form-data" class="row g-3" action="<?= e(BASE_URL . '/index.php?url=scopeAddition/store/' . (int) $engagement['engagement_id']) ?>">
                <?= Csrf::field() ?>
                <div class="col-md-8">
                    <label for="new-scope-target" class="form-label">Target mới</label>
                    <input id="new-scope-target" name="target" class="form-control" maxlength="200" required>
                </div>
                <div class="col-md-4">
                    <label for="new-scope-type" class="form-label">Loại target</label>
                    <select id="new-scope-type" name="target_type" class="form-select" required>
                        <?php foreach ($targetTypes as $type): ?>
                            <option value="<?= e($type) ?>"><?= e($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="new-scope-reason" class="form-label">Lý do xem xét</label>
                    <textarea id="new-scope-reason" name="reason" class="form-control" rows="2" maxlength="500" required></textarea>
                </div>
                <div class="col-12">
                    <label for="new-scope-evidence-basis" class="form-label">Căn cứ đề xuất</label>
                    <textarea id="new-scope-evidence-basis" name="evidence_basis" class="form-control" rows="2" maxlength="1000" required></textarea>
                    <div class="form-text">Ghi quan sát, thời điểm hoặc mã tài liệu nội bộ để người duyệt đối chiếu.</div>
                </div>
                <?php $zipFieldSuffix = 'new'; require __DIR__ . '/scope_evidence_input.php'; ?>
                <?php if ($isManager): ?>
                    <?php $fieldSuffix = 'new'; require __DIR__ . '/scope_addition_details.php'; ?>
                <?php endif; ?>
                <div class="col-12"><button class="btn btn-primary"><?= $isManager ? 'Gửi duyệt bổ sung' : 'Ghi nhận target ngoài phạm vi' ?></button></div>
            </form>
        <?php endif; ?>
        <?php if ($scopeAdditions !== []): ?>
            <h6 class="mt-4">Lịch sử đề xuất</h6>
            <?php foreach ($scopeAdditions as $addition): ?>
                <?php $additionId = (int) $addition['addition_id']; $status = $addition['status']; ?>
                <article class="border-top py-3">
                    <h6 class="text-break"><?= e($addition['target']) ?> · <?= e($addition['target_type']) ?></h6>
                    <p class="mb-1"><strong><?= e(ScopeAdditionModel::LABELS[$status]) ?></strong>
                        <?php if ($addition['applied_version'] !== null): ?> · Scope v<?= (int) $addition['applied_version'] ?><?php endif; ?>
                        · <?= e($addition['creator_name']) ?> · <?= formatDateTime($addition['created_at']) ?></p>
                    <p class="mb-1">Lý do: <?= e($addition['reason']) ?></p>
                    <?php if (isset($scopeEvidence[$additionId])): ?>
                        <p class="mb-1">Căn cứ: <?= nl2br(e($addition['evidence_basis'] ?? 'Chưa ghi nhận')) ?></p>
                        <?php $evidenceFiles = $scopeEvidence[$additionId]; require __DIR__ . '/../partials/scope_evidence_files.php'; ?>
                    <?php endif; ?>
                    <?php if ($addition['submitted_at'] !== null): ?>
                        <p class="mb-1">Gửi bởi <?= e($addition['submitter_name']) ?> · <?= formatDateTime($addition['submitted_at']) ?> · Approver: <?= e($addition['approver_name']) ?></p>
                    <?php endif; ?>
                    <?php if ($addition['decided_at'] !== null): ?>
                        <p class="mb-1"><?= e($addition['withdrawn_name'] ?? $addition['approver_name']) ?> · <?= formatDateTime($addition['decided_at']) ?> · <?= e($addition['decision_reason']) ?></p>
                    <?php endif; ?>
                    <?php if ($canRequestScopeAddition && $status === 'REPORTED' && $scopeViewer['role_code'] === 'PENTESTER'
                        && (int) $addition['created_by'] === (int) $scopeViewer['user_id']): ?>
                        <details class="mt-2">
                            <summary>Bổ sung căn cứ</summary>
                            <form method="post" enctype="multipart/form-data" class="row g-2 mt-1" action="<?= e(BASE_URL . '/index.php?url=scopeAddition/updateScopeEvidence/' . $additionId) ?>">
                                <?= Csrf::field() ?>
                                <div class="col-12">
                                    <label class="form-label" for="edit-scope-evidence-<?= $additionId ?>">Căn cứ đề xuất</label>
                                    <textarea id="edit-scope-evidence-<?= $additionId ?>" name="evidence_basis" class="form-control" rows="2" maxlength="1000" required><?= e($addition['evidence_basis'] ?? '') ?></textarea>
                                </div>
                                <?php if (!in_array('REPORT', array_column($scopeEvidence[$additionId] ?? [], 'stage'), true)): ?>
                                    <?php $zipFieldSuffix = 'edit-' . $additionId; require __DIR__ . '/scope_evidence_input.php'; ?>
                                <?php endif; ?>
                                <div class="col-12"><button class="btn btn-outline-primary">Lưu căn cứ</button></div>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php if ($isManager && $canRequestScopeAddition && $status === 'REPORTED'): ?>
                        <form method="post" enctype="multipart/form-data" class="row g-2 mt-1" action="<?= e(BASE_URL . '/index.php?url=scopeAddition/submitScopeAddition/' . $additionId) ?>">
                            <?= Csrf::field() ?>
                            <div class="col-12">
                                <label class="form-label" for="submit-scope-reason-<?= $additionId ?>">Lý do đề xuất</label>
                                <textarea class="form-control" rows="2" id="submit-scope-reason-<?= $additionId ?>" name="reason" maxlength="500" required><?= e($addition['reason']) ?></textarea>
                            </div>
                            <?php if ($addition['evidence_basis'] === null): ?>
                                <div class="col-12">
                                    <label class="form-label" for="submit-scope-evidence-<?= $additionId ?>">Căn cứ đề xuất</label>
                                    <textarea class="form-control" rows="2" id="submit-scope-evidence-<?= $additionId ?>" name="evidence_basis" maxlength="1000" required></textarea>
                                </div>
                            <?php endif; ?>
                            <?php $fieldSuffix = (string) $additionId; require __DIR__ . '/scope_addition_details.php'; ?>
                            <?php $zipFieldSuffix = 'submit-' . $additionId; require __DIR__ . '/scope_evidence_input.php'; ?>
                            <div class="col-12"><button class="btn btn-outline-primary">Gửi duyệt ghi nhận này</button></div>
                        </form>
                    <?php endif; ?>
                    <?php if ($isManager && $canRequestScopeAddition && in_array($status, ['REPORTED', 'PENDING'], true)): ?>
                        <details class="mt-2">
                            <summary>Rút đề xuất</summary>
                            <form method="post" class="mt-2" action="<?= e(BASE_URL . '/index.php?url=scopeAddition/withdrawScopeAddition/' . $additionId) ?>">
                                <?= Csrf::field() ?>
                                <label class="form-label" for="withdraw-scope-reason-<?= $additionId ?>">Lý do rút</label>
                                <input class="form-control mb-2" id="withdraw-scope-reason-<?= $additionId ?>" name="decision_reason" maxlength="500" required>
                                <button class="btn btn-outline-secondary">Xác nhận rút</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
