<?php $v = fn($k, $d = '') => old($k, $c[$k] ?? $d); ?>
<div class="page-head">
    <div><h1><?= e($title) ?></h1></div>
    <a href="<?= !empty($c['id']) ? url('contacts/show', ['id' => $c['id']]) : url('contacts') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Geri</a>
</div>
<form method="post" action="<?= url('contacts/save') ?>" class="card">
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
        <input type="hidden" name="return" value="<?= e(input('return', '')) ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Cari Türü</label>
                <select name="type" class="form-select">
                    <option value="musteri" <?= selected($v('type'), 'musteri') ?>>Müşteri</option>
                    <option value="tedarikci" <?= selected($v('type'), 'tedarikci') ?>>Tedarikçi</option>
                    <option value="her_ikisi" <?= selected($v('type'), 'her_ikisi') ?>>Müşteri ve Tedarikçi</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kişi Tipi</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="is_person" value="0" id="p0" <?= checked(!(int)$v('is_person', 0)) ?>>
                    <label class="btn btn-outline-primary" for="p0"><i class="bi bi-building"></i> Tüzel Kişi</label>
                    <input type="radio" class="btn-check" name="is_person" value="1" id="p1" <?= checked((int)$v('is_person', 0)) ?>>
                    <label class="btn btn-outline-primary" for="p1"><i class="bi bi-person"></i> Şahıs</label>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">VKN / TCKN</label>
                <div class="input-group">
                    <input name="vkn_tckn" id="vkn" class="form-control mono" value="<?= e($v('vkn_tckn')) ?>" maxlength="11" inputmode="numeric" pattern="\d{10,11}">
                    <button type="button" class="btn btn-outline-secondary" id="checkVkn" title="GİB e-Fatura mükellef sorgusu"><i class="bi bi-search"></i> Sorgula</button>
                </div>
                <div id="vknResult" class="form-text"></div>
            </div>
            <div class="col-md-12 company-only"><label class="form-label">Ünvan *</label><input name="title" id="title" class="form-control" value="<?= e($v('title')) ?>" maxlength="250"></div>
            <div class="col-md-6 person-only"><label class="form-label">Ad *</label><input name="first_name" class="form-control" value="<?= e($v('first_name')) ?>"></div>
            <div class="col-md-6 person-only"><label class="form-label">Soyad *</label><input name="last_name" class="form-control" value="<?= e($v('last_name')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Vergi Dairesi</label><input name="tax_office" class="form-control" value="<?= e($v('tax_office')) ?>"></div>
            <div class="col-md-8"><label class="form-label">Adres</label><input name="address" class="form-control" value="<?= e($v('address')) ?>"></div>
            <div class="col-md-4"><label class="form-label">İlçe</label><input name="district" class="form-control" value="<?= e($v('district')) ?>"></div>
            <div class="col-md-4"><label class="form-label">İl</label><input name="city" class="form-control" value="<?= e($v('city')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Ülke</label><input name="country" class="form-control" value="<?= e($v('country', 'Türkiye')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Telefon</label><input name="phone" class="form-control" value="<?= e($v('phone')) ?>"></div>
            <div class="col-md-4"><label class="form-label">E-posta</label><input type="email" name="email" class="form-control" value="<?= e($v('email')) ?>"></div>
            <div class="col-md-4"><label class="form-label">IBAN</label><input name="iban" class="form-control mono" value="<?= e($v('iban')) ?>"></div>
            <div class="col-12"><label class="form-label">Notlar</label><textarea name="notes" class="form-control" rows="2"><?= e($v('notes')) ?></textarea></div>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button></div>
</form>
<?php ob_start(); ?>
<script>
(function () {
    const radios = document.querySelectorAll('[name=is_person]');
    const sync = () => {
        const person = document.getElementById('p1').checked;
        document.querySelectorAll('.person-only').forEach(el => el.style.display = person ? '' : 'none');
        document.querySelectorAll('.company-only').forEach(el => el.style.display = person ? 'none' : '');
    };
    radios.forEach(r => r.addEventListener('change', sync));
    sync();

    document.getElementById('checkVkn').addEventListener('click', async () => {
        const out = document.getElementById('vknResult');
        const vkn = document.getElementById('vkn').value.replace(/\D/g, '');
        out.className = 'form-text';
        out.textContent = 'Sorgulanıyor...';
        try {
            const res = await fetch(<?= json_encode(url('ebelge/check-vkn')) ?> + '&vkn=' + encodeURIComponent(vkn), { headers: { 'Accept': 'application/json' } });
            const j = await res.json();
            out.className = 'form-text ' + (j.registered ? 'text-success' : (j.ok ? 'text-warning' : 'text-danger'));
            out.textContent = j.message + (j.data && j.data.alias ? ' — ' + j.data.alias : '');
            if (j.registered && j.data.title && !document.getElementById('title').value) {
                document.getElementById('title').value = j.data.title;
            }
        } catch (e) {
            out.className = 'form-text text-danger';
            out.textContent = 'Sorgu başarısız.';
        }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
