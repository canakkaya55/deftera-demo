<div class="page-head">
    <div><h1><?= e($title) ?></h1><div class="sub">Mükellef firma bilgileri</div></div>
    <a href="<?= url('companies') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Firmalar</a>
</div>
<form method="post" action="<?= url('companies/save') ?>" class="card">
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
        <?php partial('partials/company_fields', ['c' => $c]); ?>
    </div>
    <div class="card-footer d-flex justify-content-between">
        <button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button>
    </div>
</form>
<?php if (!empty($c['id'])): ?>
<form method="post" action="<?= url('companies/delete') ?>" class="mt-3 text-end" data-confirm="Firma kalıcı olarak silinecek. Emin misiniz?">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Firmayı Sil</button>
</form>
<?php endif; ?>
