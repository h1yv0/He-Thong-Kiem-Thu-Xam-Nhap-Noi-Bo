<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="fa-solid fa-file-lines me-2"></i>Danh sách Báo cáo</h5>
</div>

<div class="card-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Tên Engagement</th>
                    <th>Phòng ban</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($engagements as $eng): ?>
                <tr>
                    <td><?= e($eng['name']) ?></td>
                    <td><?= e($eng['department']) ?></td>
                    <td class="text-nowrap"><?= formatDate($eng['start_date']) ?> &rarr; <?= formatDate($eng['end_date']) ?></td>
                    <td><span class="badge <?= statusBadgeClass($eng['status']) ?>"><?= e($eng['status']) ?></span></td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/index.php?url=report/view/<?= $eng['engagement_id'] ?>" class="btn btn-sm btn-primary">
                            <i class="fa-solid fa-chart-pie"></i> Xem Báo cáo
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($engagements)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có chiến dịch nào cần báo cáo.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>