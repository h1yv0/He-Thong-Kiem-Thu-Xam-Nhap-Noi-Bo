<?php if ($evidenceFiles !== []): ?>
    <ul class="mb-2">
        <?php foreach ($evidenceFiles as $file): ?>
            <li class="text-break">
                <a href="<?= e(BASE_URL . '/index.php?url=scopeAddition/downloadEvidence/' . (int) $file['evidence_id']) ?>"><?= e($file['file_name']) ?></a>
                <span class="text-muted">· <?= $file['stage'] === 'REPORT' ? 'Pentester' : 'PM' ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
