<div class="page-head"><div><h1>Raporlar</h1><div class="sub">Beyanname hazırlığı, kârlılık ve cari takip raporları. Tüm raporlar Excel (CSV) olarak indirilebilir.</div></div></div>
<div class="row g-3">
    <?php foreach ([
        ['reports/vat', 'bi-percent', 'ico-blue', 'KDV Raporu', 'Aylık hesaplanan / indirilecek KDV, tevkifat ve devreden KDV. KDV-1 beyannamesi hazırlığı.'],
        ['reports/income', 'bi-graph-up', 'ico-green', 'Gelir - Gider', 'Aylık satış, alış, masraf ve net sonuç; gider kategorileri dağılımı.'],
        ['reports/balances', 'bi-people', 'ico-purple', 'Cari Bakiyeler', 'Alacaklı ve borçlu olunan cariler, bakiye listesi.'],
        ['reports/sales', 'bi-bar-chart', 'ico-orange', 'Satış Analizi', 'Ürün / hizmet ve müşteri bazında satış performansı.'],
        ['reports/stock', 'bi-box-seam', 'ico-teal', 'Stok Raporu', 'Güncel stok miktarları, stok değeri ve kritik seviyeler.'],
        ['ebelge/logs', 'bi-journal-text', 'ico-red', 'e-Belge Günlüğü', 'Tüm e-Fatura / e-Arşiv gönderim ve sorgu kayıtları.'],
    ] as [$route, $ico, $cls, $t, $d]): ?>
        <div class="col-xl-4 col-md-6">
            <a href="<?= url($route) ?>" class="card h-100 text-decoration-none text-body">
                <div class="card-body d-flex gap-3">
                    <div class="kpi p-0"><div class="ico <?= $cls ?>"><i class="bi <?= $ico ?>"></i></div></div>
                    <div><h5 class="mb-1"><?= e($t) ?></h5><p class="text-muted small mb-0"><?= e($d) ?></p></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
