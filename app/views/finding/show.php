<div class="card-panel mb-3">
    <h4><?= htmlspecialchars($finding['title']) ?></h4>
    <p><strong>Mức độ:</strong> <span class="badge bg-danger"><?= $finding['severity'] ?></span></p>
    <p><strong>Engagement:</strong> <?= htmlspecialchars($finding['eng_name']) ?></p>
    <p><strong>Mô tả:</strong><br> <?= nl2br(htmlspecialchars($finding['description'])) ?></p>
    
    <!-- Form cập nhật trạng thái -->
    <form action="<?= BASE_URL ?>/index.php?url=finding/updateStatus/<?= $finding['finding_id'] ?>" method="POST" class="d-flex w-50">
        <select name="status" class="form-select me-2">
            <option value="SUBMITTED" <?= $finding['status'] == 'SUBMITTED' ? 'selected' : '' ?>>Submitted</option>
            <option value="CONFIRMED" <?= $finding['status'] == 'CONFIRMED' ? 'selected' : '' ?>>Confirmed</option>
            <option value="REMEDIATION" <?= $finding['status'] == 'REMEDIATION' ? 'selected' : '' ?>>Remediation</option>
            <option value="CLOSED" <?= $finding['status'] == 'CLOSED' ? 'selected' : '' ?>>Closed</option>
        </select>
        <button class="btn btn-primary">Cập nhật</button>
    </form>
</div>

<div class="card-panel">
    <h5>Bằng chứng (Evidence)</h5>
    <!-- Form Upload -->
    <form action="<?= BASE_URL ?>/index.php?url=evidence/upload" method="POST" enctype="multipart/form-data" class="d-flex mb-3">
        <input type="hidden" name="finding_id" value="<?= $finding['finding_id'] ?>">
        <input type="file" name="evidence_file" class="form-control me-2" required>
        <button class="btn btn-success">Upload Ảnh/File</button>
    </form>

    <!-- Danh sách file -->
    <ul>
        <?php foreach ($evidences as $ev): ?>
            <li><a href="<?= BASE_URL ?>/<?= $ev['file_path'] ?>" target="_blank"><?= htmlspecialchars($ev['file_name']) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>