<?php $b = $balance['bakiye']; ?>
<div class="page-head">
    <div>
        <h1><i class="bi <?= $c['is_person'] ? 'bi-person' : 'bi-building' ?> text-muted"></i> <?= e($c['title']) ?></h1>
        <div class="sub">
            <?= strlen((string)$c['vkn_tckn']) === 11 ? 'TCKN' : 'VKN' ?>: <span class="mono"><?= e($c['vkn_tckn'] ?: '-') ?></span>
            <?= $c['tax_office'] ? ' · ' . e($c['tax_office']) . ' V.D.' : '' ?>
            · <?= $c['is_efatura_user'] ? '<span class="badge text-bg-success">e-Fatura mükellefi</span> <span class="mono small">' . e($c['efatura_alias']) . '</span>' : '<span class="badge text-bg-light border">e-Fatura mükellefi değil (e-Arşiv)</span>' ?>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post" action="<?= url('contacts/check') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button class="btn btn-outline-secondary"><i class="bi bi-patch-question"></i> Mükellef Sorgula</button></form>
        <a href="<?= url('contacts/edit', ['id' => $c['id']]) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Düzenle</a>
        <a href="<?= url('invoices/create', ['dir' => 'satis', 'contact_id' => $c['id']]) ?>" class="btn btn-primary"><i class="bi bi-receipt"></i> Fatura Kes</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card kpi"><div class="ico ico-blue"><i class="bi bi-arrow-up-right"></i></div><div><div class="lbl">Toplam Borç (Satış + Ödeme)</div><div class="val"><?= money($balance['borc']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card kpi"><div class="ico ico-orange"><i class="bi bi-arrow-down-left"></i></div><div><div class="lbl">Toplam Alacak (Alış + Tahsilat)</div><div class="val"><?= money($balance['alacak']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card kpi"><div class="ico <?= $b >= 0 ? 'ico-green' : 'ico-red' ?>"><i class="bi bi-scale"></i></div><div><div class="lbl">Bakiye</div>
        <div class="val <?= $b > 0 ? 'text-pos' : ($b < 0 ? 'text-neg' : '') ?>"><?= money(abs($b)) ?></div>
        <small class="text-muted"><?= $b > 0.009 ? 'Cari bize borçlu (alacaklıyız)' : ($b < -0.009 ? 'Cariye borçluyuz' : 'Hesap kapalı') ?></small></div></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Cari Hesap Ekstresi</span>
                <form class="d-flex gap-2" method="get">
                    <input type="hidden" name="r" value="contacts/show"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>">
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>">
                    <button class="btn btn-sm btn-outline-primary">Uygula</button>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('contacts/show', ['id' => $c['id'], 'from' => $from, 'to' => $to, 'export' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Tarih</th><th>Açıklama</th><th class="num">Borç</th><th class="num">Alacak</th><th class="num">Bakiye</th></tr></thead>
                    <tbody>
                    <?php if ($from): ?>
                        <tr class="table-light"><td><?= dt($from) ?></td><td><i>Devir bakiyesi</i></td><td></td><td></td><td class="num fw-semibold"><?= num($st['opening']) ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($st['rows'] as $r): ?>
                        <tr <?= $r['kind'] === 'invoice' ? 'class="row-link" data-href="' . url('invoices/show', ['id' => $r['id']]) . '"' : '' ?>>
                            <td><?= dt($r['date']) ?></td>
                            <td><?= e($r['desc']) ?></td>
                            <td class="num"><?= $r['borc'] ? num($r['borc']) : '' ?></td>
                            <td class="num"><?= $r['alacak'] ? num($r['alacak']) : '' ?></td>
                            <td class="num fw-semibold <?= $r['bakiye'] < 0 ? 'text-neg' : '' ?>"><?= num($r['bakiye']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$st['rows']): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-journal"></i>Hareket yok</div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header">Hızlı Tahsilat / Ödeme</div>
            <form class="card-body" method="post" action="<?= url('cash/tx-save') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="contact_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="return" value="contact">
                <div class="btn-group w-100 mb-3">
                    <input type="radio" class="btn-check" name="type" value="tahsilat" id="tt1" <?= $b >= 0 ? 'checked' : '' ?>><label class="btn btn-outline-success" for="tt1">Tahsilat</label>
                    <input type="radio" class="btn-check" name="type" value="odeme" id="tt2" <?= $b < 0 ? 'checked' : '' ?>><label class="btn btn-outline-danger" for="tt2">Ödeme</label>
                </div>
                <div class="mb-2"><label class="form-label small">Hesap</label>
                    <select name="account_id" class="form-select"><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Tarih</label><input type="date" name="date" class="form-control" value="<?= today() ?>"></div>
                    <div class="col-6"><label class="form-label small">Tutar</label><input name="amount" class="form-control text-end" value="<?= abs($b) > 0.009 ? num(abs($b)) : '' ?>" required></div>
                </div>
                <div class="mb-3"><label class="form-label small">Açıklama</label><input name="description" class="form-control"></div>
                <button class="btn btn-primary w-100"><i class="bi bi-check2"></i> Kaydet</button>
            </form>
        </div>
        <div class="card">
            <div class="card-header">İletişim</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item"><i class="bi bi-geo-alt me-2 text-muted"></i><?= e(trim(($c['address'] ?? '') . ' ' . ($c['district'] ?? '') . ' / ' . ($c['city'] ?? ''), ' /')) ?: '-' ?></li>
                <li class="list-group-item"><i class="bi bi-telephone me-2 text-muted"></i><?= e($c['phone'] ?: '-') ?></li>
                <li class="list-group-item"><i class="bi bi-envelope me-2 text-muted"></i><?= e($c['email'] ?: '-') ?></li>
                <li class="list-group-item"><i class="bi bi-bank me-2 text-muted"></i><span class="mono"><?= e($c['iban'] ?: '-') ?></span></li>
                <?php if ($c['notes']): ?><li class="list-group-item"><i class="bi bi-sticky me-2 text-muted"></i><?= nl2br(e($c['notes'])) ?></li><?php endif; ?>
            </ul>
            <div class="card-footer text-end">
                <form method="post" action="<?= url('contacts/delete') ?>" data-confirm="Cari silinsin mi?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Sil</button></form>
            </div>
        </div>
    </div>
</div>
