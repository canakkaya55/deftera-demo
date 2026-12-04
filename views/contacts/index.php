<?php $types = ['musteri' => 'Müşteri', 'tedarikci' => 'Tedarikçi', 'her_ikisi' => 'Müşteri/Tedarikçi']; ?>
<div class="page-head">
    <div><h1>Cari Hesaplar</h1><div class="sub">Müşteri ve tedarikçileriniz, bakiyeleri ve e-Fatura mükellefiyet durumları</div></div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('contacts/export', $_GET + [])) ?>" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv"></i> Excel</a>
        <a href="<?= url('contacts/create') ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> Yeni Cari</a>
    </div>
</div>
<div class="card">
    <div class="card-body border-bottom">
        <form class="filters" method="get">
            <input type="hidden" name="r" value="contacts">
            <input name="q" class="form-control" placeholder="Ünvan, VKN, e-posta, telefon..." value="<?= e(input('q', '')) ?>" style="min-width:260px">
            <select name="type" class="form-select" style="max-width:180px">
                <option value="">Tüm türler</option>
                <option value="musteri" <?= selected(input('type'), 'musteri') ?>>Müşteriler</option>
                <option value="tedarikci" <?= selected(input('type'), 'tedarikci') ?>>Tedarikçiler</option>
            </select>
            <div class="form-check align-self-center ms-1">
                <input class="form-check-input" type="checkbox" name="efatura" value="1" id="ef" <?= checked(input('efatura') === '1') ?>>
                <label class="form-check-label" for="ef">Yalnız e-Fatura mükellefleri</label>
            </div>
            <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Filtrele</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Ünvan</th><th>Tür</th><th>VKN/TCKN</th><th>İl</th><th>Telefon</th><th>e-Fatura</th><th class="num">Bakiye</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $b = $balances[$r['id']]['bakiye'] ?? 0; ?>
                <tr class="row-link" data-href="<?= url('contacts/show', ['id' => $r['id']]) ?>">
                    <td><i class="bi <?= $r['is_person'] ? 'bi-person' : 'bi-building' ?> text-muted me-1"></i> <b><?= e($r['title']) ?></b></td>
                    <td><small><?= e($types[$r['type']] ?? $r['type']) ?></small></td>
                    <td class="mono"><?= e($r['vkn_tckn']) ?></td>
                    <td><?= e($r['city']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= $r['is_efatura_user'] ? '<span class="badge text-bg-success">e-Fatura</span>' : '<span class="badge text-bg-light border">e-Arşiv</span>' ?></td>
                    <td class="num fw-semibold <?= $b > 0 ? 'text-pos' : ($b < 0 ? 'text-neg' : 'text-muted') ?>">
                        <?= money(abs($b)) ?> <small><?= $b > 0.009 ? '(A)' : ($b < -0.009 ? '(B)' : '') ?></small>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7"><div class="empty"><i class="bi bi-people"></i>Kayıt bulunamadı</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>
<p class="small text-muted mt-2">(A) Alacaklıyız — cari bize borçlu · (B) Borçluyuz — cariye borcumuz var</p>
