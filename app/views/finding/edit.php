<?php $findingId = (int) $finding['finding_id']; ?>

<div class="card-panel">
    <h4 class="mb-3">Chỉnh sửa Finding</h4>
    <form method="post"
          enctype="multipart/form-data"
          class="row g-3"
          action="<?= e(BASE_URL . '/index.php?url=finding/update/' . $findingId) ?>">
        <?= Csrf::field() ?>

        <div class="col-md-8">
            <label for="edit-title" class="form-label">Tiêu đề</label>
            <input id="edit-title" name="title" class="form-control"
                   required maxlength="100" value="<?= e($finding['title']) ?>">
        </div>

        <div class="col-md-4">
            <label for="edit-severity" class="form-label">Mức độ</label>
            <select id="edit-severity" name="severity" class="form-select" required>
                <?php foreach (['INFO', 'LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $severity): ?>
                    <option value="<?= e($severity) ?>" <?= $finding['severity'] === $severity ? 'selected' : '' ?>>
                        <?= e($severity) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12">
            <label for="edit-description" class="form-label">Mô tả</label>
            <textarea id="edit-description" name="description" class="form-control"
                      rows="4" required maxlength="4000"><?= e($finding['description'] ?? '') ?></textarea>
        </div>

        <div class="col-12">
            <label for="edit-evidence" class="form-label">Thêm bằng chứng</label>
            <input id="edit-evidence" name="evidence_file" type="file" class="form-control">
        </div>

        <div class="col-12">
            <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . '/index.php?url=finding/show/' . $findingId) ?>">Hủy</a>
            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        </div>
    </form>
</div>
