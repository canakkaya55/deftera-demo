<?php
$st = (string)input('st', '');
$pending = (int)($counts['KUYRUKTA'] ?? 0) + (int)($counts['HATA'] ?? 0);
?>
<div class="page-head">
    <div>
        <h1>e-Belge Gönderim Merkezi</h1>
        <div class="sub">Entegratör: <b><?= e($providerName) ?></b> <?= (int)$company['ebelge_test_mode'] ? '<span class="badge text-bg-warning">TEST</span>' : '<span class="badge text-bg-success">CANLI</span>' ?>
            · <a href="<?= url('settings/ebelge') ?>">Ayarlar</a></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post" action="<?= url('ebelge/query') ?>"><?= csrf_field() ?>
            <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Durumları Güncelle</button></form>
        <form method="post" action="<?= url('ebelge/send-bulk') ?>" data-confirm="Bekleyen tüm faturalar gönderilecek. Devam edilsin mi?"><?= csrf_field() ?>
            <button class="btn btn-success" <?= $pending ? '' : 'disabled' ?>><i class="bi bi-send"></i> Bekleyenlerin Tümünü Gönder (<?= $pending ?>)</button></form>
    </div>
</div>

<?php if (!(int)$company['is_efatura_user']): ?>
    <div class="alert alert-info"><i class="bi bi-info-circle"></i> Bu firma e-Fatura/e-Arşiv mükellefi olarak işaretli değil. <a href="<?= url('settings/ebelge') ?>">e-Belge ayarlarından</a> etkinleştirebilirsiniz.</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php foreach ([['bekleyen', 'Gönderim Bekleyen', $pending, 'ico-orange', 'bi-hourglass-split'], ['GONDERILDI', 'Yanıt Bekleyen', $counts['GONDERILDI'] ?? 0, 'ico-blue', 'bi-send'], ['BASARILI', 'Başarılı', $counts['BASARILI'] ?? 0, 'ico-green', 'bi-check2-circle'], ['KABUL', 'Kabul Edilen', $counts['KABUL'] ?? 0, 'ico-teal', 'bi-hand-thumbs-up'], ['RED', 'Reddedilen', $counts['RED'] ?? 0, 'ico-red', 'bi-hand-thumbs-down']] as [$k, $l, $n, $cls, $ico]): ?>
        <div class="col">
            <a href="<?= url('ebelge', ['st' => $st === $k ? '' : $k]) ?>" class="card kpi text-decoration-none text-body <?= $st === $k ? 'border-primary border-2' : '' ?>">
                <div class="ico <?= $cls ?>"><i class="bi <?= $ico ?>"></i></div>
                <div><div class="lbl"><?= $l ?></div><div class="val"><?= (int)$n ?></div></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-body border-bottom d-flex gap-2 flex-wrap status-pills">
        <a href="<?= url('ebelge', ['st' => $st]) ?>" class="btn btn-sm <?= !input('doc') ? 'btn-dark' : 'btn-outline-secondary' ?>">Tümü</a>
        <a href="<?= url('ebelge', ['st' => $st, 'doc' => 'EFATURA']) ?>" class="btn btn-sm <?= input('doc') === 'EFATURA' ? 'btn-dark' : 'btn-outline-secondary' ?>">e-Fatura</a>
        <a href="<?= url('ebelge', ['st' => $st, 'doc' => 'EARSIV']) ?>" class="btn btn-sm <?= input('doc') === 'EARSIV' ? 'btn-dark' : 'btn-outline-secondary' ?>">e-Arşiv</a>
    </div>
    <form method="post" action="<?= url('ebelge/send-bulk') ?>" id="bulkForm"><?= csrf_field() ?></form>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th style="width:30px"><input type="checkbox" class="form-check-input" id="chkAll"></th><th>Tarih</th><th>Fatura No</th><th>Alıcı</th><th>Tür / Senaryo</th><th class="num">Tutar</th><th>Durum</th><th>Mesaj</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $canSend = in_array($r['ebelge_status'], ['KUYRUKTA', 'HATA', null], true) && $r['status'] === 'ONAYLI'; ?>
                <tr>
                    <td><?php if ($canSend): ?><input type="checkbox" class="form-check-input chk" name="ids[]" value="<?= (int)$r['id'] ?>" form="bulkForm"><?php endif; ?></td>
                    <td><?= dt($r['issue_date']) ?></td>
                    <td><a href="<?= url('invoices/show', ['id' => $r['id']]) ?>" class="mono"><?= e($r['number']) ?></a></td>
                    <td class="text-truncate" style="max-width:220px"><?= e($r['contact']) ?><br><small class="text-muted mono"><?= e($r['doc_type'] === 'EFATURA' ? $r['efatura_alias'] : $r['vkn_tckn']) ?></small></td>
                    <td><small><?= e(doc_type_label($r['doc_type'])) ?><br><span class="text-muted"><?= e($r['profile']) ?></span></small></td>
                    <td class="num"><?= money($r['payable_total'], $r['currency']) ?></td>
                    <td><?= badge_status((string)($r['status'] === 'IPTAL' ? 'IPTAL' : $r['ebelge_status'])) ?></td>
                    <td class="small text-muted" style="max-width:260px"><?= e(mb_strimwidth((string)$r['ebelge_message'], 0, 90, '…')) ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($canSend): ?>
                            <form method="post" action="<?= url('ebelge/send') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm btn-success" title="Gönder"><i class="bi bi-send"></i></button></form>
                        <?php elseif ($r['status'] === 'ONAYLI'): ?>
                            <form method="post" action="<?= url('ebelge/query') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm btn-outline-primary" title="Durum sorgula"><i class="bi bi-arrow-repeat"></i></button></form>
                        <?php endif; ?>
                        <a href="<?= url('invoices/xml', ['id' => $r['id'], 'view' => 1]) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="UBL XML"><i class="bi bi-filetype-xml"></i></a>
                        <a href="<?= url('invoices/print', ['id' => $r['id']]) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Görüntüle"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9"><div class="empty"><i class="bi bi-send-check"></i>Kayıt yok</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <button class="btn btn-sm btn-success" form="bulkForm" id="bulkBtn" disabled><i class="bi bi-send"></i> Seçilenleri Gönder</button>
        <small class="text-muted">Onaylanan e-Fatura / e-Arşiv faturaları burada kuyruğa düşer. Gönderimden önce GİB kurallarına göre otomatik doğrulama yapılır.</small>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>
<?php ob_start(); ?>
<script>
(function () {
    const all = document.getElementById('chkAll'), btn = document.getElementById('bulkBtn');
    const sync = () => btn.disabled = !document.querySelector('.chk:checked');
    all.addEventListener('change', () => { document.querySelectorAll('.chk').forEach(c => c.checked = all.checked); sync(); });
    document.querySelectorAll('.chk').forEach(c => c.addEventListener('change', sync));
})();
</script>
<?php $scripts = ob_get_clean(); ?>
