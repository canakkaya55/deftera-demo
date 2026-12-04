<?php $v = fn($k, $d = '') => old($k, $c[$k] ?? $d); ?>
<div class="row g-3">
    <div class="col-md-8"><label class="form-label">Firma Ünvanı / Ad Soyad *</label><input name="title" class="form-control" value="<?= e($v('title')) ?>" required maxlength="250"></div>
    <div class="col-md-4"><label class="form-label">VKN / TCKN *</label><input name="vkn" class="form-control mono" value="<?= e($v('vkn')) ?>" required pattern="\d{10,11}" maxlength="11" inputmode="numeric"></div>
    <div class="col-md-4"><label class="form-label">Vergi Dairesi</label><input name="tax_office" class="form-control" value="<?= e($v('tax_office')) ?>"></div>
    <div class="col-md-4"><label class="form-label">MERSİS No</label><input name="mersis_no" class="form-control" value="<?= e($v('mersis_no')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Ticaret Sicil No</label><input name="trade_registry_no" class="form-control" value="<?= e($v('trade_registry_no')) ?>"></div>
    <div class="col-12"><label class="form-label">Adres *</label><input name="address" class="form-control" value="<?= e($v('address')) ?>"></div>
    <div class="col-md-4"><label class="form-label">İlçe</label><input name="district" class="form-control" value="<?= e($v('district')) ?>"></div>
    <div class="col-md-4"><label class="form-label">İl *</label><input name="city" class="form-control" value="<?= e($v('city')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Telefon</label><input name="phone" class="form-control" value="<?= e($v('phone')) ?>"></div>
    <div class="col-md-4"><label class="form-label">E-posta</label><input type="email" name="email" class="form-control" value="<?= e($v('email')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Web Sitesi</label><input name="website" class="form-control" value="<?= e($v('website')) ?>"></div>
    <div class="col-md-4"><label class="form-label">IBAN</label><input name="iban" class="form-control mono" value="<?= e($v('iban')) ?>" placeholder="TR.."></div>
</div>
<hr class="my-4">
<h6 class="mb-3"><i class="bi bi-send-check me-1"></i> e-Dönüşüm &amp; Numaralandırma</h6>
<div class="row g-3">
    <div class="col-md-4">
        <div class="form-check form-switch mt-md-4">
            <input class="form-check-input" type="checkbox" name="is_efatura_user" value="1" id="isE" <?= checked($v('is_efatura_user', 1)) ?>>
            <label class="form-check-label" for="isE">e-Fatura / e-Arşiv mükellefi</label>
        </div>
    </div>
    <div class="col-md-8"><label class="form-label">e-Fatura Posta Kutusu (PK) Etiketi</label><input name="efatura_alias" class="form-control mono" value="<?= e($v('efatura_alias')) ?>" placeholder="urn:mail:defaultpk@firma.com"></div>
    <div class="col-md-4"><label class="form-label">e-Fatura Seri Ön Eki</label><input name="efatura_prefix" class="form-control mono text-uppercase" value="<?= e($v('efatura_prefix', 'EFT')) ?>" maxlength="3" required></div>
    <div class="col-md-4"><label class="form-label">e-Arşiv Seri Ön Eki</label><input name="earsiv_prefix" class="form-control mono text-uppercase" value="<?= e($v('earsiv_prefix', 'EAR')) ?>" maxlength="3" required></div>
    <div class="col-md-4"><label class="form-label">Kağıt Fatura Seri Ön Eki</label><input name="paper_prefix" class="form-control mono text-uppercase" value="<?= e($v('paper_prefix', 'KGT')) ?>" maxlength="3" required></div>
    <div class="col-12"><small class="text-muted">Fatura numaraları GİB formatında otomatik verilir: <span class="mono">SERİ + YIL + 9 haneli sıra</span> (örn. <span class="mono"><?= e($v('efatura_prefix', 'EFT')) . date('Y') ?>000000001</span>).</small></div>
</div>
