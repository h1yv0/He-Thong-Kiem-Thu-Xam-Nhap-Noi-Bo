<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="fa-solid fa-bug me-2"></i>Danh sách Findings</h5>
</div>

<div class="card-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Mức độ</th>
                    <th>Tên Lỗ hổng</th>
                    <th>Engagement</th>
                    <th>Người báo cáo</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($findings as $f): ?>
                <tr>
                    <td>
                        <?php 
                            $badge = 'bg-secondary';
                            if ($f['severity'] == 'CRITICAL') $badge = 'bg-danger';
                            elseif ($f['severity'] == 'HIGH') $badge = 'bg-warning text-dark';
                            elseif ($f['severity'] == 'MEDIUM') $badge = 'bg-info text-dark';
                        ?>
                        <span class="badge <?= $badge ?>"><?= htmlspecialchars($f['severity']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($f['title']) ?></td>
                    <td><?= htmlspecialchars($f['engagement_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($f['reporter_name'] ?? 'System (Nuclei)') ?></td>
                    <td><span class="badge bg-primary"><?= htmlspecialchars($f['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($findings)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có lỗ hổng nào được phát hiện.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>