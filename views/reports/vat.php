<?php $tot = ['sale_base' => 0, 'sale_vat' => 0, 'wh' => 0, 'buy_base' => 0, 'buy_vat' => 0, 'payable' => 0];
foreach ($months as $m) { foreach ($tot as $k => $_) { $tot[$k] += $m[$k]; } } ?>
<div class="page-head">
    <div><h1>KDV Raporu <?= (int)$year ?></h1><div class="sub">Onaylı faturalardan hesaplanır. Beyanname öncesi kontrol amaçlıdır.</div></div>
    <?php partial('partials/year_filter', ['year' => $year, 'csv' => true]); ?>
</div>
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Ay</th><th class="num">Satış Matrahı</th><th class="num">Hesaplanan KDV</th><th class="num">Tevkif Edilen</th><th class="num">Alış Matrahı</th><th class="num">İndirilecek KDV</th><th class="num">Ödenecek KDV</th><th class="num">Devreden KDV</th></tr></thead>
            <tbody>
            <?php foreach ($months as $m): ?>
                <tr>
                    <td><?= e($m['name']) ?></td>
                    <td class="num"><?= num($m['sale_base']) ?></td>
                    <td class="num"><?= num($m['sale_vat']) ?></td>
                    <td class="num"><?= num($m['wh']) ?></td>
                    <td class="num"><?= num($m['buy_base']) ?></td>
                    <td class="num"><?= num($m['buy_vat']) ?></td>
                    <td class="num fw-semibold <?= $m['payable'] > 0 ? 'text-neg' : '' ?>"><?= num($m['payable']) ?></td>
                    <td class="num <?= $m['carry'] > 0 ? 'text-pos' : '' ?>"><?= num($m['carry']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot class="fw-bold"><tr><td>Toplam</td><td class="num"><?= num($tot['sale_base']) ?></td><td class="num"><?= num($tot['sale_vat']) ?></td><td class="num"><?= num($tot['wh']) ?></td><td class="num"><?= num($tot['buy_base']) ?></td><td class="num"><?= num($tot['buy_vat']) ?></td><td class="num"><?= num($tot['payable']) ?></td><td></td></tr></tfoot>
        </table>
    </div>
</div>
<div class="card" style="max-width:720px">
    <div class="card-header">Oran Bazında Dağılım (<?= (int)$year ?>)</div>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Yön</th><th>KDV Oranı</th><th class="num">Matrah</th><th class="num">KDV</th></tr></thead>
            <tbody>
            <?php foreach ($rates as $r): ?>
                <tr><td><?= $r['direction'] === 'satis' ? 'Satış (Hesaplanan)' : 'Alış (İndirilecek)' ?></td><td>%<?= num($r['vat_rate'], 0) ?></td><td class="num"><?= num($r['base']) ?></td><td class="num"><?= num($r['vat']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
