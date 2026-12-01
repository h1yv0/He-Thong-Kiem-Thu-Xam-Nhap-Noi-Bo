<?php
$userId = (int) ($_SESSION['user']['user_id'] ?? 0);
$canViewDetails = RoleMiddleware::can(['PROJECT_MANAGER'])
    && $userId === (int) $engagement['created_by'];

$countsBySeverity = array_column($stats, 'count', 'severity');
$totalFindings = array_sum($countsBySeverity);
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
            <strong>Thời gian thực hiện:</strong>
            <?= date('d/m/Y', strtotime($engagement['start_date'])) ?>
            –
            <?= date('d/m/Y', strtotime($engagement['end_date'])) ?>
        </p>

        <p>
            <strong>Phòng ban:</strong> <?= e($engagement['department']) ?>
            |
            <strong>Hình thức:</strong> <?= e($engagement['test_type']) ?>
        </p>
    </div>

    <hr>

    <h4 class="mb-3">1. Tổng quan rủi ro (Executive Summary)</h4>

    <div class="row mb-5">
        <div class="col-md-6">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Mức độ rủi ro</th>
                        <th>Số lượng lỗ hổng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats as $stat): ?>
                        <?php
                        $severity = $stat['severity'];
                        $severityClass = match ($severity) {
                            'CRITICAL' => 'text-danger',
                            'HIGH' => 'text-warning',
                            default => '',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong class="<?= $severityClass ?>">
                                    <?= e($severity) ?>
                                </strong>
                            </td>
                            <td><?= (int) $stat['count'] ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($stats)): ?>
                        <tr>
                            <td colspan="2" class="text-center">
                                Không có lỗ hổng nào được ghi nhận.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="col-md-6">
            <div class="alert alert-secondary h-100">
                <strong>Đánh giá chung:</strong>
                Hệ thống ghi nhận tổng cộng <strong><?= $totalFindings ?></strong> lỗ hổng.

                <?php if (($countsBySeverity['CRITICAL'] ?? 0) > 0): ?>
                    <span class="text-danger fw-bold">
                        Cần ưu tiên khắc phục các lỗ hổng mức CRITICAL.
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($canViewDetails): ?>
        <h4 class="mb-4 page-break">2. Chi tiết các lỗ hổng phát hiện</h4>

        <?php if (empty($findings)): ?>
            <p class="text-center text-muted">Không có lỗ hổng nào được ghi nhận.</p>
        <?php endif; ?>

        <?php foreach ($findings as $index => $finding): ?>
            <div class="finding-block mb-5 pb-4 border-bottom">
                <h5 class="fw-bold mb-2">
                    2.<?= $index + 1 ?>. <?= e($finding['title']) ?>
                    <span class="badge bg-dark ms-2"><?= e($finding['severity']) ?></span>
                </h5>

                <div class="mb-3">
                    <strong>Mô tả:</strong>
                    <div class="text-secondary">
                        <?= nl2br(e($finding['description'] ?? '')) ?>
                    </div>
                </div>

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