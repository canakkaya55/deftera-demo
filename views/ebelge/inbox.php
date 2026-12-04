<div class="page-head">
    <div><h1>Gelen e-Faturalar</h1><div class="sub">Tedarikçilerden gelen e-Fatura / e-Arşiv belgeleri otomatik olarak alış faturasına dönüştürülür, cari ve stok güncellenir.</div></div>
    <form method="post" action="<?= url('ebelge/fetch') ?>"><?= csrf_field() ?>
        <button class="btn btn-primary"><i class="bi bi-cloud-download"></i> Entegratörden Gelenleri Al</button></form>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-upload me-1"></i> UBL-TR XML Yükle</div>
            <form class="card-body" method="post" action="<?= url('ebelge/upload') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <p class="small text-muted">GİB portalından veya e-postayla gelen e-Fatura / e-Arşiv XML dosyalarını yükleyin. Birden fazla dosya seçebilirsiniz.</p>
                <input type="file" name="xml[]" class="form-control mb-3" accept=".xml,application/xml,text/xml" multiple required>
                <ul class="small text-muted ps-3">
                    <li>Alıcı VKN'si firmanızla eşleşmeli</li>
                    <li>Aynı ETTN ikinci kez aktarılamaz</li>
                    <li>Tedarikçi cari yoksa otomatik açılır</li>
                    <li>Ürün adı eşleşen kalemlerde stok artar</li>
                </ul>
                <button class="btn btn-success w-100"><i class="bi bi-box-arrow-in-down"></i> İçe Aktar</button>
            </form>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">Son Gelen Belgeler</div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Tarih</th><th>Fatura No</th><th>Gönderen</th><th>Tür</th><th class="num">Tutar</th><th>Alınma</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr class="row-link" data-href="<?= url('invoices/show', ['id' => $r['id']]) ?>">
                            <td><?= dt($r['issue_date']) ?></td>
                            <td class="mono"><?= e($r['number']) ?></td>
                            <td class="text-truncate" style="max-width:240px"><?= e($r['contact']) ?><br><small class="text-muted mono"><?= e($r['vkn_tckn']) ?></small></td>
                            <td><small><?= e(doc_type_label($r['doc_type'])) ?></small></td>
                            <td class="num"><?= money($r['payable_total'], $r['currency']) ?></td>
                            <td class="small text-muted"><?= dt($r['created_at'], true) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-inbox"></i>Gelen belge yok</div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
