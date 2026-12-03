<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h5 class="mb-1"><?= e($engagement['name']) ?></h5>
        <span class="badge <?= statusBadgeClass($engagement['status']) ?>"><?= e($engagement['status']) ?></span>
        <span class="text-muted small ms-2"><?= e($engagement['department']) ?> &middot; <?= e($engagement['test_type']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php
        $canImportResults = RoleMiddleware::can(['PENTESTER'])
            && in_array($engagement['status'], ['APPROVED', 'IN_PROGRESS'], true)
            && in_array(
                (int) ($_SESSION['user']['user_id'] ?? 0),
                array_map('intval', array_column($assignments, 'pentester_id')),
                true
            );
        ?>
        <?php if ($canManage): ?>
            <a href="<?= BASE_URL ?>/index.php?url=engagement/edit/<?= $engagement['engagement_id'] ?>" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-pen me-1"></i>Sửa
            </a>
        <?php endif; ?>
        <?php if ($isManager
            && in_array($engagement['status'], ['APPROVED', 'IN_PROGRESS'], true)): ?>
            <form method="post"
                  action="<?= e(BASE_URL . '/index.php?url=engagement/close/' . (int) $engagement['engagement_id']) ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Đóng Engagement</button>
            </form>
        <?php endif; ?>

        <?php if ($canSubmit): ?>
            <form method="post" action="<?= BASE_URL ?>/index.php?url=engagement/submitForApproval/<?= $engagement['engagement_id'] ?>"
                  onsubmit="return confirm('Gửi Engagement này đi phê duyệt?');">
                <?= Csrf::field() ?>
                <button class="btn btn-danger btn-sm"><i class="fa-solid fa-paper-plane me-1"></i>Gửi phê duyệt</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($isManager && $engagement['status'] === 'CLOSED'): ?>
    <?php if ($reopenBlockReason === null): ?>
        <details class="card-panel mb-3">
            <summary class="fw-semibold">Mở lại Engagement</summary>
            <form method="post" class="mt-3" action="<?= e(BASE_URL . '/index.php?url=engagement/reopen/' . (int) $engagement['engagement_id']) ?>">
                <?= Csrf::field() ?>
                <p class="text-muted small mb-2">Engagement sẽ trở về <?= e(EngagementModel::reopenStatus($engagement)) ?> trong Scope đã phê duyệt.</p>
                <label for="engagement-reopen-reason" class="form-label">Lý do mở lại</label>
                <textarea id="engagement-reopen-reason" name="reason" class="form-control mb-2" required maxlength="400" rows="2"></textarea>
                <button type="submit" class="btn btn-primary btn-sm">Xác nhận mở lại</button>
            </form>
        </details>
    <?php else: ?>
        <p class="alert alert-secondary py-2"><?= e($reopenBlockReason) ?></p>
    <?php endif; ?>
<?php endif; ?>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link<?= $showFindingsTab || $showScopeTab ? '' : ' active' ?>" data-bs-toggle="tab" data-bs-target="#tab-overview">Overview</button></li>
    <li class="nav-item"><button class="nav-link<?= $showScopeTab ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-scope">Scope (<?= count($scopeItems) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-assignments">Assignments (<?= count($assignments) ?>)</button></li>
    <li class="nav-item"><button class="nav-link<?= $showFindingsTab ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-findings">Findings (<?= count($findings) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-reports">Reports</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-audit">Audit</button></li>
</ul>

<div class="tab-content">
    <!-- ================= OVERVIEW ================= -->
    <div class="tab-pane fade<?= $showFindingsTab || $showScopeTab ? '' : ' show active' ?>" id="tab-overview">
        <?php if ($canImportResults): ?>
            <div class="d-flex justify-content-end mb-3">
                <a href="<?= BASE_URL ?>/index.php?url=discoveryImport/index/<?= (int) $engagement['engagement_id'] ?>"
                   class="btn btn-primary">Nhập ghi nhận từ công cụ</a>
            </div>
        <?php endif; ?>
        <div class="card-panel mb-3">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Người tạo:</strong> <?= e($engagement['creator_name']) ?></p>
                    <p class="mb-1"><strong>PM phụ trách:</strong> <?= e($engagement['manager_name']) ?></p>
                    <p class="mb-1"><strong>Thời gian:</strong> <?= formatDate($engagement['start_date']) ?> &rarr; <?= formatDate($engagement['end_date']) ?></p>
                    <p class="mb-1"><strong>Ngày tạo:</strong> <?= formatDateTime($engagement['created_at']) ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Mô tả:</strong></p>
                    <p class="text-muted"><?= nl2br(e($engagement['description'] ?? '')) ?></p>
                </div>
            </div>
        </div>

        <?php if ($otherManagers !== []): ?>
            <form method="post" class="card-panel mb-3" action="<?= e(BASE_URL . '/index.php?url=engagement/transfer/' . (int) $engagement['engagement_id']) ?>">
                <?= Csrf::field() ?>
                <label class="form-label" for="manager-id">Bàn giao Engagement cho PM</label>
                <div class="d-flex gap-2">
                    <select class="form-select" id="manager-id" name="manager_id" required>
                        <option value="">Chọn PM đang hoạt động</option>
                        <?php foreach ($otherManagers as $manager): ?>
                            <option value="<?= (int) $manager['user_id'] ?>"><?= e($manager['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-primary text-nowrap">Bàn giao</button>
                </div>
            </form>
        <?php endif; ?>

        <div class="card-panel">
            <h6 class="mb-3">Lịch sử phê duyệt</h6>
            <?php if (empty($approvalHistory)): ?>
                <p class="text-muted mb-0">Chưa có quyết định phê duyệt nào.</p>
            <?php else: ?>
                <table class="table table-sm">
                    <thead><tr><th>Thời gian</th><th>Approver</th><th>Quyết định</th><th>Comment</th></tr></thead>
                    <tbody>
                    <?php foreach ($approvalHistory as $h): ?>
                        <tr>
                            <td class="text-nowrap"><?= formatDateTime($h['decided_at']) ?></td>
                            <td><?= e($h['approver_name']) ?></td>
                            <td><span class="badge <?= statusBadgeClass($h['decision']) ?>"><?= e($h['decision']) ?></span></td>
                            <td><?= e($h['comment']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- ================= SCOPE ================= -->
    <div class="tab-pane fade<?= $showScopeTab ? ' show active' : '' ?>" id="tab-scope">
        <?php if ($canManage): ?>
        <div class="card-panel mb-3">
            <h6 class="mb-3">Thêm Scope Item</h6>
            <form method="post" action="<?= BASE_URL ?>/index.php?url=scope/store/<?= $engagement['engagement_id'] ?>" class="row g-2">
                <?= Csrf::field() ?>
                <div class="col-md-3">
                    <input type="text" name="target" class="form-control form-control-sm" placeholder="Target (vd: hr.company.local)" required>
                </div>
                <div class="col-md-3">
                    <select name="target_type" class="form-select form-select-sm" required>
                        <?php foreach ($targetTypes as $t): ?>
                            <option value="<?= e($t) ?>"><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="description" class="form-control form-control-sm" placeholder="Mô tả (tùy chọn)">
                </div>
                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_excluded" value="1" id="isExcluded">
                        <label class="form-check-label small" for="isExcluded">Loại trừ</label>
                    </div>
                </div>
                <div class="col-md-1">
                    <button class="btn btn-danger btn-sm w-100"><i class="fa-solid fa-plus"></i></button>
                </div>
            </form>
        </div>
        <?php elseif (!empty($scopeItems) && $scopeItems[0]['is_locked']): ?>
            <div class="alert alert-secondary py-2"><i class="fa-solid fa-lock me-1"></i>Scope đã bị khóa (Engagement đã được phê duyệt).</div>
        <?php endif; ?>

        <div class="card-panel">
            <h6><?= (int) $engagement['scope_version'] > 0 ? 'Scope có hiệu lực · v' . (int) $engagement['scope_version'] : 'Scope đang lập' ?></h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Target</th><th>Loại</th><th>Mô tả</th><th>Loại trừ</th><th>Khóa</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($scopeItems as $s): ?>
                        <tr>
                            <td><?= e($s['target']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($s['target_type']) ?></span></td>
                            <td><?= e($s['description']) ?></td>
                            <td><?= $s['is_excluded'] ? '<span class="badge bg-danger">Loại trừ</span>' : '-' ?></td>
                            <td><?= $s['is_locked'] ? '<i class="fa-solid fa-lock text-secondary"></i>' : '<i class="fa-solid fa-lock-open text-success"></i>' ?></td>
                            <?php if ($canManage): ?>
                            <td class="text-end">
                                <form method="post" action="<?= BASE_URL ?>/index.php?url=scope/destroy/<?= $s['scope_id'] ?>" class="d-inline"
                                      onsubmit="return confirm('Xóa Scope Item này?');">
                                    <?= Csrf::field() ?>
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($scopeItems)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Chưa có Scope Item nào.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php require __DIR__ . '/scope_additions.php'; ?>
    </div>

    <!-- ================= ASSIGNMENTS ================= -->
    <div class="tab-pane fade" id="tab-assignments">
        <?php if ($canAssign): ?>
        <div class="card-panel mb-3">
            <h6 class="mb-3">Phân công Pentester</h6>
            <form method="post"
                  action="<?= BASE_URL ?>/index.php?url=assignment/store/<?= (int) $engagement['engagement_id'] ?>"
                  class="row g-3">
                <?= Csrf::field() ?>

                <fieldset class="col-md-6">
                    <legend class="form-label small fw-semibold">Pentester</legend>
                    <div class="border rounded p-3" style="max-height: 13rem; overflow-y: auto;">
                        <?php if ($pentesters === []): ?>
                            <p class="small text-muted mb-0">Không có Pentester để chọn.</p>
                        <?php endif; ?>

                        <?php foreach ($pentesters as $pentester): ?>
                            <?php $pentesterId = (int) $pentester['user_id']; ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox"
                                       id="assignment-pentester-<?= $pentesterId ?>"
                                       name="pentester_ids[]" value="<?= $pentesterId ?>">
                                <label class="form-check-label" for="assignment-pentester-<?= $pentesterId ?>">
                                    <span class="d-block fw-semibold"><?= e($pentester['full_name']) ?></span>
                                    <span class="d-block small text-muted text-break"><?= e($pentester['email']) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="col-md-3">
                    <label for="assignment-priority" class="form-label small fw-semibold">Mức ưu tiên</label>
                    <select id="assignment-priority" name="priority" class="form-select">
                        <?php foreach ($priorities as $priority): ?>
                            <option value="<?= e($priority) ?>" <?= $priority === 'MEDIUM' ? 'selected' : '' ?>>
                                <?= e($priority) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="assignment-deadline" class="form-label small fw-semibold">Hạn hoàn thành</label>
                    <input id="assignment-deadline" type="date" name="deadline" class="form-control">
                </div>

                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-danger" <?= $pentesters === [] ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i> Phân công
                    </button>
                </div>
            </form>
        </div>
        <?php elseif (!in_array($engagement['status'], ['APPROVED','IN_PROGRESS','CLOSED'], true)): ?>
            <div class="alert alert-secondary py-2"><i class="fa-solid fa-circle-info me-1"></i>Chỉ có thể phân công Pentester sau khi Engagement được Approved.</div>
        <?php endif; ?>

        <div class="card-panel">
            <table class="table table-hover align-middle">
                <thead><tr><th>Pentester</th><th>Priority</th><th>Deadline</th><th>Ngày giao</th><?php if ($canAssign): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td><?= e($a['pentester_name']) ?><div class="text-muted small"><?= e($a['pentester_email']) ?></div></td>
                        <td><span class="badge bg-secondary"><?= e($a['priority']) ?></span></td>
                        <td><?= formatDate($a['deadline']) ?></td>
                        <td><?= formatDateTime($a['assigned_at']) ?></td>
                        <?php if ($canAssign): ?>
                        <td class="text-end">
                            <form method="post" action="<?= BASE_URL ?>/index.php?url=assignment/destroy/<?= $a['assignment_id'] ?>" class="d-inline"
                                  onsubmit="return confirm('Gỡ phân công này?');">
                                <?= Csrf::field() ?>
                                <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-user-minus"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($assignments)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Chưa phân công Pentester nào.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ================= FINDINGS ================= -->
        <!-- ================= FINDINGS ================= -->
    <div class="tab-pane fade<?= $showFindingsTab ? ' show active' : '' ?>" id="tab-findings">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h5 class="mb-0">Danh sách Findings</h5>
            
            <?php if ($canImportResults): ?>
                <div class="d-flex flex-wrap gap-2">
                    <!-- SỬA: Viết hoa chữ P -->
                    <a href="<?= BASE_URL ?>/index.php?url=PentestResult/index/<?= (int) $engagement['engagement_id'] ?>"
                       class="btn btn-primary">
                       <i class="fa-solid fa-upload me-1"></i> Nhập kết quả Nuclei
                    </a>
                    
                    <!-- THÊM MỚI: Nút Nhập Discovery -->
                    <a href="<?= BASE_URL ?>/index.php?url=DiscoveryImport/index/<?= (int) $engagement['engagement_id'] ?>"
                       class="btn btn-info text-white">
                       <i class="fa-solid fa-network-wired me-1"></i> Nhập Discovery
                    </a>

                    <a href="<?= BASE_URL ?>/index.php?url=finding/create/<?= (int) $engagement['engagement_id'] ?>"
                       class="btn btn-success">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tạo Finding
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php $showEngagementColumn = false; ?>
        <?php require __DIR__ . '/../finding/_table.php'; ?>
    </div>

    <!-- ================= REPORTS ================= -->
    <div class="tab-pane fade" id="tab-reports">
        <div class="card-panel text-center py-5">
            <h5 class="mb-3"><i class="fa-solid fa-file-pdf text-danger me-2"></i>Báo cáo Chiến dịch</h5>
            <p class="text-muted mb-4">Hệ thống đã tổng hợp dữ liệu lỗ hổng của chiến dịch này.</p>
            <a href="<?= BASE_URL ?>/index.php?url=report/view/<?= $engagement['engagement_id'] ?>" class="btn btn-primary">
                <i class="fa-solid fa-chart-pie me-1"></i> Xem Báo Cáo Tổng Hợp
            </a>
        </div>
    </div>

    <!-- ================= AUDIT ================= -->
    <div class="tab-pane fade" id="tab-audit">
        <div class="card-panel">
            <table class="table table-sm">
                <thead><tr><th>Thời gian</th><th>User</th><th>Hành động</th><th>Mô tả</th></tr></thead>
                <tbody>
                <?php foreach ($auditTrail as $log): ?>
                    <tr>
                        <td class="text-nowrap"><?= formatDateTime($log['created_at']) ?></td>
                        <td><?= e($log['full_name'] ?? 'Hệ thống') ?></td>
                        <td><span class="badge bg-dark"><?= e($log['action']) ?></span></td>
                        <td><?= e($log['description']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($auditTrail)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Chưa có log nào.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
