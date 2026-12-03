<?php
$engagementId = (int) $engagement['engagement_id'];
$scopeVersion = (int) $engagement['scope_version'];
$scopeCount = array_sum(array_column($scopeGroups, 'total'));
$metricLabels = [
    'confirmed' => 'Đã xác nhận', 'open' => 'Còn mở', 'high_open' => 'High/Critical còn mở',
    'overdue' => 'Quá hạn khắc phục', 'closed' => 'Đã đóng', 'submitted' => 'Chờ PM xác minh',
];
?>

<style>
    @media print {
        body { background-color: white !important; }
        .sidebar, .navbar, .breadcrumb, .btn { display: none !important; }
        .main-content { margin-left: 0 !important; padding: 0 !important; }
        .card-panel { border: none !important; box-shadow: none !important; padding: 0 !important; }
        .page-break { page-break-before: always; }
        .finding-block { page-break-inside: avoid; }
    }
</style>

<div class="card-panel" style="max-width: 1000px; margin: 0 auto; background: white; padding: 40px;">
    <div class="text-center mb-5">
        <h2 class="fw-bold">BÁO CÁO KIỂM THỬ XÂM NHẬP</h2>
        <h4 class="text-muted"><?= e($engagement['name']) ?></h4>

        <p class="mb-0">
            <strong>Thời gian được duyệt:</strong>
            <?= date('d/m/Y', strtotime($engagement['start_date'])) ?>
            –
            <?= date('d/m/Y', strtotime($engagement['end_date'])) ?>
        </p>

        <p class="mb-1">
            <strong>Phòng ban:</strong> <?= e($engagement['department']) ?>
            |
            <strong>PM phụ trách:</strong> <?= e($engagement['manager_name']) ?>
            |
            <strong>Trạng thái:</strong> <span class="badge <?= statusBadgeClass($engagement['status']) ?>"><?= e($engagement['status']) ?></span>
        </p>
        <p class="text-muted">Số liệu tại <?= e($asOf) ?> · Giờ Việt Nam</p>
    </div>

    <hr>

    <section class="mb-4">
        <h4>Kết luận của PM</h4>
        <?php if ($summary === null): ?>
            <p class="text-muted">PM chưa cập nhật kết luận.</p>
        <?php else: ?>
            <p class="text-break mb-1"><?= nl2br(e($summary['conclusion'])) ?></p>
            <p class="small text-muted"><?= e($summary['author_name']) ?> · <?= e(formatDateTime($summary['updated_at'])) ?> · Scope v<?= (int) $summary['scope_version'] ?></p>
            <?php if ((int) $summary['scope_version'] !== $scopeVersion): ?>
                <p class="alert alert-warning py-2">Scope đã thay đổi từ khi PM lưu kết luận. Cần rà soát lại nội dung.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($canManageReport): ?>
            <details class="d-print-none">
                <summary class="text-primary">Cập nhật kết luận</summary>
                <form method="post" action="<?= e(BASE_URL . '/index.php?url=report/updateSummary/' . $engagementId) ?>" class="mt-2">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="scope_version" value="<?= $scopeVersion ?>">
                    <label for="report-conclusion" class="form-label">Tác động chính, giới hạn kiểm thử và việc cần lãnh đạo quyết định</label>
                    <textarea id="report-conclusion" name="conclusion" rows="4" maxlength="1200" class="form-control mb-2" required><?= e($summary['conclusion'] ?? '') ?></textarea>
                    <button type="submit" class="btn btn-primary btn-sm">Lưu kết luận</button>
                </form>
            </details>
        <?php endif; ?>
    </section>

    <section class="mb-4">
        <h4>Phạm vi đã duyệt</h4>
        <p class="mb-1">Scope v<?= $scopeVersion ?> · <?= $scopeCount ?> mục trong phạm vi · <?= e($engagement['test_type']) ?></p>
        <?php if ($scopeGroups !== []): ?>
            <p class="text-muted"><?= e(implode(' · ', array_map(static fn(array $group) => $group['target_type'] . ' ' . (int) $group['total'], $scopeGroups))) ?></p>
        <?php endif; ?>
    </section>

    <section class="mb-4">
        <h4>Tiến độ xử lý</h4>
        <dl class="row g-2 mb-3">
            <?php foreach ($metricLabels as $key => $label): ?>
                <div class="col-6 col-md-4">
                    <div class="border rounded h-100 px-3 py-2">
                        <dt class="small"><?= e($label) ?></dt>
                        <dd class="fs-4 fw-bold mb-0" data-metric="<?= e($key) ?>"><?= $metrics[$key] ?></dd>
                    </div>
                </div>
            <?php endforeach; ?>
        </dl>
        <p class="mb-1"><strong>Finding đã xác nhận theo mức độ</strong> · <?= e(implode(' · ', array_map(static fn(string $severity, int $count) => "{$severity} {$count}", array_keys($severityCounts), $severityCounts))) ?></p>
        <?php if ($openStages !== []): ?>
            <ul class="mb-2">
                <?php foreach ($openStages as $stage => $count): ?>
                    <li><?= (int) $count ?> · <?= e($stage) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="mb-4">
        <h4>Rủi ro còn mở</h4>
        <?php if ($openFindings === []): ?>
            <p class="text-muted">Chưa có Finding đã xác nhận cần theo dõi khắc phục.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead><tr><th>Finding</th><th>Tác động nghiệp vụ</th><th>Phụ trách và thời hạn</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    <?php foreach ($openFindings as $finding): ?>
                        <tr>
                            <td class="text-break">
                                <strong>#<?= (int) $finding['finding_id'] ?> · <?= e($finding['title']) ?></strong><br>
                                <?= e($finding['severity']) ?><?= $finding['target_type'] ? ' · ' . e($finding['target_type']) : '' ?>
                            </td>
                            <td class="text-break"><?= nl2br(e($finding['business_impact'] ?? 'Chưa có đánh giá tác động')) ?></td>
                            <td>
                                <?= e($finding['responsible_department'] ?? 'Chưa giao đơn vị') ?><br>
                                <?php if ($finding['owner_name']): ?><?= e($finding['owner_name']) ?><br><?php endif; ?>
                                <?= $finding['due_date'] ? e(formatDate($finding['due_date'])) : 'Chưa có hạn' ?>
                                <?php if ($finding['overdue']): ?><span class="badge bg-danger">Quá hạn</span><?php endif; ?>
                            </td>
                            <td>
                                <?= e($finding['stage']) ?>
                                <?php if ($finding['retested_at']): ?><br><small><?= e(formatDateTime($finding['retested_at'])) ?></small><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($canManageReport): ?>
        <h4 class="mb-4 page-break">Chi tiết kỹ thuật cho PM</h4>

        <?php if (empty($findings)): ?>
            <p class="text-center text-muted">Không có lỗ hổng nào được ghi nhận.</p>
        <?php endif; ?>

        <?php foreach ($findings as $finding): ?>
            <div class="finding-block mb-5 pb-4 border-bottom">
                <h5 class="fw-bold mb-2">
                    #<?= (int) $finding['finding_id'] ?> · <?= e($finding['title']) ?>
                    <span class="badge bg-dark ms-2"><?= e($finding['severity']) ?></span>
                </h5>

                <p class="text-muted"><?= e($finding['stage']) ?><?= $finding['target'] ? ' · ' . e($finding['target']) : '' ?></p>

                <?php if (in_array($finding['status'], ReportModel::CONFIRMED_FINDING_STATUSES, true)): ?>
                    <?php if ($finding['business_impact']): ?>
                        <p class="text-break"><strong>Tác động nghiệp vụ</strong><br><?= nl2br(e($finding['business_impact'])) ?></p>
                    <?php endif; ?>
                    <details class="d-print-none mb-3">
                        <summary class="text-primary">Cập nhật tác động nghiệp vụ</summary>
                        <form method="post" action="<?= e(BASE_URL . '/index.php?url=report/updateImpact/' . $engagementId) ?>" class="mt-2">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="finding_id" value="<?= (int) $finding['finding_id'] ?>">
                            <label class="form-label" for="impact-<?= (int) $finding['finding_id'] ?>">Quy trình, dữ liệu hoặc dịch vụ bị ảnh hưởng</label>
                            <textarea id="impact-<?= (int) $finding['finding_id'] ?>" name="business_impact" rows="2" maxlength="500" class="form-control mb-2"><?= e($finding['business_impact'] ?? '') ?></textarea>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Lưu tác động</button>
                        </form>
                    </details>
                <?php endif; ?>

                <div class="mb-3">
                    <strong>Mô tả:</strong>
                    <div class="text-secondary">
                        <?= nl2br(e($finding['description'] ?? '')) ?>
                    </div>
                </div>

                <?php if ($finding['owner_note'] || $finding['retest_comment']): ?>
                    <div class="mb-3">
                        <?php if ($finding['owner_note']): ?>
                            <p class="mb-1"><strong>Cập nhật khắc phục gần nhất</strong><br><?= nl2br(e($finding['owner_note'])) ?></p>
                            <?php if ($finding['submitted_at']): ?>
                                <p class="small text-muted"><?= e(formatDateTime($finding['submitted_at'])) ?> · <?= e($finding['test_environment']) ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($finding['retest_comment']): ?>
                            <p class="mb-1"><strong>Ghi chú retest hoặc yêu cầu xử lý lại</strong><br><?= nl2br(e($finding['retest_comment'])) ?></p>
                        <?php endif; ?>
                        <a href="<?= e(BASE_URL . '/index.php?url=remediation/index/' . (int) $finding['finding_id']) ?>" class="d-print-none">Xem hồ sơ khắc phục và retest</a>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <strong>Khuyến nghị khắc phục:</strong>
                    <div class="text-secondary">
                        <?= nl2br(e($finding['recommendation'] ?? 'Chưa có khuyến nghị.')) ?>
                    </div>
                </div>

                <?php if (!empty($finding['evidences'])): ?>
                    <div class="mt-3 p-3 bg-light rounded border">
                        <strong>Bằng chứng đính kèm</strong>
                        <ul class="mt-2 mb-0">
                            <?php foreach ($finding['evidences'] as $evidence): ?>
                                <?php
                                $evidenceUrl = BASE_URL . '/index.php?url=evidence/download/'
                                    . (int) $evidence['evidence_id'];
                                $isImage = in_array($evidence['file_type'], ['PNG', 'JPG', 'JPEG'], true);
                                ?>
                                <li class="mb-3">
                                    <?php if ($isImage): ?>
                                        <a href="<?= e($evidenceUrl) ?>">
                                            <img
                                                src="<?= e($evidenceUrl . '&preview=1') ?>"
                                                class="img-fluid img-thumbnail d-block mb-2"
                                                style="max-height: 200px;"
                                                alt="<?= e($evidence['file_name']) ?>"
                                            >
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?= e($evidenceUrl) ?>">
                                        <?= e($evidence['file_name']) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="mt-4 text-end d-print-none">
        <button type="button" onclick="window.print()" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-print me-2"></i>In / Xuất Báo Cáo PDF
        </button>
    </div>
</div>
