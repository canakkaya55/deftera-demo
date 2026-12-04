<?php $company = \App\Core\Auth::company(); ?>
<div class="page-head">
    <div>
        <h1>Gösterge Paneli</h1>
        <div class="sub"><?= e($company['title']) ?> · <?= dt(today()) ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('invoices/create', ['dir' => 'satis']) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Satış Faturası</a>
        <a href="<?= url('cash/tx', ['type' => 'tahsilat']) ?>" class="btn btn-outline-success"><i class="bi bi-box-arrow-in-down"></i> Tahsilat</a>
        <a href="<?= url('cash/tx', ['type' => 'gider']) ?>" class="btn btn-outline-secondary"><i class="bi bi-cash-stack"></i> Masraf</a>
    </div>
</div>

<?php if ($pendingEb || $drafts): ?>
<div class="alert alert-warning d-flex align-items-center gap-3 flex-wrap">
    <i class="bi bi-exclamation-triangle fs-4"></i>
    <div class="flex-grow-1">
        <?php if ($pendingEb): ?><b><?= $pendingEb ?></b> onaylı fatura e-Belge olarak gönderilmeyi bekliyor. <?php endif; ?>
        <?php if ($drafts): ?><b><?= $drafts ?></b> taslak fatura var.<?php endif; ?>
    </div>
    <?php if ($pendingEb): ?><a href="<?= url('ebelge', ['st' => 'bekleyen']) ?>" class="btn btn-sm btn-warning">Gönderim Merkezi</a><?php endif; ?>
    <?php if ($drafts): ?><a href="<?= url('invoices', ['dir' => 'satis', 'status' => 'TASLAK']) ?>" class="btn btn-sm btn-outline-dark">Taslaklar</a><?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php
    $cards = [
        ['Bu Ay Satış', $kpi['sales_month'], 'bi-graph-up-arrow', 'ico-blue', url('invoices', ['dir' => 'satis', 'from' => date('Y-m-01')])],
        ['Bu Ay Alış', $kpi['purchases_month'], 'bi-bag', 'ico-orange', url('invoices', ['dir' => 'alis', 'from' => date('Y-m-01')])],
        ['Bu Ay Tahsilat', $kpi['collected_month'], 'bi-box-arrow-in-down', 'ico-green', url('cash', ['type' => 'tahsilat', 'from' => date('Y-m-01')])],
        ['Bu Ay Gider', $kpi['expense_month'], 'bi-cash-stack', 'ico-red', url('cash', ['type' => 'gider', 'from' => date('Y-m-01')])],
        ['Toplam Alacak', $kpi['receivable'], 'bi-arrow-down-left-circle', 'ico-teal', url('reports/balances', ['f' => 'receivable'])],
        ['Toplam Borç', $kpi['payable'], 'bi-arrow-up-right-circle', 'ico-purple', url('reports/balances', ['f' => 'payable'])],
    ];
    foreach ($cards as [$lbl, $val, $ico, $cls, $href]): ?>
        <div class="col-6 col-xl-2 col-md-4">
            <a href="<?= e($href) ?>" class="card kpi text-decoration-none text-body h-100">
                <div class="ico <?= $cls ?>"><i class="bi <?= $ico ?>"></i></div>
                <div class="min-w-0"><div class="lbl"><?= e($lbl) ?></div><div class="val"><?= money($val) ?></div></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Son 12 Ay · Satış / Alış / Gider (KDV hariç)</span><a href="<?= url('reports/income') ?>" class="small">Detaylı rapor</a></div>
            <div class="card-body"><canvas id="salesChart" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Kasa &amp; Banka</span><span class="fw-bold"><?= money($kpi['cash_total']) ?></span></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($accounts as $a): ?>
                    <a href="<?= url('cash', ['account_id' => $a['id']]) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="bi <?= $a['type'] === 'kasa' ? 'bi-safe' : 'bi-bank' ?> me-2 text-muted"></i><?= e($a['name']) ?></span>
                        <span class="fw-semibold <?= $a['balance'] < 0 ? 'text-neg' : '' ?>"><?= money($a['balance'], $a['currency']) ?></span>
                    </a>
                <?php endforeach; ?>
            </ul>
            <div class="card-body border-top">
                <div class="small text-muted mb-2">e-Belge durumları (satış)</div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['KUYRUKTA', 'GONDERILDI', 'BASARILI', 'KABUL', 'RED', 'HATA'] as $s): ?>
                        <a href="<?= url('ebelge', ['st' => $s === 'KUYRUKTA' || $s === 'HATA' ? 'bekleyen' : $s]) ?>" class="text-decoration-none"><?= badge_status($s) ?> <b class="small text-body"><?= (int)($ebCounts[$s] ?? 0) ?></b></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Son Faturalar</span><a class="small" href="<?= url('invoices', ['dir' => 'satis']) ?>">Tümü</a></div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Tarih</th><th>No</th><th>Cari</th><th class="num">Tutar</th><th>Durum</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr data-href="<?= url('invoices/show', ['id' => $r['id']]) ?>" class="row-link">
                            <td><?= dt($r['issue_date']) ?></td>
                            <td><span class="badge <?= $r['direction'] === 'satis' ? 'text-bg-primary' : 'text-bg-warning' ?> me-1"><?= $r['direction'] === 'satis' ? 'S' : 'A' ?></span><span class="mono"><?= e($r['number'] ?: 'Taslak') ?></span></td>
                            <td class="text-truncate" style="max-width:180px"><?= e($r['contact']) ?></td>
                            <td class="num"><?= money($r['payable_total'], $r['currency']) ?></td>
                            <td><?= badge_status($r['status'] === 'ONAYLI' && $r['ebelge_status'] ? $r['ebelge_status'] : $r['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-header">Vadesi Geçen Alacaklar</div>
            <?php if (!$overdue): ?>
                <div class="empty"><i class="bi bi-emoji-smile"></i>Vadesi geçen alacak yok</div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($overdue as $o): ?>
                        <a href="<?= url('contacts/show', ['id' => $o['id']]) ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between"><span class="text-truncate me-2"><?= e($o['title']) ?></span><b class="text-neg"><?= money($o['balance']) ?></b></div>
                            <small class="text-muted">En eski vade: <?= dt($o['oldest_due']) ?></small>
                        </a>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-header">Kritik Stok</div>
            <?php if (!$lowStock): ?>
                <div class="empty"><i class="bi bi-box-seam"></i>Kritik seviyede ürün yok</div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($lowStock as $p): ?>
                        <a href="<?= url('products/edit', ['id' => $p['id']]) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <span class="text-truncate me-2"><?= e($p['name']) ?></span>
                            <b class="text-neg"><?= num($p['stock_qty'], 2) ?> <?= e(unit_label($p['unit_code'])) ?></b>
                        </a>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const data = <?= json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const dark = document.documentElement.dataset.bsTheme === 'dark';
    Chart.defaults.color = dark ? '#94a3b8' : '#64748b';
    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: {
            labels: data.map(d => d.label),
            datasets: [
                { label: 'Satış', data: data.map(d => d.satis), backgroundColor: '#3b82f6', borderRadius: 6 },
                { label: 'Alış', data: data.map(d => d.alis), backgroundColor: '#f59e0b', borderRadius: 6 },
                { label: 'Gider', data: data.map(d => d.gider), type: 'line', borderColor: '#ef4444', backgroundColor: '#ef4444', tension: .35, pointRadius: 3 }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + fmt(c.parsed.y) + ' ₺' } } },
            scales: { y: { ticks: { callback: v => fmt(v, 0) }, grid: { color: dark ? '#1f2937' : '#eef2f7' } }, x: { grid: { display: false } } }
        }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
