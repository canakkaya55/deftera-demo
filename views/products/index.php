<div class="page-head">
    <div><h1>Ürün &amp; Hizmetler</h1><div class="sub">Stok kartları, fiyatlar ve KDV oranları</div></div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('products', ['q' => input('q', ''), 'low' => input('low', ''), 'export' => 'csv'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i> Excel</a>
        <a href="<?= url('products/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Yeni Ürün / Hizmet</a>
    </div>
</div>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="get">
            <input type="hidden" name="r" value="products">
            <input name="q" class="form-control" placeholder="Ürün adı veya kodu..." value="<?= e(input('q', '')) ?>" style="min-width:260px">
            <div class="form-check align-self-center ms-1">
                <input class="form-check-input" type="checkbox" name="low" value="1" id="low" <?= checked(input('low') === '1') ?>>
                <label class="form-check-label" for="low">Kritik stoktakiler</label>
            </div>
            <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Filtrele</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Kod</th><th>Ad</th><th>Birim</th><th class="num">KDV</th><th class="num">Satış Fiyatı</th><th class="num">Alış Fiyatı</th><th class="num">Stok</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $p): ?>
                <tr class="row-link <?= $p['is_active'] ? '' : 'text-muted' ?>" data-href="<?= url('products/edit', ['id' => $p['id']]) ?>">
                    <td class="mono"><?= e($p['code']) ?></td>
                    <td><b><?= e($p['name']) ?></b> <?= $p['is_active'] ? '' : '<span class="badge text-bg-secondary">Pasif</span>' ?> <?= $p['track_stock'] ? '' : '<span class="badge text-bg-info-subtle text-info-emphasis">Hizmet</span>' ?></td>
                    <td><?= e(unit_label($p['unit_code'])) ?></td>
                    <td class="num">%<?= num($p['vat_rate'], 0) ?></td>
                    <td class="num"><?= money($p['sale_price']) ?></td>
                    <td class="num"><?= money($p['purchase_price']) ?></td>
                    <td class="num fw-semibold <?= $p['track_stock'] && $p['stock_qty'] <= $p['critical_qty'] ? 'text-neg' : '' ?>"><?= $p['track_stock'] ? num($p['stock_qty'], 2) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7"><div class="empty"><i class="bi bi-box-seam"></i>Kayıt bulunamadı</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>
