<?php use App\Core\Auth; ?>
<div class="page-head">
    <div>
        <h1>Firmalar (Mükellefler)</h1>
        <div class="sub"><?= Auth::isAdmin() ? 'Mali müşavir modu: tüm mükelleflerinizi tek panelden yönetin.' : 'Erişim yetkiniz olan firmalar' ?></div>
    </div>
    <?php if (Auth::isAdmin()): ?>
        <a href="<?= url('companies/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Yeni Firma</a>
    <?php endif; ?>
</div>

<div class="row g-3">
<?php foreach ($companies as $c): $active = (int)$c['id'] === Auth::companyId(); ?>
    <div class="col-xl-4 col-md-6">
        <div class="card h-100 <?= $active ? 'border-primary border-2' : '' ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="me-2">
                        <h5 class="mb-1"><?= e($c['title']) ?></h5>
                        <div class="small text-muted"><?= strlen($c['vkn']) === 11 ? 'TCKN' : 'VKN' ?>: <span class="mono"><?= e($c['vkn']) ?></span> · <?= e($c['tax_office']) ?> V.D.</div>
                    </div>
                    <?= $active ? '<span class="badge text-bg-primary">Aktif</span>' : '' ?>
                </div>
                <div class="mb-3">
                    <?= (int)$c['is_efatura_user'] ? '<span class="badge text-bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-patch-check"></i> e-Fatura / e-Arşiv</span>' : '<span class="badge text-bg-light border">Kağıt fatura</span>' ?>
                    <?php if ($c['pending_eb']): ?><span class="badge text-bg-warning"><?= (int)$c['pending_eb'] ?> e-Belge bekliyor</span><?php endif; ?>
                </div>
                <div class="row g-2 small">
                    <div class="col-6"><div class="text-muted">Yıllık Satış</div><b><?= money($c['sales_year']) ?></b></div>
                    <div class="col-6"><div class="text-muted">Yıllık Alış</div><b><?= money($c['purchases_year']) ?></b></div>
                    <div class="col-6"><div class="text-muted">Bu Ay KDV (tahmini)</div><b class="<?= $c['vat_month'] > 0 ? 'text-neg' : 'text-pos' ?>"><?= money(abs($c['vat_month'])) ?> <?= $c['vat_month'] > 0 ? 'ödenecek' : 'devreden' ?></b></div>
                    <div class="col-6"><div class="text-muted">Kasa + Banka</div><b><?= money($c['cash']) ?></b></div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <form method="post" action="<?= url('company/switch') ?>" class="flex-grow-1">
                    <?= csrf_field() ?><input type="hidden" name="company_id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-sm w-100 <?= $active ? 'btn-outline-primary' : 'btn-primary' ?>"><i class="bi bi-box-arrow-in-right"></i> <?= $active ? 'Panele Git' : 'Bu Firmaya Geç' ?></button>
                </form>
                <?php if (Auth::isAdmin()): ?>
                    <a href="<?= url('companies/edit', ['id' => $c['id']]) ?>" class="btn btn-sm btn-outline-secondary" title="Düzenle"><i class="bi bi-pencil"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$companies): ?>
    <div class="col-12"><div class="card"><div class="empty"><i class="bi bi-buildings"></i>Henüz firma yok.</div></div></div>
<?php endif; ?>
</div>
