<?php $value = array_sum(array_map(fn($r) => (float)$r['stock_qty'] * (float)$r['purchase_price'], $rows)); ?>
<div class="page-head">
    <div><h1>Stok Raporu</h1><div class="sub">Toplam stok değeri (alış fiyatıyla): <b><?= money($value) ?></b></div></div>
    <a href="<?= url('reports/stock', ['export' => 'csv']) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i> Excel</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Kod</th><th>Ürün</th><th class="num">Stok</th><th class="num">Kritik</th><th class="num">Alış Fiyatı</th><th class="num">Stok Değeri</th><th>Durum</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $low = $r['stock_qty'] <= $r['critical_qty']; ?>
                <tr class="row-link" data-href="<?= url('products/edit', ['id' => $r['id']]) ?>">
                    <td class="mono"><?= e($r['code']) ?></td><td><?= e($r['name']) ?></td>
                    <td class="num fw-semibold"><?= num($r['stock_qty'], 2) ?> <?= e(unit_label($r['unit_code'])) ?></td>
                    <td class="num text-muted"><?= num($r['critical_qty'], 2) ?></td>
                    <td class="num"><?= num($r['purchase_price']) ?></td>
                    <td class="num"><?= num((float)$r['stock_qty'] * (float)$r['purchase_price']) ?></td>
                    <td><?= $r['stock_qty'] < 0 ? '<span class="badge text-bg-danger">Eksi stok</span>' : ($low ? '<span class="badge text-bg-warning">Kritik</span>' : '<span class="badge text-bg-success">Yeterli</span>') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
