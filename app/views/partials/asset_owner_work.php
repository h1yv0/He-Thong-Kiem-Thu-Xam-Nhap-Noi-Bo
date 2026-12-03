<?php if ($workItems === []): ?>
    <p class="text-muted mb-0">Bạn chưa được giao Finding nào.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Finding</th><th>Engagement / Tài sản</th><th>Mức độ</th><th>Hạn xử lý</th><th>Việc tiếp theo</th></tr></thead>
            <tbody>
                <?php foreach ($workItems as $work): ?>
                    <tr>
                        <td><a href="<?= e(BASE_URL . '/index.php?url=remediation/index/' . (int) $work['finding_id']) ?>"><?= e($work['title']) ?></a></td>
                        <td><?= e($work['engagement_name']) ?><div class="small text-muted"><?= e($work['target'] ?? 'Tài sản chưa ghi nhận') ?></div></td>
                        <td><?= e($work['severity']) ?></td>
                        <td><?= $work['due_date'] ? formatDate($work['due_date']) : 'Chưa đặt hạn' ?></td>
                        <td><?= e(RemediationModel::ownerNextStep($work)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
