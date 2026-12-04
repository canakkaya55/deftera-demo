<?php
use App\Services\Codes;

$needsContact = in_array($type, ['tahsilat', 'odeme'], true);
$cats = $type === 'gider' ? Codes::EXPENSE_CATEGORIES : Codes::INCOME_CATEGORIES;
?>
<div class="page-head">
    <div><h1><?= e($title) ?></h1></div>
    <div class="btn-group">
        <?php foreach (['tahsilat' => 'Tahsilat', 'odeme' => 'Ödeme', 'gider' => 'Masraf', 'gelir' => 'Gelir'] as $k => $l): ?>
            <a href="<?= url('cash/tx', ['type' => $k]) ?>" class="btn btn-sm <?= $type === $k ? 'btn-dark' : 'btn-outline-secondary' ?>"><?= $l ?></a>
        <?php endforeach; ?>
    </div>
</div>
<form method="post" action="<?= url('cash/tx-save') ?>" class="card" style="max-width:720px">
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <input type="hidden" name="invoice_id" value="<?= (int)$invoice_id ?>">
        <div class="row g-3">
            <?php if ($needsContact): ?>
                <div class="col-12"><label class="form-label">Cari *</label>
                    <select name="contact_id" id="contactSel" class="form-select" required>
                        <option value="">— Seçin —</option>
                        <?php foreach ($contacts as $c): $b = $balances[$c['id']]['bakiye'] ?? 0; ?>
                            <option value="<?= (int)$c['id'] ?>" data-balance="<?= $b ?>" <?= selected(old('contact_id', $contact_id), $c['id']) ?>><?= e($c['title']) ?> (<?= $b > 0 ? 'A: ' : ($b < 0 ? 'B: ' : '') . '' ?><?= num(abs($b)) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" id="balInfo"></div>
                </div>
            <?php else: ?>
                <div class="col-md-6"><label class="form-label">Kategori</label>
                    <select name="category" class="form-select"><?php foreach ($cats as $cat): ?><option <?= selected(old('category'), $cat) ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
            <?php endif; ?>
            <div class="col-md-6"><label class="form-label">Kasa / Banka *</label>
                <select name="account_id" class="form-select" required><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['id'] ?>" <?= selected(old('account_id'), $a['id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Tarih</label><input type="date" name="date" class="form-control" value="<?= e(old('date', today())) ?>"></div>
            <div class="col-md-6"><label class="form-label">Tutar *</label><input name="amount" id="amount" class="form-control text-end fs-5" value="<?= e(old('amount', $amount)) ?>" required></div>
            <div class="col-12"><label class="form-label">Açıklama</label><input name="description" class="form-control" value="<?= e(old('description')) ?>" maxlength="500"></div>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button></div>
</form>
<?php if ($needsContact): ob_start(); ?>
<script>
(function () {
    const sel = document.getElementById('contactSel'), info = document.getElementById('balInfo'), amt = document.getElementById('amount');
    const sync = () => {
        const o = sel.selectedOptions[0];
        if (!o || !o.value) { info.textContent = ''; return; }
        const b = Number(o.dataset.balance);
        info.textContent = b > 0 ? 'Cari bize ' + fmt(b) + ' ₺ borçlu' : (b < 0 ? 'Cariye ' + fmt(-b) + ' ₺ borçluyuz' : 'Hesap kapalı');
        if (!amt.value && Math.abs(b) > 0) amt.value = fmt(Math.abs(b));
    };
    sel.addEventListener('change', sync); sync();
})();
</script>
<?php $scripts = ob_get_clean(); endif; ?>
