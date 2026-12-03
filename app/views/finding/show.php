<?php
$findingId = (int) $finding['finding_id'];
$statusUrl = BASE_URL . '/index.php?url=finding/updateStatus/' . $findingId;
$canEdit = isset($statusActions['SUBMITTED']);
?>

<div class="mb-3">
    <a class="btn btn-outline-secondary btn-sm"
       href="<?= e(BASE_URL . '/index.php?url=engagement/show/' . (int) $finding['engagement_id'] . '&tab=findings') ?>">
        Về Findings của Engagement
    </a>
</div>

<div class="card-panel mb-3">
    <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
        <h4 class="mb-0 text-break"><?= e($finding['title']) ?></h4>

        <?php if ($canEdit): ?>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a class="btn btn-sm btn-outline-primary flex-shrink-0"
                   href="<?= e(BASE_URL . '/index.php?url=finding/edit/' . $findingId) ?>"
                   aria-label="Chỉnh sửa Finding" title="Chỉnh sửa Finding">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </a>
                <form action="<?= e(BASE_URL . '/index.php?url=finding/destroy/' . $findingId) ?>"
                      method="post" class="m-0"
                      onsubmit="return confirm('Xóa bản nháp này và bằng chứng đính kèm?');">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger"
                            aria-label="Xóa bản nháp" title="Xóa bản nháp">
                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <p>
        <strong>Mức độ:</strong>
        <span class="badge bg-danger"><?= e($finding['severity']) ?></span>
    </p>

    <p><strong>Engagement:</strong> <?= e($finding['eng_name']) ?></p>
    <p><strong>Tài sản bị ảnh hưởng:</strong> <?= e($finding['affected_target'] ?? 'Chưa ghi nhận') ?></p>

    <p>
        <strong>Mô tả:</strong><br>
        <?= nl2br(e($finding['description'] ?? '')) ?>
    </p>

    <p>
        <strong>Trạng thái:</strong>
        <span class="badge bg-secondary"><?= e($finding['status']) ?></span>
    </p>

    <?php if (!empty($finding['recommendation'])): ?>
        <p><strong>Khuyến nghị khắc phục</strong><br><?= nl2br(e($finding['recommendation'])) ?></p>
    <?php endif; ?>

    <section aria-labelledby="finding-evidence-heading">
        <div id="finding-evidence-heading"><strong>Bằng chứng:</strong></div>

        <?php if (empty($evidences)): ?>
            <p class="text-muted mb-0">Chưa có bằng chứng.</p>
        <?php else: ?>
            <ul class="mb-0">
                <?php foreach ($evidences as $evidence): ?>
                    <?php
                    $downloadUrl = BASE_URL . '/index.php?url=evidence/download/'
                        . (int) $evidence['evidence_id'];
                    ?>
                    <li>
                        <a class="text-break" href="<?= e($downloadUrl) ?>">
                            <?= e($evidence['file_name']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>


    <?php if ($statusActions !== []): ?>
        <form action="<?= e($statusUrl) ?>" method="post" class="d-flex flex-wrap gap-2 mt-3">
            <?= Csrf::field() ?>

            <?php foreach ($statusActions as $nextStatus => $label): ?>
                <button type="submit" name="status" value="<?= e($nextStatus) ?>"
                        class="btn <?= $nextStatus === 'FALSE_POSITIVE' ? 'btn-outline-secondary' : 'btn-primary' ?>">
                    <?= e($label) ?>
                </button>
            <?php endforeach; ?>
        </form>
    <?php endif; ?>

    <?php if (in_array($finding['status'], ['CONFIRMED', 'REMEDIATION', 'READY_FOR_RETEST', 'REOPENED', 'CLOSED'], true)): ?>
        <a class="btn btn-outline-primary mt-3"
           href="<?= e(BASE_URL . '/index.php?url=remediation/index/' . $findingId) ?>">
            Khắc phục và Retest
        </a>
    <?php endif; ?>
</div>
