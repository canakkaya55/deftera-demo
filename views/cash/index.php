<?php use App\Services\Ledger; ?>
<div class="page-head">
    <div><h1>Kasa &amp; Banka</h1><div class="sub">Nakit, banka hesapları, tahsilat, ödeme ve masraflar</div></div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('cash/tx', ['type' => 'tahsilat']) ?>" class="btn btn-success"><i class="bi bi-box-arrow-in-down"></i> Tahsilat</a>
        <a href="<?= url('cash/tx', ['type' => 'odeme']) ?>" class="btn btn-danger"><i class="bi bi-box-arrow-up"></i> Ödeme</a>
        <a href="<?= url('cash/tx', ['type' => 'gider']) ?>" class="btn btn-outline-secondary"><i class="bi bi-cash-stack"></i> Masraf</a>
        <a href="<?= url('cash/tx', ['type' => 'gelir']) ?>" class="btn btn-outline-secondary"><i class="bi bi-plus-circle"></i> Gelir</a>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#transferModal"><i class="bi bi-arrow-left-right"></i> Virman</button>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php foreach ($accounts as $a): ?>
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 <?= input_int('account_id') === (int)$a['id'] ? 'border-primary border-2' : '' ?> <?= $a['is_active'] ? '' : 'opacity-50' ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="small text-muted"><i class="bi <?= $a['type'] === 'kasa' ? 'bi-safe' : 'bi-bank' ?>"></i> <?= $a['type'] === 'kasa' ? 'Kasa' : e($a['bank_name'] ?: 'Banka') ?></div>
                        <a href="<?= url('cash/account', ['id' => $a['id']]) ?>" class="small"><i class="bi bi-pencil"></i></a>
                    </div>
                    <div class="fw-semibold"><?= e($a['name']) ?></div>
                    <div class="fs-4 fw-bold <?= $a['balance'] < 0 ? 'text-neg' : '' ?>"><?= money($a['balance'], $a['currency']) ?></div>
                    <?php if ($a['iban']): ?><div class="small mono text-muted"><?= e($a['iban']) ?></div><?php endif; ?>
                    <a href="<?= url('cash', ['account_id' => $a['id']]) ?>" class="stretched-link"></a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-xl-3 col-md-6">
        <a href="<?= url('cash/account') ?>" class="card h-100 text-decoration-none d-grid" style="place-items:center;border-style:dashed;min-height:120px">
            <span><i class="bi bi-plus-lg"></i> Yeni Hesap</span>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="get">
            <input type="hidden" name="r" value="cash">
            <select name="account_id" class="form-select" style="max-width:220px">
                <option value="">Tüm hesaplar</option>
                <?php foreach ($accounts as $a): ?><option value="<?= (int)$a['id'] ?>" <?= selected(input('account_id'), $a['id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="type" class="form-select" style="max-width:180px">
                <option value="">Tüm işlemler</option>
                <?php foreach (Ledger::TX_LABELS as $k => $l): ?><option value="<?= $k ?>" <?= selected(input('type'), $k) ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="from" class="form-control" value="<?= e(input('from', '')) ?>">
            <input type="date" name="to" class="form-control" value="<?= e(input('to', '')) ?>">
            <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Filtrele</button>
            <a href="<?= e(url('cash', array_diff_key($_GET, ['r' => 1, 'page' => 1]) + ['export' => 'csv'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i></a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Tarih</th><th>Hesap</th><th>İşlem</th><th>Cari / Kategori</th><th>Açıklama</th><th class="num">Giriş</th><th class="num">Çıkış</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $in = in_array($r['type'], Ledger::TX_IN, true); ?>
                <tr>
                    <td><?= dt($r['date']) ?></td>
                    <td><?= e($r['account']) ?></td>
                    <td><span class="badge <?= $in ? 'text-bg-success' : 'text-bg-danger' ?> bg-opacity-75"><?= e(Ledger::TX_LABELS[$r['type']] ?? $r['type']) ?></span></td>
                    <td>
                        <?php if ($r['contact_id']): ?><a href="<?= url('contacts/show', ['id' => $r['contact_id']]) ?>"><?= e($r['contact']) ?></a><?php else: ?><?= e($r['category']) ?><?php endif; ?>
                        <?php if ($r['invoice_id']): ?><br><a href="<?= url('invoices/show', ['id' => $r['invoice_id']]) ?>" class="small mono"><?= e($r['invoice_no']) ?></a><?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= e($r['description']) ?></td>
                    <td class="num text-pos"><?= $in ? num($r['amount']) : '' ?></td>
                    <td class="num text-neg"><?= $in ? '' : num($r['amount']) ?></td>
                    <td class="text-end">
                        <form method="post" action="<?= url('cash/tx-delete') ?>" data-confirm="Hareket silinsin mi?<?= $r['transfer_group'] ? ' (Virmanın her iki bacağı da silinir)' : '' ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-link text-danger p-0" title="Sil"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8"><div class="empty"><i class="bi bi-wallet2"></i>Hareket yok</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>

<div class="modal fade" id="transferModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= url('cash/transfer') ?>">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title">Hesaplar Arası Virman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Çıkış Hesabı</label><select name="from_account" class="form-select"><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6"><label class="form-label">Giriş Hesabı</label><select name="to_account" class="form-select"><?php foreach ($accounts as $i => $a): ?><option value="<?= (int)$a['id'] ?>" <?= $i === 1 ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6"><label class="form-label">Tarih</label><input type="date" name="date" class="form-control" value="<?= today() ?>"></div>
                    <div class="col-6"><label class="form-label">Tutar</label><input name="amount" class="form-control text-end" required></div>
                    <div class="col-12"><label class="form-label">Açıklama</label><input name="description" class="form-control" placeholder="Hesaplar arası virman"></div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button></div>
        </form>
    </div>
</div>
