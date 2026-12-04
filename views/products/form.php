<?php use App\Services\Codes;
$v = fn($k, $d = '') => old($k, $p[$k] ?? $d); ?>
<div class="page-head">
    <div><h1><?= e($title) ?></h1></div>
    <a href="<?= url('products') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Ürünler</a>
</div>
<div class="row g-3">
    <div class="col-xl-7">
        <form method="post" action="<?= url('products/save') ?>" class="card">
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Stok Kodu</label><input name="code" class="form-control mono" value="<?= e($v('code')) ?>"></div>
                    <div class="col-md-8"><label class="form-label">Ürün / Hizmet Adı *</label><input name="name" class="form-control" value="<?= e($v('name')) ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Birim</label>
                        <select name="unit_code" class="form-select"><?php foreach (Codes::UNITS as $code => $label): ?><option value="<?= $code ?>" <?= selected($v('unit_code'), $code) ?>><?= e($label) ?> (<?= $code ?>)</option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">KDV Oranı</label>
                        <select name="vat_rate" class="form-select"><?php foreach (Codes::VAT_RATES as $r): ?><option value="<?= $r ?>" <?= selected((int)$v('vat_rate'), $r) ?>>%<?= $r ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"></div>
                    <div class="col-md-4"><label class="form-label">Satış Fiyatı (KDV hariç)</label><input name="sale_price" class="form-control text-end" value="<?= e(num($v('sale_price', 0), 4)) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Alış Fiyatı (KDV hariç)</label><input name="purchase_price" class="form-control text-end" value="<?= e(num($v('purchase_price', 0), 4)) ?>"></div>
                    <div class="col-12"><hr class="my-1"></div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="track_stock" value="1" id="ts" <?= checked($v('track_stock')) ?>><label class="form-check-label" for="ts">Stok takibi yap</label></div>
                        <small class="text-muted">Hizmetlerde kapatın</small>
                    </div>
                    <div class="col-md-4"><label class="form-label"><?= empty($p['id']) ? 'Açılış Stoğu' : 'Mevcut Stok' ?></label>
                        <input name="stock_qty" class="form-control text-end" value="<?= e(num($v('stock_qty', 0), 4)) ?>" <?= empty($p['id']) ? '' : 'disabled' ?>>
                        <?php if (!empty($p['id'])): ?><small class="text-muted">Stok faturalarla otomatik güncellenir</small><?php endif; ?></div>
                    <div class="col-md-4"><label class="form-label">Kritik Stok Seviyesi</label><input name="critical_qty" class="form-control text-end" value="<?= e(num($v('critical_qty', 0), 4)) ?>"></div>
                    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia" <?= checked($v('is_active')) ?>><label class="form-check-label" for="ia">Aktif</label></div></div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button>
            </div>
        </form>
        <?php if (!empty($p['id'])): ?>
            <form method="post" action="<?= url('products/delete') ?>" class="mt-2 text-end" data-confirm="Ürün silinsin mi? (Faturada kullanıldıysa pasife alınır)">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Sil</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (!empty($p['id'])): ?>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header">Son Hareketler</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Tarih</th><th>Belge</th><th>Cari</th><th class="num">Miktar</th></tr></thead>
                    <tbody>
                    <?php foreach ($moves as $m): $out = ($m['direction'] === 'satis') !== ($m['invoice_type'] === 'IADE'); ?>
                        <tr class="row-link" data-href="<?= url('invoices/show', ['id' => $m['id']]) ?>">
                            <td><?= dt($m['issue_date']) ?></td>
                            <td class="mono small"><?= e($m['number']) ?></td>
                            <td class="text-truncate" style="max-width:150px"><?= e($m['contact']) ?></td>
                            <td class="num <?= $out ? 'text-neg' : 'text-pos' ?>"><?= $out ? '-' : '+' ?><?= num($m['quantity'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$moves): ?><tr><td colspan="4" class="text-muted text-center py-3">Hareket yok</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
