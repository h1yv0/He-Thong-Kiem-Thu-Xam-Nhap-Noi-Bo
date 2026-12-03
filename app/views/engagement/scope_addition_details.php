<div class="col-md-5">
    <label for="scope-owner-<?= e($fieldSuffix) ?>" class="form-label">Chủ hệ thống / đầu mối</label>
    <input id="scope-owner-<?= e($fieldSuffix) ?>" name="system_owner" class="form-control" maxlength="150" required>
</div>
<div class="col-md-7">
    <label for="scope-impact-<?= e($fieldSuffix) ?>" class="form-label">Ảnh hưởng dự kiến</label>
    <textarea id="scope-impact-<?= e($fieldSuffix) ?>" name="expected_impact" class="form-control" rows="2" maxlength="500" required></textarea>
</div>
