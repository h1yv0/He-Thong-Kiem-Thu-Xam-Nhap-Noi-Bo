<style>
    /* CSS đặc biệt để định dạng khi in ra PDF */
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
    <!-- HEADER BÁO CÁO -->
    <div class="text-center mb-5">
        <h2 class="fw-bold">BÁO CÁO KIỂM THỬ XÂM NHẬP</h2>
        <h4 class="text-muted"><?= htmlspecialchars($engagement['name']) ?></h4>
        <p class="mb-0"><strong>Thời gian thực hiện:</strong> <?= date('d/m/Y', strtotime($engagement['start_date'])) ?> - <?= date('d/m/Y', strtotime($engagement['end_date'])) ?></p>
        <p><strong>Phòng ban:</strong> <?= htmlspecialchars($engagement['department']) ?> | <strong>Hình thức:</strong> <?= htmlspecialchars($engagement['test_type']) ?></p>
    </div>
    
    <hr>
    
    <!-- TỔNG QUAN (EXECUTIVE SUMMARY) -->
    <h4 class="mb-3">1. Tổng quan rủi ro (Executive Summary)</h4>
    <div class="row mb-5">
        <div class="col-md-6">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr><th>Mức độ rủi ro</th><th>Số lượng lỗ hổng</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($stats as $s): ?>
                        <tr>
                            <td>
                                <strong class="<?= $s['severity'] == 'CRITICAL' ? 'text-danger' : ($s['severity'] == 'HIGH' ? 'text-warning' : '') ?>">
                                    <?= $s['severity'] ?>
                                </strong>
                            </td>
                            <td><?= $s['count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($stats)): ?>
                        <tr><td colspan="2" class="text-center">Không phát hiện lỗ hổng nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="col-md-6">
            <div class="alert alert-secondary h-100">
                <strong>Đánh giá chung:</strong> Hệ thống ghi nhận tổng cộng <strong><?= array_sum(array_column($stats, 'count')) ?></strong> lỗ hổng. 
                <?php if (isset(array_column($stats, 'count', 'severity')['CRITICAL'])): ?>
                    <span class="text-danger fw-bold">Cần ưu tiên khắc phục ngay các lỗ hổng mức CRITICAL để tránh rò rỉ dữ liệu.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- CHI TIẾT CÁC LỖ HỔNG -->
    <h4 class="mb-4 page-break">2. Chi tiết các lỗ hổng phát hiện</h4>
    
    <?php if (empty($findings)): ?>
        <p class="text-center text-muted">Không có lỗ hổng nào được ghi nhận.</p>
    <?php endif; ?>

    <?php foreach ($findings as $index => $f): ?>
        <div class="finding-block mb-5 pb-4 border-bottom">
            <h5 class="fw-bold mb-2">
                2.<?= $index + 1 ?>. <?= htmlspecialchars($f['title']) ?> 
                <span class="badge bg-dark ms-2"><?= htmlspecialchars($f['severity']) ?></span>
            </h5>
            
            <div class="mb-3">
                <strong>Mô tả:</strong><br>
                <div class="text-secondary"><?= nl2br(htmlspecialchars($f['description'])) ?></div>
            </div>

            <div class="mb-3">
                <strong>Khuyến nghị khắc phục:</strong><br>
                <div class="text-secondary">
                    <?= nl2br(htmlspecialchars($f['recommendation'] ?? 'Cập nhật bản vá, kiểm tra lại cấu hình bảo mật hệ thống.')) ?>
                </div>
            </div>

            <!-- PHẦN BẰNG CHỨNG (SCREENSHOT) -->
            <?php if (!empty($f['evidences'])): ?>
                <div class="mt-3 p-3 bg-light rounded border">
                    <strong><i class="fa-solid fa-camera me-2"></i>Hình ảnh / Tệp đính kèm bằng chứng:</strong>
                    <div class="row mt-2">
                        <?php foreach ($f['evidences'] as $ev): ?>
                            <div class="col-md-4 mb-2 text-center">
                                <?php if (in_array(strtoupper($ev['file_type']), ['PNG', 'JPG', 'JPEG'])): ?>
                                    <!-- Hiển thị ảnh nếu là file ảnh -->
                                    <a href="<?= BASE_URL ?>/<?= $ev['file_path'] ?>" target="_blank">
                                        <img src="<?= BASE_URL ?>/<?= $ev['file_path'] ?>" class="img-fluid img-thumbnail" alt="Bằng chứng" style="max-height: 200px;">
                                    </a>
                                <?php else: ?>
                                    <!-- Hiển thị link nếu là file log, txt, pdf -->
                                    <a href="<?= BASE_URL ?>/<?= $ev['file_path'] ?>" target="_blank" class="btn btn-outline-secondary w-100">
                                        <i class="fa-solid fa-file"></i> <?= htmlspecialchars($ev['file_name']) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
        </div>
    <?php endforeach; ?>
    
    <div class="mt-4 text-end d-print-none">
        <button onclick="window.print()" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-print me-2"></i>In / Xuất Báo Cáo PDF
        </button>
    </div>
</div>