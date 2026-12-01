<div class="card-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Mức độ</th>
                    <th>Tên Finding</th>
                    <?php if ($showEngagementColumn): ?>
                        <th>Engagement</th>
                    <?php endif; ?>
                    <th>Người báo cáo</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($findings as $finding): ?>
                    <?php
                    $badge = match ($finding['severity']) {
                        'CRITICAL' => 'bg-danger',
                        'HIGH' => 'bg-warning text-dark',
                        'MEDIUM' => 'bg-info text-dark',
                        default => 'bg-secondary',
                    };
                    $detailUrl = BASE_URL . '/index.php?url=finding/show/'
                        . (int) $finding['finding_id'];
                    ?>
                    <tr>
                        <td>
                            <span class="badge <?= $badge ?>">
                                <?= e($finding['severity']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?= e($detailUrl) ?>" class="link-dark fw-semibold text-decoration-none">
                                <?= e($finding['title']) ?>
                            </a>
                        </td>
                        <?php if ($showEngagementColumn): ?>
                            <td><?= e($finding['engagement_name'] ?? 'N/A') ?></td>
                        <?php endif; ?>
                        <td><?= e($finding['reporter_name'] ?? 'System (Nuclei)') ?></td>
                        <td>
                            <span class="badge bg-primary"><?= e($finding['status']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($findings)): ?>
                    <tr>
                        <td colspan="<?= $showEngagementColumn ? 5 : 4 ?>" class="text-center text-muted py-4">
                            Chưa có Finding nào.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>