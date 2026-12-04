<?php if ($pg['pages'] > 1): ?>
<nav class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
    <small class="text-muted">Toplam <?= (int)$pg['total'] ?> kayıt · Sayfa <?= (int)$pg['page'] ?>/<?= (int)$pg['pages'] ?></small>
    <ul class="pagination pagination-sm mb-0">
        <li class="page-item <?= $pg['page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_url($pg['page'] - 1)) ?>">&laquo;</a></li>
        <?php for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++): ?>
            <li class="page-item <?= $i === $pg['page'] ? 'active' : '' ?>"><a class="page-link" href="<?= e(page_url($i)) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
        <li class="page-item <?= $pg['page'] >= $pg['pages'] ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_url($pg['page'] + 1)) ?>">&raquo;</a></li>
    </ul>
</nav>
<?php elseif ($pg['total'] > 0): ?>
<div class="px-3 py-2 border-top"><small class="text-muted">Toplam <?= (int)$pg['total'] ?> kayıt</small></div>
<?php endif; ?>
