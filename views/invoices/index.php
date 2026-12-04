<?php $isSale = $dir === 'satis'; ?>
<div class="page-head">
    <div><h1><?= e($title) ?></h1><div class="sub"><?= $isSale ? 'Kestiğiniz faturalar: e-Fatura, e-Arşiv ve kağıt' : 'Tedarikçilerinizden gelen faturalar' ?></div></div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('invoices', array_diff_key($_GET, ['r' => 1, 'page' => 1]) + ['export' => 'csv'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i> Excel</a>
        <?php if (!$isSale): ?><a href="<?= url('ebelge/inbox') ?>" class="btn btn-outline-primary"><i class="bi bi-upload"></i> e-Fatura XML Yükle</a><?php endif; ?>
        <?php if ($isSale): ?><a href="<?= url('invoices/import') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet"></i> Excel'den Toplu Fatura</a><?php endif; ?>
        <a href="<?= url('invoices/create', ['dir' => $dir]) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Yeni <?= $isSale ? 'Satış' : 'Alış' ?> Faturası</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3 col-6"><div class="card kpi"><div><div class="lbl">Fatura Sayısı</div><div class="val"><?= (int)$sum['cnt'] ?></div></div></div></div>
    <div class="col-md-3 col-6"><div class="card kpi"><div><div class="lbl">Matrah (onaylı)</div><div class="val"><?= money($sum['net']) ?></div></div></div></div>
    <div class="col-md-3 col-6"><div class="card kpi"><div><div class="lbl">KDV</div><div class="val"><?= money($sum['vat']) ?></div></div></div></div>
    <div class="col-md-3 col-6"><div class="card kpi"><div><div class="lbl">Genel Toplam</div><div class="val"><?= money($sum['total']) ?></div></div></div></div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="get">
            <input type="hidden" name="r" value="invoices"><input type="hidden" name="dir" value="<?= e($dir) ?>">
            <input name="q" class="form-control" placeholder="Fatura no, cari, VKN..." value="<?= e(input('q', '')) ?>" style="min-width:220px">
            <select name="status" class="form-select" style="max-width:150px">
                <option value="">Tüm durumlar</option>
                <?php foreach (['TASLAK' => 'Taslak', 'ONAYLI' => 'Onaylı', 'IPTAL' => 'İptal'] as $k => $l): ?><option value="<?= $k ?>" <?= selected(input('status'), $k) ?>><?= $l ?></option><?php endforeach; ?>
            </select>
            <select name="doc_type" class="form-select" style="max-width:150px">
                <option value="">Tüm türler</option>
                <?php foreach (['EFATURA' => 'e-Fatura', 'EARSIV' => 'e-Arşiv', 'KAGIT' => 'Kağıt'] as $k => $l): ?><option value="<?= $k ?>" <?= selected(input('doc_type'), $k) ?>><?= $l ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="from" class="form-control" value="<?= e(input('from', '')) ?>" title="Başlangıç">
            <input type="date" name="to" class="form-control" value="<?= e(input('to', '')) ?>" title="Bitiş">
            <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Filtrele</button>
            <a href="<?= url('invoices', ['dir' => $dir]) ?>" class="btn btn-link">Temizle</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Tarih</th><th>Fatura No</th><th>Cari</th><th>Tür</th><th class="num">Matrah</th><th class="num">KDV</th><th class="num">Ödenecek</th><th>Durum</th><?= $isSale ? '<th>e-Belge</th>' : '' ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="row-link <?= $r['status'] === 'IPTAL' ? 'text-decoration-line-through text-muted' : '' ?>" data-href="<?= url('invoices/show', ['id' => $r['id']]) ?>">
                    <td><?= dt($r['issue_date']) ?></td>
                    <td class="mono"><?= e($r['number'] ?: '—') ?><?= $r['invoice_type'] !== 'SATIS' ? ' <span class="badge text-bg-light border">' . e($r['invoice_type']) . '</span>' : '' ?></td>
                    <td class="text-truncate" style="max-width:260px"><?= e($r['contact']) ?></td>
                    <td><small><?= e(doc_type_label($r['doc_type'])) ?></small></td>
                    <td class="num"><?= num($r['line_ext_total']) ?></td>
                    <td class="num"><?= num($r['vat_total']) ?></td>
                    <td class="num fw-semibold"><?= money($r['payable_total'], $r['currency']) ?></td>
                    <td><?= badge_status($r['status']) ?></td>
                    <?php if ($isSale): ?><td><?= $r['ebelge_status'] ? badge_status($r['ebelge_status']) : '<span class="text-muted">—</span>' ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9"><div class="empty"><i class="bi bi-receipt"></i>Fatura bulunamadı</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>
