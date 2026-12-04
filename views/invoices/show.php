<?php
use App\Services\Codes;

$isSale = $inv['direction'] === 'satis';
$isE = in_array($inv['doc_type'], ['EFATURA', 'EARSIV'], true);
$remaining = r2((float)$inv['payable_total'] - $paid);
$ebs = $inv['ebelge_status'];
?>
<div class="page-head">
    <div>
        <h1>
            <?= $isSale ? 'Satış' : 'Alış' ?> Faturası
            <span class="mono text-primary"><?= e($inv['number'] ?: 'TASLAK') ?></span>
        </h1>
        <div class="sub d-flex gap-2 flex-wrap align-items-center">
            <?= badge_status($inv['status']) ?>
            <span class="badge text-bg-light border"><?= e(doc_type_label($inv['doc_type'])) ?></span>
            <?php if ($inv['doc_type'] === 'EFATURA'): ?><span class="badge text-bg-light border"><?= e(Codes::PROFILES[$inv['profile']] ?? $inv['profile']) ?></span><?php endif; ?>
            <span class="badge text-bg-light border"><?= e(Codes::INVOICE_TYPES[$inv['invoice_type']] ?? $inv['invoice_type']) ?></span>
            <?php if ($ebs): ?>e-Belge: <?= badge_status($ebs) ?><?php endif; ?>
            <?php if ($inv['source'] === 'GELEN_EFATURA'): ?><span class="badge text-bg-info"><i class="bi bi-inbox"></i> Gelen e-Fatura</span><?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('invoices', ['dir' => $inv['direction']]) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <a href="<?= url('invoices/print', ['id' => $inv['id']]) ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Görüntüle / PDF</a>
        <?php if ($isE || $inv['source'] === 'GELEN_EFATURA'): ?>
            <a href="<?= url('invoices/xml', ['id' => $inv['id']]) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-xml"></i> UBL XML</a>
        <?php endif; ?>
        <?php if (\App\Services\InvoiceService::isEditable($inv)): ?>
            <a href="<?= url('invoices/edit', ['id' => $inv['id']]) ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Düzenle</a>
        <?php endif; ?>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">İşlemler</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><form method="post" action="<?= url('invoices/copy') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>"><button class="dropdown-item"><i class="bi bi-files me-2"></i>Kopyala (yeni taslak)</button></form></li>
                <?php if ($inv['status'] === 'TASLAK'): ?>
                    <li><form method="post" action="<?= url('invoices/delete') ?>" data-confirm="Taslak fatura silinsin mi?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>"><button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Taslağı Sil</button></form></li>
                <?php elseif ($inv['status'] === 'ONAYLI'): ?>
                    <?php if ($inv['doc_type'] === 'EARSIV' && $ebs === 'BASARILI'): ?>
                        <li><form method="post" action="<?= url('ebelge/cancel') ?>" data-confirm="e-Arşiv fatura iptal edilecek ve GİB'e iptal raporlanacak. Emin misiniz?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>"><button class="dropdown-item text-danger"><i class="bi bi-x-octagon me-2"></i>e-Arşiv İptal</button></form></li>
                    <?php else: ?>
                        <li><form method="post" action="<?= url('invoices/cancel') ?>" data-confirm="Fatura iptal edilecek, stok ve cari etkisi geri alınacak. Emin misiniz?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>"><button class="dropdown-item text-danger"><i class="bi bi-x-octagon me-2"></i>Faturayı İptal Et</button></form></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php if ($isSale && $inv['status'] === 'TASLAK'): ?>
    <div class="alert alert-secondary d-flex align-items-center gap-3 flex-wrap">
        <i class="bi bi-pencil-square fs-4"></i>
        <div class="flex-grow-1">Bu fatura taslak durumda. Onaylandığında <b><?= e(doc_type_label($inv['doc_type'])) ?></b> serisinden numara alır ve stoktan düşülür.</div>
        <form method="post" action="<?= url('invoices/approve') ?>" data-confirm="Fatura onaylansın mı?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
            <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Onayla</button></form>
    </div>
<?php endif; ?>

<?php if ($isSale && $isE && $inv['status'] === 'ONAYLI'): ?>
    <div class="card mb-3 border-<?= in_array($ebs, ['BASARILI', 'KABUL'], true) ? 'success' : (in_array($ebs, ['RED', 'HATA'], true) ? 'danger' : 'warning') ?>">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <i class="bi bi-send-check fs-3 text-primary"></i>
            <div class="flex-grow-1">
                <div class="fw-semibold">e-Belge Durumu: <?= badge_status((string)$ebs) ?></div>
                <div class="small text-muted"><?= e($inv['ebelge_message'] ?: 'Fatura henüz gönderilmedi.') ?></div>
                <div class="small text-muted">ETTN: <span class="mono"><?= e(strtolower($inv['uuid'])) ?></span><?= $inv['ebelge_envelope'] ? ' · Zarf: <span class="mono">' . e(strtolower($inv['ebelge_envelope'])) . '</span>' : '' ?></div>
            </div>
            <?php if (in_array($ebs, ['KUYRUKTA', 'HATA', null], true)): ?>
                <form method="post" action="<?= url('ebelge/send') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                    <button class="btn btn-success"><i class="bi bi-send"></i> <?= e(doc_type_label($inv['doc_type'])) ?> Gönder</button></form>
            <?php else: ?>
                <form method="post" action="<?= url('ebelge/query') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                    <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Durum Sorgula</button></form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="small text-muted"><?= $isSale ? 'Müşteri' : 'Tedarikçi' ?></div>
                        <a href="<?= url('contacts/show', ['id' => $contact['id']]) ?>" class="fw-semibold fs-5 text-decoration-none"><?= e($contact['title']) ?></a>
                        <div class="small"><?= strlen((string)$contact['vkn_tckn']) === 11 ? 'TCKN' : 'VKN' ?>: <span class="mono"><?= e($contact['vkn_tckn']) ?></span> <?= $contact['tax_office'] ? '· ' . e($contact['tax_office']) . ' V.D.' : '' ?></div>
                        <div class="small text-muted"><?= e(trim($contact['address'] . ' ' . $contact['district'] . ' / ' . $contact['city'], ' /')) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="row g-2 small">
                            <div class="col-6"><div class="text-muted">Düzenleme Tarihi</div><b><?= dt($inv['issue_date']) ?> <?= e(substr($inv['issue_time'], 0, 5)) ?></b></div>
                            <div class="col-6"><div class="text-muted">Vade</div><b><?= dt($inv['due_date']) ?></b></div>
                            <div class="col-6"><div class="text-muted">Para Birimi</div><b><?= e($inv['currency']) ?></b></div>
                            <div class="col-6"><div class="text-muted">ETTN</div><span class="mono small text-break"><?= e(strtolower($inv['uuid'])) ?></span></div>
                            <?php if ($inv['invoice_type'] === 'TEVKIFAT'): ?><div class="col-12"><div class="text-muted">Tevkifat</div><b><?= e($inv['withholding_code']) ?></b> · <?= e(Codes::WITHHOLDING[$inv['withholding_code']][0] ?? '') ?> (<?= num($inv['withholding_rate'] * 10, 0) ?>/10)</div><?php endif; ?>
                            <?php if ($inv['invoice_type'] === 'ISTISNA'): ?><div class="col-12"><div class="text-muted">İstisna</div><b><?= e($inv['exemption_code']) ?></b> · <?= e(Codes::EXEMPTIONS[$inv['exemption_code']] ?? '') ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>#</th><th>Ürün / Hizmet</th><th class="num">Miktar</th><th class="num">Birim Fiyat</th><th class="num">İsk.</th><th class="num">KDV</th><th class="num">Tutar</th></tr></thead>
                    <tbody>
                    <?php foreach ($lines as $i => $l): ?>
                        <tr>
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td><?= e($l['name']) ?></td>
                            <td class="num"><?= num($l['quantity'], 4) ?> <?= e(unit_label($l['unit_code'])) ?></td>
                            <td class="num"><?= num($l['unit_price'], 4) ?></td>
                            <td class="num"><?= (float)$l['discount_rate'] ? '%' . num($l['discount_rate']) : '-' ?></td>
                            <td class="num">%<?= num($l['vat_rate'], 0) ?></td>
                            <td class="num fw-semibold"><?= money($l['line_total'], $inv['currency']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                <div class="row">
                    <div class="col-md-6 small text-muted"><?= $inv['notes'] ? nl2br(e($inv['notes'])) : '' ?></div>
                    <div class="col-md-6">
                        <div class="totals-box">
                            <div class="d-flex justify-content-between"><span>Ara Toplam</span><b><?= money($inv['subtotal'], $inv['currency']) ?></b></div>
                            <?php if ((float)$inv['discount_total']): ?><div class="d-flex justify-content-between"><span>İskonto</span><b>-<?= money($inv['discount_total'], $inv['currency']) ?></b></div><?php endif; ?>
                            <div class="d-flex justify-content-between"><span>Matrah</span><b><?= money($inv['line_ext_total'], $inv['currency']) ?></b></div>
                            <div class="d-flex justify-content-between"><span>KDV</span><b><?= money($inv['vat_total'], $inv['currency']) ?></b></div>
                            <?php if ((float)$inv['withholding_total']): ?><div class="d-flex justify-content-between text-danger"><span>KDV Tevkifatı</span><b>-<?= money($inv['withholding_total'], $inv['currency']) ?></b></div><?php endif; ?>
                            <div class="d-flex justify-content-between"><span>Vergiler Dahil</span><b><?= money($inv['grand_total'], $inv['currency']) ?></b></div>
                            <div class="d-flex justify-content-between grand"><span>Ödenecek</span><span><?= money($inv['payable_total'], $inv['currency']) ?></span></div>
                            <div class="small text-muted mt-1">Yalnız <?= e(\App\Services\EBelge\UblBuilder::amountInWords((float)$inv['payable_total'], $inv['currency'])) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <?php if ($inv['status'] === 'ONAYLI'): ?>
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span><?= $isSale ? 'Tahsilatlar' : 'Ödemeler' ?></span>
                <?php if ($remaining <= 0.009): ?><span class="badge text-bg-success">Kapandı</span><?php else: ?><span class="badge text-bg-warning">Kalan: <?= money($remaining) ?></span><?php endif; ?>
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach ($payments as $p): ?>
                    <li class="list-group-item d-flex justify-content-between small"><span><?= dt($p['date']) ?> · <?= e($p['account']) ?></span><b><?= money($p['amount']) ?></b></li>
                <?php endforeach; ?>
                <?php if (!$payments): ?><li class="list-group-item small text-muted">Henüz kayıt yok</li><?php endif; ?>
            </ul>
            <?php if ($remaining > 0.009): ?>
            <form class="card-body border-top" method="post" action="<?= url('cash/tx-save') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= $isSale ? 'tahsilat' : 'odeme' ?>">
                <input type="hidden" name="contact_id" value="<?= (int)$inv['contact_id'] ?>">
                <input type="hidden" name="invoice_id" value="<?= (int)$inv['id'] ?>">
                <input type="hidden" name="description" value="<?= e(($isSale ? 'Fatura tahsilatı ' : 'Fatura ödemesi ') . $inv['number']) ?>">
                <div class="row g-2">
                    <div class="col-12"><select name="account_id" class="form-select form-select-sm"><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6"><input type="date" name="date" class="form-control form-control-sm" value="<?= today() ?>"></div>
                    <div class="col-6"><input name="amount" class="form-control form-control-sm text-end" value="<?= num($remaining) ?>"></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100"><i class="bi bi-check2"></i> <?= $isSale ? 'Tahsilat Ekle' : 'Ödeme Ekle' ?></button></div>
                </div>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($logs): ?>
        <div class="card">
            <div class="card-header">e-Belge İşlem Geçmişi</div>
            <div class="card-body">
                <ul class="timeline">
                    <?php foreach ($logs as $l): ?>
                        <li><div class="small"><b><?= e($l['action']) ?></b> <?= $l['status'] ? badge_status($l['status']) : '' ?></div>
                            <div class="small text-muted"><?= dt($l['created_at'], true) ?></div>
                            <div class="small"><?= nl2br(e($l['message'])) ?></div></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
