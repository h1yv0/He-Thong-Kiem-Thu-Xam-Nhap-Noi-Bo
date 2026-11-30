<?php
$findingId = (int) $finding['finding_id'];
$formUrl = BASE_URL . '/index.php?url=remediation/store/' . $findingId;
$detailUrl = BASE_URL . '/index.php?url=finding/show/' . $findingId;
$labels = [
    'assign' => 'Giao khắc phục',
    'fixed' => 'Báo đã khắc phục',
    'pass' => 'Retest đạt',
    'fail' => 'Retest chưa đạt',
    'close' => 'Duyệt đóng Finding',
    'return' => 'Trả về khắc phục',
];
?>

<div class="card-panel">
    <h4>Khắc phục và Retest</h4>
    <p><?= e($finding['title']) ?> · <strong><?= e($finding['status']) ?></strong></p>

    <?php if (!empty($finding['description'])): ?>
        <p><strong>Mô tả khắc phục</strong><br><?= nl2br(e($finding['description'])) ?></p>
    <?php endif; ?>

    <?php if (!empty($finding['retest_comment'])): ?>
        <p><strong>Ghi chú retest</strong><br><?= nl2br(e($finding['retest_comment'])) ?></p>
    <?php endif; ?>

    <?php if (!empty($finding['retest_result'])): ?>
        <p><strong>Kết quả retest</strong><br><?= e($finding['retest_result']) ?></p>
    <?php endif; ?>

    <?php if ($actions === []): ?>
        <p class="text-muted">Chưa có thao tác dành cho bạn ở trạng thái này.</p>
    <?php else: ?>
        <form method="post" action="<?= e($formUrl) ?>">
            <?= Csrf::field() ?>

            <?php if (in_array('assign', $actions, true)): ?>
                <?php if ($owners === []): ?>
                    <p class="text-muted">Phòng ban này chưa có Asset Owner đang hoạt động.</p>
                <?php else: ?>
                    <div class="mb-3">
                        <label for="owner_id" class="form-label">Asset Owner</label>
                        <select id="owner_id" name="owner_id" class="form-select" required>
                            <option value="">Chọn người phụ trách</option>
                            <?php foreach ($owners as $owner): ?>
                                <option value="<?= (int) $owner['user_id'] ?>"><?= e($owner['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-primary" name="action" value="assign">Giao khắc phục</button>
                <?php endif; ?>
            <?php else: ?>
                <div class="mb-3">
                    <label for="note" class="form-label">Ghi chú</label>
                    <textarea id="note" name="note" class="form-control" maxlength="200" rows="3"></textarea>
                    <?php if (in_array('close', $actions, true)): ?>
                        <div class="form-text">Nhập lý do nếu trả Finding về khắc phục.</div>
                    <?php endif; ?>
                </div>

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

    <a class="btn btn-link px-0 mt-2" href="<?= e($detailUrl) ?>">Về chi tiết Finding</a>
</div>
