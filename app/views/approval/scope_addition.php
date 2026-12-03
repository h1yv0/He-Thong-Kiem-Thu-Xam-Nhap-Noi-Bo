<a class="btn btn-outline-secondary mb-3" href="<?= e(BASE_URL . '/index.php?url=approval/index') ?>">Về danh sách chờ phê duyệt</a>
<div class="row g-3">
    <section class="col-lg-6">
        <div class="card-panel h-100">
            <h5>Scope có hiệu lực · v<?= (int) $request['scope_version'] ?></h5>
            <p><?= e($request['engagement_name']) ?> · <?= e($request['department']) ?></p>
            <ul>
                <?php foreach ($scopeItems as $item): ?>
                    <li class="text-break"><?= e($item['target']) ?> · <?= e($item['target_type']) ?>
                        <?php if ($item['is_excluded']): ?> · Ngoài phạm vi<?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
    <section class="col-lg-6">
        <div class="card-panel h-100">
            <h5>Target đề xuất bổ sung</h5>
            <dl>
                <dt>Target và loại</dt><dd class="text-break"><?= e($request['target']) ?> · <?= e($request['target_type']) ?></dd>
                <dt>Lý do</dt><dd><?= nl2br(e($request['reason'])) ?></dd>
                <dt>Căn cứ đề xuất</dt><dd><?= nl2br(e($request['evidence_basis'] ?? 'Hồ sơ cũ chưa ghi căn cứ.')) ?></dd>
                <?php if ($evidenceFiles !== []): ?>
                    <dt>Bằng chứng</dt><dd><?php require __DIR__ . '/../partials/scope_evidence_files.php'; ?></dd>
                <?php endif; ?>
                <dt>Chủ hệ thống / đầu mối</dt><dd><?= e($request['system_owner']) ?></dd>
                <dt>Ảnh hưởng dự kiến</dt><dd><?= nl2br(e($request['expected_impact'])) ?></dd>
                <dt>Người gửi</dt><dd><?= e($request['submitter_name']) ?> · <?= formatDateTime($request['submitted_at']) ?></dd>
                <dt>Trạng thái</dt><dd><?= e(ScopeAdditionModel::LABELS[$request['status']]) ?>
                    <?php if ($request['applied_version'] !== null): ?> · Scope v<?= (int) $request['applied_version'] ?><?php endif; ?></dd>
                <?php if ($request['decided_at'] !== null): ?>
                    <dt>Lý do quyết định</dt><dd><?= e($request['decision_reason']) ?> · <?= formatDateTime($request['decided_at']) ?></dd>
                <?php endif; ?>
            </dl>
            <?php if ($request['status'] === 'PENDING' && in_array($request['engagement_status'], ScopeAdditionModel::ACTIVE_ENGAGEMENTS, true)): ?>
                <form method="post" action="<?= e(BASE_URL . '/index.php?url=scopeAddition/decideScopeAddition/' . (int) $request['addition_id']) ?>">
                    <?= Csrf::field() ?>
                    <label for="scope-decision-reason" class="form-label">Lý do quyết định</label>
                    <textarea class="form-control mb-2" id="scope-decision-reason" name="decision_reason" rows="3" maxlength="500" required></textarea>
                    <button class="btn btn-success" name="decision" value="APPROVED">Duyệt bổ sung</button>
                    <button class="btn btn-outline-danger" name="decision" value="REJECTED">Từ chối</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
