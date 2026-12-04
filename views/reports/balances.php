<?php
$rec = array_sum(array_map(fn($r) => max(0, $r['bakiye']), $rows));
$pay = array_sum(array_map(fn($r) => max(0, -$r['bakiye']), $rows));
?>
<div class="page-head">
    <div><h1>Cari Bakiye Raporu</h1><div class="sub">Alacak: <b class="text-pos"><?= money($rec) ?></b> · Borç: <b class="text-neg"><?= money($pay) ?></b></div></div>
    <div class="d-flex gap-2">
        <div class="btn-group">
            <?php foreach (['nonzero' => 'Bakiyesi olanlar', 'receivable' => 'Alacaklarımız', 'payable' => 'Borçlarımız', 'all' => 'Tümü'] as $k => $l): ?>
                <a href="<?= url('reports/balances', ['f' => $k]) ?>" class="btn btn-sm <?= $f === $k ? 'btn-dark' : 'btn-outline-secondary' ?>"><?= $l ?></a>
            <?php endforeach; ?>
        </div>
        <a href="<?= url('reports/balances', ['f' => $f, 'export' => 'csv']) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-filetype-csv"></i> Excel</a>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Cari</th><th>VKN/TCKN</th><th>İl</th><th>Telefon</th><th class="num">Borç</th><th class="num">Alacak</th><th class="num">Bakiye</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="row-link" data-href="<?= url('contacts/show', ['id' => $r['id']]) ?>">
                    <td><b><?= e($r['title']) ?></b></td><td class="mono"><?= e($r['vkn_tckn']) ?></td><td><?= e($r['city']) ?></td><td><?= e($r['phone']) ?></td>
                    <td class="num"><?= num($r['borc']) ?></td><td class="num"><?= num($r['alacak']) ?></td>
                    <td class="num fw-bold <?= $r['bakiye'] > 0 ? 'text-pos' : ($r['bakiye'] < 0 ? 'text-neg' : '') ?>"><?= num(abs($r['bakiye'])) ?> <small><?= $r['bakiye'] > 0.009 ? '(A)' : ($r['bakiye'] < -0.009 ? '(B)' : '') ?></small></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7"><div class="empty"><i class="bi bi-people"></i>Kayıt yok</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
