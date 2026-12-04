<?php use App\Services\Codes;
$v = fn($k, $d = '') => old($k, $a[$k] ?? $d); ?>
<div class="page-head"><h1><?= e($title) ?></h1><a href="<?= url('cash') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kasa &amp; Banka</a></div>
<form method="post" action="<?= url('cash/account-save') ?>" class="card" style="max-width:720px">
    <div class="card-body">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($a['id'] ?? 0) ?>">
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Hesap Türü</label>
                <select name="type" class="form-select"><option value="banka" <?= selected($v('type'), 'banka') ?>>Banka</option><option value="kasa" <?= selected($v('type'), 'kasa') ?>>Kasa</option></select></div>
            <div class="col-md-8"><label class="form-label">Hesap Adı *</label><input name="name" class="form-control" value="<?= e($v('name')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Banka Adı</label><input name="bank_name" class="form-control" value="<?= e($v('bank_name')) ?>"></div>
            <div class="col-md-6"><label class="form-label">IBAN</label><input name="iban" class="form-control mono" value="<?= e($v('iban')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Para Birimi</label>
                <select name="currency" class="form-select"><?php foreach (Codes::CURRENCIES as $k => $l): ?><option value="<?= $k ?>" <?= selected($v('currency'), $k) ?>><?= $k ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label">Açılış Bakiyesi</label><input name="opening_balance" class="form-control text-end" value="<?= e(num($v('opening_balance', 0))) ?>"></div>
            <div class="col-md-4"><div class="form-check form-switch mt-md-4"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia" <?= checked($v('is_active', 1)) ?>><label class="form-check-label" for="ia">Aktif</label></div></div>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button></div>
</form>
