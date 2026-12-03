<div class="card-panel">
    <h5>Engagement có việc được giao</h5>
    <?php if ($engagements === []): ?>
        <p class="text-muted mb-0">Chưa có Engagement phù hợp.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Engagement</th><th>Phòng ban của đợt</th><th>Việc của tôi</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    <?php foreach ($engagements as $eng): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL . '/index.php?url=engagement/show/' . (int) $eng['engagement_id']) ?>"><?= e($eng['name']) ?></a></td>
                            <td><?= e($eng['department']) ?></td>
                            <td><?= (int) $eng['finding_count'] ?></td>
                            <td><?= e($eng['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Trang Engagement">
            <ul class="pagination pagination-sm mb-0">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item<?= $p === $page ? ' active' : '' ?>">
                        <a class="page-link" href="<?= e(BASE_URL . '/index.php?' . http_build_query([
                            'url' => 'engagement/index', 'page' => $p, 'status' => $statusFilter, 'department' => $deptFilter,
                        ])) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
