<?php $tot = ['satis' => 0, 'alis' => 0, 'gelir' => 0, 'gider' => 0, 'net' => 0];
foreach ($months as $m) { foreach ($tot as $k => $_) { $tot[$k] += $m[$k]; } } ?>
<div class="page-head">
    <div><h1>Gelir - Gider Raporu <?= (int)$year ?></h1><div class="sub">KDV hariç tutarlar · Net = Satış + Diğer Gelir − Alış − Masraf</div></div>
    <?php partial('partials/year_filter', ['year' => $year]); ?>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-3 col-6"><div class="card kpi"><div class="ico ico-blue"><i class="bi bi-graph-up-arrow"></i></div><div><div class="lbl">Satış</div><div class="val"><?= money($tot['satis']) ?></div></div></div></div>
    <div class="col-md-3 col-6"><div class="card kpi"><div class="ico ico-orange"><i class="bi bi-bag"></i></div><div><div class="lbl">Alış</div><div class="val"><?= money($tot['alis']) ?></div></div></div></div>
    <div class="col-md-3 col-6"><div class="card kpi"><div class="ico ico-red"><i class="bi bi-cash-stack"></i></div><div><div class="lbl">Masraf</div><div class="val"><?= money($tot['gider']) ?></div></div></div></div>
    <div class="col-md-3 col-6"><div class="card kpi"><div class="ico <?= $tot['net'] >= 0 ? 'ico-green' : 'ico-red' ?>"><i class="bi bi-trophy"></i></div><div><div class="lbl">Net Sonuç</div><div class="val <?= $tot['net'] >= 0 ? 'text-pos' : 'text-neg' ?>"><?= money($tot['net']) ?></div></div></div></div>
</div>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body"><canvas id="incomeChart" height="120"></canvas></div>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Ay</th><th class="num">Satış</th><th class="num">Diğer Gelir</th><th class="num">Alış</th><th class="num">Masraf</th><th class="num">Net</th></tr></thead>
                    <tbody>
                    <?php foreach ($months as $m): ?>
                        <tr><td><?= e($m['name']) ?></td><td class="num"><?= num($m['satis']) ?></td><td class="num"><?= num($m['gelir']) ?></td><td class="num"><?= num($m['alis']) ?></td><td class="num"><?= num($m['gider']) ?></td><td class="num fw-semibold <?= $m['net'] >= 0 ? 'text-pos' : 'text-neg' ?>"><?= num($m['net']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">Masraf Dağılımı</div>
            <div class="card-body"><canvas id="catChart" height="220"></canvas></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($cats as $c): ?><li class="list-group-item d-flex justify-content-between small"><span><?= e($c['category']) ?></span><b><?= money($c['total']) ?></b></li><?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<?php ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const m = <?= json_encode(array_values($months), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const c = <?= json_encode($cats, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    new Chart(document.getElementById('incomeChart'), {
        type: 'bar',
        data: { labels: m.map(x => x.name.substring(0, 3)), datasets: [
            { label: 'Satış', data: m.map(x => x.satis), backgroundColor: '#3b82f6', borderRadius: 5 },
            { label: 'Alış', data: m.map(x => x.alis), backgroundColor: '#f59e0b', borderRadius: 5 },
            { label: 'Masraf', data: m.map(x => x.gider), backgroundColor: '#ef4444', borderRadius: 5 },
            { label: 'Net', data: m.map(x => x.net), type: 'line', borderColor: '#10b981', backgroundColor: '#10b981', tension: .3 }
        ] },
        options: { interaction: { mode: 'index', intersect: false }, scales: { y: { ticks: { callback: v => fmt(v, 0) } } },
            plugins: { tooltip: { callbacks: { label: x => x.dataset.label + ': ' + fmt(x.parsed.y) + ' ₺' } } } }
    });
    new Chart(document.getElementById('catChart'), {
        type: 'doughnut',
        data: { labels: c.map(x => x.category), datasets: [{ data: c.map(x => Number(x.total)), backgroundColor: ['#3b82f6','#ef4444','#f59e0b','#10b981','#8b5cf6','#06b6d4','#ec4899','#84cc16','#64748b','#f97316'] }] },
        options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
    });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
