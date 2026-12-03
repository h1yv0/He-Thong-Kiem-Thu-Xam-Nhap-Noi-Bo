<?php
$backUrl = BASE_URL . '/index.php?url=engagement/show/'
    . (int) $engagement['engagement_id'] . '&tab=findings';
?>

<div class="d-flex justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h5 class="mb-1">Tạo Finding</h5>
        <div class="text-muted"><?= e($engagement['name']) ?></div>
    </div>
    <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary btn-sm">Về danh sách Findings</a>
</div>

<div class="card-panel">
    <?php if ($findingTargets === []): ?>
        <p class="text-muted mb-0">Engagement chưa có tài sản trong Scope đã duyệt.</p>
    <?php else: ?>
        <form method="post"
              action="<?= BASE_URL ?>/index.php?url=finding/store/<?= (int) $engagement['engagement_id'] ?>" enctype="multipart/form-data"
              class="row g-3">
            <?= Csrf::field() ?>

            <div class="col-12">
                <label for="finding-title" class="form-label">Tiêu đề</label>
                <input id="finding-title" name="title" class="form-control"
                       maxlength="100" required>
            </div>

            <div class="col-md-8">
                <label for="finding-target" class="form-label">Tài sản trong Scope</label>
                <select id="finding-target" name="target" class="form-select" required>
                    <option value="">Chọn tài sản</option>
                    <?php foreach ($findingTargets as $target): ?>
                        <option value="<?= e($target) ?>"><?= e($target) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="finding-severity" class="form-label">Mức độ</label>
                <select id="finding-severity" name="severity" class="form-select" required>
                    <option value="">Chọn mức độ</option>
                    <?php foreach (['INFO', 'LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $severity): ?>
                        <option value="<?= e($severity) ?>"><?= e($severity) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <label for="finding-description" class="form-label">Mô tả</label>
                <textarea id="finding-description" name="description" class="form-control"
                          rows="4" maxlength="4000" required></textarea>
            </div>

            <div class="col-12">
                <label for="finding-recommendation" class="form-label">Khuyến nghị khắc phục</label>
                <textarea id="finding-recommendation" name="recommendation" class="form-control" rows="3" maxlength="4000"></textarea>
            </div>

            <div class="col-12">
                <label for="finding-evidence" class="form-label">Đính kèm bằng chứng</label>
                <input id="finding-evidence" type="file" name="evidence_file" class="form-control">
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary">Hủy</a>
                <button type="submit" class="btn btn-primary">Tạo Finding</button>
            </div>
        </form>
    <?php endif; ?>
</div>
