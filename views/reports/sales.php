<?php $total = array_sum(array_column($byProduct, 'total')); ?>
<div class="page-head">
    <div><h1>Satış Analizi</h1><div class="sub"><?= dt($from) ?> – <?= dt($to) ?> · Toplam <?= money($total) ?> (KDV hariç)</div></div>
    <form class="d-flex gap-2" method="get">
        <input type="hidden" name="r" value="reports/sales">
        <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
        <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
        <button class="btn btn-outline-primary">Uygula</button>
        <a href="<?= e(url('reports/sales', ['from' => $from, 'to' => $to, 'export' => 'csv'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i></a>
    </form>
</div>
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header">Ürün / Hizmet Bazında</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Ürün / Hizmet</th><th class="num">Miktar</th><th class="num">Fatura</th><th class="num">Tutar</th><th style="width:120px">Pay</th></tr></thead>
                    <tbody>
                    <?php foreach ($byProduct as $p): $pct = $total > 0 ? $p['total'] / $total * 100 : 0; ?>
                        <tr><td><?= e($p['name']) ?></td><td class="num"><?= num($p['qty'], 2) ?> <?= e(unit_label($p['unit_code'])) ?></td><td class="num"><?= (int)$p['invoices'] ?></td><td class="num fw-semibold"><?= num($p['total']) ?></td>
                            <td><div class="progress" style="height:8px"><div class="progress-bar" style="width:<?= round($pct, 1) ?>%"></div></div><small class="text-muted">%<?= num($pct, 1) ?></small></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$byProduct): ?><tr><td colspan="5" class="text-center text-muted py-4">Satış yok</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header">En Çok Satış Yapılan Müşteriler</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Müşteri</th><th class="num">Fatura</th><th class="num">Tutar</th></tr></thead>
                    <tbody>
                    <?php foreach ($byCustomer as $c): ?>
                        <tr class="row-link" data-href="<?= url('contacts/show', ['id' => $c['id']]) ?>"><td><?= e($c['title']) ?></td><td class="num"><?= (int)$c['invoices'] ?></td><td class="num fw-semibold"><?= num($c['total']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
