<?php
use App\Services\Codes;

$v = fn($k, $d = '') => old($k, $inv[$k] ?? $d);
$oldLines = old('lines', null);
$initLines = is_array($oldLines) ? array_values($oldLines) : array_map(fn($l) => [
    'product_id' => $l['product_id'], 'name' => $l['name'], 'quantity' => (float)$l['quantity'], 'unit_code' => $l['unit_code'],
    'unit_price' => (float)$l['unit_price'], 'discount_rate' => (float)$l['discount_rate'], 'vat_rate' => (int)$l['vat_rate'],
], $lines);
$isSale = $dir === 'satis';
$companyE = (int)$company['is_efatura_user'];
?>
<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <div class="sub"><?= $isSale ? 'Faturayı taslak kaydedebilir, onaylayıp e-Fatura / e-Arşiv olarak gönderebilirsiniz.' : 'Tedarikçinizden gelen faturayı kaydedin. Gelen e-Faturaları XML ile otomatik aktarabilirsiniz.' ?></div>
    </div>
    <a href="<?= url('invoices', ['dir' => $dir]) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Listeye Dön</a>
</div>

<form method="post" action="<?= url('invoices/save', ['dir' => $dir]) ?>" id="invForm" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($inv['id'] ?? 0) ?>">

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-5">
                    <label class="form-label d-flex justify-content-between">
                        <span><?= $isSale ? 'Müşteri' : 'Tedarikçi' ?> *</span>
                        <a href="<?= url('contacts/create', ['return' => $isSale ? 'invoice' : '']) ?>" class="small"><i class="bi bi-plus"></i> Yeni cari</a>
                    </label>
                    <select name="contact_id" id="contact" class="form-select" required>
                        <option value="">— Cari seçin —</option>
                        <?php foreach ($contacts as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" data-efatura="<?= (int)$c['is_efatura_user'] ?>" data-alias="<?= e($c['efatura_alias']) ?>" <?= selected($v('contact_id'), $c['id']) ?>>
                                <?= e($c['title']) ?><?= $c['vkn_tckn'] ? ' · ' . e($c['vkn_tckn']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" id="contactInfo"></div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Belge Türü</label>
                    <select name="doc_type" id="docType" class="form-select">
                        <option value="EFATURA" <?= selected($v('doc_type'), 'EFATURA') ?> <?= $isSale && !$companyE ? 'disabled' : '' ?>>e-Fatura</option>
                        <option value="EARSIV" <?= selected($v('doc_type'), 'EARSIV') ?> <?= $isSale && !$companyE ? 'disabled' : '' ?>>e-Arşiv Fatura</option>
                        <option value="KAGIT" <?= selected($v('doc_type'), 'KAGIT') ?>>Kağıt Fatura</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6" id="profileWrap">
                    <label class="form-label">Senaryo</label>
                    <select name="profile" id="profile" class="form-select">
                        <option value="TEMELFATURA" <?= selected($v('profile'), 'TEMELFATURA') ?>>Temel</option>
                        <option value="TICARIFATURA" <?= selected($v('profile'), 'TICARIFATURA') ?>>Ticari</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label">Fatura Tipi</label>
                    <select name="invoice_type" id="invType" class="form-select">
                        <?php foreach (Codes::INVOICE_TYPES as $k => $label): ?>
                            <option value="<?= $k ?>" <?= selected($v('invoice_type'), $k) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!$isSale): ?>
                    <div class="col-lg-3 col-md-6"><label class="form-label">Fatura No (tedarikçinin)</label><input name="number" class="form-control mono" value="<?= e($v('number')) ?>" maxlength="30"></div>
                <?php endif; ?>
                <div class="col-lg-2 col-md-4"><label class="form-label">Düzenleme Tarihi</label><input type="date" name="issue_date" class="form-control" value="<?= e($v('issue_date')) ?>" required></div>
                <div class="col-lg-2 col-md-4"><label class="form-label">Saat</label><input type="time" name="issue_time" class="form-control" value="<?= e(substr((string)$v('issue_time'), 0, 5)) ?>"></div>
                <div class="col-lg-2 col-md-4"><label class="form-label">Vade Tarihi</label><input type="date" name="due_date" class="form-control" value="<?= e($v('due_date')) ?>"></div>
                <div class="col-lg-2 col-md-4"><label class="form-label">Para Birimi</label>
                    <select name="currency" class="form-select" id="currency"><?php foreach (Codes::CURRENCIES as $k => $label): ?><option value="<?= $k ?>" <?= selected($v('currency'), $k) ?>><?= $k ?> - <?= e($label) ?></option><?php endforeach; ?></select></div>

                <div class="col-lg-4 col-md-8" id="whWrap">
                    <label class="form-label">Tevkifat Kodu</label>
                    <select name="withholding_code" id="whCode" class="form-select">
                        <option value="">— Seçin —</option>
                        <?php foreach (Codes::WITHHOLDING as $k => [$label, $rate]): ?>
                            <option value="<?= $k ?>" data-rate="<?= $rate ?>" <?= selected($v('withholding_code'), $k) ?>><?= $k ?> · <?= e(mb_strimwidth($label, 0, 60, '…')) ?> (<?= $rate * 10 ?>/10)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-4 col-md-8" id="exWrap">
                    <label class="form-label">İstisna Sebebi</label>
                    <select name="exemption_code" class="form-select">
                        <option value="">— Seçin —</option>
                        <?php foreach (Codes::EXEMPTIONS as $k => $label): ?>
                            <option value="<?= $k ?>" <?= selected($v('exemption_code'), $k) ?>><?= $k ?> · <?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Fatura Kalemleri</span>
            <small class="text-muted">Ürün adını yazmaya başlayın, listeden seçince fiyat/KDV otomatik gelir</small>
        </div>
        <div class="table-responsive">
            <table class="table line-table mb-0">
                <thead><tr>
                    <th style="width:34px">#</th><th class="col-name">Ürün / Hizmet</th><th style="width:100px">Miktar</th><th style="width:120px">Birim</th>
                    <th style="width:130px">Birim Fiyat</th><th style="width:90px">İsk. %</th><th style="width:95px">KDV</th><th class="num" style="width:130px">Tutar</th><th style="width:40px"></th>
                </tr></thead>
                <tbody id="lines"></tbody>
            </table>
        </div>
        <div class="card-body border-top">
            <button type="button" class="btn btn-sm btn-outline-primary" id="addLine"><i class="bi bi-plus-lg"></i> Satır Ekle</button>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <label class="form-label">Açıklama / Not</label>
                    <textarea name="notes" class="form-control" rows="4" maxlength="2000" placeholder="Faturada görünecek not (örn. sipariş no, irsaliye no, ödeme bilgisi)"><?= e($v('notes')) ?></textarea>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="totals-box">
                <div class="d-flex justify-content-between"><span>Ara Toplam</span><b id="tSub">0,00</b></div>
                <div class="d-flex justify-content-between"><span>İskonto</span><b id="tDisc">0,00</b></div>
                <div class="d-flex justify-content-between"><span>Mal/Hizmet Toplamı (Matrah)</span><b id="tNet">0,00</b></div>
                <div id="tVatRows"></div>
                <div class="d-flex justify-content-between"><span>Toplam KDV</span><b id="tVat">0,00</b></div>
                <div class="d-flex justify-content-between text-danger" id="tWhRow"><span>KDV Tevkifatı</span><b id="tWh">0,00</b></div>
                <div class="d-flex justify-content-between"><span>Vergiler Dahil Toplam</span><b id="tGrand">0,00</b></div>
                <div class="d-flex justify-content-between grand"><span>Ödenecek Tutar</span><span id="tPay">0,00</span></div>
            </div>
        </div>
    </div>

    <div class="sticky-actions d-flex gap-2 justify-content-end flex-wrap">
        <?php if ($isSale): ?>
            <button name="action" value="save" class="btn btn-outline-secondary"><i class="bi bi-save"></i> Taslak Kaydet</button>
            <button name="action" value="approve" class="btn btn-primary" data-confirm="Fatura onaylanacak ve numara verilecek. Onaylanan fatura düzenlenemez. Devam edilsin mi?"><i class="bi bi-check2-circle"></i> Kaydet ve Onayla</button>
            <button name="action" value="send" id="btnSend" class="btn btn-success" data-confirm="Fatura onaylanıp e-Belge olarak gönderilecek. Devam edilsin mi?"><i class="bi bi-send"></i> Onayla ve Gönder</button>
        <?php else: ?>
            <button name="action" value="save" class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button>
        <?php endif; ?>
    </div>
</form>

<datalist id="productList">
    <?php foreach ($products as $p): ?><option value="<?= e($p['name']) ?>"><?= e($p['code']) ?></option><?php endforeach; ?>
</datalist>

<?php ob_start(); ?>
<script>
(function () {
    const IS_SALE = <?= $isSale ? 'true' : 'false' ?>;
    const COMPANY_E = <?= $companyE ? 'true' : 'false' ?>;
    const PRODUCTS = <?= json_encode(array_map(fn($p) => [
        'id' => (int)$p['id'], 'name' => $p['name'], 'unit' => $p['unit_code'], 'vat' => (int)$p['vat_rate'],
        'price' => (float)($isSale ? $p['sale_price'] : $p['purchase_price']), 'stock' => (float)$p['stock_qty'], 'track' => (int)$p['track_stock'],
    ], $products), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) ?>;
    const UNITS = <?= json_encode(Codes::UNITS, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const VATS = <?= json_encode(Codes::VAT_RATES) ?>;
    const INIT = <?= json_encode($initLines, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) ?>;

    const tbody = document.getElementById('lines');
    let idx = 0;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function addLine(l = {}) {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="text-muted small pt-3 ln"></td>
            <td class="col-name">
                <input type="hidden" name="lines[${i}][product_id]" class="f-pid" value="${esc(l.product_id || '')}">
                <input name="lines[${i}][name]" class="form-control f-name" list="productList" value="${esc(l.name || '')}" placeholder="Ürün veya hizmet adı" required>
                <small class="text-muted f-stock"></small>
            </td>
            <td><input name="lines[${i}][quantity]" class="form-control text-end f-qty" value="${esc(l.quantity !== undefined ? fmtIn(l.quantity, 4) : '1')}"></td>
            <td><select name="lines[${i}][unit_code]" class="form-select f-unit">${Object.entries(UNITS).map(([k, v]) => `<option value="${k}" ${k === (l.unit_code || 'C62') ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></td>
            <td><input name="lines[${i}][unit_price]" class="form-control text-end f-price" value="${esc(l.unit_price !== undefined ? fmtIn(l.unit_price, 4) : '')}" placeholder="0,00"></td>
            <td><input name="lines[${i}][discount_rate]" class="form-control text-end f-disc" value="${esc(l.discount_rate ? fmtIn(l.discount_rate, 2) : '0')}"></td>
            <td><select name="lines[${i}][vat_rate]" class="form-select f-vat">${VATS.map(r => `<option value="${r}" ${Number(l.vat_rate ?? 20) === r ? 'selected' : ''}>%${r}</option>`).join('')}</select></td>
            <td class="num pt-3 fw-semibold f-total">0,00</td>
            <td><button type="button" class="btn btn-sm btn-link text-danger f-del" title="Satırı sil"><i class="bi bi-x-lg"></i></button></td>`;
        tbody.appendChild(tr);
        tr.querySelector('.f-name').addEventListener('change', e => pickProduct(tr, e.target.value));
        tr.querySelector('.f-del').addEventListener('click', () => { if (tbody.children.length > 1) { tr.remove(); recalc(); } });
        tr.querySelectorAll('input,select').forEach(el => el.addEventListener('input', recalc));
        showStock(tr);
        recalc();
        return tr;
    }

    function fmtIn(n, d) {
        const s = Number(n || 0).toFixed(d).replace('.', ',');
        return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s;
    }

    function pickProduct(tr, name) {
        const p = PRODUCTS.find(x => x.name.toLocaleLowerCase('tr') === String(name).trim().toLocaleLowerCase('tr'));
        tr.querySelector('.f-pid').value = p ? p.id : '';
        if (p) {
            tr.querySelector('.f-unit').value = p.unit;
            tr.querySelector('.f-vat').value = String(p.vat);
            tr.querySelector('.f-price').value = fmtIn(p.price, 4);
        }
        showStock(tr);
        recalc();
    }

    function showStock(tr) {
        const pid = Number(tr.querySelector('.f-pid').value);
        const p = PRODUCTS.find(x => x.id === pid);
        tr.querySelector('.f-stock').textContent = p && p.track ? 'Stok: ' + fmt(p.stock, 2) : '';
    }

    const invType = document.getElementById('invType');
    const whCode = document.getElementById('whCode');

    function recalc() {
        const type = invType.value;
        let sub = 0, disc = 0, net = 0, vat = 0;
        const breakdown = {};
        [...tbody.children].forEach((tr, n) => {
            tr.querySelector('.ln').textContent = n + 1;
            const q = parseNum(tr.querySelector('.f-qty').value);
            const pr = parseNum(tr.querySelector('.f-price').value);
            const dr = Math.min(100, Math.max(0, parseNum(tr.querySelector('.f-disc').value)));
            const vr = type === 'ISTISNA' ? 0 : Number(tr.querySelector('.f-vat').value);
            const gross = round2(q * pr), d = round2(gross * dr / 100), n2 = round2(gross - d), v = round2(n2 * vr / 100);
            tr.querySelector('.f-total').textContent = fmt(n2);
            tr.querySelector('.f-vat').disabled = type === 'ISTISNA';
            sub += gross; disc += d; net += n2; vat += v;
            breakdown[vr] = breakdown[vr] || { base: 0, vat: 0 };
            breakdown[vr].base += n2; breakdown[vr].vat += v;
        });
        sub = round2(sub); disc = round2(disc); net = round2(net); vat = round2(vat);
        const rate = type === 'TEVKIFAT' ? Number(whCode.selectedOptions[0]?.dataset.rate || 0) : 0;
        const wh = round2(vat * rate), grand = round2(net + vat), pay = round2(grand - wh);
        const cur = document.getElementById('currency').value;
        const sym = { TRY: '₺', USD: '$', EUR: '€', GBP: '£' }[cur] || cur;
        document.getElementById('tSub').textContent = fmt(sub);
        document.getElementById('tDisc').textContent = fmt(disc);
        document.getElementById('tNet').textContent = fmt(net);
        document.getElementById('tVat').textContent = fmt(vat);
        document.getElementById('tWh').textContent = '-' + fmt(wh);
        document.getElementById('tWhRow').classList.toggle('d-none', type !== 'TEVKIFAT');
        document.getElementById('tGrand').textContent = fmt(grand);
        document.getElementById('tPay').textContent = fmt(pay) + ' ' + sym;
        document.getElementById('tVatRows').innerHTML = Object.keys(breakdown).sort((a, b) => a - b).map(r =>
            `<div class="d-flex justify-content-between small text-muted"><span>KDV %${r} (matrah ${fmt(breakdown[r].base)})</span><span>${fmt(breakdown[r].vat)}</span></div>`).join('');
    }

    // Belge türü / senaryo / tip görünürlükleri
    const contact = document.getElementById('contact');
    const docType = document.getElementById('docType');
    function syncHeader(autoDoc) {
        const opt = contact.selectedOptions[0];
        const isE = opt && opt.dataset.efatura === '1';
        if (IS_SALE && autoDoc && opt && opt.value) {
            docType.value = COMPANY_E ? (isE ? 'EFATURA' : 'EARSIV') : 'KAGIT';
        }
        document.getElementById('contactInfo').innerHTML = opt && opt.value
            ? (isE ? '<span class="text-success"><i class="bi bi-patch-check"></i> e-Fatura mükellefi · ' + esc(opt.dataset.alias) + '</span>' : '<span class="text-muted"><i class="bi bi-info-circle"></i> e-Fatura mükellefi değil → e-Arşiv düzenlenir</span>')
            : '';
        document.getElementById('profileWrap').style.display = docType.value === 'EFATURA' ? '' : 'none';
        document.getElementById('whWrap').style.display = invType.value === 'TEVKIFAT' ? '' : 'none';
        document.getElementById('exWrap').style.display = invType.value === 'ISTISNA' ? '' : 'none';
        const send = document.getElementById('btnSend');
        if (send) send.style.display = docType.value === 'KAGIT' ? 'none' : '';
        recalc();
    }
    contact.addEventListener('change', () => syncHeader(true));
    [docType, invType, whCode, document.getElementById('currency')].forEach(el => el.addEventListener('change', () => syncHeader(false)));

    document.getElementById('addLine').addEventListener('click', () => addLine().querySelector('.f-name').focus());
    (INIT.length ? INIT : [{}]).forEach(l => addLine(l));
    syncHeader(!<?= !empty($inv['id']) || is_array($oldLines) ? 'true' : 'false' ?>);

    // Gönderimde devre dışı KDV select'leri de gönderilsin
    document.getElementById('invForm').addEventListener('submit', () => tbody.querySelectorAll('.f-vat').forEach(s => s.disabled = false));
})();
</script>
<?php $scripts = ob_get_clean(); ?>
