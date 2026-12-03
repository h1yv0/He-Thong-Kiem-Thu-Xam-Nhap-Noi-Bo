<a class="btn btn-outline-secondary btn-sm mb-3" href="<?= e(BASE_URL . '/index.php?url=engagement/index') ?>">Về Engagement được giao</a>
<div class="card-panel">
    <h5><?= e($engagement['name']) ?></h5>
    <p class="mb-2">Phòng ban: <?= e($engagement['department']) ?> · PM phụ trách: <?= e($engagement['manager_name']) ?></p>
    <p class="mb-3">Trạng thái: <?= e($engagement['status']) ?></p>
    <h6>Finding được giao cho tôi</h6>
    <?php require __DIR__ . '/../partials/asset_owner_work.php'; ?>
</div>
